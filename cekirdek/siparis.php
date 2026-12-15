<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Masalar, adisyonlar, siparişler, ödemeler ve garson çağrıları.
 * Fiyatlar her zaman sunucuda hesaplanır; tarayıcıdan gelen fiyata bakılmaz.
 */

// Sipariş (bir "Gönder") durumu. Kalemlerin kendi hazırlık durumu ayrıdır.
function siparis_durumlari() {
    return array('onay' => t('Garson onayı bekliyor'), 'aktif' => t('Alındı'), 'iptal' => t('İptal edildi'));
}

// Her kalemin kendi durumu: mutfak, bar ya da garson yalnızca kendi kalemlerini ilerletir.
function kalem_durumlari() {
    return array('bekletiliyor' => t('Sırasını bekliyor'), 'bekliyor' => t('Bekliyor'), 'hazirlaniyor' => t('Hazırlanıyor'), 'hazir' => t('Hazır'),
                 'teslim' => t('Servis edildi'), 'iptal' => t('İptal edildi'));
}

function odeme_turleri() {
    return array('nakit' => t('Nakit'), 'kart' => t('Kart'), 'diger' => t('Diğer'));
}

function masa_alanlari() {
    return array('ic' => t('İç salon'), 'teras' => t('Teras'), 'bahce' => t('Bahçe'), 'sigara' => t('Sigara içilebilen alan'), 'diger' => t('Diğer'));
}

function masa_getir($id) {
    return tek_satir('SELECT * FROM masalar WHERE id = ?', array((int)$id));
}

function masa_kodla_bul($kod) {
    if (!is_string($kod) || !preg_match('/^[a-f0-9]{32}$/', $kod)) return null;
    return tek_satir('SELECT * FROM masalar WHERE kod = ? AND aktif = 1', array($kod));
}

function masa_adresi($masa) {
    return tam_rota('masa', array('k' => $masa['kod']));
}

function yeni_masa_kodu() {
    return bin2hex(random_bytes(16));
}

// Kategorilerin hazırlandığı yer. Bar ekranı kapalıysa bar kalemleri doğrudan garsona düşer.
function hazirlama_yerleri() {
    return array('mutfak' => t('Mutfak hazırlar'), 'bar' => t('Bar hazırlar'), 'servis' => t('Garson doğrudan servis eder'));
}

function siparis_hedefi($kategori_hedefi) {
    if ($kategori_hedefi === 'bar') return modul_acik('bar_ekrani') ? 'bar' : 'servis';
    return $kategori_hedefi === 'servis' ? 'servis' : 'mutfak';
}

function acik_adisyon($masa_id) {
    return tek_satir("SELECT * FROM adisyonlar WHERE masa_id = ? AND durum = 'acik' ORDER BY id DESC LIMIT 1", array((int)$masa_id));
}

function adisyon_getir($id) {
    return tek_satir('SELECT a.*, m.ad AS masa_adi FROM adisyonlar a JOIN masalar m ON m.id = a.masa_id WHERE a.id = ?', array((int)$id));
}

function adisyon_ac($masa_id, $kisi = null) {
    $var = acik_adisyon($masa_id);
    if ($var) return (int)$var['id'];
    $k = oturum_kullanici();
    // Masa PIN'i: açıksa misafir QR'ı okuttuktan sonra garsonun söylediği 4 haneli kodu girer.
    $pin = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    // Oturum QR'ı: bu masa oturumuna özel uzun anahtar. Hesap kapanınca kendiliğinden geçersiz olur.
    $anahtar = bin2hex(random_bytes(16));
    sorgu("INSERT INTO adisyonlar (masa_id, durum, acilis, kisi_sayisi, acan_id, pin, qr_anahtar) VALUES (?, 'acik', UTC_TIMESTAMP(), ?, ?, ?, ?)",
        array((int)$masa_id, $kisi ? (int)$kisi : null, $k ? $k['id'] : null, $pin, $anahtar));
    canli_damga_yenile();
    return (int)son_id();
}

