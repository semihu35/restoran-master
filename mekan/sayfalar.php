<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Özel sayfalar (örneğin Etkinliklerimiz). Düz metin, Markdown ya da HTML; kod blokları desteklenir.
 * Hangi biçim seçilirse seçilsin içerik gösterilirken HTML temizleyiciden geçer: betik, iframe, olay öznitelikleri atılır.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/sayfalar.php';
giris_zorunlu('sayfa');

if (panel_post_denetle($dosya)) {
    panel_izin('sayfa', $dosya);
    $islem = girdi('islem');
    $id = sayi_girdisi('id');
    if ($islem === 'kaydet') {
        $don = $dosya . '?duzenle=' . ($id ?: 'yeni');
        $baslik = trim(girdi_metin('baslik_tr', 120));
        if ($baslik === '') panel_hata(t('Sayfa başlığını yaz.'), $don, 's-baslik');
        $slug = slug_yap(girdi_metin('slug', 60) ?: $baslik);
        $slug = substr(trim(preg_replace('/[^a-z0-9\-]/', '', $slug), '-'), 0, 60);
        if ($slug === '') panel_hata(t('Sayfa adresi yalnızca harf, rakam ve tireden oluşmalı.'), $don, 's-slug');
        if (tek_deger('SELECT id FROM sayfalar WHERE slug = ? AND id <> ?', array($slug, $id))) panel_hata(t('Bu adres başka bir sayfada kullanılıyor.'), $don, 's-slug');
        $bicim = isset(icerik_bicimleri()[girdi('bicim')]) ? girdi('bicim') : 'duz';
        $ham = function ($ad) { return isset($_POST[$ad]) && is_string($_POST[$ad]) ? mb_substr(str_replace("\r\n", "\n", $_POST[$ad]), 0, 200000) : ''; };
        $veri = array($slug, $baslik, trim(girdi_metin('baslik_en', 120)) ?: null, $ham('icerik_tr'), $ham('icerik_en') ?: null, $bicim, evet_mi('menude') ? 1 : 0, sayi_girdisi('sira', 0, 99999));
        if ($id) {
            if (!tek_deger('SELECT id FROM sayfalar WHERE id = ?', array($id))) panel_hata(t('Sayfa bulunamadı.'), $dosya);
            sorgu('UPDATE sayfalar SET slug = ?, baslik_tr = ?, baslik_en = ?, icerik_tr = ?, icerik_en = ?, bicim = ?, menude = ?, sira = ?, guncelleme = UTC_TIMESTAMP() WHERE id = ?', array_merge($veri, array($id)));
        } else {
            sorgu('INSERT INTO sayfalar (slug, baslik_tr, baslik_en, icerik_tr, icerik_en, bicim, menude, sira, guncelleme) VALUES (?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())', $veri);
            $id = (int)son_id();
        }
        islem_kaydet('sayfa', t('Sayfa kaydedildi: %s', $baslik));
        if (yerinde_istek_mi()) json_yaz(array('tamam' => true, 'mesaj' => t('%s kaydedildi. Adresi: %s', $baslik, 'sayfa/' . $slug), 'git' => bag($dosya . '?duzenle=' . $id)));
        kutu_bildir(t('%s kaydedildi.', $baslik));
        yonlendir($dosya . '?duzenle=' . $id);
    }
    if ($islem === 'sil') {
        $s = tek_satir('SELECT * FROM sayfalar WHERE id = ?', array($id));
        if (!$s) panel_hata(t('Sayfa bulunamadı.'), $dosya);
        sorgu('DELETE FROM sayfalar WHERE id = ?', array($id));
        islem_kaydet('sayfa', t('Sayfa silindi: %s', $s['baslik_tr']));
        panel_sonuc(t('%s silindi.', $s['baslik_tr']), $dosya, '', array('git' => bag($dosya)));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

$duzenle = girdi('duzenle');
if ($duzenle !== '') {
    $s = $duzenle === 'yeni' ? null : tek_satir('SELECT * FROM sayfalar WHERE id = ?', array((int)$duzenle));
    if ($duzenle !== 'yeni' && !$s) { bildir('hata', t('Sayfa bulunamadı.')); yonlendir($dosya); }
    panel_ust($s ? t('Sayfayı düzenle: %s', $s['baslik_tr']) : t('Yeni sayfa'));
    echo '<div class="dugmeler">'; panel_dugmesi($dosya, t('Sayfalara dön'));
    if ($s) echo '<a class="dugme" href="' . e(yol_bagi('sayfa/' . $s['slug'])) . '" target="_blank" rel="noopener">' . e(t('Sayfayı sitede aç')) . '<span class="gorunmez"> ' . e(t('(yeni pencerede açılır)')) . '</span></a>';
    echo '</div>';
    $v = function ($a) use ($s) { return e($s ? (string)$s[$a] : ''); };
    ?>
<details class="kutu"><summary><?php echo e(t('Biçimler ve kısa kodlar hakkında')); ?></summary>
  <ul>
    <li><?php echo e(t('Düz metin: boş satır yeni paragraf başlatır. "## " ile başlayan satır ara başlık, "- " ile başlayan satır liste maddesidir.')); ?></li>
    <li><?php echo e(t('Markdown: başlıklar (## ve ###), listeler, kalın (**yazı**), eğik (*yazı*), bağlantı ([ad](adres)), alıntı (>) ve üç ters tırnakla açılıp kapanan kod blokları. Araya HTML de yazabilirsin.')); ?></li>
    <li><?php echo e(t('HTML: doğrudan HTML yazarsın. Güvenlik için betik, iframe, form ve olay öznitelikleri kaydedilse bile sitede gösterilmez.')); ?></li>
    <li><?php echo e(t('Kısa kodlar tek başına bir satıra yazılır: %s', implode(', ', kisa_kodlar()))); ?></li>
    <li><?php echo e(t('Sayfanın ilk başlığı otomatik olarak sayfa başlığıdır; içerikte ## ile başla.')); ?></li>
  </ul>
</details>
<form method="post" action="<?php echo e(bag($dosya)); ?>" class="form" data-yerinde="evet">
  <?php echo csrf_alan(); ?><input type="hidden" name="islem" value="kaydet"><input type="hidden" name="id" value="<?php echo $s ? (int)$s['id'] : 0; ?>">
  <div class="alan"><label for="s-baslik"><?php echo e(t('Başlık, Türkçe')); ?></label><input id="s-baslik" name="baslik_tr" maxlength="120" required value="<?php echo $v('baslik_tr'); ?>"></div>
  <div class="alan"><label for="s-baslik-en"><?php echo e(t('Başlık, İngilizce')); ?></label><input id="s-baslik-en" name="baslik_en" maxlength="120" lang="en" value="<?php echo $v('baslik_en'); ?>"></div>
  <div class="alan"><label for="s-slug"><?php echo e(t('Adres, boş bırakılırsa başlıktan üretilir (örneğin etkinliklerimiz)')); ?></label><input id="s-slug" name="slug" maxlength="60" pattern="[a-z0-9\-]*" value="<?php echo $v('slug'); ?>"></div>
  <div class="alan"><label for="s-bicim"><?php echo e(t('Biçim')); ?></label><select id="s-bicim" name="bicim"><?php foreach (icerik_bicimleri() as $b => $ad) echo '<option value="' . e($b) . '"' . sec($s ? $s['bicim'] : 'duz', $b) . '>' . e($ad) . '</option>'; ?></select></div>
  <div class="alan"><label for="s-icerik"><?php echo e(t('İçerik, Türkçe')); ?></label><textarea id="s-icerik" name="icerik_tr" rows="16" spellcheck="false" class="kod-alani"><?php echo $v('icerik_tr'); ?></textarea></div>
  <div class="alan"><label for="s-icerik-en"><?php echo e(t('İçerik, İngilizce (boşsa Türkçesi gösterilir)')); ?></label><textarea id="s-icerik-en" name="icerik_en" rows="16" spellcheck="false" lang="en" class="kod-alani"><?php echo $v('icerik_en'); ?></textarea></div>
  <div class="alan alan-kisa"><label for="s-sira"><?php echo e(t('Menüdeki sıra')); ?></label><input type="number" id="s-sira" name="sira" min="0" max="99999" value="<?php echo $s ? (int)$s['sira'] : 0; ?>"></div>
  <div class="alan onay"><input type="checkbox" id="s-menude" name="menude" value="1"<?php echo isaret(!$s || $s['menude']); ?>><label for="s-menude"><?php echo e(t('Sitenin üst menüsünde göster')); ?></label></div>
  <button type="submit" class="dugme birincil"><?php echo e(t('Kaydet')); ?></button>
</form>
<?php
    if ($s) panel_islem($dosya, 'sil', t('Sayfayı sil'), array('id' => $s['id']), 'dugme tehlike', t('%s silinsin mi?', $s['baslik_tr']));
    panel_alt();
    exit;
}

panel_ust(t('Sayfalar'));
echo '<p>' . e(t('Etkinliklerimiz, Sıkça sorulanlar gibi istediğin sayfayı ekleyebilirsin. Menüde göster işaretliyse sitenin üst menüsünde çıkar.')) . '</p>';
echo '<div class="dugmeler">'; panel_dugmesi($dosya, t('Yeni sayfa ekle'), array('duzenle' => 'yeni'), 'dugme birincil'); echo '</div>';
$liste = tum_satirlar('SELECT id, slug, baslik_tr, bicim, menude, guncelleme FROM sayfalar ORDER BY sira, id');
if (!$liste) echo '<p>' . e(t('Henüz sayfa yok.')) . '</p>';
echo '<ul class="kart-listesi">';
foreach ($liste as $s) {
    $bilgi = array('sayfa/' . $s['slug'], icerik_bicimleri()[$s['bicim']] ?? $s['bicim'], $s['menude'] ? t('menüde') : t('menüde değil'));
    if ($s['guncelleme']) $bilgi[] = t('son değişiklik %s', tarih_yaz($s['guncelleme']));
    echo '<li><h2>' . e($s['baslik_tr']) . '</h2><p>' . e(implode(', ', $bilgi)) . '</p>';
    panel_dugmesi($dosya, t('Düzenle: %s', $s['baslik_tr']), array('duzenle' => $s['id']), 'dugme kucuk');
    echo '</li>';
}
echo '</ul>';
panel_alt();
