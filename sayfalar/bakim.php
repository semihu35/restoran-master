<?php
// Bakım ve güncelleme sırasında ziyaretçilere gösterilen sayfa.
http_response_code(503);
header('Retry-After: 900');
$metin = ayar_dil('bakim_metni') !== '' ? ayar_dil('bakim_metni') : t('Sitemizde kısa bir bakım çalışması var. Birazdan yeniden açılacak. Restoranımız açık; rezervasyon için bizi arayabilirsiniz.');
?>
<!DOCTYPE html>
<html lang="<?php echo e(aktif_dil()); ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e(t('Bakım çalışması') . ' - ' . ayar('site_adi', 'Restoran')); ?></title>
<link rel="stylesheet" href="<?php echo e(bag('varliklar/stil.css')); ?>"></head>
<body><main id="icerik" class="sarmal"><h1><?php echo e(ayar('site_adi', 'Restoran')); ?></h1><p><?php echo e($metin); ?></p>
<?php if (ayar('iletisim_telefon') !== ''): ?><p><?php echo e(t('Telefon')); ?>: <a href="tel:<?php echo e(preg_replace('/[^0-9+]/', '', ayar('iletisim_telefon'))); ?>"><?php echo e(ayar('iletisim_telefon')); ?></a></p><?php endif; ?>
<?php imza_bas(); ?></main></body></html>