function adisyon_kalemleri($adisyon_id) {
    return tum_satirlar('SELECT k.*, s.durum AS siparis_durum, s.tarih AS siparis_tarih FROM siparis_kalemleri k
                         JOIN siparisler s ON s.id = k.siparis_id WHERE k.adisyon_id = ? ORDER BY k.id', array((int)$adisyon_id));
}

/*
 * Sipariş oluşturur. $kalemler: [['urun' => id, 'porsiyon' => id, 'secenek' => [id...], 'adet' => n, 'not' => '']]
 * Her "Gönder" tek bir sipariş kaydıdır. Her kalem kendi hazırlık yerini (mutfak, bar ya da doğrudan servis)
 * ve kendi durumunu taşır; ekranlar yalnızca kendi kalemlerini görür. Doğrudan servis kalemleri "hazır" başlar.
 * Başarıda array('adisyon' => id, 'siparis' => id), hatada hata metni döner.
 */
function siparis_olustur($masa_id, $adisyon_id, $kalemler, $kaynak, $not = '', $oturum_kodu = null, $onay_gerek = false) {
    canli_damga_yenile();
    if (!$kalemler) return t('Sepet boş.');
    if (count($kalemler) > 40) return t('Bir siparişte en fazla 40 kalem olabilir.');
    $hazir = array();
    foreach ($kalemler as $k) {
        $u = urun_getir(isset($k['urun']) ? $k['urun'] : 0);
        $engel = urun_siparis_engeli($u);
        if ($engel) return $engel;
        $porsiyon = null;
        foreach ($u['porsiyonlar'] as $p) if ((int)$p['id'] === (int)(isset($k['porsiyon']) ? $k['porsiyon'] : 0)) $porsiyon = $p;
        if (!$porsiyon) return t('%s için porsiyon seçilmedi.', cift($u, 'ad'));
        $secim = secenek_secimini_coz($u, isset($k['secenek']) ? $k['secenek'] : array());
        if (!is_array($secim)) return $secim;
        $fiyat = (float)$porsiyon['fiyat'] + $secim['ek'];
        $adet = (int)(isset($k['adet']) ? $k['adet'] : 1);
        if ($adet < 1 || $adet > 50) return t('Adet 1 ile 50 arasında olmalı.');
        $kisi = isset($k['kisi']) ? (int)$k['kisi'] : 0;
        if ($kisi < 0 || $kisi > 30) $kisi = 0;
        $hedef = siparis_hedefi($u['hedef']);
        $hazir[] = array(
            'urun_id' => (int)$u['id'], 'urun_adi' => mb_substr($u['ad_tr'], 0, 160), 'porsiyon_adi' => mb_substr($porsiyon['ad_tr'], 0, 60),
            'secenekler' => $secim['metin'], 'birim_fiyat' => round($fiyat, 2), 'adet' => $adet,
            'notu' => mb_substr(trim(str_replace(array("\r", "\n", "\t"), ' ', (string)(isset($k['not']) ? $k['not'] : ''))), 0, 120),
            'hedef' => $hedef, 'kisi' => $kisi ?: null,
            // Doğrudan servis edilen kalemler (su, ekmek) sıraya girmez.
            'servis' => ($hedef === 'mutfak' || $hedef === 'bar') && servis_sirasi_acik_mi() ? (int)$u['servis'] : 0
        );
    }
    $kullanici = oturum_kullanici();
    $sonuc = null;
    try {
        islem(function () use ($masa_id, &$adisyon_id, $hazir, $kaynak, $not, $oturum_kodu, $onay_gerek, $kullanici, &$sonuc) {
            if (!$adisyon_id) $adisyon_id = adisyon_ac($masa_id);
            $a = tek_satir('SELECT id, durum, aktif_servis FROM adisyonlar WHERE id = ? AND masa_id = ? FOR UPDATE', array($adisyon_id, $masa_id));
            if (!$a || $a['durum'] !== 'acik') throw new RuntimeException(t('Bu masanın hesabı kapanmış. Garsona haber ver.'));
            // Servis sırası: henüz hiçbir servis başlamadıysa bu siparişteki en erken servis kendiliğinden başlar.
            // Daha sonraki servisin kalemleri garson "sonraki servisi başlat" diyene kadar bekletilir.
            $aktif_servis = (int)$a['aktif_servis'];
            if ($aktif_servis === 0) {
                $en_erken = 0;
                foreach ($hazir as $k) if ($k['servis'] > 0 && ($en_erken === 0 || $k['servis'] < $en_erken)) $en_erken = $k['servis'];
                if ($en_erken) {
                    $aktif_servis = $en_erken;
                    sorgu('UPDATE adisyonlar SET aktif_servis = ? WHERE id = ?', array($aktif_servis, $adisyon_id));
                }
            }
            foreach ($hazir as $k) {
                if (!stok_dus($k['urun_id'], $k['adet'])) throw new RuntimeException(t('%s için yeterli stok kalmadı.', $k['urun_adi']));
            }
            sorgu('INSERT INTO siparisler (adisyon_id, masa_id, kaynak, durum, notu, tarih, ekleyen_id, oturum_kodu)
                   VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP(), ?, ?)',
                array($adisyon_id, $masa_id, $kaynak, $onay_gerek ? 'onay' : 'aktif', $not !== '' ? mb_substr($not, 0, 300) : null,
                      $kullanici ? $kullanici['id'] : null, $oturum_kodu));
            $sid = (int)son_id();
            foreach ($hazir as $k) {
                $servis = $k['hedef'] === 'servis';
                $bekletilir = $k['servis'] > $aktif_servis;
                $durum = $servis ? 'hazir' : ($bekletilir ? 'bekletiliyor' : 'bekliyor');
                sorgu('INSERT INTO siparis_kalemleri (siparis_id, adisyon_id, urun_id, urun_adi, porsiyon_adi, secenekler, birim_fiyat, adet, notu, hedef, durum, servis, kisi, gonderim_tarih, hazir_tarih)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ' . ($bekletilir ? 'NULL' : 'UTC_TIMESTAMP()') . ', ' . ($servis ? 'UTC_TIMESTAMP()' : 'NULL') . ')',
                    array($sid, $adisyon_id, $k['urun_id'], $k['urun_adi'], $k['porsiyon_adi'], $k['secenekler'] !== '' ? $k['secenekler'] : null,
                          $k['birim_fiyat'], $k['adet'], $k['notu'] !== '' ? $k['notu'] : null, $k['hedef'], $durum, $k['servis'], $k['kisi']));
            }
            $sonuc = array('adisyon' => $adisyon_id, 'siparis' => $sid);
        });
    } catch (RuntimeException $ex) {
        return $ex->getMessage();
    }
    return $sonuc;
}

