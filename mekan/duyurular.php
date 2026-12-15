<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Duyurular. "Açılır pencere" seçilirse ziyaretçi siteye girince bir kez gösterilir.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/duyurular.php';
giris_zorunlu('duyuru');

if (panel_post_denetle($dosya)) {
    panel_izin('duyuru', $dosya);
    $islem = girdi('islem');
    $id = sayi_girdisi('id');
    if ($islem === 'kaydet') {
        $don = $dosya . '?duzenle=' . ($id ?: 'yeni');
        $baslik = trim(girdi_metin('baslik_tr', 120));
        $metin = trim(girdi_metin('metin_tr', 4000));
        if ($baslik === '') panel_hata(t('Başlığı yaz.'), $don, 'd-baslik');
        if ($metin === '') panel_hata(t('Duyuru metnini yaz.'), $don, 'd-metin');
        $bitis = null;
        $bt = girdi('bitis_tarih');
        if (is_string($bt) && $bt !== '') {
            if (!tarih_gecerli($bt)) panel_hata(t('Bitiş tarihi geçersiz.'), $don, 'd-bitis');
            $bitis = yerelden_utc($bt . ' 23:59:59');
        }
        $veri = array($baslik, trim(girdi_metin('baslik_en', 120)) ?: null, $metin, trim(girdi_metin('metin_en', 4000)) ?: null, evet_mi('pencere') ? 1 : 0, $bitis);
        if ($id) {
            if (!tek_deger('SELECT id FROM duyurular WHERE id = ?', array($id))) panel_hata(t('Duyuru bulunamadı.'), $dosya);
            sorgu('UPDATE duyurular SET baslik_tr = ?, baslik_en = ?, metin_tr = ?, metin_en = ?, pencere = ?, bitis = ? WHERE id = ?', array_merge($veri, array($id)));
        } else {
            sorgu('INSERT INTO duyurular (baslik_tr, baslik_en, metin_tr, metin_en, pencere, bitis, olusturma) VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())', $veri);
        }
        islem_kaydet('duyuru', t('Kaydedildi: %s', $baslik));
        if (yerinde_istek_mi()) json_yaz(array('tamam' => true, 'mesaj' => t('%s kaydedildi.', $baslik), 'git' => bag($dosya)));
        kutu_bildir(t('%s kaydedildi.', $baslik));
        yonlendir($dosya);
    }
    if ($islem === 'sil') {
        $d = tek_satir('SELECT * FROM duyurular WHERE id = ?', array($id));
        if (!$d) panel_hata(t('Duyuru bulunamadı.'), $dosya);
        sorgu('DELETE FROM duyurular WHERE id = ?', array($id));
        islem_kaydet('duyuru', t('Silindi: %s', $d['baslik_tr']));
        panel_sonuc(t('%s silindi.', $d['baslik_tr']), $dosya, '', array('git' => bag($dosya)));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

$duzenle = girdi('duzenle');
if ($duzenle !== '') {
    $d = $duzenle === 'yeni' ? null : tek_satir('SELECT * FROM duyurular WHERE id = ?', array((int)$duzenle));
    if ($duzenle !== 'yeni' && !$d) { bildir('hata', t('Duyuru bulunamadı.')); yonlendir($dosya); }
    panel_ust($d ? t('Duyuruyu düzenle: %s', $d['baslik_tr']) : t('Yeni duyuru'));
    echo '<div class="dugmeler">'; panel_dugmesi($dosya, t('Duyurulara dön')); echo '</div>';
    $v = function ($a) use ($d) { return e($d ? (string)$d[$a] : ''); };
    $bitis = $d && $d['bitis'] ? yerel_zaman($d['bitis'])->format('Y-m-d') : '';
    ?>
<form method="post" action="<?php echo e(bag($dosya)); ?>" class="form" data-yerinde="evet">
  <?php echo csrf_alan(); ?><input type="hidden" name="islem" value="kaydet"><input type="hidden" name="id" value="<?php echo $d ? (int)$d['id'] : 0; ?>">
  <div class="alan"><label for="d-baslik"><?php echo e(t('Başlık, Türkçe')); ?></label><input id="d-baslik" name="baslik_tr" maxlength="120" required value="<?php echo $v('baslik_tr'); ?>"></div>
  <div class="alan"><label for="d-baslik-en"><?php echo e(t('Başlık, İngilizce')); ?></label><input id="d-baslik-en" name="baslik_en" maxlength="120" lang="en" value="<?php echo $v('baslik_en'); ?>"></div>
  <div class="alan"><label for="d-metin"><?php echo e(t('Metin, Türkçe')); ?></label><textarea id="d-metin" name="metin_tr" rows="6" maxlength="4000" required><?php echo $v('metin_tr'); ?></textarea></div>
  <div class="alan"><label for="d-metin-en"><?php echo e(t('Metin, İngilizce')); ?></label><textarea id="d-metin-en" name="metin_en" rows="6" maxlength="4000" lang="en"><?php echo $v('metin_en'); ?></textarea></div>
  <div class="alan"><label for="d-bitis"><?php echo e(t('Son gün, boş bırakılırsa süresiz')); ?></label><input type="date" id="d-bitis" name="bitis_tarih" value="<?php echo e($bitis); ?>"></div>
  <div class="alan onay"><input type="checkbox" id="d-pencere" name="pencere" value="1"<?php echo isaret(!$d || $d['pencere']); ?>><label for="d-pencere"><?php echo e(t('Siteye girişte açılır pencere olarak göster (ziyaretçi kapatınca bir daha görmez)')); ?></label></div>
  <button type="submit" class="dugme birincil"><?php echo e(t('Kaydet')); ?></button>
</form>
<?php
    if ($d) panel_islem($dosya, 'sil', t('Duyuruyu sil'), array('id' => $d['id']), 'dugme tehlike', t('%s silinsin mi?', $d['baslik_tr']));
    panel_alt();
    exit;
}

panel_ust(t('Duyurular'));
echo '<div class="dugmeler">'; panel_dugmesi($dosya, t('Yeni duyuru'), array('duzenle' => 'yeni'), 'dugme birincil'); echo '</div>';
$liste = tum_satirlar('SELECT * FROM duyurular ORDER BY id DESC');
if (!$liste) echo '<p>' . e(t('Henüz duyuru yok.')) . '</p>';
echo '<ul class="kart-listesi">';
foreach ($liste as $d) {
    $bitti = $d['bitis'] && strtotime($d['bitis'] . ' UTC') < time();
    $bilgi = array($bitti ? t('süresi doldu') : t('yayında'));
    if ($d['pencere']) $bilgi[] = t('açılır pencere');
    if ($d['bitis']) $bilgi[] = t('son gün %s', gun_yaz(yerel_zaman($d['bitis'])->format('Y-m-d')));
    echo '<li><h2>' . e($d['baslik_tr']) . '</h2><p>' . e(implode(', ', $bilgi)) . '</p>';
    panel_dugmesi($dosya, t('Düzenle: %s', $d['baslik_tr']), array('duzenle' => $d['id']), 'dugme kucuk');
    echo '</li>';
}
echo '</ul>';
panel_alt();
