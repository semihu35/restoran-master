<?php
// Duyurular. Biri açılır pencere olarak gösterilebilir; kapatan ziyaretçi aynı duyuruyu bir daha görmez.

function aktif_duyurular() {
    return tum_satirlar('SELECT * FROM duyurular WHERE bitis IS NULL OR bitis > UTC_TIMESTAMP() ORDER BY id DESC');
}

function pencere_duyurusu() {
    return tek_satir('SELECT * FROM duyurular WHERE pencere = 1 AND (bitis IS NULL OR bitis > UTC_TIMESTAMP()) ORDER BY id DESC LIMIT 1');
}

function duyuru_penceresi_bas() {
    $d = pencere_duyurusu();
    if (!$d) return;
    ?>
<div class="duyuru-ortu" id="duyuru-ortu" data-duyuru="<?php echo (int)$d['id']; ?>" hidden>
  <div class="duyuru-pencere" role="dialog" aria-modal="true" aria-labelledby="duyuru-pencere-baslik" id="duyuru-pencere">
    <h2 id="duyuru-pencere-baslik"><?php echo e(cift($d, 'baslik')); ?></h2>
    <div class="duyuru-metin"><?php echo nl2br(e(cift($d, 'metin'))); ?></div>
    <button type="button" class="dugme birincil" id="duyuru-kapat"><?php echo e(t('Anladım, kapat')); ?></button>
  </div>
</div>
<?php
}
