<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Gün sonu raporları.
 *
 * İş günü, ayarlardaki "iş günü bitiş saati"nde (varsayılan 05:00) biter. Gece 02:00'de kapanan bir hesap
 * bir önceki iş gününe yazılır. Her iş günü bitince rapor kendiliğinden oluşturulur (cron ya da site trafiği);
 * yönetici günü daha erken elle de kapatabilir. Raporlar birbirini izleyen dönemlerdir: her rapor bir öncekinin
 * bittiği andan başlar, böylece hiçbir hesap iki kez sayılmaz ya da dışarıda kalmaz.
 *
 * Rapor oluşturulduğu anda dondurulur (değişmez kopya). Kapanmış bir döneme ait hesap yeniden açılamaz ve
 * bahşişi geri alınamaz. Daha önceki bir günde alınıp sonradan iptal edilen ödemeler, iptalin yapıldığı günün
 * raporunda "sonradan yapılan değişiklikler" altında ayrıca listelenir.
 *
 * Rapor yalnızca bu yazılım üzerinden alınan siparişleri kapsar; resmî belge değildir.
 */

// Her biçimin başına yazılan zorunlu açıklama. Panel dili ne olursa olsun iki dilde de yazılır.
function gun_sonu_aciklamasi() {
    return array(
        'tr' => 'Bu rapor yalnızca bu yazılım üzerinden alınan siparişler esas alınarak oluşturulmuştur. Yazılım dışında alınan siparişleri içermez. Resmî belge, Z raporu veya mali belge yerine geçmez.',
        'en' => 'This report is based solely on orders taken through this software. It does not include orders taken outside the software. It is not an official document and does not replace a Z report or any fiscal document.',
    );
}

function gun_sonu_acik_mi() {
    return modul_acik('gun_sonu');
}

function is_gunu_bitis_saati() {
    $s = ayar('is_gunu_bitis', '05:00');
    return saat_gecerli($s) ? $s : '05:00';
}

// Yerel bir anın (Y-m-d H:i:s) ait olduğu iş günü (Y-m-d).
function is_gunu_yerel($yerel) {
    $z = new DateTime($yerel, new DateTimeZone('UTC'));
    if ($z->format('H:i') < is_gunu_bitis_saati()) $z->modify('-1 day');
    return $z->format('Y-m-d');
}

function su_anki_is_gunu() {
    return is_gunu_yerel(yerel_zaman()->format('Y-m-d H:i:s'));
}

// İş gününün bittiği an, UTC olarak.
function is_gunu_bitisi_utc($gun) {
    $z = new DateTime($gun . ' ' . is_gunu_bitis_saati() . ':00', new DateTimeZone('UTC'));
    $z->modify('+1 day');
    return yerelden_utc($z->format('Y-m-d H:i:s'));
}

function is_gunu_baslangici_utc($gun) {
    return yerelden_utc($gun . ' ' . is_gunu_bitis_saati() . ':00');
}

function son_gun_sonu() {
    return tek_satir('SELECT * FROM gun_sonlari ORDER BY bitis DESC, id DESC LIMIT 1');
}

// Verilen UTC an, kapanmış bir gün sonu raporunun içinde mi? Dönemler birbirini izlediği için son bitiş yeterli.
function gun_sonu_kapali_mi($utc) {
    if (!$utc) return false;
    $son = tek_deger('SELECT MAX(bitis) FROM gun_sonlari');
    return $son && (string)$utc < (string)$son;
}

// Bir sonraki raporun başlangıcı: son raporun bitişi; hiç rapor yoksa ilk kaydın zamanı.
function gun_sonu_donem_baslangici() {
    $son = son_gun_sonu();
    if ($son) return $son['bitis'];
    $ilk = tek_deger('SELECT LEAST(COALESCE((SELECT MIN(acilis) FROM adisyonlar), UTC_TIMESTAMP()),
                                   COALESCE((SELECT MIN(tarih) FROM adisyon_odemeleri), UTC_TIMESTAMP()),
                                   COALESCE((SELECT MIN(tarih) FROM bahsisler), UTC_TIMESTAMP()))');
    return $ilk ?: gmdate('Y-m-d H:i:s');
}

