<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Adisyon hesabı: kalem iptali, hesap düzeltmeleri (indirim, ek ücret, ikram, elle ayarlama) ve ödemeler.
 *
 * Temel kurallar:
 *  - Kalem fiyatları hiçbir zaman değişmez. Her düzeltme adisyonda ayrı bir satırdır.
 *  - Alınan ödeme kilitlidir; değiştirilmez, yalnızca nedeniyle iptal edilir ve kayda düşer.
 *  - Yeni gelen kalemler her zaman ödenmemiş eklenir; önceki ödemeler ve bölmeler bozulmaz.
 *  - Ödeme başlamadan girilen düzeltme tüm adisyona (o anki ve sonradan gelen kalemlere) dağılır.
 *    İlk ödeme alındığı anda bu düzeltmeler o anki kalemlere sabitlenir ve değiştirilemez.
 *  - Ödeme başladıktan sonraki düzeltme yalnızca o anki ödenmemiş kalemlere (kalan bakiyeye) uygulanır.
 *  - Bir düzeltme, kendi kapsamındaki kalemlere fiyatlarıyla orantılı dağılır. Kalem bazlı ödemede her kalem
 *    kendi payını taşır; kuruş farkını son ödeyen kapatır (son ödeme her zaman kalan bakiyenin tamamıdır).
 *  - Hesap, alınmış ödemelerin altına hiçbir düzeltmeyle ya da iptalle inemez.
 *  - Tutar bazlı kısmi ödeme (serbest tutar ya da eşit pay) alındıysa, para hangi kaleme ait belli olmadığından
 *    adisyon kapanana kadar kalem bazlı ödeme kapanır.
 */

function odeme_turleri_hepsi() {
    return odeme_turleri();
}

function odeme_tipleri() {
    return array('kalem' => t('Kalem bazlı'), 'tutar' => t('Tutar ya da eşit pay'), 'tamami' => t('Kalanın tamamı'));
}

function duzeltme_turleri() {
    return array('indirim' => t('İndirim'), 'ek_ucret' => t('Ek ücret'), 'ikram' => t('İkram'), 'elle' => t('Elle düzeltme'));
}

function duzeltme_kapsamlari() {
    return array('adisyon' => t('Tüm adisyon'), 'kalan' => t('Kalan bakiye'), 'kalem' => t('Tek kalem'));
}

function aktif_odeme_sayisi($adisyon_id) {
    return (int)tek_deger('SELECT COUNT(*) FROM adisyon_odemeleri WHERE adisyon_id = ? AND iptal = 0', array((int)$adisyon_id));
}

function son_odeme_id($adisyon_id) {
    return (int)tek_deger('SELECT COALESCE(MAX(id), 0) FROM adisyon_odemeleri WHERE adisyon_id = ? AND iptal = 0', array((int)$adisyon_id));
}

/*
 * Adisyonun düzeltmeleri, her birinin kapsamındaki kalemler ve geçerli tutarı.
 * Kapsamdaki bir kalemin payına düşen birim sayısı: şimdiki adet eksi düzeltme girildiğinde ödenmiş olan adet.
 * İndirimin tutarı kapsamındaki kalemlerin toplamını aşamaz (kalemler iptal edilirse indirim de küçülür).
 */
function duzeltme_tablosu($adisyon_id, $kalemler = null) {
    $adisyon_id = (int)$adisyon_id;
    if ($kalemler === null) $kalemler = tum_satirlar("SELECT id, birim_fiyat, adet, odenen_adet, durum FROM siparis_kalemleri WHERE adisyon_id = ?", array($adisyon_id));
    $kalem = array();
    foreach ($kalemler as $k) if ($k['durum'] !== 'iptal') $kalem[(int)$k['id']] = $k;
    $duzeltmeler = tum_satirlar('SELECT * FROM duzeltmeler WHERE adisyon_id = ? AND iptal = 0 ORDER BY id', array($adisyon_id));
    if (!$duzeltmeler) return array();
    $sabit = array();
    $idler = array_column($duzeltmeler, 'id');
    $yer = implode(',', array_fill(0, count($idler), '?'));
    foreach (tum_satirlar("SELECT * FROM duzeltme_kalemleri WHERE duzeltme_id IN ($yer)", $idler) as $r) {
        $sabit[(int)$r['duzeltme_id']][(int)$r['kalem_id']] = (int)$r['onceki_odenen'];
    }
    $sonuc = array();
    foreach ($duzeltmeler as $d) {
        $kapsam = array();
        if (isset($sabit[(int)$d['id']])) {
            foreach ($sabit[(int)$d['id']] as $kid => $onceki) {
                if (!isset($kalem[$kid])) continue;
                $birim = max(0, (int)$kalem[$kid]['adet'] - $onceki);
                if ($birim > 0) $kapsam[$kid] = $birim;
            }
        } elseif ($d['kapsam'] === 'adisyon') {
            // Ödeme başlamadıysa adisyon düzeltmesi bütün kalemleri kapsar, sonradan gelenler dahil.
            foreach ($kalem as $kid => $k) $kapsam[$kid] = (int)$k['adet'];
        }
        $taban = 0.0;
        foreach ($kapsam as $kid => $birim) $taban += (float)$kalem[$kid]['birim_fiyat'] * $birim;
        $tutar = (float)$d['tutar'];
        if ($tutar < 0) $tutar = max($tutar, -$taban);
        if ($taban <= 0 && $tutar > 0 && $d['kapsam'] !== 'adisyon') $tutar = 0.0;
        $d['gecerli'] = round($tutar, 2);
        $d['kapsam_kalemleri'] = $kapsam;
        $d['taban'] = $taban;
        $sonuc[] = $d;
    }
    return $sonuc;
}

