<?php
// Masadaki misafirin sepeti.
$oturum = masa_oturumu();
if (!$oturum || qr_kipi() === 'kapali') rota_yonlendir('menu');
$engel = masa_siparis_engeli($oturum);
$s = sepet_ayrintili();
ust_bilgi(t('Sepetim'));
?>
<h1><?php echo e(t('Sepetim')); ?></h1>
<?php if ($engel !== '' && $engel !== masa_cagri_engeli($oturum['masa'], 'garson')): ?><p class="mesaj mesaj-uyari"><?php echo e($engel); ?></p><?php endif; ?>
<?php masa_pin_formu_bas($oturum); ?>
<?php if (!$s['satirlar']): ?>
<p><?php echo e(t('Sepetin boş. Menüden ürün ekleyebilirsin.')); ?></p>
<div class="dugmeler"><?php gezinme_dugmesi('menu', t('Menüye dön'), 'dugme birincil'); ?></div>
<?php else: ?>
<form method="post" action="<?php echo e(yol_bagi('masa-islem')); ?>" id="sepet-formu">
  <?php echo csrf_alan(); ?>
  <input type="hidden" name="islem" value="sepet-guncelle">
  <ul class="sepet-listesi">
  <?php foreach ($s['satirlar'] as $i => $r):
      $ad = cift($r['urun'], 'ad') . (porsiyon_adi_goster($r['porsiyon']) !== '' ? ', ' . porsiyon_adi_goster($r['porsiyon']) : '');
      if ($r['secenekler']) $ad .= ' (' . implode(', ', $r['secenekler']) . ')'; ?>
    <li>
      <h2 class="sepet-urun"><?php echo e($ad); ?></h2>
      <p><?php echo e(t('Birim fiyat: %s. Tutar: %s.', fiyat_yaz($r['birim']), fiyat_yaz($r['tutar']))); ?></p>
      <?php if ($r['not'] !== ''): ?><p><?php echo e(t('Not') . ': ' . $r['not']); ?></p><?php endif; ?>
      <?php if ($r['engel'] !== ''): ?><p class="mesaj mesaj-hata"><?php echo e($r['engel']); ?></p><?php endif; ?>
      <div class="alan alan-kisa">
        <label for="adet-<?php echo $i; ?>"><?php echo e(t('Adet: %s', cift($r['urun'], 'ad'))); ?></label>
        <input type="number" id="adet-<?php echo $i; ?>" name="adet[<?php echo e($r['anahtar']); ?>]" value="<?php echo (int)$r['adet']; ?>" min="0" max="20" inputmode="numeric">
      </div>
    </li>
  <?php endforeach; ?>
  </ul>
  <p class="toplam"><?php echo e(t('Sepet toplamı: %s', fiyat_yaz($s['toplam']))); ?></p>
  <p class="kucuk"><?php echo e(t('Bir ürünü çıkarmak için adedini 0 yapıp sepeti güncelle.')); ?></p>
  <button type="submit" class="dugme"><?php echo e(t('Sepeti güncelle')); ?></button>
</form>
<?php if ($engel === ''): ?>
<form method="post" action="<?php echo e(yol_bagi('masa-islem')); ?>" class="siparis-ver-formu">
  <?php echo csrf_alan(); ?>
  <input type="hidden" name="islem" value="siparis-ver">
  <div class="alan">
    <label for="genel-not"><?php echo e(t('Mutfağa notun, isteğe bağlı')); ?></label>
    <textarea id="genel-not" name="genel_not" rows="2" maxlength="300"></textarea>
  </div>
  <button type="submit" class="dugme birincil"><?php echo e(t('Siparişi gönder, toplam %s', fiyat_yaz($s['toplam']))); ?></button>
</form>
<?php endif; ?>
<div class="dugmeler"><?php gezinme_dugmesi('menu', t('Menüye dön, ürün ekle')); ?></div>
<?php endif;
alt_bilgi();
