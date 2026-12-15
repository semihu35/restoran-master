<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Bulunamadı (404) sayfası. Sitenin normal düzeniyle gelir ve ziyaretçiyi en çok aranan yerlere yönlendirir.
 * Yönlendirici HTTP 404 durumunu bu dosyayı yüklemeden önce gönderir.
 */
http_response_code(404);
header('X-Robots-Tag: noindex');
ust_bilgi(t('Sayfa bulunamadı'));
?>
<h1><?php echo e(t('Aradığın sayfayı bulamadık')); ?></h1>
<p><?php echo e(t('Adres yanlış yazılmış ya da sayfa kaldırılmış olabilir. Merak etme, aşağıdaki düğmelerle istediğin yere hemen ulaşabilirsin.')); ?></p>
<nav class="dugmeler" aria-label="<?php echo e(t('Önerilen sayfalar')); ?>">
  <?php gezinme_dugmesi('', t('Ana sayfa'), 'dugme birincil'); ?>
  <?php gezinme_dugmesi('menu', t('Menü')); ?>
  <?php if (modul_acik('rez_acik')) gezinme_dugmesi('rezervasyon', t('Rezervasyon yap')); ?>
  <?php if (modul_acik('iletisim_acik')) gezinme_dugmesi('iletisim', t('İletişim')); ?>
</nav>
<?php alt_bilgi();
