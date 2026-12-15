<?php
// Değerlendirmeler. Yeni yorumlar yönetici onaylayınca yayınlanır.
if (!modul_acik('yorumlar_acik')) { http_response_code(404); require __DIR__ . '/bulunamadi.php'; exit; }

if (post_mu()) {
    if (!csrf_gecerli()) sonuc_ver(t('Oturum doğrulaması başarısız. Formu tekrar gönder.'), 'yorumlar', array(), '', array(), false);
    if (tuzak_dolu_mu()) rota_yonlendir('yorumlar');
    $ad = girdi_metin('ad', 60);
    $puan = (int)girdi('puan');
    $metin = girdi_metin('metin', 1000);
    if (trim($ad) === '') sonuc_ver(t('Adını yaz.'), 'yorumlar', array(), 'yorum-ad', array(), false);
    if ($puan < 1 || $puan > 5) sonuc_ver(t('1 ile 5 arasında bir puan seç.'), 'yorumlar', array(), 'puan-5', array(), false);
    if (mb_strlen(trim($metin)) < 5) sonuc_ver(t('Birkaç kelimeyle deneyimini yaz.'), 'yorumlar', array(), 'yorum-metin', array(), false);
    if (sinir_asildi('yorum:' . ip_adresi(), 3, 86400)) sonuc_ver(t('Bugün yeterince değerlendirme gönderdin. Teşekkürler!'), 'yorumlar', array(), '', array(), false);
    sinir_kaydet('yorum:' . ip_adresi());
    sorgu('INSERT INTO yorumlar (ad, puan, metin, tarih, onayli, ip) VALUES (?, ?, ?, UTC_TIMESTAMP(), 0, ?)', array(trim($ad), $puan, trim($metin), ip_adresi()));
    sonuc_ver(t('Değerlendirmen alındı. Onaylandıktan sonra yayınlanacak. Teşekkürler!'), 'yorumlar');
}

$sayfa = max(1, sayi_girdisi('s', 1, 100000));
$adet = 20;
$toplam = (int)tek_deger('SELECT COUNT(*) FROM yorumlar WHERE onayli = 1');
$ort = (float)tek_deger('SELECT COALESCE(AVG(puan), 0) FROM yorumlar WHERE onayli = 1');
$liste = tum_satirlar('SELECT * FROM yorumlar WHERE onayli = 1 ORDER BY id DESC LIMIT ' . $adet . ' OFFSET ' . (($sayfa - 1) * $adet));
ust_bilgi(t('Değerlendirmeler'), t('%s hakkında misafir değerlendirmeleri.', ayar('site_adi', 'Restoran')));
?>
<h1><?php echo e(t('Değerlendirmeler')); ?></h1>
<?php if ($toplam): ?>
<p><?php echo e(t('Ortalama puan: 5 üzerinden %s, %d değerlendirme.', number_format($ort, 1, aktif_dil() === 'tr' ? ',' : '.', ''), $toplam)); ?></p>
<ul class="yorum-listesi">
<?php foreach ($liste as $y): ?>
  <li>
    <h2 class="yorum-baslik"><?php echo e(t('%s, 5 üzerinden %d puan', $y['ad'], $y['puan'])); ?></h2>
    <p class="kucuk"><?php echo e(gun_yaz(yerel_zaman($y['tarih'])->format('Y-m-d'))); ?></p>
    <p><?php echo nl2br(e($y['metin'])); ?></p>
    <?php if ($y['yanit']): ?><p class="yanit"><?php echo e(t('Restoranın yanıtı')); ?>: <?php echo nl2br(e($y['yanit'])); ?></p><?php endif; ?>
  </li>
<?php endforeach; ?>
</ul>
<?php if ($toplam > $sayfa * $adet || $sayfa > 1): ?>
<div class="dugmeler">
  <?php if ($sayfa > 1) gezinme_dugmesi('yorumlar', t('Önceki sayfa'), 'dugme', array('s' => $sayfa - 1)); ?>
  <?php if ($toplam > $sayfa * $adet) gezinme_dugmesi('yorumlar', t('Sonraki sayfa'), 'dugme', array('s' => $sayfa + 1)); ?>
</div>
<?php endif; ?>
<?php else: ?>
<p><?php echo e(t('Henüz değerlendirme yok. İlk değerlendirmeyi sen yaz.')); ?></p>
<?php endif; ?>
<section class="kutu" aria-labelledby="yorum-yaz">
  <h2 id="yorum-yaz"><?php echo e(t('Değerlendirme yaz')); ?></h2>
  <form method="post" action="<?php echo e(yol_bagi('yorumlar')); ?>" class="form">
    <?php echo csrf_alan(); echo tuzak_alani(); ?>
    <div class="alan">
      <label for="yorum-ad"><?php echo e(t('Adın')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
      <input type="text" id="yorum-ad" name="ad" maxlength="60" required autocomplete="given-name">
    </div>
    <fieldset>
      <legend><?php echo e(t('Puanın')); ?> (<?php echo e(t('zorunlu')); ?>)</legend>
      <?php for ($i = 5; $i >= 1; $i--): ?>
      <div class="secim"><input type="radio" name="puan" id="puan-<?php echo $i; ?>" value="<?php echo $i; ?>" required>
        <label for="puan-<?php echo $i; ?>"><?php echo e(t('%d üzerinden 5', $i)); ?></label></div>
      <?php endfor; ?>
    </fieldset>
    <div class="alan">
      <label for="yorum-metin"><?php echo e(t('Deneyimin')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
      <textarea id="yorum-metin" name="metin" rows="5" maxlength="1000" required></textarea>
    </div>
    <button type="submit" class="dugme birincil"><?php echo e(t('Değerlendirmeyi gönder')); ?></button>
  </form>
</section>
<?php alt_bilgi();
