<?php
// Menü sayfası. QR kodu okutan misafir buradan sipariş verir.
$oturum = masa_oturumu();
$engel = $oturum && siparis_acik_mi() ? masa_siparis_engeli($oturum) : '';
// Üstteki masa çubuğu aynı uyarıyı zaten gösteriyorsa tekrar okunmasın.
$engel_goster = $oturum && $engel !== masa_cagri_engeli($oturum['masa'], 'garson');
ust_bilgi(t('Menü'), t('%s menüsü: yemekler, içecekler, porsiyonlar, fiyatlar ve alerjen bilgileri.', ayar('site_adi', 'Restoran')));
?>
<h1><?php echo e(t('Menü')); ?></h1>
<?php if ($oturum && qr_kipi() !== 'kapali'): ?>
  <?php if ($engel !== '' && $engel_goster): ?><p class="mesaj mesaj-uyari"><?php echo e($engel); ?></p><?php endif; ?><?php if ($engel !== ''): ?><?php masa_pin_formu_bas($oturum); ?>
  <?php else: ?><p><?php echo e(t('Ürünü genişletip sepete ekleyebilirsin. Sepetini gönderdiğinde sipariş mutfağa iletilir.')); ?></p><?php endif; ?>
<?php endif; ?>
<?php menu_listesi_bas($oturum && qr_kipi() !== 'kapali' && $engel === '');
alt_bilgi(restoran_json_ld(true));