/*
 * Adisyonun hesap özeti.
 * brut: iptal edilmemiş kalemlerin toplamı; indirim: indirim, ikram ve eksi yöndeki elle düzeltmeler (artı sayı);
 * ek_ucret: artı yöndeki düzeltmeler; toplam: brut - indirim + ek_ucret; odenen: iptal edilmemiş ödemeler.
 * "ara" ve "indirim" eski adlarla da okunabilsin diye korunur.
 */
function adisyon_hesap($adisyon_id) {
    $adisyon_id = (int)$adisyon_id;
    $brut = (float)tek_deger("SELECT COALESCE(SUM(birim_fiyat * adet), 0) FROM siparis_kalemleri WHERE adisyon_id = ? AND durum <> 'iptal'", array($adisyon_id));
    $indirim = 0.0;
    $ek = 0.0;
    foreach (duzeltme_tablosu($adisyon_id) as $d) {
        if ($d['gecerli'] < 0) $indirim += -$d['gecerli'];
        else $ek += $d['gecerli'];
    }
    $indirim = min($indirim, $brut + $ek);
    $odenen = (float)tek_deger('SELECT COALESCE(SUM(tutar), 0) FROM adisyon_odemeleri WHERE adisyon_id = ? AND iptal = 0', array($adisyon_id));
    $toplam = round(max(0, $brut - $indirim + $ek), 2);
    return array('brut' => round($brut, 2), 'ara' => round($brut, 2), 'indirim' => round($indirim, 2), 'ek_ucret' => round($ek, 2),
                 'toplam' => $toplam, 'odenen' => round($odenen, 2), 'kalan' => round(max(0, $toplam - $odenen), 2));
}

