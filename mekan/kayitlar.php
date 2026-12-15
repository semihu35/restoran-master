<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * İptal ve işlem kayıtları. Yalnızca okunur: hiçbir rol, yönetici de dahil, kayıt silemez.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/kayitlar.php';
giris_zorunlu('rapor');

$bas = girdi('bas'); $bit = girdi('bit');
if (!is_string($bas) || !tarih_gecerli($bas)) $bas = (new DateTime(bugun()))->modify('-6 days')->format('Y-m-d');
if (!is_string($bit) || !tarih_gecerli($bit)) $bit = bugun();
if ($bit < $bas) { $t = $bas; $bas = $bit; $bit = $t; }
$utc_bas = yerelden_utc($bas . ' 00:00:00');
$utc_bit = yerelden_utc((new DateTime($bit))->modify('+1 day')->format('Y-m-d') . ' 00:00:00');
$adlar = islem_adlari();
$tur = girdi('tur');
if (!is_string($tur) || ($tur !== '' && !isset($adlar[$tur]))) $tur = '';
$gorunum = in_array(girdi('gorunum'), array('iptal', 'odeme', 'duzeltme', 'islem'), true) ? girdi('gorunum') : 'iptal';
$sayfa = max(1, sayi_girdisi('s', 1, 100000));

panel_ust(t('İptal ve işlem kayıtları'));
echo '<p>' . e(t('Kayıtlar yalnızca okunur, kimse silemez.')) . '</p>';
echo '<form method="get" action="' . e(bag($dosya)) . '" class="form">';
echo '<div class="alan"><label for="k-gorunum">' . e(t('Kayıt türü')) . '</label><select id="k-gorunum" name="gorunum">';
foreach (array('iptal' => t('İptal edilen kalemler'), 'odeme' => t('İptal edilen ödemeler'), 'duzeltme' => t('İndirim, ikram ve elle düzeltmeler'), 'islem' => t('Bütün işlem kaydı')) as $k => $ad)
    echo '<option value="' . e($k) . '"' . sec($gorunum, $k) . '>' . e($ad) . '</option>';
echo '</select></div>';
echo '<div class="alan"><label for="k-tur">' . e(t('İşlem, yalnızca bütün işlem kaydında')) . '</label><select id="k-tur" name="tur"><option value="">' . e(t('Hepsi')) . '</option>';
foreach ($adlar as $k => $ad) echo '<option value="' . e($k) . '"' . sec($tur, $k) . '>' . e($ad) . '</option>';
echo '</select></div>';
echo '<div class="alan"><label for="k-bas">' . e(t('Başlangıç')) . '</label><input type="date" id="k-bas" name="bas" value="' . e($bas) . '"></div>';
echo '<div class="alan"><label for="k-bit">' . e(t('Bitiş')) . '</label><input type="date" id="k-bit" name="bit" value="' . e($bit) . '"></div>';
echo '<button type="submit" class="dugme birincil">' . e(t('Göster')) . '</button></form>';