// QR'dan gelen ve garson onayı bekleyen siparişi ekranlara gönderir.
function siparis_onayla($siparis_id) {
    canli_damga_yenile();
    $u = oturum_kullanici();
    $n = sorgu("UPDATE siparisler SET durum = 'aktif', onaylayan_id = ? WHERE id = ? AND durum = 'onay'",
        array($u ? $u['id'] : null, (int)$siparis_id))->rowCount();
    if ($n !== 1) return false;
    // Onay beklerken geçen süre hazırlık süresine sayılmasın diye zamanlar yenilenir.
    sorgu("UPDATE siparis_kalemleri SET hazir_tarih = UTC_TIMESTAMP() WHERE siparis_id = ? AND durum = 'hazir'", array((int)$siparis_id));
    sorgu("UPDATE siparis_kalemleri SET gonderim_tarih = UTC_TIMESTAMP() WHERE siparis_id = ? AND durum IN ('bekliyor', 'hazir')", array((int)$siparis_id));
    islem_kaydet('siparis_onay', t('Sipariş %d', $siparis_id));
    return true;
}

// Adisyonda sırasını bekleyen bir sonraki servis (yoksa 0).
function sonraki_servis($adisyon_id) {
    return (int)tek_deger("SELECT MIN(servis) FROM siparis_kalemleri k JOIN siparisler s ON s.id = k.siparis_id
                           WHERE k.adisyon_id = ? AND k.durum = 'bekletiliyor' AND s.durum = 'aktif'", array((int)$adisyon_id));
}

/*
 * Garsonun "sonraki servisi başlat" işlemi: sırası gelen servisin bekleyen kalemleri mutfağa ve bara düşer.
 * $hepsi true ise bekleyen bütün servisler birden gönderilir. Gönderilen kalem sayısını döndürür.
 */
function servisi_baslat($adisyon_id, $hepsi = false) {
    canli_damga_yenile();
    $sonuc = 0;
    islem(function () use ($adisyon_id, $hepsi, &$sonuc) {
        $a = tek_satir("SELECT id, durum, aktif_servis FROM adisyonlar WHERE id = ? FOR UPDATE", array((int)$adisyon_id));
        if (!$a || $a['durum'] !== 'acik') return;
        $siradaki = sonraki_servis($adisyon_id);
        if (!$siradaki) return;
        $hedef = $hepsi ? 99 : $siradaki;
        $sonuc = sorgu("UPDATE siparis_kalemleri SET durum = 'bekliyor', gonderim_tarih = UTC_TIMESTAMP() WHERE adisyon_id = ? AND durum = 'bekletiliyor' AND servis <= ?
                        AND siparis_id IN (SELECT id FROM siparisler WHERE adisyon_id = ? AND durum = 'aktif')", array((int)$adisyon_id, $hedef, (int)$adisyon_id))->rowCount();
        $yeni = $hepsi ? (int)tek_deger('SELECT COALESCE(MAX(servis), 0) FROM siparis_kalemleri WHERE adisyon_id = ?', array((int)$adisyon_id)) : $siradaki;
        sorgu('UPDATE adisyonlar SET aktif_servis = ? WHERE id = ?', array(max($yeni, (int)$a['aktif_servis']), (int)$adisyon_id));
    });
    if ($sonuc) islem_kaydet('servis', t('Adisyon %d: %s başlatıldı (%d kalem)', $adisyon_id, $hepsi ? t('bütün servisler') : servis_siralari()[sonraki_servis_adi_icin($adisyon_id)] ?? '', $sonuc));
    return $sonuc;
}

function sonraki_servis_adi_icin($adisyon_id) {
    $a = tek_satir('SELECT aktif_servis FROM adisyonlar WHERE id = ?', array((int)$adisyon_id));
    return $a ? (int)$a['aktif_servis'] : 0;
}

// Kalem durum geçişleri. Hazırlayan ekran: bekliyor → hazırlanıyor → hazır. Garson: hazır → servis edildi.
function kalem_gecisleri() {
    return array('bekliyor' => array('hazirlaniyor', 'hazir'), 'hazirlaniyor' => array('hazir', 'bekliyor'),
                 'hazir' => array('teslim', 'hazirlaniyor'), 'teslim' => array('hazir'));
}

/*
 * Bir siparişin bir istasyondaki kalemlerini (ya da tek kalemi) yeni duruma geçirir.
 * $hedef: mutfak, bar, servis ya da garsonun "servis edildi" işlemi için null (tüm hazır kalemler).
 * Yalnızca geçerli önceki durumdaki kalemler değişir. Değişen kalem sayısını döndürür.
 */
function kalem_durum_degistir($siparis_id, $hedef, $yeni, $kalem_id = 0) {
    canli_damga_yenile();
    $gecis = kalem_gecisleri();
    $once = array();
    foreach ($gecis as $eski => $sonraki) if (in_array($yeni, $sonraki, true)) $once[] = $eski;
    if (!$once) return 0;
    $s = tek_satir("SELECT s.id, s.durum, a.durum AS adisyon_durum FROM siparisler s JOIN adisyonlar a ON a.id = s.adisyon_id WHERE s.id = ?", array((int)$siparis_id));
    if (!$s || $s['durum'] !== 'aktif' || $s['adisyon_durum'] !== 'acik') return 0;
    $kosul = 'siparis_id = ? AND durum IN (' . implode(',', array_fill(0, count($once), '?')) . ')';
    $deger = array_merge(array((int)$siparis_id), $once);
    if ($hedef !== null) {
        if (!isset(hazirlama_yerleri()[$hedef])) return 0;
        $kosul .= ' AND hedef = ?';
        $deger[] = $hedef;
    }
    if ($kalem_id) {
        $kosul .= ' AND id = ?';
        $deger[] = (int)$kalem_id;
    }
    $ek = $yeni === 'hazir' ? ', hazir_tarih = UTC_TIMESTAMP()' : ($yeni === 'teslim' ? ', teslim_tarih = UTC_TIMESTAMP()' : '');
    if ($yeni === 'hazirlaniyor' || $yeni === 'bekliyor') $ek = ', hazir_tarih = NULL, teslim_tarih = NULL';
    if ($yeni === 'hazir') $ek .= ', teslim_tarih = NULL';
    return sorgu("UPDATE siparis_kalemleri SET durum = ?$ek WHERE $kosul", array_merge(array($yeni), $deger))->rowCount();
}

// Siparişin tamamı iptal (örneğin onay bekleyen QR siparişini reddetmek). Ödenmiş kalemler kilitli kalır.
function siparis_iptal($siparis_id, $neden) {
    canli_damga_yenile();
    $kalemler = tum_satirlar("SELECT id FROM siparis_kalemleri WHERE siparis_id = ? AND durum <> 'iptal' AND odenen_adet < adet", array((int)$siparis_id));
    if (!$kalemler) return t('İptal edilecek kalem yok.');
    foreach ($kalemler as $k) {
        $h = kalem_iptal($k['id'], $neden);
        if ($h) return $h;
    }
    return '';
}

function adisyon_kapat($adisyon_id) {
    canli_damga_yenile();
    $a = adisyon_getir($adisyon_id);
    if (!$a || $a['durum'] !== 'acik') return t('Adisyon açık değil.');
    $h = adisyon_hesap($a['id']);
    if ($h['kalan'] > 0.009) return t('Hesap kapanmadı, kalan tutar: %s', fiyat_yaz($h['kalan']));
    $bekleyen = (int)tek_deger("SELECT COUNT(*) FROM siparisler WHERE adisyon_id = ? AND durum = 'onay'", array($a['id']));
    if ($bekleyen) return t('Onay bekleyen sipariş var. Önce onaylamak ya da reddetmek gerekir.');
    $u = oturum_kullanici();
    try {
    islem(function () use ($a, $u) {
        // Kilit altında yeniden denetlenir: o sırada gelen sipariş ya da iptal edilen ödeme hesabı açık bırakır.
        if (tek_deger('SELECT durum FROM adisyonlar WHERE id = ? FOR UPDATE', array($a['id'])) !== 'acik') throw new RuntimeException(t('Adisyon açık değil.'));
        $h2 = adisyon_hesap($a['id']);
        if ($h2['kalan'] > 0.009) throw new RuntimeException(t('Hesap kapanmadı, kalan tutar: %s', fiyat_yaz($h2['kalan'])));
        if ((int)tek_deger("SELECT COUNT(*) FROM siparisler WHERE adisyon_id = ? AND durum = 'onay'", array($a['id']))) throw new RuntimeException(t('Onay bekleyen sipariş var. Önce onaylamak ya da reddetmek gerekir.'));
        sorgu("UPDATE adisyonlar SET durum = 'kapandi', kapanis = UTC_TIMESTAMP(), kapatan_id = ? WHERE id = ?", array($u ? $u['id'] : null, $a['id']));
        sorgu("UPDATE siparis_kalemleri SET durum = 'teslim', teslim_tarih = COALESCE(teslim_tarih, UTC_TIMESTAMP()) WHERE adisyon_id = ? AND durum NOT IN ('iptal', 'teslim')", array($a['id']));
        sorgu("UPDATE cagrilar SET durum = 'cozuldu', cozum_tarih = UTC_TIMESTAMP(), cozen_id = ? WHERE masa_id = ? AND durum = 'bekliyor'", array($u ? $u['id'] : null, $a['masa_id']));
    });
    } catch (RuntimeException $ex) {
        return $ex->getMessage();
    }
    islem_kaydet('adisyon_kapat', $a['masa_adi'] . ': ' . fiyat_yaz($h['toplam']));
    return '';
}

// Kapanmış adisyonu yalnızca yönetici yeniden açabilir; masada başka açık adisyon olmamalı.
function adisyon_yeniden_ac($adisyon_id) {
    canli_damga_yenile();
    $a = adisyon_getir($adisyon_id);
    if (!$a || $a['durum'] !== 'kapandi') return t('Adisyon kapalı değil.');
    if (acik_adisyon($a['masa_id'])) return t('Bu masada açık bir adisyon var.');
    if (gun_sonu_kapali_mi($a['kapanis'])) return t('Bu hesap kapanmış bir gün sonu raporunda yer aldığı için yeniden açılamaz. Rapor değiştirilemez; gerekirse yeni bir adisyon aç.');
    sorgu("UPDATE adisyonlar SET durum = 'acik', kapanis = NULL WHERE id = ?", array($a['id']));
    islem_kaydet('adisyon_ac', $a['masa_adi']);
    return '';
}

// Masa taşıma: adisyon ve siparişleri boş masaya geçer. Müşterinin QR oturumu yeni masaya taşınmaz, yeniden okutur.
function masa_tasi($adisyon_id, $hedef_masa_id) {
    canli_damga_yenile();
    $a = adisyon_getir($adisyon_id);
    $hedef = masa_getir($hedef_masa_id);
    if (!$a || $a['durum'] !== 'acik' || !$hedef || !$hedef['aktif']) return t('Masa ya da adisyon bulunamadı.');
    if ((int)$hedef['id'] === (int)$a['masa_id']) return t('Aynı masa seçildi.');
    if (acik_adisyon($hedef['id'])) return t('%s dolu. Birleştirmek için masa birleştirmeyi kullan.', $hedef['ad']);
    islem(function () use ($a, $hedef) {
        sorgu('UPDATE adisyonlar SET masa_id = ? WHERE id = ?', array($hedef['id'], $a['id']));
        sorgu('UPDATE siparisler SET masa_id = ? WHERE adisyon_id = ?', array($hedef['id'], $a['id']));
        sorgu("UPDATE cagrilar SET masa_id = ? WHERE masa_id = ? AND durum = 'bekliyor'", array($hedef['id'], $a['masa_id']));
    });
    islem_kaydet('masa_tasi', $a['masa_adi'] . ' → ' . $hedef['ad']);
    return '';
}

// Masa birleştirme: kaynak adisyondaki her şey (ödemeler dahil, kilitleriyle) hedef adisyona geçer.
function masa_birlestir($kaynak_adisyon_id, $hedef_masa_id) {
    canli_damga_yenile();
    $a = adisyon_getir($kaynak_adisyon_id);
    $h = acik_adisyon($hedef_masa_id);
    if (!$a || $a['durum'] !== 'acik') return t('Adisyon açık değil.');
    if (!$h) return t('Birleştirilecek masada açık adisyon yok. Taşımayı kullan.');
    if ((int)$h['id'] === (int)$a['id']) return t('Aynı masa seçildi.');
    // Ödeme ya da hesap düzeltmesi girilmiş adisyonlar birleştirilmez: kilitli ödemeler ve indirimlerin
    // hangi kalemlere ait olduğu bozulmasın.
    foreach (array($a['id'], $h['id']) as $aid) {
        if (aktif_odeme_sayisi($aid) || (int)tek_deger('SELECT COUNT(*) FROM duzeltmeler WHERE adisyon_id = ? AND iptal = 0', array($aid))) {
            return t('Ödeme alınmış ya da indirim girilmiş masalar birleştirilemez. Masaların hesabını ayrı kapat ya da önce ödemeyi ve indirimi iptal et.');
        }
    }
    $hedef = masa_getir($hedef_masa_id);
    islem(function () use ($a, $h) {
        sorgu('UPDATE siparisler SET adisyon_id = ?, masa_id = ? WHERE adisyon_id = ?', array($h['id'], $h['masa_id'], $a['id']));
        sorgu('UPDATE siparis_kalemleri SET adisyon_id = ? WHERE adisyon_id = ?', array($h['id'], $a['id']));
        sorgu('UPDATE adisyon_odemeleri SET adisyon_id = ? WHERE adisyon_id = ?', array($h['id'], $a['id']));
        sorgu('UPDATE duzeltmeler SET adisyon_id = ? WHERE adisyon_id = ?', array($h['id'], $a['id']));
        sorgu('UPDATE adisyonlar SET kisi_sayisi = COALESCE(kisi_sayisi, 0) + COALESCE(?, 0) WHERE id = ?', array($a['kisi_sayisi'], $h['id']));
        sorgu("UPDATE adisyonlar SET durum = 'birlesti', kapanis = UTC_TIMESTAMP(), notu = ? WHERE id = ?", array('#' . $h['id'], $a['id']));
        sorgu("UPDATE cagrilar SET masa_id = ? WHERE masa_id = ? AND durum = 'bekliyor'", array($h['masa_id'], $a['masa_id']));
    });
    islem_kaydet('masa_birlestir', $a['masa_adi'] . ' + ' . $hedef['ad']);
    return '';
}

function cagri_turleri() {
    return array('garson' => t('Garson çağırıyor'), 'hesap' => t('Hesap istiyor'));
}

// Masadan garson çağrısı ya da hesap isteği. Aynı türden bekleyen çağrı varsa yenisi açılmaz.
function cagri_olustur($masa_id, $tur, $odeme = '') {
    canli_damga_yenile();
    if (!isset(cagri_turleri()[$tur])) return false;
    $odeme = isset(odeme_turleri()[$odeme]) ? $odeme : null;
    $var = tek_deger("SELECT id FROM cagrilar WHERE masa_id = ? AND tur = ? AND durum = 'bekliyor'", array((int)$masa_id, $tur));
    if ($var) {
        if ($odeme) sorgu('UPDATE cagrilar SET odeme = ? WHERE id = ?', array($odeme, $var));
        return true;
    }
    sorgu("INSERT INTO cagrilar (masa_id, tur, odeme, tarih, durum) VALUES (?, ?, ?, UTC_TIMESTAMP(), 'bekliyor')", array((int)$masa_id, $tur, $odeme));
    return true;
}

function cagri_coz($cagri_id) {
    canli_damga_yenile();
    $u = oturum_kullanici();
    return sorgu("UPDATE cagrilar SET durum = 'cozuldu', cozen_id = ?, cozum_tarih = UTC_TIMESTAMP() WHERE id = ? AND durum = 'bekliyor'",
        array($u ? $u['id'] : null, (int)$cagri_id))->rowCount();
}

// Siparişin ekranlar için özeti: kalemler tek satır metin olarak.
function siparis_kalem_metni($k, $fiyatli = false) {
    $metin = (!empty($k['kisi']) ? t('Kişi %d', (int)$k['kisi']) . ': ' : '') . $k['adet'] . ' x ' . $k['urun_adi'];
    if ($k['porsiyon_adi'] !== null && $k['porsiyon_adi'] !== '' && $k['porsiyon_adi'] !== 'Porsiyon') $metin .= ', ' . $k['porsiyon_adi'];
    if (!empty($k['secenekler'])) $metin .= ' (' . $k['secenekler'] . ')';
    if (!empty($k['notu'])) $metin .= '. ' . t('Not') . ': ' . $k['notu'];
    if ($fiyatli) $metin .= ', ' . fiyat_yaz($k['birim_fiyat'] * $k['adet']);
    return $metin;
}

/*
 * Ekran listeleri. $hedefler: gösterilecek istasyonlar; $durumlar: kalem durumları.
 * Yalnızca onaylanmış (aktif) siparişlerin, açık adisyondaki kalemleri gelir. Siparişler kalemleriyle gruplanır.
 */
function aktif_siparisler($hedefler, $durumlar) {
    if (!$hedefler || !$durumlar) return array();
    $yer1 = implode(',', array_fill(0, count($hedefler), '?'));
    $yer2 = implode(',', array_fill(0, count($durumlar), '?'));
    $kalemler = tum_satirlar("SELECT k.*, s.tarih AS siparis_tarih, s.kaynak, s.notu AS siparis_notu, s.masa_id, m.ad AS masa_adi
        FROM siparis_kalemleri k JOIN siparisler s ON s.id = k.siparis_id JOIN adisyonlar a ON a.id = k.adisyon_id JOIN masalar m ON m.id = s.masa_id
        WHERE s.durum = 'aktif' AND a.durum = 'acik' AND k.hedef IN ($yer1) AND k.durum IN ($yer2) ORDER BY s.id, k.id",
        array_merge($hedefler, $durumlar));
    $siparisler = array();
    foreach ($kalemler as $k) {
        $sid = (int)$k['siparis_id'];
        if (!isset($siparisler[$sid])) {
            $siparisler[$sid] = array('id' => $sid, 'masa_id' => (int)$k['masa_id'], 'masa_adi' => $k['masa_adi'], 'tarih' => $k['siparis_tarih'],
                                      'kaynak' => $k['kaynak'], 'notu' => $k['siparis_notu'], 'kalemler' => array());
        }
        $siparisler[$sid]['kalemler'][] = $k;
    }
    return array_values($siparisler);
}

// Onay bekleyen QR siparişleri (garson ekranı).
function onay_bekleyen_siparisler() {
    $siparisler = tum_satirlar("SELECT s.*, m.ad AS masa_adi FROM siparisler s JOIN masalar m ON m.id = s.masa_id JOIN adisyonlar a ON a.id = s.adisyon_id
        WHERE s.durum = 'onay' AND a.durum = 'acik' ORDER BY s.id");
    foreach ($siparisler as $i => $s) {
        $siparisler[$i]['kalemler'] = tum_satirlar("SELECT * FROM siparis_kalemleri WHERE siparis_id = ? AND durum <> 'iptal' ORDER BY id", array($s['id']));
    }
    return $siparisler;
}

/*
 * İstasyon özeti: "Bar: hazır, Mutfak: hazırlanıyor". Her istasyon için en geride olan kalemin durumu yazılır.
 * İptal edilen kalemler sayılmaz. Hiç kalem kalmadıysa boş döner.
 */
function istasyon_ozeti($kalemler) {
    $sira = array('bekliyor' => 0, 'hazirlaniyor' => 1, 'hazir' => 2, 'teslim' => 3);
    $adlar = array('mutfak' => t('Mutfak'), 'bar' => t('Bar'), 'servis' => t('Servis'));
    $en = array();
    foreach ($kalemler as $k) {
        if (!isset($sira[$k['durum']])) continue;
        $h = isset($adlar[$k['hedef']]) ? $k['hedef'] : 'mutfak';
        if (!isset($en[$h]) || $sira[$k['durum']] < $sira[$en[$h]]) $en[$h] = $k['durum'];
    }
    $durumlar = kalem_durumlari();
    $parca = array();
    foreach ($adlar as $h => $ad) if (isset($en[$h])) $parca[] = $ad . ': ' . mb_strtolower($durumlar[$en[$h]], 'UTF-8');
    return implode(', ', $parca);
}

/*
 * Canlı ekranlar için değişiklik damgası. Siparişte, çağrıda ya da hesapta bir şey değişince yenilenir.
 * Mutfak, bar ve garson ekranları damgayı gönderir; değişmemişse sunucu boş yanıt (204) döner ve
 * hiçbir liste sorgusu çalışmaz. Paylaşımlı hostingde işlem yükünü düşük tutar.
 */
function canli_damga_yenile() {
    static $kayitli = false;
    if ($kayitli) return;
    $kayitli = true;
    register_shutdown_function(function () {
        try {
            sorgu("INSERT INTO ayarlar (anahtar, deger) VALUES ('canli_damga', ?) ON DUPLICATE KEY UPDATE deger = VALUES(deger)",
                array(sprintf('%.4f', microtime(true))));
        } catch (Throwable $e) {
        }
    });
}

function canli_damga() {
    return (string)tek_deger("SELECT deger FROM ayarlar WHERE anahtar = 'canli_damga'");
}