function adisyon_odemeleri($adisyon_id) {
    return tum_satirlar('SELECT o.*, u.ad_soyad AS personel_adi, i.ad_soyad AS iptal_eden_adi FROM adisyon_odemeleri o
                         LEFT JOIN kullanicilar u ON u.id = o.personel_id LEFT JOIN kullanicilar i ON i.id = o.iptal_eden_id
                         WHERE o.adisyon_id = ? ORDER BY o.id', array((int)$adisyon_id));
}

function adisyon_duzeltmeleri($adisyon_id) {
    return tum_satirlar('SELECT d.*, u.ad_soyad AS personel_adi, k.urun_adi, k.porsiyon_adi, k.adet AS kalem_adet FROM duzeltmeler d
                         LEFT JOIN kullanicilar u ON u.id = d.personel_id LEFT JOIN siparis_kalemleri k ON k.id = d.kalem_id
                         WHERE d.adisyon_id = ? ORDER BY d.id', array((int)$adisyon_id));
}

// Düzeltmenin adisyonda görünen satırı: "Elle düzeltme (tanıdık): eksi 1.500,00 TL"
function duzeltme_metni($d) {
    $turler = duzeltme_turleri();
    $metin = $turler[$d['tur']] ?? $d['tur'];
    if ($d['tur'] === 'ikram' || $d['kapsam'] === 'kalem') {
        if (!empty($d['urun_adi'])) $metin .= ', ' . $d['urun_adi'];
    } elseif ($d['kapsam'] === 'kalan') {
        $metin .= ', ' . t('kalan bakiyeye');
    }
    if ($d['yuzde'] !== null && (float)$d['yuzde'] > 0) $metin .= ', ' . t('yüzde %s', rtrim(rtrim(number_format((float)$d['yuzde'], 2, ',', ''), '0'), ','));
    if (!empty($d['neden'])) $metin .= ' (' . $d['neden'] . ')';
    $tutar = (float)$d['tutar'];
    $metin .= ': ' . ($tutar < 0 ? t('eksi %s', fiyat_yaz(-$tutar)) : t('artı %s', fiyat_yaz($tutar)));
    return $metin;
}

// Kalemin bir kısmını ayrı satıra ayırır (3 biranın 1'ini ikram etmek ya da iptal etmek için). Yeni satırın kimliğini döndürür.
function kalem_ayir($kalem, $adet) {
    sorgu('UPDATE siparis_kalemleri SET adet = adet - ? WHERE id = ?', array($adet, $kalem['id']));
    sorgu('INSERT INTO siparis_kalemleri (siparis_id, adisyon_id, urun_id, urun_adi, porsiyon_adi, secenekler, birim_fiyat, adet, notu, hedef, durum, servis, kisi, gonderim_tarih, hazir_tarih, teslim_tarih)
           SELECT siparis_id, adisyon_id, urun_id, urun_adi, porsiyon_adi, secenekler, birim_fiyat, ?, notu, hedef, durum, servis, kisi, gonderim_tarih, hazir_tarih, teslim_tarih
           FROM siparis_kalemleri WHERE id = ?', array($adet, $kalem['id']));
    $yeni = (int)son_id();
    // Ayrılan kısım, önceden girilmiş düzeltmelerin kapsamında kalmaya devam eder (ödenmemiş adetlerdir).
    foreach (tum_satirlar('SELECT duzeltme_id FROM duzeltme_kalemleri WHERE kalem_id = ?', array($kalem['id'])) as $r) {
        sorgu('INSERT IGNORE INTO duzeltme_kalemleri (duzeltme_id, kalem_id, onceki_odenen) VALUES (?, ?, 0)', array($r['duzeltme_id'], $yeni));
    }
    return $yeni;
}

function hesap_tutarli_mi($adisyon_id) {
    $h = adisyon_hesap($adisyon_id);
    return $h['toplam'] + 0.009 >= $h['odenen'];
}

/*
 * Kalem iptali. Neden zorunludur; kim ve ne zaman yaptığı kaydedilir, stok geri eklenir.
 * Ödenmiş adetler kilitlidir: yalnızca ödenmemiş adetler iptal edilebilir. $adet verilirse kalemin
 * o kadarı iptal edilir (örneğin 3 biranın 1'i); kalem ayrılır ve iptal edilen kısım ayrı satırda durur.
 */
function kalem_iptal($kalem_id, $neden, $adet = 0) {
    canli_damga_yenile();
    $neden = trim(mb_substr(str_replace(array("\r", "\n"), ' ', (string)$neden), 0, 200));
    if ($neden === '') return t('İptal nedeni yazılmalı.');
    $k = tek_satir('SELECT k.*, a.durum AS adisyon_durum, m.ad AS masa_adi FROM siparis_kalemleri k JOIN adisyonlar a ON a.id = k.adisyon_id
                    JOIN masalar m ON m.id = a.masa_id WHERE k.id = ?', array((int)$kalem_id));
    if (!$k || $k['durum'] === 'iptal') return t('Kalem bulunamadı.');
    if ($k['adisyon_durum'] !== 'acik') return t('Kapanmış adisyonda iptal yapılamaz.');
    $serbest = (int)$k['adet'] - (int)$k['odenen_adet'];
    if ($serbest < 1) return t('Bu kalemin tamamı ödenmiş. Ödenen kısım kilitlidir; önce ödemeyi iptal etmek gerekir.');
    $adet = (int)$adet;
    if ($adet < 1 || $adet > $serbest) $adet = $serbest;
    $u = oturum_kullanici();
    try {
        islem(function () use ($k, $neden, $u, $adet) {
            tek_satir('SELECT id FROM adisyonlar WHERE id = ? FOR UPDATE', array($k['adisyon_id']));
            $iptal_id = (int)$k['id'];
            if ($adet < (int)$k['adet']) $iptal_id = kalem_ayir($k, $adet);
            sorgu("UPDATE siparis_kalemleri SET durum = 'iptal', iptal_nedeni = ?, iptal_eden_id = ?, iptal_tarih = UTC_TIMESTAMP() WHERE id = ?",
                array($neden, $u ? $u['id'] : null, $iptal_id));
            if (!hesap_tutarli_mi($k['adisyon_id'])) throw new RuntimeException(t('Bu iptal, hesabı alınan ödemenin altına düşürür. Önce ilgili ödemeyi iptal etmek gerekir.'));
            if ($k['urun_id']) stok_iade($k['urun_id'], $adet);
            $kalan = (int)tek_deger("SELECT COUNT(*) FROM siparis_kalemleri WHERE siparis_id = ? AND durum <> 'iptal'", array($k['siparis_id']));
            if ($kalan === 0) sorgu("UPDATE siparisler SET durum = 'iptal' WHERE id = ?", array($k['siparis_id']));
        });
    } catch (RuntimeException $ex) {
        return $ex->getMessage();
    }
    islem_kaydet('kalem_iptal', $k['masa_adi'] . ': ' . $adet . ' x ' . $k['urun_adi'] . ($k['porsiyon_adi'] ? ' (' . $k['porsiyon_adi'] . ')' : '') . ': ' . $neden);
    return '';
}

/*
 * Düzeltme ekler. $tur: indirim, ek_ucret, ikram, elle. $tutar işaretlidir (eksi indirim, artı ek ücret).
 * Kapsam kendiliğinden seçilir: kalem verildiyse tek kalem; ödeme başlamadıysa tüm adisyon; başladıysa kalan bakiye.
 */
function duzeltme_ekle($adisyon_id, $tur, $tutar, $neden = '', $yuzde = null, $kalem_id = 0, $kalem_adet = 0) {
    canli_damga_yenile();
    $a = adisyon_getir($adisyon_id);
    if (!$a || $a['durum'] !== 'acik') return t('Adisyon açık değil.');
    if (!isset(duzeltme_turleri()[$tur])) return t('Düzeltme türü geçersiz.');
    $neden = trim(mb_substr(str_replace(array("\r", "\n"), ' ', (string)$neden), 0, 120));
    $tutar = round((float)$tutar, 2);
    if (abs($tutar) < 0.01) return t('Tutar sıfır olamaz.');
    if (abs($tutar) > 9999999) return t('Tutar çok büyük.');
    $u = oturum_kullanici();
    // Hesabı artıran her düzeltme (ek ücret ya da elle ayarlamada artış) yalnızca yöneticiye açıktır ve nedeni zorunludur.
    // Bu yazılımda otomatik ya da sabit servis, kuver veya masa ücreti yoktur.
    if ($tutar > 0) {
        if (!$u || $u['rol'] !== 'yonetici') return t('Hesaba ek ücret yalnızca yönetici tarafından eklenebilir.');
        if ($neden === '') return t('Ek ücret için neden yazmak zorunludur.');
    }
    $sonuc = '';
    try {
        islem(function () use ($a, $tur, $tutar, $neden, $yuzde, $kalem_id, $kalem_adet, $u, &$sonuc) {
            if (tek_deger('SELECT durum FROM adisyonlar WHERE id = ? FOR UPDATE', array($a['id'])) !== 'acik') throw new RuntimeException(t('Adisyon açık değil.'));
            $once = adisyon_hesap($a['id']);
            $odeme_var = aktif_odeme_sayisi($a['id']) > 0;
            $kapsam = $kalem_id ? 'kalem' : ($odeme_var ? 'kalan' : 'adisyon');
            $hedef_kalem = null;
            if ($kalem_id) {
                $k = tek_satir("SELECT * FROM siparis_kalemleri WHERE id = ? AND adisyon_id = ? AND durum <> 'iptal'", array((int)$kalem_id, $a['id']));
                if (!$k) throw new RuntimeException(t('Kalem bulunamadı.'));
                $serbest = (int)$k['adet'] - (int)$k['odenen_adet'];
                if ($serbest < 1) throw new RuntimeException(t('Bu kalemin tamamı ödenmiş. Ödenen kalem değiştirilemez.'));
                $kalem_adet = (int)$kalem_adet;
                if ($kalem_adet < 1 || $kalem_adet > $serbest) $kalem_adet = $serbest;
                $hedef_kalem = (int)$k['id'];
                if ($kalem_adet < (int)$k['adet']) $hedef_kalem = kalem_ayir($k, $kalem_adet);
                $taban = (float)$k['birim_fiyat'] * $kalem_adet;
                if ($tur === 'ikram') $tutar = -$taban;
                if ($tutar < 0 && -$tutar > $taban + 0.009) throw new RuntimeException(t('İndirim, kalemin tutarını aşamaz.'));
            } elseif ($tutar < 0) {
                $h = adisyon_hesap($a['id']);
                $sinir = $odeme_var ? $h['kalan'] : $h['toplam'];
                if (-$tutar > $sinir + 0.009) throw new RuntimeException($odeme_var
                    ? t('Ödeme başladığı için indirim yalnızca kalan bakiyeye (%s) uygulanabilir; daha fazlası olamaz.', fiyat_yaz($h['kalan']))
                    : t('İndirim, hesabın toplamını (%s) aşamaz.', fiyat_yaz($h['toplam'])));
            }
            sorgu('INSERT INTO duzeltmeler (adisyon_id, tur, kapsam, tutar, yuzde, kalem_id, neden, son_odeme_id, personel_id, tarih)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
                array($a['id'], $tur, $kapsam, $tutar, $yuzde !== null ? round((float)$yuzde, 2) : null, $hedef_kalem,
                      $neden !== '' ? $neden : null, son_odeme_id($a['id']), $u ? $u['id'] : null));
            $did = (int)son_id();
            if ($kapsam === 'kalem') {
                sorgu('INSERT INTO duzeltme_kalemleri (duzeltme_id, kalem_id, onceki_odenen) VALUES (?, ?, 0)', array($did, $hedef_kalem));
            } elseif ($kapsam === 'kalan') {
                // Kalan bakiye: yalnızca şu an ödenmemiş adetler. Ödenmiş adetler ve kilitli ödemeler etkilenmez.
                foreach (tum_satirlar("SELECT id, odenen_adet FROM siparis_kalemleri WHERE adisyon_id = ? AND durum <> 'iptal' AND odenen_adet < adet", array($a['id'])) as $k) {
                    sorgu('INSERT INTO duzeltme_kalemleri (duzeltme_id, kalem_id, onceki_odenen) VALUES (?, ?, ?)', array($did, $k['id'], $k['odenen_adet']));
                }
            }
            if (!hesap_tutarli_mi($a['id'])) throw new RuntimeException(t('Bu düzeltme, hesabı alınmış ödemelerin altına düşürür.'));
            // Düzeltme tam olarak uygulanabilmeli (örneğin bütün kalemler ödenmişse kalan bakiyeye ek ücret eklenemez).
            $sonra = adisyon_hesap($a['id']);
            if (abs(($sonra['toplam'] - $once['toplam']) - $tutar) > 0.009) {
                throw new RuntimeException(t('Bu düzeltme uygulanamadı: kapsamında ödenmemiş kalem yok ya da tutar kalemlerin toplamını aşıyor.'));
            }
            $sonuc = $did;
        });
    } catch (RuntimeException $ex) {
        return $ex->getMessage();
    }
    $d = tek_satir('SELECT d.*, k.urun_adi FROM duzeltmeler d LEFT JOIN siparis_kalemleri k ON k.id = d.kalem_id WHERE d.id = ?', array($sonuc));
    islem_kaydet('duzeltme', $a['masa_adi'] . ': ' . duzeltme_metni($d));
    return '';
}

// Yüzde ile indirim: kapsamın (kalan bakiye, tüm adisyon ya da kalem) yüzdesi.
function duzeltme_yuzde_ekle($adisyon_id, $yuzde, $neden = '', $kalem_id = 0, $kalem_adet = 0) {
    $yuzde = round((float)$yuzde, 2);
    if ($yuzde <= 0 || $yuzde > 100) return t('Yüzde 0 ile 100 arasında olmalı.');
    if ($kalem_id) {
        $k = tek_satir("SELECT * FROM siparis_kalemleri WHERE id = ? AND adisyon_id = ? AND durum <> 'iptal'", array((int)$kalem_id, (int)$adisyon_id));
        if (!$k) return t('Kalem bulunamadı.');
        $adet = (int)$kalem_adet;
        $serbest = (int)$k['adet'] - (int)$k['odenen_adet'];
        if ($adet < 1 || $adet > $serbest) $adet = $serbest;
        $taban = (float)$k['birim_fiyat'] * $adet;
    } else {
        $h = adisyon_hesap($adisyon_id);
        $taban = aktif_odeme_sayisi($adisyon_id) ? $h['kalan'] : $h['toplam'];
    }
    $tutar = -round($taban * $yuzde / 100, 2);
    if ($tutar > -0.01) return t('Uygulanacak indirim tutarı yok.');
    return duzeltme_ekle($adisyon_id, 'indirim', $tutar, $neden, $yuzde, $kalem_id, $kalem_adet);
}

/*
 * Hesabı elle ayarla: yönetici yeni toplamı yazar, sistem farkı hesaplar.
 * Ödeme başlamadıysa fark tüm adisyona, başladıysa kalan bakiyeye uygulanır. Yeni toplam alınmış ödemelerin altına inemez.
 */
function hesap_elle_ayarla($adisyon_id, $yeni_toplam, $neden = '') {
    $yeni_toplam = round((float)$yeni_toplam, 2);
    if ($yeni_toplam < 0) return t('Tutar eksi olamaz.');
    $h = adisyon_hesap($adisyon_id);
    if ($yeni_toplam + 0.009 < $h['odenen']) return t('Yeni toplam, alınmış ödemelerin (%s) altına inemez.', fiyat_yaz($h['odenen']));
    $fark = round($yeni_toplam - $h['toplam'], 2);
    if (abs($fark) < 0.01) return t('Yeni toplam şimdiki toplamla aynı.');
    return duzeltme_ekle($adisyon_id, 'elle', $fark, $neden);
}

/*
 * Düzeltme iptali. Ödeme başlamadan girilen adisyon düzeltmesi, ödeme başlayınca kilitlenir.
 * Kalan bakiye ve kalem düzeltmesi, ondan sonra ödeme alınmadıysa iptal edilebilir.
 */
function duzeltme_iptal($duzeltme_id, $neden) {
    canli_damga_yenile();
    $neden = trim(mb_substr(str_replace(array("\r", "\n"), ' ', (string)$neden), 0, 200));
    if ($neden === '') return t('İptal nedeni yazılmalı.');
    $d = tek_satir('SELECT d.*, a.durum AS adisyon_durum, m.ad AS masa_adi, k.urun_adi FROM duzeltmeler d JOIN adisyonlar a ON a.id = d.adisyon_id
                    JOIN masalar m ON m.id = a.masa_id LEFT JOIN siparis_kalemleri k ON k.id = d.kalem_id WHERE d.id = ?', array((int)$duzeltme_id));
    if (!$d || $d['iptal']) return t('Düzeltme bulunamadı.');
    if ($d['adisyon_durum'] !== 'acik') return t('Kapanmış adisyonda düzeltme iptal edilemez.');
    if ($d['kapsam'] === 'adisyon' && aktif_odeme_sayisi($d['adisyon_id']) > 0) return t('Ödeme başladığı için adisyon indirimi kilitlendi. Gerekirse kalan bakiyeye yeni bir düzeltme girilebilir.');
    if ($d['kapsam'] !== 'adisyon' && son_odeme_id($d['adisyon_id']) > (int)$d['son_odeme_id']) return t('Bu düzeltmeden sonra ödeme alındığı için kilitlendi.');
    $u = oturum_kullanici();
    try {
        islem(function () use ($d, $neden, $u) {
            sorgu('UPDATE duzeltmeler SET iptal = 1, iptal_nedeni = ?, iptal_eden_id = ?, iptal_tarih = UTC_TIMESTAMP() WHERE id = ? AND iptal = 0',
                array($neden, $u ? $u['id'] : null, $d['id']));
            if (!hesap_tutarli_mi($d['adisyon_id'])) throw new RuntimeException(t('Bu iptal, hesabı alınmış ödemelerin altına düşürür.'));
        });
    } catch (RuntimeException $ex) {
        return $ex->getMessage();
    }
    islem_kaydet('duzeltme_iptal', $d['masa_adi'] . ': ' . duzeltme_metni($d) . ': ' . $neden);
    return '';
}

function tutar_odemesi_var_mi($adisyon_id) {
    return (bool)tek_deger("SELECT COUNT(*) FROM adisyon_odemeleri WHERE adisyon_id = ? AND tip = 'tutar' AND iptal = 0", array((int)$adisyon_id));
}

function kalem_bazli_odeme_acik_mi($adisyon_id) {
    return !tutar_odemesi_var_mi($adisyon_id);
}

/*
 * Seçilen kalem adetlerinin ödenecek tutarı: kalem fiyatı ve kapsamına girdiği düzeltmelerden payı.
 * $secim: [kalem_id => adet]
 */
function kalem_secimi_tutari($adisyon_id, $secim) {
    $kalemler = tum_satirlar('SELECT id, birim_fiyat, adet, odenen_adet, durum FROM siparis_kalemleri WHERE adisyon_id = ?', array((int)$adisyon_id));
    $tablo = duzeltme_tablosu($adisyon_id, $kalemler);
    $fiyat = array();
    foreach ($kalemler as $k) $fiyat[(int)$k['id']] = (float)$k['birim_fiyat'];
    $tutar = 0.0;
    foreach ($secim as $kid => $adet) {
        if (!isset($fiyat[$kid])) continue;
        $tutar += $fiyat[$kid] * $adet;
        foreach ($tablo as $d) {
            if (!isset($d['kapsam_kalemleri'][$kid]) || $d['taban'] <= 0) continue;
            $tutar += $d['gecerli'] * ($fiyat[$kid] * $adet) / $d['taban'];
        }
    }
    return round(max(0, $tutar), 2);
}

// Eşit bölme her zaman kalan bakiye üzerinden yapılır. Son kişi kuruş farkıyla birlikte kalanın tamamını öder.
function esit_pay($adisyon_id, $kisi) {
    $kisi = max(1, min(50, (int)$kisi));
    $h = adisyon_hesap($adisyon_id);
    if ($kisi === 1) return $h['kalan'];
    return round(floor($h['kalan'] / $kisi * 100) / 100, 2);
}

function odeme_kontrol_ortak($adisyon_id, $yontem) {
    $a = adisyon_getir($adisyon_id);
    if (!$a || $a['durum'] !== 'acik') return array(null, t('Adisyon açık değil.'));
    if (!isset(odeme_turleri()[$yontem])) return array(null, t('Ödeme yöntemi geçersiz.'));
    return array($a, '');
}

/*
 * Ödemeyi kilitli satır olarak yazar. Adisyonun ilk ödemesiyse, o ana kadar girilmiş adisyon düzeltmeleri
 * o anki kalemlere sabitlenir: sonradan gelen kalemler bu indirimlerden pay almaz.
 */
function odeme_kaydet($a, $tutar, $yontem, $tip, $aciklama, $kalemler) {
    $u = oturum_kullanici();
    $id = 0;
    islem(function () use ($a, $tutar, $yontem, $tip, $aciklama, $kalemler, $u, &$id) {
        // Satır kilitlenir ve durum yeniden okunur: aynı anda kapatılan hesaba ödeme yazılmaz.
        if (tek_deger('SELECT durum FROM adisyonlar WHERE id = ? FOR UPDATE', array($a['id'])) !== 'acik') throw new RuntimeException(t('Adisyon açık değil.'));
        if (aktif_odeme_sayisi($a['id']) === 0) {
            foreach (tum_satirlar("SELECT id FROM duzeltmeler WHERE adisyon_id = ? AND kapsam = 'adisyon' AND iptal = 0", array($a['id'])) as $d) {
                sorgu('DELETE FROM duzeltme_kalemleri WHERE duzeltme_id = ?', array($d['id']));
                foreach (tum_satirlar("SELECT id FROM siparis_kalemleri WHERE adisyon_id = ? AND durum <> 'iptal'", array($a['id'])) as $k) {
                    sorgu('INSERT INTO duzeltme_kalemleri (duzeltme_id, kalem_id, onceki_odenen) VALUES (?, ?, 0)', array($d['id'], $k['id']));
                }
            }
        }
        $h = adisyon_hesap($a['id']);
        if ($tutar > $h['kalan'] + 0.009) throw new RuntimeException(t('Hesap bu arada değişti. Kalan bakiye: %s', fiyat_yaz($h['kalan'])));
        sorgu('INSERT INTO adisyon_odemeleri (adisyon_id, tutar, yontem, tip, aciklama, tarih, personel_id) VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP(), ?)',
            array($a['id'], $tutar, $yontem, $tip, $aciklama !== '' ? mb_substr($aciklama, 0, 200) : null, $u ? $u['id'] : null));
        $id = (int)son_id();
        foreach ($kalemler as $kid => $adet) {
            $n = sorgu("UPDATE siparis_kalemleri SET odenen_adet = odenen_adet + ? WHERE id = ? AND adisyon_id = ? AND durum <> 'iptal' AND odenen_adet + ? <= adet",
                array($adet, $kid, $a['id'], $adet))->rowCount();
            if ($n !== 1) throw new RuntimeException(t('Kalemlerden biri bu arada değişti. Sayfayı yenileyip tekrar dene.'));
            sorgu('INSERT INTO odeme_kalemleri (odeme_id, kalem_id, adet) VALUES (?, ?, ?)', array($id, $kid, $adet));
        }
    });
    islem_kaydet('odeme', $a['masa_adi'] . ': ' . fiyat_yaz($tutar) . ' ' . odeme_turleri()[$yontem] . ' (' . odeme_tipleri()[$tip] . ')');
    return $id;
}

// Kalem bazlı ödeme. $secim: [kalem_id => ödenecek adet]
function odeme_kalem_al($adisyon_id, $secim, $yontem, $aciklama = '') {
    canli_damga_yenile();
    list($a, $hata) = odeme_kontrol_ortak($adisyon_id, $yontem);
    if ($hata) return $hata;
    if (!kalem_bazli_odeme_acik_mi($a['id'])) return t('Bu adisyondan tutar bazlı ödeme alındığı için kalem bazlı bölme kapalı. Kalanın tamamı ya da kalanı eşit bölme kullanılabilir.');
    $temiz = array();
    foreach ((array)$secim as $kid => $adet) {
        $kid = (int)$kid;
        $adet = (int)$adet;
        if ($kid > 0 && $adet > 0) $temiz[$kid] = min($adet, 500);
    }
    if (!$temiz) return t('Ödenecek kalem seçilmedi.');
    $yer = implode(',', array_fill(0, count($temiz), '?'));
    $satirlar = tum_satirlar("SELECT * FROM siparis_kalemleri WHERE adisyon_id = ? AND durum <> 'iptal' AND id IN ($yer)", array_merge(array($a['id']), array_keys($temiz)));
    if (count($satirlar) !== count($temiz)) return t('Seçilen kalemlerden biri bulunamadı.');
    foreach ($satirlar as $k) {
        if ($temiz[$k['id']] > (int)$k['adet'] - (int)$k['odenen_adet']) return t('%s için seçilen adet, ödenmemiş adetten fazla.', $k['urun_adi']);
    }
    $h = adisyon_hesap($a['id']);
    $tutar = kalem_secimi_tutari($a['id'], $temiz);
    // Seçimle birlikte ödenmemiş adet kalmıyorsa kuruş farkı olmasın diye kalanın tamamı alınır.
    $odenmemis = (int)tek_deger("SELECT COALESCE(SUM(adet - odenen_adet), 0) FROM siparis_kalemleri WHERE adisyon_id = ? AND durum <> 'iptal'", array($a['id']));
    if ($odenmemis === array_sum($temiz)) $tutar = $h['kalan'];
    $tutar = min($tutar, $h['kalan']);
    try {
        odeme_kaydet($a, max(0, $tutar), $yontem, 'kalem', $aciklama, $temiz);
    } catch (RuntimeException $ex) {
        return $ex->getMessage();
    }
    return '';
}

// Tutar bazlı kısmi ödeme: serbest tutar ya da eşit pay. Kalan bakiyeden fazlası alınmaz.
function odeme_tutar_al($adisyon_id, $tutar, $yontem, $aciklama = '') {
    canli_damga_yenile();
    list($a, $hata) = odeme_kontrol_ortak($adisyon_id, $yontem);
    if ($hata) return $hata;
    $tutar = round((float)$tutar, 2);
    if ($tutar <= 0) return t('Tutar sıfırdan büyük olmalı.');
    $h = adisyon_hesap($a['id']);
    if ($h['kalan'] <= 0) return t('Bu hesabın ödenecek tutarı kalmadı.');
    if ($tutar > $h['kalan'] + 0.009) return t('Tutar, kalan bakiyeden (%s) fazla olamaz.', fiyat_yaz($h['kalan']));
    // Tutar kalanın tamamını kapatıyorsa bu bir "tamamı" ödemesidir; kalem bölmesini kapatmasına gerek yoktur.
    if (abs($tutar - $h['kalan']) < 0.005) return odeme_tamami_al($a['id'], $yontem, $aciklama);
    try {
        odeme_kaydet($a, $tutar, $yontem, 'tutar', $aciklama, array());
    } catch (RuntimeException $ex) {
        return $ex->getMessage();
    }
    return '';
}

// Kalanı eşit bölme: bir kişinin payını alır. Pay her seferinde güncel kalan üzerinden hesaplanır.
function odeme_esit_pay_al($adisyon_id, $kisi, $yontem) {
    $kisi = max(1, min(50, (int)$kisi));
    $pay = esit_pay($adisyon_id, $kisi);
    if ($pay <= 0) return t('Bu hesabın ödenecek tutarı kalmadı.');
    return odeme_tutar_al($adisyon_id, $pay, $yontem, t('Eşit pay, %d kişi', $kisi));
}

function odeme_tamami_al($adisyon_id, $yontem, $aciklama = '') {
    canli_damga_yenile();
    list($a, $hata) = odeme_kontrol_ortak($adisyon_id, $yontem);
    if ($hata) return $hata;
    $h = adisyon_hesap($a['id']);
    if ($h['kalan'] <= 0) return t('Bu hesabın ödenecek tutarı kalmadı.');
    $kalemler = array();
    if (kalem_bazli_odeme_acik_mi($a['id'])) {
        foreach (tum_satirlar("SELECT id, adet, odenen_adet FROM siparis_kalemleri WHERE adisyon_id = ? AND durum <> 'iptal' AND odenen_adet < adet", array($a['id'])) as $k) {
            $kalemler[(int)$k['id']] = (int)$k['adet'] - (int)$k['odenen_adet'];
        }
    }
    try {
        odeme_kaydet($a, $h['kalan'], $yontem, 'tamami', $aciklama, $kalemler);
    } catch (RuntimeException $ex) {
        return $ex->getMessage();
    }
    return '';
}

/*
 * Ödeme iptali: satır silinmez, iptal işaretlenir; bağlı kalem adetlerinin kilidi açılır. İptal ve işlem kaydına düşer.
 * Ödemeden sonra kalan bakiyeye ya da kaleme düzeltme girildiyse önce o düzeltme iptal edilmelidir (sıra korunur).
 */
function odeme_iptal($odeme_id, $neden) {
    canli_damga_yenile();
    $neden = trim(mb_substr(str_replace(array("\r", "\n"), ' ', (string)$neden), 0, 200));
    if ($neden === '') return t('İptal nedeni yazılmalı.');
    $o = tek_satir("SELECT o.*, a.durum, m.ad AS masa_adi FROM adisyon_odemeleri o JOIN adisyonlar a ON a.id = o.adisyon_id
                    JOIN masalar m ON m.id = a.masa_id WHERE o.id = ?", array((int)$odeme_id));
    if (!$o || $o['iptal']) return t('Ödeme bulunamadı.');
    if ($o['durum'] !== 'acik') return t('Kapanmış adisyonun ödemesi iptal edilemez. Önce adisyonu yeniden açmak gerekir.');
    $sonraki = (int)tek_deger("SELECT COUNT(*) FROM duzeltmeler WHERE adisyon_id = ? AND iptal = 0 AND kapsam <> 'adisyon' AND son_odeme_id >= ?", array($o['adisyon_id'], $o['id']));
    if ($sonraki) return t('Bu ödemeden sonra hesaba düzeltme girildi. Önce o düzeltmeyi iptal etmek gerekir.');
    $u = oturum_kullanici();
    islem(function () use ($o, $neden, $u) {
        tek_satir('SELECT id FROM adisyonlar WHERE id = ? FOR UPDATE', array($o['adisyon_id']));
        $n = sorgu('UPDATE adisyon_odemeleri SET iptal = 1, iptal_nedeni = ?, iptal_eden_id = ?, iptal_tarih = UTC_TIMESTAMP() WHERE id = ? AND iptal = 0',
            array($neden, $u ? $u['id'] : null, $o['id']))->rowCount();
        if ($n !== 1) return;
        foreach (tum_satirlar('SELECT kalem_id, adet FROM odeme_kalemleri WHERE odeme_id = ?', array($o['id'])) as $ok) {
            sorgu('UPDATE siparis_kalemleri SET odenen_adet = GREATEST(0, odenen_adet - ?) WHERE id = ?', array($ok['adet'], $ok['kalem_id']));
        }
        // Hiç ödeme kalmadıysa adisyon düzeltmelerinin kilidi açılır; yeniden bütün adisyona dağılırlar.
        if (aktif_odeme_sayisi($o['adisyon_id']) === 0) {
            sorgu("DELETE dk FROM duzeltme_kalemleri dk JOIN duzeltmeler d ON d.id = dk.duzeltme_id WHERE d.adisyon_id = ? AND d.kapsam = 'adisyon'", array($o['adisyon_id']));
        }
    });
    islem_kaydet('odeme_iptal', $o['masa_adi'] . ': ' . fiyat_yaz($o['tutar']) . ' ' . (odeme_turleri()[$o['yontem']] ?? '') . ': ' . $neden);
    return '';
}

/* ---------- Bahşiş ---------- */
// Bahşiş hesaba hiçbir zaman eklenmez; yalnızca kayıt tutulur ve gün sonu raporunda garsonlara göre dağılımı görünür.
function bahsis_kaydet($adisyon_id, $garson_id, $tutar, $yontem, $notu = '') {
    $tutar = round((float)$tutar, 2);
    if ($tutar < 0.01 || $tutar > 999999) return t('Bahşiş tutarı geçersiz.');
    if (!isset(odeme_turleri()[$yontem])) return t('Ödeme yöntemi geçersiz.');
    $garson_id = (int)$garson_id;
    if ($garson_id && !tek_deger('SELECT id FROM kullanicilar WHERE id = ?', array($garson_id))) return t('Personel bulunamadı.');
    $u = oturum_kullanici();
    sorgu('INSERT INTO bahsisler (adisyon_id, garson_id, tutar, yontem, notu, tarih, kaydeden_id) VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP(), ?)',
        array($adisyon_id ? (int)$adisyon_id : null, $garson_id ?: null, $tutar, $yontem, trim(mb_substr((string)$notu, 0, 200)) ?: null, $u ? $u['id'] : null));
    islem_kaydet('bahsis', t('Bahşiş kaydedildi: %s', fiyat_yaz($tutar)));
    return '';
}

function bahsis_iptal($id) {
    $b = tek_satir('SELECT * FROM bahsisler WHERE id = ? AND iptal = 0', array((int)$id));
    if (!$b) return t('Bahşiş kaydı bulunamadı.');
    if (gun_sonu_kapali_mi($b['tarih'])) return t('Bu bahşiş kapanmış bir gün sonu raporunda yer aldığı için geri alınamaz.');
    $u = oturum_kullanici();
    sorgu('UPDATE bahsisler SET iptal = 1, iptal_eden_id = ?, iptal_tarih = UTC_TIMESTAMP() WHERE id = ?', array($u ? $u['id'] : null, $b['id']));
    islem_kaydet('bahsis', t('Bahşiş kaydı geri alındı: %s', fiyat_yaz($b['tutar'])));
    return '';
}

function bahsis_alabilecekler() {
    return tum_satirlar("SELECT id, ad_soyad, rol FROM kullanicilar WHERE aktif = 1 AND rol IN ('garson', 'yonetici') ORDER BY ad_soyad");
}
