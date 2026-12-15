<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Raporlar: kapanan adisyonlara göre brüt satış, indirim, ikram, ek ücret, net; ödeme türüne göre tahsilat;
 * ürün satışları, iptaller, personele göre satış ve tahsilat, masalara göre ciro ve süre, saatlere göre yoğunluk,
 * ortalama hazırlama süresi ve bahşiş. Tablo kullanılmaz, liste olarak okunur. CSV indirilebilir.
 * Sipariş özelliği kapalıysa (sadece QR menü) yalnızca rezervasyon ve site bilgileri gösterilir.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/raporlar.php';
giris_zorunlu('rapor');

$donem = girdi('donem');
$bugun = bugun();
$donemler = array('bugun' => t('Bugün'), 'dun' => t('Dün'), 'hafta' => t('Son 7 gün'), 'ay' => t('Bu ay'), 'gecen_ay' => t('Geçen ay'), 'ozel' => t('Seçtiğim tarihler'));
if (!isset($donemler[$donem])) $donem = 'bugun';
$z = new DateTime($bugun);
switch ($donem) {
    case 'dun': $bas = $bit = (clone $z)->modify('-1 day')->format('Y-m-d'); break;
    case 'hafta': $bas = (clone $z)->modify('-6 days')->format('Y-m-d'); $bit = $bugun; break;
    case 'ay': $bas = $z->format('Y-m-01'); $bit = $bugun; break;
    case 'gecen_ay': $g = (clone $z)->modify('first day of last month'); $bas = $g->format('Y-m-01'); $bit = $g->format('Y-m-t'); break;
    case 'ozel':
        $bas = girdi('bas'); $bit = girdi('bit');
        if (!is_string($bas) || !tarih_gecerli($bas)) $bas = $bugun;
        if (!is_string($bit) || !tarih_gecerli($bit)) $bit = $bas;
        if ($bit < $bas) { $t = $bas; $bas = $bit; $bit = $t; }
        if ((new DateTime($bas))->diff(new DateTime($bit))->days > 366) $bit = (new DateTime($bas))->modify('+366 days')->format('Y-m-d');
        break;
    default: $bas = $bit = $bugun;
}
// Yerel gün aralığı UTC'ye çevrilir.
$utc_bas = yerelden_utc($bas . ' 00:00:00');
$utc_bit = yerelden_utc((new DateTime($bit))->modify('+1 day')->format('Y-m-d') . ' 00:00:00');

