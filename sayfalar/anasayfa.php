<?php
// Ana sayfa: bugün açık mıyız, günün menüsü ve kampanyalar, öne çıkan düğmeler, son değerlendirmeler.
$bugun = bugun();
$gun = gunun_saatleri($bugun);
$kampanyalar = tum_satirlar('SELECT * FROM kampanyalar WHERE aktif = 1 AND (baslangic IS NULL OR baslangic <= ?) AND (bitis IS NULL OR bitis >= ?) ORDER BY tur DESC, sira, id DESC', array($bugun, $bugun));
$yorumlar = modul_acik('yorumlar_acik') ? tum_satirlar('SELECT * FROM yorumlar WHERE onayli = 1 ORDER BY id DESC LIMIT 3') : array();
$ortalama = $yorumlar ? tek_satir('SELECT AVG(puan) AS ort, COUNT(*) AS adet FROM yorumlar WHERE onayli = 1') : null;

ust_bilgi('', ayar_dil('site_aciklamasi'));
?>
<h1><?php echo e(ayar_dil('karsilama_basligi') !== '' ? ayar_dil('karsilama_basligi') : ayar('site_adi', 'Restoran')); ?></h1>
<?php if (ayar_dil('karsilama_metni') !== '') icerik_bas(ayar_dil('karsilama_metni'), 'markdown'); ?>

<section class="kutu" aria-labelledby="bugun-baslik">
  <h2 id="bugun-baslik"><?php echo e(t('Bugün')); ?></h2>
  <?php if (!empty($gun['acik'])): ?>
    <p><?php echo e(t('Bugün açığız: %s - %s.', $gun['ac'], $gun['kapa'])); ?><?php echo restoran_acik_mi() ? ' ' . e(t('Şu an açığız.')) : ' ' . e(t('Şu an kapalıyız.')); ?></p>
  <?php else: ?>
    <p><?php echo e(t('Bugün kapalıyız.')); ?><?php if (!empty($gun['neden'])) echo ' ' . e($gun['neden']); ?></p>
  <?php endif; ?>
  <div class="dugmeler">
    <?php gezinme_dugmesi('menu', t('Menüyü gör'), 'dugme birincil'); ?>
    <?php if (rezervasyon_acik_mi()) gezinme_dugmesi('rezervasyon', t('Rezervasyon yap')); ?>
    <?php gezinme_dugmesi('iletisim', t('Adres ve iletişim')); ?>
  </div>
</section>

<?php if ($kampanyalar): ?>
<section class="kutu" aria-labelledby="kampanya-baslik">
  <h2 id="kampanya-baslik"><?php echo e(t('Günün menüsü ve kampanyalar')); ?></h2>
  <?php foreach ($kampanyalar as $k): ?>
  <article class="kampanya" aria-labelledby="kampanya-<?php echo (int)$k['id']; ?>">
    <h3 id="kampanya-<?php echo (int)$k['id']; ?>"><?php echo e(($k['tur'] === 'gunun_menusu' ? t('Günün menüsü') . ': ' : '') . cift($k, 'baslik')); ?></h3>
    <?php if (cift($k, 'metin') !== '') echo '<p>' . nl2br(e(cift($k, 'metin'))) . '</p>'; ?>
    <?php if ($k['bitis']): ?><p class="kucuk"><?php echo e(t('Son gün: %s', gun_yaz($k['bitis']))); ?></p><?php endif; ?>
  </article>
  <?php endforeach; ?>
</section>
<?php endif; ?>

<?php if ($yorumlar): ?>
<section class="kutu" aria-labelledby="yorum-baslik">
  <h2 id="yorum-baslik"><?php echo e(t('Misafirlerimiz ne diyor?')); ?></h2>
  <p><?php echo e(t('Ortalama puan: 5 üzerinden %s, %d değerlendirme.', number_format((float)$ortalama['ort'], 1, aktif_dil() === 'tr' ? ',' : '.', ''), (int)$ortalama['adet'])); ?></p>
  <ul class="yorum-listesi">
  <?php foreach ($yorumlar as $y): ?>
    <li><p><?php echo e(t('%s, 5 üzerinden %d puan', $y['ad'], $y['puan'])); ?></p><p><?php echo nl2br(e($y['metin'])); ?></p></li>
  <?php endforeach; ?>
  </ul>
  <?php gezinme_dugmesi('yorumlar', t('Tüm değerlendirmeler')); ?>
</section>
<?php endif;
alt_bilgi(restoran_json_ld(false));
