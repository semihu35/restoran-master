<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Masaların sabit QR kodları: ekranda listelenir, tek tek ya da hepsi birlikte yazdırılır.
 * Bir masanın kodu yenilenirse eski çıktı geçersiz olur (kopyalanan ya da fotoğrafı çekilen kod için).
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/qr-kodlari.php';
giris_zorunlu('qr');

if (panel_post_denetle($dosya)) {
    panel_izin('qr', $dosya);
    if (girdi('islem') !== 'yenile') panel_hata(t('Geçersiz işlem.'), $dosya);
    $m = masa_getir(sayi_girdisi('masa'));
    if (!$m) panel_hata(t('Masa bulunamadı.'), $dosya);
    sorgu('UPDATE masalar SET kod = ? WHERE id = ?', array(yeni_masa_kodu(), $m['id']));
    islem_kaydet('qr', $m['ad']);
    panel_sonuc(t('%s için yeni QR kodu oluşturuldu. Eski çıktı artık çalışmaz; yenisini yazdırıp masaya koy.', $m['ad']), $dosya, '', array('yenile' => true));
}

$tek = sayi_girdisi('masa');
$masalar = $tek ? tum_satirlar('SELECT * FROM masalar WHERE id = ? AND aktif = 1', array($tek)) : tum_satirlar('SELECT * FROM masalar WHERE aktif = 1 ORDER BY sira, ad');
$site = ayar('site_adi', 'Restoran');

if (girdi('cikti') === '1') {
    // Yalnızca kartlardan oluşan yazdırma sayfası
    ?>
<!DOCTYPE html>
<html lang="<?php echo e(aktif_dil()); ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title><?php echo e(t('QR kodları') . ' - ' . $site); ?></title>
<link rel="stylesheet" href="<?php echo e(bag('varliklar/stil.css')); ?>?s=<?php echo e(KOD_SURUMU); ?>"></head>
<body class="qr-ciktisi"><main>
<h1 class="gorunmez"><?php echo e(t('QR kodları')); ?></h1>
<p class="yazdirma-dugmesi"><button type="button" class="dugme birincil" data-yazdir="elle"><?php echo e(t('Yazdır')); ?></button></p>
<?php
$siparis = siparis_acik_mi() && modul_acik('qr_siparis');
$cagri = modul_acik('garson_cagri');
if ($siparis && $cagri) { $kart_tr = 'Menü, sipariş ve garson çağırmak için okutun.'; $kart_en = 'Scan for the menu, ordering and calling the waiter.'; }
elseif ($siparis) { $kart_tr = 'Menü ve sipariş için okutun.'; $kart_en = 'Scan for the menu and ordering.'; }
elseif ($cagri) { $kart_tr = 'Menü ve garson çağırmak için okutun.'; $kart_en = 'Scan for the menu and calling the waiter.'; }
else { $kart_tr = 'Menü için okutun.'; $kart_en = 'Scan for the menu.'; }
?>
<div class="qr-kartlari">
<?php foreach ($masalar as $m): ?>
  <section class="qr-karti">
    <p class="qr-site"><?php echo e($site); ?></p>
    <h2><?php echo e($m['ad']); ?></h2>
    <?php echo qr_svg(masa_adresi($m), t('%s için QR kod', $m['ad'])); ?>
    <p><?php echo e($kart_tr); ?></p>
    <p lang="en"><?php echo e($kart_en); ?></p>
  </section>
<?php endforeach; ?>
</div></main>
<script src="<?php echo e(bag('varliklar/yazdir.js')); ?>?s=<?php echo e(KOD_SURUMU); ?>"></script>
</body></html>
<?php
    exit;
}

panel_ust(t('QR kodları'));
if (!siparis_acik_mi()) {
    echo '<p>' . e(t('Sadece QR menü kullanımı açık: misafir kodu okutunca o masanın menüsü açılır. Sipariş, masa oturumu ve PIN yoktur.')) . (modul_acik('garson_cagri') ? ' ' . e(t('Garson çağırma açık; aynı masadan beş dakikada en fazla bir çağrı gelir.')) : '') . '</p>';
} else {
    echo '<p>' . e(t('Her masanın kendi QR kodu vardır. Misafir kodu okutunca menü açılır; masa açıksa sipariş verebilir ve garson çağırabilir.')) . '</p>';
    $kipler = qr_guvenlik_kipleri();
    echo '<p>' . e(t('Masa güvenliği: %s.', $kipler[qr_guvenlik()])) . ' ';
    if (yetki_var('ayar')) panel_dugmesi('mekan/ayarlar.php', t('Değiştir'), array('sekme' => 'siparis'), 'dugme kucuk');
    echo '</p>';
}
echo '<div class="dugmeler"><a class="dugme birincil" href="' . e(bag('mekan/qr-kodlari.php?cikti=1')) . '" target="_blank" rel="noopener">' . e(t('Bütün QR kodlarını yazdır')) . '<span class="gorunmez"> ' . e(t('(yeni pencerede açılır)')) . '</span></a></div>';
echo '<ul class="qr-listesi">';
foreach ($masalar as $m) {
    echo '<li><h2>' . e($m['ad']) . '</h2>' . qr_svg(masa_adresi($m), t('%s için QR kod', $m['ad'])) . '<div class="dugmeler">';
    echo '<a class="dugme" href="' . e(bag('mekan/qr-kodlari.php?cikti=1&masa=' . (int)$m['id'])) . '" target="_blank" rel="noopener">' . e(t('Yalnızca bu masayı yazdır')) . '<span class="gorunmez"> ' . e(t('(yeni pencerede açılır)')) . '</span></a>';
    panel_islem($dosya, 'yenile', t('Kodu yenile'), array('masa' => $m['id']), 'dugme', t('%s için yeni kod oluşturulsun mu? Masadaki eski çıktı çalışmaz hale gelir.', $m['ad']));
    echo '</div></li>';
}
echo '</ul>';
if (!$masalar) echo '<p>' . e(t('Henüz masa yok. Masaları Masalar sayfasından ekleyebilirsin.')) . '</p>';
panel_alt();