$adisyonlar = tum_satirlar("SELECT id FROM adisyonlar WHERE durum = 'kapandi' AND kapanis >= ? AND kapanis < ? ORDER BY id LIMIT 20000", array($utc_bas, $utc_bit));
$ozet = array('adisyon' => count($adisyonlar), 'brut' => 0.0, 'indirim' => 0.0, 'ek_ucret' => 0.0, 'net' => 0.0, 'odenen' => 0.0);
$tur_toplam = array();
foreach ($adisyonlar as $a) {
    $h = adisyon_hesap($a['id']);
    $ozet['brut'] += $h['brut']; $ozet['indirim'] += $h['indirim']; $ozet['ek_ucret'] += $h['ek_ucret']; $ozet['net'] += $h['toplam'];
    foreach (duzeltme_tablosu($a['id']) as $d) {
        if (!isset($tur_toplam[$d['tur']])) $tur_toplam[$d['tur']] = 0.0;
        $tur_toplam[$d['tur']] += $d['gecerli'];
    }
}
$kisi = (int)tek_deger("SELECT COALESCE(SUM(kisi_sayisi), 0) FROM adisyonlar WHERE durum = 'kapandi' AND kapanis >= ? AND kapanis < ?", array($utc_bas, $utc_bit));
$tahsilat = tum_satirlar('SELECT yontem, COUNT(*) AS adet, SUM(tutar) AS toplam FROM adisyon_odemeleri WHERE iptal = 0 AND tarih >= ? AND tarih < ? GROUP BY yontem ORDER BY toplam DESC', array($utc_bas, $utc_bit));
$personel = tum_satirlar('SELECT COALESCE(u.ad_soyad, ?) AS ad, COUNT(*) AS adet, SUM(o.tutar) AS toplam FROM adisyon_odemeleri o LEFT JOIN kullanicilar u ON u.id = o.personel_id
                          WHERE o.iptal = 0 AND o.tarih >= ? AND o.tarih < ? GROUP BY o.personel_id, u.ad_soyad ORDER BY toplam DESC', array(t('Bilinmiyor'), $utc_bas, $utc_bit));
$urunler = tum_satirlar("SELECT k.urun_adi, k.porsiyon_adi, k.hedef, SUM(k.adet) AS adet, SUM(k.adet * k.birim_fiyat) AS tutar FROM siparis_kalemleri k
                         JOIN adisyonlar a ON a.id = k.adisyon_id WHERE a.durum = 'kapandi' AND a.kapanis >= ? AND a.kapanis < ? AND k.durum <> 'iptal'
                         GROUP BY k.urun_adi, k.porsiyon_adi, k.hedef ORDER BY adet DESC, tutar DESC LIMIT 500", array($utc_bas, $utc_bit));
$iptaller = tek_satir("SELECT COUNT(*) AS adet, COALESCE(SUM(adet * birim_fiyat), 0) AS tutar FROM siparis_kalemleri WHERE durum = 'iptal' AND iptal_tarih >= ? AND iptal_tarih < ?", array($utc_bas, $utc_bit));
$odeme_iptal = tek_satir('SELECT COUNT(*) AS adet, COALESCE(SUM(tutar), 0) AS tutar FROM adisyon_odemeleri WHERE iptal = 1 AND iptal_tarih >= ? AND iptal_tarih < ?', array($utc_bas, $utc_bit));
$rez = tum_satirlar('SELECT durum, COUNT(*) AS adet, SUM(kisi) AS kisi FROM rezervasyonlar WHERE tarih BETWEEN ? AND ? GROUP BY durum', array($bas, $bit));
$ziyaret = (int)tek_deger('SELECT COALESCE(SUM(tekil), 0) FROM ziyaretci_gunluk WHERE gun BETWEEN ? AND ?', array($bas, $bit));
$siparis_var = siparis_acik_mi() || $ozet['adisyon'] > 0;

// Personele göre satış (siparişi giren) ve iptal (iptal eden). QR siparişleri ayrı satırdır.
$garson_satis = tum_satirlar("SELECT CASE WHEN s.kaynak = 'qr' THEN ? ELSE COALESCE(u.ad_soyad, ?) END AS ad, SUM(k.adet) AS adet, SUM(k.adet * k.birim_fiyat) AS tutar,
                                     COUNT(DISTINCT k.adisyon_id) AS adisyon
                              FROM siparis_kalemleri k JOIN siparisler s ON s.id = k.siparis_id JOIN adisyonlar a ON a.id = k.adisyon_id LEFT JOIN kullanicilar u ON u.id = s.ekleyen_id
                              WHERE a.durum = 'kapandi' AND a.kapanis >= ? AND a.kapanis < ? AND k.durum <> 'iptal' AND s.durum = 'aktif'
                              GROUP BY ad ORDER BY tutar DESC", array(t('QR menüden misafir'), t('Bilinmiyor'), $utc_bas, $utc_bit));
$garson_iptal = tum_satirlar("SELECT COALESCE(u.ad_soyad, ?) AS ad, SUM(k.adet) AS adet, SUM(k.adet * k.birim_fiyat) AS tutar FROM siparis_kalemleri k
                              LEFT JOIN kullanicilar u ON u.id = k.iptal_eden_id WHERE k.durum = 'iptal' AND k.iptal_tarih >= ? AND k.iptal_tarih < ?
                              GROUP BY ad ORDER BY tutar DESC", array(t('Bilinmiyor'), $utc_bas, $utc_bit));
// Masalara göre ciro ve ortalama masa süresi.
$masa_rapor = array();
$sure_toplam = 0;
foreach (tum_satirlar("SELECT a.id, a.masa_id, a.acilis, a.kapanis, m.ad FROM adisyonlar a JOIN masalar m ON m.id = a.masa_id
                       WHERE a.durum = 'kapandi' AND a.kapanis >= ? AND a.kapanis < ? LIMIT 20000", array($utc_bas, $utc_bit)) as $a) {
    $dk = max(0, (int)round((strtotime($a['kapanis']) - strtotime($a['acilis'])) / 60));
    $sure_toplam += $dk;
    $mid = (int)$a['masa_id'];
    if (!isset($masa_rapor[$mid])) $masa_rapor[$mid] = array('ad' => $a['ad'], 'adisyon' => 0, 'ciro' => 0.0, 'sure' => 0);
    $masa_rapor[$mid]['adisyon']++;
    $masa_rapor[$mid]['ciro'] += adisyon_hesap($a['id'])['toplam'];
    $masa_rapor[$mid]['sure'] += $dk;
}
usort($masa_rapor, function ($x, $y) { return $y['ciro'] <=> $x['ciro']; });
$ort_masa_suresi = $ozet['adisyon'] ? (int)round($sure_toplam / $ozet['adisyon']) : 0;
// Saatlere göre yoğunluk: gönderilen sipariş sayısı (yerel saat).
$saatler = array_fill(0, 24, 0);
$kayma = saat_kaydirmasi();
foreach (tum_satirlar("SELECT HOUR(DATE_ADD(tarih, INTERVAL ? MINUTE)) AS saat, COUNT(*) AS adet FROM siparisler WHERE durum = 'aktif' AND tarih >= ? AND tarih < ? GROUP BY saat",
                      array($kayma, $utc_bas, $utc_bit)) as $r) $saatler[(int)$r['saat']] = (int)$r['adet'];
// Ortalama hazırlama süresi.
$hazirlama = tum_satirlar("SELECT hedef, AVG(TIMESTAMPDIFF(SECOND, gonderim_tarih, hazir_tarih)) AS ort, COUNT(*) AS adet FROM siparis_kalemleri
                           WHERE hazir_tarih >= ? AND hazir_tarih < ? AND gonderim_tarih IS NOT NULL AND hedef IN ('mutfak', 'bar') AND durum <> 'iptal' GROUP BY hedef", array($utc_bas, $utc_bit));
// Bahşiş
$bahsis = modul_acik('bahsis') ? tum_satirlar('SELECT COALESCE(u.ad_soyad, ?) AS ad, SUM(b.tutar) AS tutar, COUNT(*) AS adet FROM bahsisler b LEFT JOIN kullanicilar u ON u.id = b.garson_id
                                               WHERE b.iptal = 0 AND b.tarih >= ? AND b.tarih < ? GROUP BY ad ORDER BY tutar DESC', array(t('Ortak, bütün personel'), $utc_bas, $utc_bit)) : array();
$turler = duzeltme_turleri();
$yontemler = odeme_turleri_hepsi();
$hedefler = hazirlama_yerleri();

if (girdi('disa') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="rapor-' . $bas . '-' . $bit . '.csv"');
    header('X-Content-Type-Options: nosniff');
    $c = fopen('php://output', 'w');
    fwrite($c, "\xEF\xBB\xBF");
    $yaz = function ($satir) use ($c) { fputcsv($c, array_map('csv_hucre_guvenli', $satir), ';', '"', ''); };
    $sayi = function ($n) { return number_format((float)$n, 2, ',', ''); };
    $yaz(array(t('Rapor'), $bas, $bit));
    $yaz(array(t('Kapanan adisyon'), $ozet['adisyon']));
    $yaz(array(t('Brüt satış'), $sayi($ozet['brut'])));
    $yaz(array(t('İndirim ve ikram'), $sayi($ozet['indirim'])));
    $yaz(array(t('Ek ücret'), $sayi($ozet['ek_ucret'])));
    $yaz(array(t('Net satış'), $sayi($ozet['net'])));
    $yaz(array());
    $yaz(array(t('Ödeme türü'), t('Adet'), t('Tutar')));
    foreach ($tahsilat as $s) $yaz(array($yontemler[$s['yontem']] ?? $s['yontem'], $s['adet'], $sayi($s['toplam'])));
    $yaz(array());
    $yaz(array(t('Ürün'), t('Porsiyon'), t('Hazırlama yeri'), t('Adet'), t('Brüt tutar')));
    foreach ($urunler as $u) $yaz(array($u['urun_adi'], (string)$u['porsiyon_adi'], $hedefler[$u['hedef']] ?? $u['hedef'], $u['adet'], $sayi($u['tutar'])));
    $yaz(array());
    $yaz(array(t('Personel'), t('Satış adedi'), t('Satış tutarı'), t('Hesap sayısı')));
    foreach ($garson_satis as $g) $yaz(array($g['ad'], $g['adet'], $sayi($g['tutar']), $g['adisyon']));
    $yaz(array());
    $yaz(array(t('İptal eden'), t('İptal adedi'), t('İptal tutarı')));
    foreach ($garson_iptal as $g) $yaz(array($g['ad'], $g['adet'], $sayi($g['tutar'])));
    $yaz(array());
    $yaz(array(t('Masa'), t('Hesap sayısı'), t('Ciro'), t('Ortalama süre (dakika)')));
    foreach ($masa_rapor as $m) $yaz(array($m['ad'], $m['adisyon'], $sayi($m['ciro']), $m['adisyon'] ? (int)round($m['sure'] / $m['adisyon']) : 0));
    $yaz(array());
    $yaz(array(t('Saat'), t('Sipariş sayısı')));
    foreach ($saatler as $sa => $adet) if ($adet) $yaz(array(sprintf('%02d:00', $sa), $adet));
    if ($bahsis) {
        $yaz(array());
        $yaz(array(t('Bahşiş'), t('Adet'), t('Tutar')));
        foreach ($bahsis as $b) $yaz(array($b['ad'], $b['adet'], $sayi($b['tutar'])));
    }
    fclose($c);
    exit;
}

panel_ust(t('Raporlar'));
echo '<form method="get" action="' . e(bag($dosya)) . '" class="form"><fieldset><legend>' . e(t('Dönem')) . '</legend>';
foreach ($donemler as $k => $ad) echo '<div class="alan onay"><input type="radio" id="d-' . e($k) . '" name="donem" value="' . e($k) . '"' . isaret($donem === $k) . '><label for="d-' . e($k) . '">' . e($ad) . '</label></div>';
echo '<div class="alan"><label for="d-bas">' . e(t('Başlangıç (seçtiğim tarihler için)')) . '</label><input type="date" id="d-bas" name="bas" value="' . e($bas) . '"></div>';
echo '<div class="alan"><label for="d-bit">' . e(t('Bitiş')) . '</label><input type="date" id="d-bit" name="bit" value="' . e($bit) . '"></div>';
echo '</fieldset><button type="submit" class="dugme birincil">' . e(t('Raporu göster')) . '</button></form>';

$aralik = $bas === $bit ? gun_yaz($bas) : t('%s ile %s arası', gun_yaz($bas), gun_yaz($bit));
if (!$siparis_var) {
    echo '<p class="mesaj mesaj-bilgi">' . e(t('Bu restoranda QR menüden sipariş kapalı (sadece QR menü). Satış raporları yalnızca sipariş açıkken oluşur.')) . '</p>';
} else {
echo '<section aria-labelledby="r-ozet"><h2 id="r-ozet">' . e(t('Özet: %s', $aralik)) . '</h2><ul>';
echo '<li>' . e(t('Kapanan adisyon: %d, misafir: %d', $ozet['adisyon'], $kisi)) . '</li>';
echo '<li>' . e(t('Brüt satış: %s', fiyat_yaz($ozet['brut']))) . '</li>';
echo '<li>' . e(t('İndirim ve ikram toplamı: %s', fiyat_yaz($ozet['indirim']))) . '</li>';
foreach ($tur_toplam as $tur => $tutar) if (abs($tutar) >= 0.005) echo '<li>' . e(t('%s: %s', $turler[$tur] ?? $tur, ($tutar < 0 ? t('eksi') . ' ' : '') . fiyat_yaz(abs($tutar)))) . '</li>';
echo '<li>' . e(t('Ek ücret: %s', fiyat_yaz($ozet['ek_ucret']))) . '</li>';
echo '<li><strong>' . e(t('Net satış: %s', fiyat_yaz($ozet['net']))) . '</strong></li>';
if ($ozet['adisyon']) echo '<li>' . e(t('Adisyon başına ortalama: %s', fiyat_yaz($ozet['net'] / $ozet['adisyon']))) . '</li>';
echo '</ul><p class="ipucu">' . e(t('Satışlar o dönemde kapanan adisyonlara göre hesaplanır. Tahsilat ise ödemenin alındığı ana göredir; açık masaların ara ödemeleri de tahsilata girer.')) . '</p>';
echo '<a class="dugme" href="' . e(bag($dosya . '?' . http_build_query(array('donem' => 'ozel', 'bas' => $bas, 'bit' => $bit, 'disa' => 'csv')))) . '" download>' . e(t('Raporu CSV olarak indir')) . '</a></section>';

echo '<section aria-labelledby="r-tahsilat"><h2 id="r-tahsilat">' . e(t('Ödeme türüne göre tahsilat')) . '</h2>';
if ($tahsilat) {
    $top = 0; echo '<ul>';
    foreach ($tahsilat as $s) { $top += $s['toplam']; echo '<li>' . e(t('%s: %s (%d ödeme)', $yontemler[$s['yontem']] ?? $s['yontem'], fiyat_yaz($s['toplam']), $s['adet'])) . '</li>'; }
    echo '<li><strong>' . e(t('Toplam tahsilat: %s', fiyat_yaz($top))) . '</strong></li></ul>';
} else echo '<p>' . e(t('Bu dönemde ödeme yok.')) . '</p>';
echo '</section>';

echo '<section aria-labelledby="r-iptal"><h2 id="r-iptal">' . e(t('İptaller')) . '</h2><ul>';
echo '<li>' . e(t('İptal edilen kalem: %d, tutarı %s', $iptaller['adet'], fiyat_yaz($iptaller['tutar']))) . '</li>';
echo '<li>' . e(t('İptal edilen ödeme: %d, tutarı %s', $odeme_iptal['adet'], fiyat_yaz($odeme_iptal['tutar']))) . '</li></ul>';
if (yetki_var('rapor')) { panel_dugmesi('mekan/kayitlar.php', t('İptal ve işlem kayıtlarını aç'), array('bas' => $bas, 'bit' => $bit), 'dugme kucuk'); }
echo '</section>';

echo '<section aria-labelledby="r-urun"><h2 id="r-urun">' . e(t('Ürün satışları')) . '</h2>';
if ($urunler) {
    echo '<ol>';
    foreach ($urunler as $u) echo '<li>' . e(t('%s: %d adet, %s', $u['urun_adi'] . ($u['porsiyon_adi'] ? ' (' . $u['porsiyon_adi'] . ')' : ''), $u['adet'], fiyat_yaz($u['tutar']))) . '</li>';
    echo '</ol>';
} else echo '<p>' . e(t('Bu dönemde satış yok.')) . '</p>';
echo '</section>';

echo '<section aria-labelledby="r-personel"><h2 id="r-personel">' . e(t('Personele göre tahsilat')) . '</h2>';
if ($personel) { echo '<ul>'; foreach ($personel as $p) echo '<li>' . e(t('%s: %s (%d ödeme)', $p['ad'], fiyat_yaz($p['toplam']), $p['adet'])) . '</li>'; echo '</ul>'; }
else echo '<p>' . e(t('Bu dönemde ödeme yok.')) . '</p>';
echo '</section>';

echo '<section aria-labelledby="r-garson"><h2 id="r-garson">' . e(t('Personele göre satış ve iptal')) . '</h2>';
if ($garson_satis) { echo '<ul>'; foreach ($garson_satis as $g) echo '<li>' . e(t('%s: %s satış, %d kalem, %d hesap', $g['ad'], fiyat_yaz($g['tutar']), $g['adet'], $g['adisyon'])) . '</li>'; echo '</ul>'; }
else echo '<p>' . e(t('Bu dönemde satış yok.')) . '</p>';
if ($garson_iptal) { echo '<h3>' . e(t('İptal edenler')) . '</h3><ul>'; foreach ($garson_iptal as $g) echo '<li>' . e(t('%s: %d kalem, %s', $g['ad'], $g['adet'], fiyat_yaz($g['tutar']))) . '</li>'; echo '</ul>'; }
echo '<p class="ipucu">' . e(t('Satış, siparişi sisteme giren personele yazılır; QR menüden verilen siparişler ayrı satırdadır.')) . '</p></section>';

echo '<section aria-labelledby="r-masa"><h2 id="r-masa">' . e(t('Masalara göre ciro ve süre')) . '</h2>';
if ($masa_rapor) {
    echo '<p>' . e(t('Ortalama masa süresi: %s', dakika_yaz($ort_masa_suresi))) . '</p><ul>';
    foreach ($masa_rapor as $m) echo '<li>' . e(t('%s: %s, %d hesap, ortalama %s', $m['ad'], fiyat_yaz($m['ciro']), $m['adisyon'], dakika_yaz($m['adisyon'] ? (int)round($m['sure'] / $m['adisyon']) : 0))) . '</li>';
    echo '</ul>';
} else echo '<p>' . e(t('Bu dönemde kapanan hesap yok.')) . '</p>';
echo '</section>';

echo '<section aria-labelledby="r-saat"><h2 id="r-saat">' . e(t('Saatlere göre yoğunluk')) . '</h2>';
$en_cok = max($saatler);
if ($en_cok) {
    echo '<ul>';
    foreach ($saatler as $sa => $adet) if ($adet) echo '<li>' . e(t('%s ile %s arası: %d sipariş', sprintf('%02d:00', $sa), sprintf('%02d:00', ($sa + 1) % 24), $adet) . ($adet === $en_cok ? ', ' . t('en yoğun saat') : '')) . '</li>';
    echo '</ul>';
} else echo '<p>' . e(t('Bu dönemde sipariş yok.')) . '</p>';
echo '</section>';

echo '<section aria-labelledby="r-hazir"><h2 id="r-hazir">' . e(t('Ortalama hazırlama süresi')) . '</h2>';
if ($hazirlama) {
    echo '<ul>';
    foreach ($hazirlama as $hz) echo '<li>' . e(t('%s: ortalama %s dakika, %d kalem', $hedefler[$hz['hedef']] ?? $hz['hedef'], number_format((float)$hz['ort'] / 60, 1, ',', ''), $hz['adet'])) . '</li>';
    echo '</ul>';
} else echo '<p>' . e(t('Bu dönemde hazırlanan kalem yok.')) . '</p>';
echo '<p class="ipucu">' . e(t('Süre, kalemin mutfağa ya da bara gönderildiği andan "hazır" işaretlendiği ana kadar ölçülür.')) . '</p></section>';

if (modul_acik('bahsis')) {
    echo '<section aria-labelledby="r-bahsis"><h2 id="r-bahsis">' . e(t('Bahşiş (hesaplara eklenmez)')) . '</h2>';
    if ($bahsis) { echo '<ul>'; foreach ($bahsis as $b) echo '<li>' . e(t('%s: %s (%d kayıt)', $b['ad'], fiyat_yaz($b['tutar']), $b['adet'])) . '</li>'; echo '</ul>'; }
    else echo '<p>' . e(t('Bu dönemde bahşiş kaydı yok.')) . '</p>';
    echo '</section>';
}
}

echo '<section aria-labelledby="r-diger"><h2 id="r-diger">' . e(t('Rezervasyon ve site')) . '</h2><ul>';
$rd = rezervasyon_durumlari();
foreach ($rez as $r) echo '<li>' . e(t('Rezervasyon, %s: %d (%d kişi)', $rd[$r['durum']] ?? $r['durum'], $r['adet'], $r['kisi'])) . '</li>';
if (!$rez) echo '<li>' . e(t('Bu dönemde rezervasyon yok.')) . '</li>';
echo '<li>' . e(t('Sitenin tekil ziyaretçi sayısı (günlük toplam): %d', $ziyaret)) . '</li></ul></section>';
panel_alt();