/*
 * Bir dönemin özetini hesaplar. Rapor sonradan değişmesin diye dönem sonundan sonraki iptaller
 * hesaba katılmaz: o an iptal edilmemiş olan her şey sayılır.
 */
function gun_sonu_hesapla($bas, $bit) {
    $o = array('surum' => 1, 'baslangic' => $bas, 'bitis' => $bit);
    $adisyonlar = tum_satirlar("SELECT a.*, m.ad AS masa_adi FROM adisyonlar a JOIN masalar m ON m.id = a.masa_id
                                WHERE a.durum = 'kapandi' AND a.kapanis >= ? AND a.kapanis < ? ORDER BY a.kapanis", array($bas, $bit));
    $brut = $ikram = $indirim = $ek = $net = 0.0;
    $kisi = 0;
    $sure = 0;
    $masalar = array();
    $garsonlar = array();
    $iptal_adet = 0;
    $iptal_tutar = 0.0;
    $adlar = array();
    foreach (tum_satirlar('SELECT id, ad_soyad FROM kullanicilar') as $u) $adlar[(int)$u['id']] = $u['ad_soyad'];
    $garson_adi = function ($id, $kaynak) use ($adlar) {
        if ($kaynak === 'qr') return t('QR menüden misafir');
        return $id && isset($adlar[(int)$id]) ? $adlar[(int)$id] : t('Bilinmeyen personel');
    };
    foreach ($adisyonlar as $a) {
        $h = adisyon_hesap($a['id']);
        $ikram_a = 0.0;
        foreach (duzeltme_tablosu($a['id']) as $d) if ($d['tur'] === 'ikram' && $d['gecerli'] < 0) $ikram_a += -$d['gecerli'];
        $ikram_a = min($ikram_a, $h['indirim']);
        $brut += $h['brut'];
        $ikram += $ikram_a;
        $indirim += $h['indirim'] - $ikram_a;
        $ek += $h['ek_ucret'];
        $net += $h['toplam'];
        $kisi += (int)$a['kisi_sayisi'];
        $dk = max(0, (int)round((strtotime($a['kapanis']) - strtotime($a['acilis'])) / 60));
        $sure += $dk;
        $mk = (int)$a['masa_id'];
        if (!isset($masalar[$mk])) $masalar[$mk] = array('ad' => $a['masa_adi'], 'adisyon' => 0, 'net' => 0.0, 'sure' => 0);
        $masalar[$mk]['adisyon']++;
        $masalar[$mk]['net'] += $h['toplam'];
        $masalar[$mk]['sure'] += $dk;
        foreach (tum_satirlar("SELECT k.birim_fiyat, k.adet, k.durum, k.iptal_eden_id, s.ekleyen_id, s.kaynak FROM siparis_kalemleri k
                               JOIN siparisler s ON s.id = k.siparis_id WHERE k.adisyon_id = ? AND s.durum = 'aktif'", array($a['id'])) as $k) {
            $ad = $garson_adi($k['ekleyen_id'], $k['kaynak']);
            if (!isset($garsonlar[$ad])) $garsonlar[$ad] = array('ad' => $ad, 'satis' => 0.0, 'kalem' => 0, 'iptal_adet' => 0, 'iptal_tutar' => 0.0);
            $tutar = (float)$k['birim_fiyat'] * (int)$k['adet'];
            if ($k['durum'] === 'iptal') {
                $iptal_adet += (int)$k['adet'];
                $iptal_tutar += $tutar;
                $iad = $garson_adi($k['iptal_eden_id'], '');
                if (!isset($garsonlar[$iad])) $garsonlar[$iad] = array('ad' => $iad, 'satis' => 0.0, 'kalem' => 0, 'iptal_adet' => 0, 'iptal_tutar' => 0.0);
                $garsonlar[$iad]['iptal_adet'] += (int)$k['adet'];
                $garsonlar[$iad]['iptal_tutar'] += $tutar;
            } else {
                $garsonlar[$ad]['satis'] += $tutar;
                $garsonlar[$ad]['kalem'] += (int)$k['adet'];
            }
        }
    }
    $n = count($adisyonlar);
    $o['adisyon_sayisi'] = $n;
    $o['kisi_sayisi'] = $kisi;
    $o['ort_masa_suresi'] = $n ? (int)round($sure / $n) : 0;
    $o['brut'] = round($brut, 2);
    $o['ikram'] = round($ikram, 2);
    $o['indirim'] = round($indirim, 2);
    $o['ek_ucret'] = round($ek, 2);
    $o['net'] = round($net, 2);
    $o['iptal_adet'] = $iptal_adet;
    $o['iptal_tutar'] = round($iptal_tutar, 2);
    foreach ($masalar as &$m) { $m['net'] = round($m['net'], 2); $m['ort_sure'] = $m['adisyon'] ? (int)round($m['sure'] / $m['adisyon']) : 0; unset($m['sure']); }
    unset($m);
    usort($masalar, function ($x, $y) { return $y['net'] <=> $x['net']; });
    $o['masalar'] = array_values($masalar);
    foreach ($garsonlar as &$g) { $g['satis'] = round($g['satis'], 2); $g['iptal_tutar'] = round($g['iptal_tutar'], 2); }
    unset($g);
    usort($garsonlar, function ($x, $y) { return $y['satis'] <=> $x['satis']; });
    $o['garsonlar'] = array_values($garsonlar);

    // Tahsilat: dönem içinde alınan ve dönem sonunda iptal edilmemiş ödemeler (masası henüz kapanmamış olanlar dahil).
    $turler = odeme_turleri();
    $odemeler = array();
    foreach ($turler as $k => $ad) $odemeler[$k] = 0.0;
    foreach (tum_satirlar('SELECT yontem, SUM(tutar) AS toplam FROM adisyon_odemeleri WHERE tarih >= ? AND tarih < ? AND (iptal = 0 OR iptal_tarih >= ?) GROUP BY yontem',
                          array($bas, $bit, $bit)) as $r) {
        $odemeler[$r['yontem']] = round(($odemeler[$r['yontem']] ?? 0) + (float)$r['toplam'], 2);
    }
    $o['odemeler'] = $odemeler;
    $o['odeme_toplam'] = round(array_sum($odemeler), 2);
    // Sonradan yapılan değişiklikler: önceki günlerde alınıp bu dönemde iptal edilen ödemeler.
    $gec = array();
    $gec_nakit = 0.0;
    foreach (tum_satirlar('SELECT o.tarih, o.iptal_tarih, o.tutar, o.yontem, o.iptal_nedeni, m.ad AS masa_adi FROM adisyon_odemeleri o
                           JOIN adisyonlar a ON a.id = o.adisyon_id JOIN masalar m ON m.id = a.masa_id
                           WHERE o.iptal = 1 AND o.tarih < ? AND o.iptal_tarih >= ? AND o.iptal_tarih < ? ORDER BY o.iptal_tarih', array($bas, $bas, $bit)) as $r) {
        $gec[] = array('masa' => $r['masa_adi'], 'odeme_tarih' => $r['tarih'], 'iptal_tarih' => $r['iptal_tarih'], 'tutar' => round((float)$r['tutar'], 2),
                       'yontem' => $r['yontem'], 'neden' => (string)$r['iptal_nedeni']);
        if ($r['yontem'] === 'nakit') $gec_nakit += (float)$r['tutar'];
    }
    $o['sonradan_iptal_odemeler'] = $gec;
    $o['sistem_nakit'] = round(($odemeler['nakit'] ?? 0) - $gec_nakit, 2);

    // Bahşiş: hesaba eklenmez, ayrı tutulur.
    $bahsis = array('toplam' => 0.0, 'yontemler' => array(), 'kisiler' => array());
    foreach (tum_satirlar('SELECT tutar, yontem, garson_id FROM bahsisler WHERE tarih >= ? AND tarih < ? AND (iptal = 0 OR iptal_tarih >= ?)', array($bas, $bit, $bit)) as $b) {
        $bahsis['toplam'] += (float)$b['tutar'];
        $bahsis['yontemler'][$b['yontem']] = round(($bahsis['yontemler'][$b['yontem']] ?? 0) + (float)$b['tutar'], 2);
        $ad = $b['garson_id'] ? ($adlar[(int)$b['garson_id']] ?? t('Bilinmeyen personel')) : t('Ortak, bütün personel');
        $bahsis['kisiler'][$ad] = round(($bahsis['kisiler'][$ad] ?? 0) + (float)$b['tutar'], 2);
    }
    $bahsis['toplam'] = round($bahsis['toplam'], 2);
    arsort($bahsis['kisiler']);
    $o['bahsis'] = $bahsis;

    // Dönem sonunda açık olan masalar.
    $acik = array();
    foreach (tum_satirlar("SELECT a.id, a.acilis, m.ad AS masa_adi FROM adisyonlar a JOIN masalar m ON m.id = a.masa_id
                           WHERE a.acilis < ? AND (a.kapanis IS NULL OR a.kapanis >= ?) AND a.durum IN ('acik', 'kapandi') ORDER BY a.acilis", array($bit, $bit)) as $a) {
        $h = adisyon_hesap($a['id']);
        $acik[] = array('masa' => $a['masa_adi'], 'acilis' => $a['acilis'], 'toplam' => $h['toplam'], 'odenen' => $h['odenen']);
    }
    $o['acik_masalar'] = $acik;

    // Ortalama hazırlama süresi (dakika), istasyona göre.
    $o['hazirlama'] = array();
    foreach (tum_satirlar("SELECT hedef, AVG(TIMESTAMPDIFF(SECOND, gonderim_tarih, hazir_tarih)) AS ort, COUNT(*) AS adet FROM siparis_kalemleri
                           WHERE hazir_tarih >= ? AND hazir_tarih < ? AND gonderim_tarih IS NOT NULL AND hedef IN ('mutfak', 'bar') AND durum <> 'iptal' GROUP BY hedef",
                          array($bas, $bit)) as $r) {
        $o['hazirlama'][$r['hedef']] = array('dakika' => round((float)$r['ort'] / 60, 1), 'kalem' => (int)$r['adet']);
    }
    return $o;
}

function gun_sonu_bos_mu($o) {
    return !$o['adisyon_sayisi'] && $o['odeme_toplam'] <= 0 && !$o['sonradan_iptal_odemeler'] && $o['bahsis']['toplam'] <= 0 && !$o['acik_masalar'];
}

// Raporu dondurup kaydeder. Aynı iş günü için ikinci rapor yazılamaz (benzersiz anahtar).
function gun_sonu_yaz($gun, $bas, $bit, $tur, $o, $sayilan = null, $notu = '') {
    $u = oturum_kullanici();
    $o['is_gunu'] = $gun;
    $o['tur'] = $tur;
    $o['olusturma'] = gmdate('Y-m-d H:i:s');
    $o['aciklama'] = gun_sonu_aciklamasi();
    $fark = $sayilan === null ? null : round($sayilan - $o['sistem_nakit'], 2);
    try {
        sorgu('INSERT INTO gun_sonlari (is_gunu, baslangic, bitis, tur, ozet, net, sistem_nakit, sayilan_nakit, fark, sayim_tarih, sayan_id, acik_masa, notu, personel_id, olusturma)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
            array($gun, $bas, $bit, $tur, json_encode($o, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $o['net'], $o['sistem_nakit'],
                  $sayilan, $fark, $sayilan === null ? null : gmdate('Y-m-d H:i:s'), $sayilan === null || !$u ? null : $u['id'],
                  count($o['acik_masalar']), $notu !== '' ? $notu : null, $tur === 'elle' && $u ? $u['id'] : null));
    } catch (PDOException $ex) {
        return 0;
    }
    $id = (int)son_id();
    islem_kaydet('gun_sonu', t('Gün sonu raporu oluşturuldu: %s', gun_yaz($gun)));
    return $id;
}

function gun_sonu_kilit_al() {
    return (int)tek_deger("SELECT GET_LOCK(CONCAT('rm_gs_', MD5(DATABASE())), 0)") === 1;
}

function gun_sonu_kilit_birak() {
    tek_deger("SELECT RELEASE_LOCK(CONCAT('rm_gs_', MD5(DATABASE())))");
}

/*
 * Biten iş günlerinin raporlarını oluşturur. Cron ya da site trafiği çağırır; aynı anda iki istek gelirse
 * kilit ve benzersiz anahtar sayesinde yalnızca biri yazar. İçinde hiçbir hareket olmayan günler için rapor yazılmaz.
 */
function gun_sonu_otomatik() {
    if (!gun_sonu_acik_mi()) return 0;
    if (!gun_sonu_kilit_al()) return 0;
    $yazilan = 0;
    try {
        $bugun = su_anki_is_gunu();
        $son = son_gun_sonu();
        $kontrol = ayar('gun_sonu_son_kontrol', '');
        $bas_gun = $son ? (new DateTime($son['is_gunu']))->modify('+1 day')->format('Y-m-d') : is_gunu_yerel(yerel_zaman(gun_sonu_donem_baslangici())->format('Y-m-d H:i:s'));
        if (tarih_gecerli($kontrol) && $kontrol >= $bas_gun) $bas_gun = (new DateTime($kontrol))->modify('+1 day')->format('Y-m-d');
        $sinir = (new DateTime($bugun))->modify('-400 day')->format('Y-m-d');
        if ($bas_gun < $sinir) $bas_gun = $sinir;
        $gun = $bas_gun;
        $adim = 0;
        while ($gun < $bugun && $adim < 400) {
            $adim++;
            $bit = is_gunu_bitisi_utc($gun);
            $bas = gun_sonu_donem_baslangici();
            if ($bit > $bas && !tek_deger('SELECT id FROM gun_sonlari WHERE is_gunu = ?', array($gun))) {
                $o = gun_sonu_hesapla($bas, $bit);
                if (!gun_sonu_bos_mu($o)) {
                    $id = gun_sonu_yaz($gun, $bas, $bit, 'oto', $o);
                    if ($id) { $yazilan++; gun_sonu_eposta_gonder($id); }
                }
            }
            ayar_kaydet('gun_sonu_son_kontrol', $gun);
            $gun = (new DateTime($gun))->modify('+1 day')->format('Y-m-d');
        }
        gun_sonu_temizle();
    } finally {
        gun_sonu_kilit_birak();
    }
    return $yazilan;
}

// Günü şimdi elle kapatır. Önce biten günlerin raporları oluşturulur.
function gun_sonu_elle_kapat($sayilan, $notu) {
    if (!gun_sonu_acik_mi()) return array(0, t('Bu özellik ayarlardan kapalı.'));
    gun_sonu_otomatik();
    if (!gun_sonu_kilit_al()) return array(0, t('Şu anda başka bir gün sonu işlemi sürüyor. Biraz sonra yeniden dene.'));
    try {
        $gun = su_anki_is_gunu();
        if (tek_deger('SELECT id FROM gun_sonlari WHERE is_gunu = ?', array($gun))) return array(0, t('Bu iş günü zaten kapatılmış.'));
        $bas = gun_sonu_donem_baslangici();
        $bit = gmdate('Y-m-d H:i:s');
        if ($bit <= $bas) return array(0, t('Kapatılacak bir dönem yok.'));
        $o = gun_sonu_hesapla($bas, $bit);
        $id = gun_sonu_yaz($gun, $bas, $bit, 'elle', $o, $sayilan, $notu);
        if (!$id) return array(0, t('Rapor kaydedilemedi. Sayfayı yenileyip yeniden dene.'));
        ayar_kaydet('gun_sonu_son_kontrol', $gun);
    } finally {
        gun_sonu_kilit_birak();
    }
    gun_sonu_eposta_gonder($id);
    return array($id, '');
}

// Otomatik raporlar için sonradan sayılan nakit girilebilir (bir kez). Raporun kendisi değişmez.
function gun_sonu_sayim_kaydet($id, $sayilan, $notu) {
    $r = tek_satir('SELECT * FROM gun_sonlari WHERE id = ?', array((int)$id));
    if (!$r) return t('Rapor bulunamadı.');
    if ($r['sayilan_nakit'] !== null) return t('Bu raporun nakit sayımı daha önce kaydedilmiş; değiştirilemez.');
    $u = oturum_kullanici();
    $fark = round($sayilan - (float)$r['sistem_nakit'], 2);
    $degisen = sorgu('UPDATE gun_sonlari SET sayilan_nakit = ?, fark = ?, sayim_tarih = UTC_TIMESTAMP(), sayan_id = ?, notu = COALESCE(notu, ?) WHERE id = ? AND sayilan_nakit IS NULL',
        array($sayilan, $fark, $u ? $u['id'] : null, $notu !== '' ? $notu : null, $r['id']))->rowCount();
    if (!$degisen) return t('Bu raporun nakit sayımı daha önce kaydedilmiş; değiştirilemez.');
    islem_kaydet('gun_sonu', t('Nakit sayımı kaydedildi: %s, fark %s', gun_yaz($r['is_gunu']), fiyat_yaz($fark)));
    return '';
}

function gun_sonu_temizle() {
    $gun = (int)ayar('gun_sonu_saklama', '60');
    if (!in_array($gun, array(30, 60, 90, 180, 365), true)) $gun = 60;
    $sinir = (new DateTime(su_anki_is_gunu()))->modify('-' . $gun . ' day')->format('Y-m-d');
    // En son rapor, dönem zincirinin başlangıcı olduğu için silinmez.
    $son = son_gun_sonu();
    sorgu('DELETE FROM gun_sonlari WHERE is_gunu < ? AND id <> ?', array($sinir, $son ? $son['id'] : 0));
}

function gun_sonu_getir($id) {
    $r = tek_satir('SELECT g.*, p.ad_soyad AS personel_adi, s.ad_soyad AS sayan_adi FROM gun_sonlari g
                    LEFT JOIN kullanicilar p ON p.id = g.personel_id LEFT JOIN kullanicilar s ON s.id = g.sayan_id WHERE g.id = ?', array((int)$id));
    if (!$r) return null;
    $r['veri'] = json_decode($r['ozet'], true) ?: array();
    return $r;
}

function dakika_yaz($dk) {
    $dk = (int)$dk;
    if ($dk < 60) return t('%d dakika', $dk);
    return t('%d saat %d dakika', intdiv($dk, 60), $dk % 60);
}

/*
 * Raporun bölümleri: [başlık, [[etiket, değer], ...]]. HTML, CSV, düz metin (e-posta) ve yazdırma
 * aynı listeden üretilir; böylece biçimler arasında fark olmaz.
 */
function gun_sonu_bolumleri($r) {
    $v = $r['veri'];
    $turler = odeme_turleri();
    $b = array();
    $genel = array(
        array(t('İş günü'), gun_yaz($r['is_gunu'])),
        array(t('Dönem'), t('%s ile %s arası', tarih_yaz($r['baslangic']), tarih_yaz($r['bitis']))),
        array(t('Kapanış'), $r['tur'] === 'elle' ? t('Elle kapatıldı, %s', (string)$r['personel_adi']) : t('Otomatik, iş günü bitiş saatinde')),
        array(t('Oluşturulma'), tarih_yaz($r['olusturma'])),
    );
    if ($r['notu']) $genel[] = array(t('Not'), $r['notu']);
    $b[] = array(t('Genel bilgi'), $genel);
    $b[] = array(t('Satış (bu dönemde kapanan hesaplar)'), array(
        array(t('Kapanan hesap sayısı'), (string)$v['adisyon_sayisi']),
        array(t('Kişi sayısı (girilenler)'), (string)$v['kisi_sayisi']),
        array(t('Ortalama masa süresi'), dakika_yaz($v['ort_masa_suresi'])),
        array(t('Brüt satış'), fiyat_yaz($v['brut'])),
        array(t('İkram'), fiyat_yaz($v['ikram'])),
        array(t('İndirim'), fiyat_yaz($v['indirim'])),
        array(t('Ek ücret'), fiyat_yaz($v['ek_ucret'])),
        array(t('Net satış'), fiyat_yaz($v['net'])),
        array(t('İptal edilen kalemler'), t('%d adet, %s', $v['iptal_adet'], fiyat_yaz($v['iptal_tutar']))),
    ));
    $od = array();
    foreach ($v['odemeler'] as $k => $tutar) $od[] = array($turler[$k] ?? $k, fiyat_yaz($tutar));
    $od[] = array(t('Toplam tahsilat'), fiyat_yaz($v['odeme_toplam']));
    $b[] = array(t('Tahsilat (bu dönemde alınan ödemeler)'), $od);
    $kasa = array(array(t('Kasada olması gereken nakit'), fiyat_yaz($v['sistem_nakit'])));
    if ($r['sayilan_nakit'] !== null) {
        $kasa[] = array(t('Sayılan nakit'), fiyat_yaz($r['sayilan_nakit']));
        $kasa[] = array(t('Fark'), ((float)$r['fark'] > 0 ? t('fazla %s', fiyat_yaz($r['fark'])) : ((float)$r['fark'] < 0 ? t('eksik %s', fiyat_yaz(-$r['fark'])) : t('fark yok'))));
        if ($r['sayan_adi']) $kasa[] = array(t('Sayımı kaydeden'), $r['sayan_adi'] . ', ' . tarih_yaz($r['sayim_tarih']));
    } else {
        $kasa[] = array(t('Sayılan nakit'), t('girilmedi'));
    }
    $b[] = array(t('Kasa'), $kasa);
    if ($v['sonradan_iptal_odemeler']) {
        $g = array();
        foreach ($v['sonradan_iptal_odemeler'] as $x) {
            $g[] = array($x['masa'], t('%s tarihli %s %s ödeme, %s tarihinde iptal edildi%s', tarih_yaz($x['odeme_tarih']), fiyat_yaz($x['tutar']), $turler[$x['yontem']] ?? $x['yontem'],
                                       tarih_yaz($x['iptal_tarih']), $x['neden'] !== '' ? ': ' . $x['neden'] : ''));
        }
        $b[] = array(t('Sonradan yapılan değişiklikler (önceki günlerin ödemeleri)'), $g);
    }
    $gs = array();
    foreach ($v['garsonlar'] as $g) {
        $metin = t('%s satış, %d kalem', fiyat_yaz($g['satis']), $g['kalem']);
        if ($g['iptal_adet']) $metin .= ', ' . t('%d kalem iptal etti (%s)', $g['iptal_adet'], fiyat_yaz($g['iptal_tutar']));
        $gs[] = array($g['ad'], $metin);
    }
    if ($gs) $b[] = array(t('Personele göre'), $gs);
    $ms = array();
    foreach ($v['masalar'] as $m) $ms[] = array($m['ad'], t('%d hesap, %s, ortalama %s', $m['adisyon'], fiyat_yaz($m['net']), dakika_yaz($m['ort_sure'])));
    if ($ms) $b[] = array(t('Masalara göre'), $ms);
    $bh = array(array(t('Toplam bahşiş'), fiyat_yaz($v['bahsis']['toplam'])));
    foreach ($v['bahsis']['yontemler'] as $k => $tutar) $bh[] = array($turler[$k] ?? $k, fiyat_yaz($tutar));
    foreach ($v['bahsis']['kisiler'] as $ad => $tutar) $bh[] = array($ad, fiyat_yaz($tutar));
    $b[] = array(t('Bahşiş (hesaplara eklenmez)'), $bh);
    $am = array();
    foreach ($v['acik_masalar'] as $m) $am[] = array($m['masa'], t('%s açıldı, hesap %s, ödenen %s', tarih_yaz($m['acilis']), fiyat_yaz($m['toplam']), fiyat_yaz($m['odenen'])));
    $b[] = array(t('Kapanışta açık olan masalar'), $am ? $am : array(array(t('Açık masa'), t('yok'))));
    $hz = array();
    $yer = array('mutfak' => t('Mutfak'), 'bar' => t('Bar'));
    foreach ($v['hazirlama'] as $k => $x) $hz[] = array($yer[$k] ?? $k, t('ortalama %s dakika, %d kalem', number_format($x['dakika'], 1, ',', ''), $x['kalem']));
    if ($hz) $b[] = array(t('Ortalama hazırlama süresi'), $hz);
    return $b;
}

function gun_sonu_dosya_adi($r, $uzanti) {
    return 'gun-sonu-' . $r['is_gunu'] . '.' . $uzanti;
}

function gun_sonu_csv($r) {
    $f = fopen('php://temp', 'w+');
    fwrite($f, "\xEF\xBB\xBF");
    $aciklama = gun_sonu_aciklamasi();
    fputcsv($f, array(csv_hucre_guvenli(t('Gün sonu raporu')), csv_hucre_guvenli(ayar('site_adi', 'Restoran')), csv_hucre_guvenli(gun_yaz($r['is_gunu']))), ';');
    fputcsv($f, array(csv_hucre_guvenli($aciklama['tr'])), ';');
    fputcsv($f, array(csv_hucre_guvenli($aciklama['en'])), ';');
    fputcsv($f, array(), ';');
    fputcsv($f, array(t('Bölüm'), t('Kalem'), t('Değer')), ';');
    foreach (gun_sonu_bolumleri($r) as $bolum) {
        foreach ($bolum[1] as $satir) fputcsv($f, array(csv_hucre_guvenli($bolum[0]), csv_hucre_guvenli($satir[0]), csv_hucre_guvenli($satir[1])), ';');
    }
    rewind($f);
    $icerik = stream_get_contents($f);
    fclose($f);
    return $icerik;
}

function gun_sonu_json($r) {
    $v = $r['veri'];
    $v['aciklama'] = gun_sonu_aciklamasi();
    $v['site'] = ayar('site_adi', 'Restoran');
    $v['sayilan_nakit'] = $r['sayilan_nakit'] === null ? null : (float)$r['sayilan_nakit'];
    $v['fark'] = $r['fark'] === null ? null : (float)$r['fark'];
    $v['notu'] = $r['notu'];
    $v['zaman_bilgisi'] = 'UTC';
    // Açıklama başta görünsün.
    return json_encode(array('aciklama' => $v['aciklama']) + $v, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function gun_sonu_metin($r) {
    $aciklama = gun_sonu_aciklamasi();
    $m = t('Gün sonu raporu') . ': ' . ayar('site_adi', 'Restoran') . ', ' . gun_yaz($r['is_gunu']) . "\n\n" . $aciklama['tr'] . "\n" . $aciklama['en'] . "\n";
    foreach (gun_sonu_bolumleri($r) as $bolum) {
        $m .= "\n" . $bolum[0] . "\n";
        foreach ($bolum[1] as $satir) $m .= '- ' . $satir[0] . ': ' . $satir[1] . "\n";
    }
    return $m;
}

function gun_sonu_eposta_gonder($id) {
    if (!ayar_acik('gun_sonu_eposta') || !smtp_ayarli_mi()) return false;
    $kime = bildirim_adresi();
    if ($kime === '') return false;
    $isaret = sorgu('UPDATE gun_sonlari SET eposta = 1 WHERE id = ? AND eposta = 0', array((int)$id))->rowCount();
    if ($isaret !== 1) return false;
    $r = gun_sonu_getir($id);
    if (!$r) return false;
    $hata = '';
    return eposta_gonder($kime, t('Gün sonu raporu: %s', gun_yaz($r['is_gunu'])), gun_sonu_metin($r), $hata);
}
