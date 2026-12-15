<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Panelde bulunamayan adresler için 404 sayfası. Sunucu kuralı (.htaccess) panel altındaki
 * olmayan adresleri buraya yollar. Giriş yapılmamışsa giriş sayfasına dönüş önerilir.
 */
require __DIR__ . '/ortak.php';
http_response_code(404);
$k = oturum_kullanici();
panel_ust(t('Sayfa bulunamadı'), 'panel');
?>
<p><?php echo e(t('Panelde böyle bir sayfa yok. Adres yanlış yazılmış ya da sayfa kaldırılmış olabilir.')); ?></p>
<div class="dugmeler">
  <?php if ($k): panel_dugmesi(rol_ana_sayfasi($k['rol']), t('Panele dön'), array(), 'dugme birincil');
        else: panel_dugmesi('mekan/giris.php', t('Giriş sayfasına git'), array(), 'dugme birincil'); endif; ?>
  <a class="dugme" href="<?php echo e(bag('')); ?>"><?php echo e(t('Siteye dön')); ?></a>
</div>
<?php panel_alt();
