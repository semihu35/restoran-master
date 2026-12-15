<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Misafirin bu oturumda verdiği siparişler. Her siparişin altında istasyon özeti
 * ("Bar: hazır, Mutfak: hazırlanıyor") ve kalemlerin kendi durumu görünür. Sayfa açıkken
 * durum değişince ekran okuyucu duyurur; her şey servis edilince ya da sekme gizlenince yoklama durur.
 */
$oturum = masa_oturumu();
if (!$oturum || qr_kipi() === 'kapali') rota_yonlendir('menu');
$veri = misafir_siparis_durumu($oturum);
$hesap = $oturum['adisyon'] ? adisyon_hesap($oturum['adisyon']) : null;
$kalem_durum = kalem_durumlari();
ust_bilgi(t('Siparişlerim'));
?>
<h1><?php echo e(t('Siparişlerim')); ?></h1>
<?php if (!$veri['siparisler']): ?>
<p><?php echo e(t('Bu masadan henüz sipariş vermedin.')); ?></p>
<?php else: ?>
<p><?php echo e(t('Bu sayfa açıkken siparişinin durumu değişince sana haber verilir.')); ?></p>
<ul class="siparis-durumlari" id="siparis-durumlari" data-adres="<?php echo e(bag('api/siparis-durum.php')); ?>"
    data-damga="<?php echo e($veri['damga']); ?>" data-bitti="<?php echo $veri['bitti'] ? 'evet' : 'hayir'; ?>">
<?php foreach ($veri['siparisler'] as $s): ?>
  <li data-siparis="<?php echo (int)$s['id']; ?>">
    <h2><?php echo e(t('Sipariş %s, %s', '#' . $s['id'], $s['saat'])); ?></h2>
    <p><?php echo e(t('Durum')); ?>: <span class="siparis-ozeti"><?php echo e($s['ozet']); ?></span></p>
    <ul>
    <?php foreach ($s['kalemler'] as $k): ?>
      <li data-kalem="<?php echo (int)$k['id']; ?>"><?php echo e($k['metin']); ?>: <span class="kalem-durumu"><?php echo e($kalem_durum[$k['durum']]); ?></span></li>
    <?php endforeach; ?>
    </ul>
  </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
<?php if ($hesap && $hesap['toplam'] > 0): ?>
<section class="kutu" aria-labelledby="hesap-baslik">
  <h2 id="hesap-baslik"><?php echo e(t('Masanın hesabı')); ?></h2>
  <p><?php echo e(t('Toplam: %s', fiyat_yaz($hesap['toplam']))); ?><?php if ($hesap['odenen'] > 0) echo e('. ' . t('Ödenen: %s. Kalan: %s.', fiyat_yaz($hesap['odenen']), fiyat_yaz($hesap['kalan']))); ?></p>
  <p class="kucuk"><?php echo e(t('Ödemeyi masada garsonumuza yapabilirsin.')); ?></p>
</section>
<?php endif; ?>
<div class="dugmeler"><?php gezinme_dugmesi('menu', t('Menüye dön'), 'dugme birincil'); ?></div>
<?php alt_bilgi();
