<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Yazdırma sayfaları (80 mm fiş yazıcıya uygun):
 *  tur=fis     mutfak ya da bar fişi (siparis, hedef)
 *  tur=hesap   misafire verilen hesap fişi (adisyon). Bilgi fişidir, mali değeri yoktur.
 *  tur=oturum  oturum QR fişi: masa adı, oturuma özel QR kod ve masa kodu (adisyon)
 */
require_once __DIR__ . '/ortak.php';
$k = giris_zorunlu();
$tur = girdi('tur');
$govde = '';
$baslik = '';
$site = ayar('site_adi', 'Restoran');

if ($tur === 'fis') {
    $hedef = in_array(girdi('hedef'), array('mutfak', 'bar'), true) ? girdi('hedef') : 'mutfak';
    if (!yetki_var($hedef) && !yetki_var('siparis')) { yetkisiz_kaydet($hedef); http_response_code(403); exit(e(t('Bu işlem için yetkin yok.'))); }
    $s = tek_satir('SELECT s.*, m.ad AS masa_adi FROM siparisler s JOIN masalar m ON m.id = s.masa_id WHERE s.id = ?', array(sayi_girdisi('siparis')));
    if (!$s) { http_response_code(404); exit(e(t('Sipariş bulunamadı.'))); }
    $kalemler = tum_satirlar("SELECT * FROM siparis_kalemleri WHERE siparis_id = ? AND hedef = ? AND durum <> 'iptal' ORDER BY id", array($s['id'], $hedef));
    $baslik = ($hedef === 'bar' ? t('Bar fişi') : t('Mutfak fişi')) . ', ' . $s['masa_adi'];
    $govde .= '<h1>' . e($s['masa_adi']) . '</h1><p>' . e(t('Sipariş %s, %s', '#' . $s['id'], tarih_yaz($s['tarih']))) . '</p><ul class="fis-kalemleri buyuk">';
    foreach ($kalemler as $x) {
        $govde .= '<li><strong>' . e($x['adet'] . ' x ' . $x['urun_adi']) . '</strong>';
        if ($x['porsiyon_adi'] && $x['porsiyon_adi'] !== 'Porsiyon') $govde .= ', ' . e($x['porsiyon_adi']);
        if ($x['secenekler']) $govde .= '<br>' . e($x['secenekler']);
        if ($x['notu']) $govde .= '<br><em>' . e(t('Not: %s', $x['notu'])) . '</em>';
        $govde .= '</li>';
    }
    $govde .= '</ul>';
    if ($s['notu']) $govde .= '<p><em>' . e(t('Sipariş notu: %s', $s['notu'])) . '</em></p>';
    if (!$kalemler) $govde .= '<p>' . e(t('Bu siparişte bu bölüme ait kalem yok.')) . '</p>';
} elseif ($tur === 'hesap' || $tur === 'oturum') {
    if (yetki_yok_mu('siparis')) { http_response_code(403); exit(e(t('Bu işlem için yetkin yok.'))); }
    $a = adisyon_getir(sayi_girdisi('adisyon'));
    if (!$a) { http_response_code(404); exit(e(t('Adisyon bulunamadı.'))); }
    if ($tur === 'hesap') {
        $h = adisyon_hesap($a['id']);
        $baslik = t('Hesap fişi') . ', ' . $a['masa_adi'];
        $govde .= '<h1>' . e($site) . '</h1><p>' . e($a['masa_adi'] . ', ' . tarih_yaz($a['acilis'])) . '</p><ul class="fis-kalemleri">';
        foreach (tum_satirlar("SELECT k.* FROM siparis_kalemleri k JOIN siparisler s ON s.id = k.siparis_id WHERE k.adisyon_id = ? AND k.durum <> 'iptal' AND s.durum = 'aktif' ORDER BY k.id", array($a['id'])) as $x) {
            $metin = $x['adet'] . ' x ' . $x['urun_adi'] . ($x['porsiyon_adi'] && $x['porsiyon_adi'] !== 'Porsiyon' ? ', ' . $x['porsiyon_adi'] : '') . ($x['secenekler'] ? ' (' . $x['secenekler'] . ')' : '');
            $govde .= '<li><span>' . e($metin) . '</span> <span class="tutar">' . e(fiyat_yaz($x['birim_fiyat'] * $x['adet'])) . '</span></li>';
        }
        $govde .= '</ul><ul class="fis-toplam"><li>' . e(t('Ara toplam: %s', fiyat_yaz($h['brut']))) . '</li>';
        foreach (adisyon_duzeltmeleri($a['id']) as $d) if (!$d['iptal']) $govde .= '<li>' . e(duzeltme_metni($d)) . '</li>';
        $govde .= '<li><strong>' . e(t('Toplam: %s', fiyat_yaz($h['toplam']))) . '</strong></li>';
        if ($h['odenen'] > 0) $govde .= '<li>' . e(t('Ödenen: %s', fiyat_yaz($h['odenen']))) . '</li><li><strong>' . e(t('Kalan: %s', fiyat_yaz($h['kalan']))) . '</strong></li>';
        $govde .= '</ul><p class="kucuk">' . e(t('Bilgi fişidir, mali değeri yoktur.')) . '</p>';
        if (ayar('fis_alt_yazisi') !== '') $govde .= '<p class="kucuk">' . e(ayar('fis_alt_yazisi')) . '</p>';
    } else {
        if ($a['durum'] !== 'acik' || empty($a['qr_anahtar'])) { http_response_code(410); exit(e(t('Bu masa oturumu kapanmış.'))); }
        $masa = masa_getir($a['masa_id']);
        $baslik = t('Oturum fişi') . ', ' . $a['masa_adi'];
        $govde .= '<h1>' . e($site) . '</h1><p class="buyuk">' . e($a['masa_adi']) . '</p>';
        $govde .= '<div class="qr-kutusu">' . qr_svg(oturum_qr_adresi($masa, $a), t('%s için oturum QR kodu', $a['masa_adi'])) . '</div>';
        $govde .= '<p>Menü ve sipariş için QR kodu okutun.<br lang="en">Scan the QR code for the menu and ordering.</p>';
        if (qr_guvenlik() === 'pin' && $a['pin']) $govde .= '<p class="buyuk">Masa kodu / Table code: ' . e(pin_okunur($a['pin'])) . '</p>';
        $govde .= '<p class="kucuk">Bu fiş yalnızca bu masa oturumunda geçerlidir.<br lang="en">This slip is valid only for this table session.</p>';
    }
} else {
    http_response_code(400);
    exit(e(t('Geçersiz istek.')));
}
?>
<!DOCTYPE html>
<html lang="<?php echo e(aktif_dil()); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo e($baslik); ?></title>
<link rel="stylesheet" href="<?php echo e(bag('varliklar/stil.css')); ?>?s=<?php echo e(KOD_SURUMU); ?>">
</head>
<body class="fis">
<main>
<?php echo $govde; ?>
<p class="yazdirma-dugmesi"><button type="button" class="dugme birincil" data-yazdir><?php echo e(t('Yazdır')); ?></button></p>
</main>
<script src="<?php echo e(bag('varliklar/yazdir.js')); ?>?s=<?php echo e(KOD_SURUMU); ?>"></script>
</body>
</html>