$adet = 100;
$ofset = ($sayfa - 1) * $adet;
if ($gorunum === 'iptal') {
    $baslik = t('İptal edilen kalemler');
    $liste = tum_satirlar("SELECT k.*, m.ad AS masa_adi, u.ad_soyad AS eden FROM siparis_kalemleri k JOIN adisyonlar a ON a.id = k.adisyon_id JOIN masalar m ON m.id = a.masa_id
                           LEFT JOIN kullanicilar u ON u.id = k.iptal_eden_id WHERE k.durum = 'iptal' AND k.iptal_tarih >= ? AND k.iptal_tarih < ? ORDER BY k.iptal_tarih DESC LIMIT $adet OFFSET $ofset", array($utc_bas, $utc_bit));
    $satir = function ($r) { return t('%s, %s: %d adet %s, %s. Neden: %s. İptal eden: %s', tarih_yaz($r['iptal_tarih']), $r['masa_adi'], $r['adet'], $r['urun_adi'] . ($r['porsiyon_adi'] ? ' (' . $r['porsiyon_adi'] . ')' : ''), fiyat_yaz($r['adet'] * $r['birim_fiyat']), $r['iptal_nedeni'] ?: '-', $r['eden'] ?: t('misafir ya da sistem')); };
} elseif ($gorunum === 'odeme') {
    $baslik = t('İptal edilen ödemeler');
    $liste = tum_satirlar("SELECT o.*, m.ad AS masa_adi, u.ad_soyad AS alan, i.ad_soyad AS eden FROM adisyon_odemeleri o JOIN adisyonlar a ON a.id = o.adisyon_id JOIN masalar m ON m.id = a.masa_id
                           LEFT JOIN kullanicilar u ON u.id = o.personel_id LEFT JOIN kullanicilar i ON i.id = o.iptal_eden_id
                           WHERE o.iptal = 1 AND o.iptal_tarih >= ? AND o.iptal_tarih < ? ORDER BY o.iptal_tarih DESC LIMIT $adet OFFSET $ofset", array($utc_bas, $utc_bit));
    $yontem = odeme_turleri_hepsi();
    $satir = function ($r) use ($yontem) { return t('%s, %s: %s %s ödeme iptal edildi. Alan: %s. Neden: %s. İptal eden: %s', tarih_yaz($r['iptal_tarih']), $r['masa_adi'], fiyat_yaz($r['tutar']), $yontem[$r['yontem']] ?? $r['yontem'], $r['alan'] ?: '-', $r['iptal_nedeni'] ?: '-', $r['eden'] ?: '-'); };
} elseif ($gorunum === 'duzeltme') {
    $baslik = t('İndirim, ikram ve elle düzeltmeler');
    $liste = tum_satirlar("SELECT d.*, m.ad AS masa_adi, u.ad_soyad AS yapan, i.ad_soyad AS eden, k.urun_adi, k.porsiyon_adi FROM duzeltmeler d JOIN adisyonlar a ON a.id = d.adisyon_id JOIN masalar m ON m.id = a.masa_id
                           LEFT JOIN kullanicilar u ON u.id = d.personel_id LEFT JOIN kullanicilar i ON i.id = d.iptal_eden_id LEFT JOIN siparis_kalemleri k ON k.id = d.kalem_id
                           WHERE d.tarih >= ? AND d.tarih < ? ORDER BY d.tarih DESC LIMIT $adet OFFSET $ofset", array($utc_bas, $utc_bit));
    $satir = function ($r) { $m = t('%s, %s: %s. Yapan: %s', tarih_yaz($r['tarih']), $r['masa_adi'], duzeltme_metni($r), $r['yapan'] ?: '-');
        if ($r['iptal']) $m .= '. ' . t('Geri alındı: %s, %s, neden: %s', tarih_yaz($r['iptal_tarih']), $r['eden'] ?: '-', $r['iptal_nedeni'] ?: '-');
        return $m; };
} else {
    $baslik = t('İşlem kaydı');
    $kosul = 'tarih >= ? AND tarih < ?'; $p = array($utc_bas, $utc_bit);
    if ($tur !== '') { $kosul .= ' AND islem = ?'; $p[] = $tur; }
    $liste = tum_satirlar("SELECT * FROM islem_kaydi WHERE $kosul ORDER BY id DESC LIMIT $adet OFFSET $ofset", $p);
    $satir = function ($r) use ($adlar) { return t('%s, %s: %s', tarih_yaz($r['tarih']), $r['kullanici_adi'] ?: t('sistem'), ($adlar[$r['islem']] ?? $r['islem']) . ($r['ayrinti'] ? ', ' . $r['ayrinti'] : '')); };
}
echo '<section aria-labelledby="k-liste"><h2 id="k-liste">' . e($baslik . ', ' . ($bas === $bit ? gun_yaz($bas) : t('%s ile %s arası', gun_yaz($bas), gun_yaz($bit)))) . '</h2>';
if ($liste) {
    echo '<ol start="' . ($ofset + 1) . '">';
    foreach ($liste as $r) echo '<li>' . e($satir($r)) . '</li>';
    echo '</ol>';
} else echo '<p>' . e(t('Bu aralıkta kayıt yok.')) . '</p>';
$ortak = array('gorunum' => $gorunum, 'tur' => $tur, 'bas' => $bas, 'bit' => $bit);
echo '<div class="dugmeler">';
if ($sayfa > 1) panel_dugmesi($dosya, t('Önceki 100 kayıt'), $ortak + array('s' => $sayfa - 1));
if (count($liste) === $adet) panel_dugmesi($dosya, t('Sonraki 100 kayıt'), $ortak + array('s' => $sayfa + 1));
echo '</div></section>';
panel_alt();
