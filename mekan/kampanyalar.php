<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Günün menüsü ve kampanyalar. Tarih aralığı verilirse yalnızca o günlerde ana sayfada görünür.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/kampanyalar.php';
giris_zorunlu('kampanya');
$turler = array('gunun_menusu' => t('Günün menüsü'), 'kampanya' => t('Kampanya'));

if (panel_post_denetle($dosya)) {
    panel_izin('kampanya', $dosya);
    $islem = girdi('islem');
    $id = sayi_girdisi('id');
    if ($islem === 'kaydet') {
        $don = $dosya . '?duzenle=' . ($id ?: 'yeni');
        $baslik = trim(girdi_metin('baslik_tr', 120));
        if ($baslik === '') panel_hata(t('Başlığı yaz.'), $don, 'k-baslik');
        $tur = isset($turler[girdi('tur')]) ? girdi('tur') : 'kampanya';
        $bas = girdi('baslangic'); $bit = girdi('bitis');
        $bas = is_string($bas) && tarih_gecerli($bas) ? $bas : null;
        $bit = is_string($bit) && tarih_gecerli($bit) ? $bit : null;
        if ($bas && $bit && $bit < $bas) panel_hata(t('Bitiş tarihi başlangıçtan önce olamaz.'), $don, 'k-bitis');
        $veri = array($tur, $baslik, trim(girdi_metin('baslik_en', 120)) ?: null, trim(girdi_metin('metin_tr', 4000)) ?: null, trim(girdi_metin('metin_en', 4000)) ?: null,
                      $bas, $bit, evet_mi('aktif') ? 1 : 0, sayi_girdisi('sira', 0, 99999));
        if ($id) {
            if (!tek_deger('SELECT id FROM kampanyalar WHERE id = ?', array($id))) panel_hata(t('Kayıt bulunamadı.'), $dosya);
            sorgu('UPDATE kampanyalar SET tur = ?, baslik_tr = ?, baslik_en = ?, metin_tr = ?, metin_en = ?, baslangic = ?, bitis = ?, aktif = ?, sira = ? WHERE id = ?', array_merge($veri, array($id)));
        } else {
            sorgu('INSERT INTO kampanyalar (tur, baslik_tr, baslik_en, metin_tr, metin_en, baslangic, bitis, aktif, sira, olusturma) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())', $veri);
        }
        islem_kaydet('kampanya', t('Kaydedildi: %s', $baslik));
        if (yerinde_istek_mi()) json_yaz(array('tamam' => true, 'mesaj' => t('%s kaydedildi.', $baslik), 'git' => bag($dosya)));
        kutu_bildir(t('%s kaydedildi.', $baslik));
        yonlendir($dosya);
    }
    if ($islem === 'sil') {
        $k = tek_satir('SELECT * FROM kampanyalar WHERE id = ?', array($id));
        if (!$k) panel_hata(t('Kayıt bulunamadı.'), $dosya);
        sorgu('DELETE FROM kampanyalar WHERE id = ?', array($id));
        islem_kaydet('kampanya', t('Silindi: %s', $k['baslik_tr']));
        panel_sonuc(t('%s silindi.', $k['baslik_tr']), $dosya, '', array('yenile' => true, 'git' => bag($dosya)));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

$duzenle = girdi('duzenle');
if ($duzenle !== '') {
    $k = $duzenle === 'yeni' ? null : tek_satir('SELECT * FROM kampanyalar WHERE id = ?', array((int)$duzenle));
    if ($duzenle !== 'yeni' && !$k) { bildir('hata', t('Kayıt bulunamadı.')); yonlendir($dosya); }
    panel_ust($k ? t('Düzenle: %s', $k['baslik_tr']) : t('Yeni günün menüsü ya da kampanya'));
    echo '<div class="dugmeler">'; panel_dugmesi($dosya, t('Listeye dön')); echo '</div>';
    $v = function ($a) use ($k) { return e($k ? (string)$k[$a] : ''); };
    ?>
<form method="post" action="<?php echo e(bag($dosya)); ?>" class="form" data-yerinde="evet">
  <?php echo csrf_alan(); ?><input type="hidden" name="islem" value="kaydet"><input type="hidden" name="id" value="<?php echo $k ? (int)$k['id'] : 0; ?>">
  <div class="alan"><label for="k-tur"><?php echo e(t('Tür')); ?></label><select id="k-tur" name="tur"><?php foreach ($turler as $a => $ad) echo '<option value="' . e($a) . '"' . sec($k ? $k['tur'] : 'gunun_menusu', $a) . '>' . e($ad) . '</option>'; ?></select></div>
  <div class="alan"><label for="k-baslik"><?php echo e(t('Başlık, Türkçe')); ?></label><input id="k-baslik" name="baslik_tr" maxlength="120" required value="<?php echo $v('baslik_tr'); ?>"></div>
  <div class="alan"><label for="k-baslik-en"><?php echo e(t('Başlık, İngilizce')); ?></label><input id="k-baslik-en" name="baslik_en" maxlength="120" lang="en" value="<?php echo $v('baslik_en'); ?>"></div>
  <div class="alan"><label for="k-metin"><?php echo e(t('Metin, Türkçe (her satır ayrı satır olarak görünür)')); ?></label><textarea id="k-metin" name="metin_tr" rows="6" maxlength="4000"><?php echo $v('metin_tr'); ?></textarea></div>
  <div class="alan"><label for="k-metin-en"><?php echo e(t('Metin, İngilizce')); ?></label><textarea id="k-metin-en" name="metin_en" rows="6" maxlength="4000" lang="en"><?php echo $v('metin_en'); ?></textarea></div>
  <fieldset><legend><?php echo e(t('Gösterileceği günler, boş bırakılırsa her gün')); ?></legend>
    <div class="alan"><label for="k-baslangic"><?php echo e(t('Başlangıç')); ?></label><input type="date" id="k-baslangic" name="baslangic" value="<?php echo $v('baslangic'); ?>"></div>
    <div class="alan"><label for="k-bitis"><?php echo e(t('Bitiş')); ?></label><input type="date" id="k-bitis" name="bitis" value="<?php echo $v('bitis'); ?>"></div>
  </fieldset>
  <div class="alan alan-kisa"><label for="k-sira"><?php echo e(t('Sıra')); ?></label><input type="number" id="k-sira" name="sira" min="0" max="99999" value="<?php echo $k ? (int)$k['sira'] : 0; ?>"></div>
  <div class="alan onay"><input type="checkbox" id="k-aktif" name="aktif" value="1"<?php echo isaret(!$k || $k['aktif']); ?>><label for="k-aktif"><?php echo e(t('Yayında')); ?></label></div>
  <button type="submit" class="dugme birincil"><?php echo e(t('Kaydet')); ?></button>
</form>
<?php
    if ($k) panel_islem($dosya, 'sil', t('Sil'), array('id' => $k['id']), 'dugme tehlike', t('%s silinsin mi?', $k['baslik_tr']));
    panel_alt();
    exit;
}

panel_ust(t('Günün menüsü ve kampanyalar'));
echo '<div class="dugmeler">'; panel_dugmesi($dosya, t('Yeni ekle'), array('duzenle' => 'yeni'), 'dugme birincil'); echo '</div>';
$liste = tum_satirlar('SELECT * FROM kampanyalar ORDER BY aktif DESC, tur DESC, sira, id DESC');
if (!$liste) echo '<p>' . e(t('Henüz kayıt yok. Günün menüsü ya da bir kampanya eklersen ana sayfada görünür.')) . '</p>';
echo '<ul class="kart-listesi">';
foreach ($liste as $k) {
    $bilgi = array($turler[$k['tur']] ?? $k['tur'], $k['aktif'] ? t('yayında') : t('yayında değil'));
    if ($k['baslangic'] || $k['bitis']) $bilgi[] = t('%s ile %s arası', $k['baslangic'] ? gun_yaz($k['baslangic']) : t('başlangıçsız'), $k['bitis'] ? gun_yaz($k['bitis']) : t('bitişsiz'));
    if ($k['bitis'] && $k['bitis'] < bugun()) $bilgi[] = t('süresi doldu');
    echo '<li><h2>' . e($k['baslik_tr']) . '</h2><p>' . e(implode(', ', $bilgi)) . '</p>';
    panel_dugmesi($dosya, t('Düzenle: %s', $k['baslik_tr']), array('duzenle' => $k['id']), 'dugme kucuk');
    echo '</li>';
}
echo '</ul>';
panel_alt();
