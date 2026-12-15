<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Menü yönetimi: kategoriler, ürünler, porsiyonlar ve fiyatlar, seçenekler, alerjenler, fotoğraflar,
 * içe ve dışa aktarım. Kaydedilen ürünün "örnek fiyat" işareti kalkar.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/menu.php';
giris_zorunlu('menu');

// Dışa aktarım
$disa = girdi('disa');
if ($disa === 'csv' || $disa === 'json') {
    $ad = 'menu-' . gmdate('Y-m-d');
    header('X-Content-Type-Options: nosniff');
    if ($disa === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $ad . '.csv"');
        menu_csv_yaz();
    } else {
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $ad . '.json"');
        echo json_encode(array('restoran_master_menu' => 1, 'kategoriler' => menu_disa_veri()), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

function saat_girdisi($ad) {
    $d = girdi($ad);
    return is_string($d) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $d) ? $d : null;
}

function metin_girdisi($ad, $n) {
    $d = trim(girdi_metin($ad, $n));
    return $d === '' ? null : $d;
}

// Ürün ve kategori görselinin yüklenmesi, kaldırılması ve açıklaması. Formdaki alan adları: gorsel, gorsel_kaldir, gorsel_alt_tr, gorsel_alt_en, gorsel_susleme.
function menu_gorsel_isle($tur, $eski, $don, $alan_id) {
    $gorsel = $eski ? $eski['gorsel'] : null;
    if (evet_mi('gorsel_kaldir') && $gorsel) { urun_gorsel_sil($gorsel, $tur); $gorsel = null; }
    if (isset($_FILES['gorsel']) && is_array($_FILES['gorsel']) && isset($_FILES['gorsel']['error']) && !is_array($_FILES['gorsel']['error'])) {
        $hata = '';
        $yeni = gorsel_yukle($tur, $_FILES['gorsel'], $hata, $gorsel);
        if ($yeni === false) panel_hata($hata, $don, $alan_id);
        if (is_string($yeni)) $gorsel = $yeni;
    }
    return array($gorsel, metin_girdisi('gorsel_alt_tr', 200), metin_girdisi('gorsel_alt_en', 200), evet_mi('gorsel_susleme') ? 1 : 0);
}

function menu_gorsel_alanlari_bas($tur, $satir, $onek, $baslik) {
    $v = function ($a) use ($satir) { return e($satir ? (string)$satir[$a] : ''); };
    $bag = $satir ? urun_gorsel_bagi($satir['gorsel'], $tur) : '';
    echo '<fieldset><legend>' . e($baslik) . '</legend>';
    if ($bag) {
        echo '<p><img src="' . e($bag) . '" alt="' . e(t('Şu anki görsel: %s', $satir['gorsel_alt_tr'] ?: $satir['ad_tr'])) . '" class="onizleme"></p>';
        echo '<div class="alan onay"><input type="checkbox" id="' . $onek . '-kaldir" name="gorsel_kaldir" value="1"><label for="' . $onek . '-kaldir">' . e(t('Görseli kaldır')) . '</label></div>';
    }
    echo '<div class="alan"><label for="' . $onek . '">' . e($bag ? t('Görseli değiştir (JPG, PNG ya da WEBP, en fazla 8 MB)') : t('Görsel yükle, isteğe bağlı (JPG, PNG ya da WEBP, en fazla 8 MB)')) . '</label><input type="file" id="' . $onek . '" name="gorsel" accept="image/jpeg,image/png,image/webp"></div>';
    echo '<p class="ipucu">' . e(t('Büyük fotoğraflar yüklenince küçültülür ve sıkıştırılır. Telefonun fotoğrafa yazdığı konum gibi bilgiler silinir.')) . '</p>';
    echo '<div class="alan"><label for="' . $onek . '-alt-tr">' . e(t('Görselin açıklaması, Türkçe (ekran okuyucu bunu okur; boşsa adı okunur)')) . '</label><input id="' . $onek . '-alt-tr" name="gorsel_alt_tr" maxlength="200" value="' . $v('gorsel_alt_tr') . '"></div>';
    echo '<div class="alan"><label for="' . $onek . '-alt-en">' . e(t('Görselin açıklaması, İngilizce')) . '</label><input id="' . $onek . '-alt-en" name="gorsel_alt_en" maxlength="200" lang="en" value="' . $v('gorsel_alt_en') . '"></div>';
    echo '<div class="alan onay"><input type="checkbox" id="' . $onek . '-susleme" name="gorsel_susleme" value="1"' . isaret($satir && $satir['gorsel_susleme']) . '><label for="' . $onek . '-susleme">' . e(t('Yalnızca süs görseli, ekran okuyucu atlasın')) . '</label></div>';
    echo '</fieldset>';
}

if (panel_post_denetle($dosya)) {
    panel_izin('menu', $dosya);
    $islem = girdi('islem');
    if ($islem === 'kategori_kaydet') {
        $id = sayi_girdisi('id');
        $ad = metin_girdisi('ad_tr', 100);
        if (!$ad) panel_hata(t('Kategorinin Türkçe adını yaz.'), $dosya, 'kat-ad-' . $id);
        $hedef = in_array(girdi('hedef'), array('mutfak', 'bar', 'servis'), true) ? girdi('hedef') : 'mutfak';
        $servis = sayi_girdisi('servis', 0, 4);
        $bas = saat_girdisi('saat_bas');
        $bit = saat_girdisi('saat_bit');
        if (($bas === null) !== ($bit === null)) panel_hata(t('Servis saatleri için başlangıç ve bitişin ikisini de yaz ya da ikisini de boş bırak.'), $dosya, 'kat-bas-' . $id);
        $eski_k = $id ? tek_satir('SELECT * FROM kategoriler WHERE id = ?', array($id)) : null;
        if ($id && !$eski_k) panel_hata(t('Kategori bulunamadı.'), $dosya);
        $veri = array($ad, metin_girdisi('ad_en', 100), metin_girdisi('aciklama_tr', 500), metin_girdisi('aciklama_en', 500), sayi_girdisi('sira', 0, 99999),
                      evet_mi('aktif') ? 1 : 0, $hedef, evet_mi('alkollu') ? 1 : 0, $bas, $bit);
        $veri = array_merge($veri, menu_gorsel_isle('kategori', $eski_k, $dosya, 'kat-gorsel-' . $id));
        $veri[] = $servis;
        if ($id) {
            sorgu('UPDATE kategoriler SET ad_tr = ?, ad_en = ?, aciklama_tr = ?, aciklama_en = ?, sira = ?, aktif = ?, hedef = ?, alkollu = ?, saat_bas = ?, saat_bit = ?, gorsel = ?, gorsel_alt_tr = ?, gorsel_alt_en = ?, gorsel_susleme = ?, servis = ? WHERE id = ?', array_merge($veri, array($id)));
        } else {
            sorgu('INSERT INTO kategoriler (ad_tr, ad_en, aciklama_tr, aciklama_en, sira, aktif, hedef, alkollu, saat_bas, saat_bit, gorsel, gorsel_alt_tr, gorsel_alt_en, gorsel_susleme, servis) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', $veri);
        }
        islem_kaydet('menu', t('Kategori kaydedildi: %s', $ad));
        panel_sonuc(t('%s kaydedildi.', $ad), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'kategori_sil') {
        $k = tek_satir('SELECT * FROM kategoriler WHERE id = ?', array(sayi_girdisi('id')));
        if (!$k) panel_hata(t('Kategori bulunamadı.'), $dosya);
        if ((int)tek_deger('SELECT COUNT(*) FROM urunler WHERE kategori_id = ?', array($k['id']))) panel_hata(t('Kategoride ürün var. Önce ürünleri sil ya da başka kategoriye taşı.'), $dosya);
        sorgu('DELETE FROM kategoriler WHERE id = ?', array($k['id']));
        urun_gorsel_sil($k['gorsel'], 'kategori');
        islem_kaydet('menu', t('Kategori silindi: %s', $k['ad_tr']));
        panel_sonuc(t('%s silindi.', $k['ad_tr']), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'urun_kaydet') {
        $id = sayi_girdisi('id');
        $eski = $id ? tek_satir('SELECT * FROM urunler WHERE id = ?', array($id)) : null;
        if ($id && !$eski) panel_hata(t('Ürün bulunamadı.'), $dosya);
        $don = 'mekan/menu.php?urun=' . ($id ?: '');
        $kat = (int)tek_deger('SELECT id FROM kategoriler WHERE id = ?', array(sayi_girdisi('kategori')));
        if (!$kat) panel_hata(t('Kategori seç.'), $don, 'u-kategori');
        $ad = metin_girdisi('ad_tr', 120);
        if (!$ad) panel_hata(t('Ürünün Türkçe adını yaz.'), $don, 'u-ad_tr');
        // Porsiyonlar: ad ve fiyat. Boş satırlar yok sayılır.
        $porsiyonlar = array();
        $p_ad = girdi_dizi('p_ad_tr', 'post'); $p_en = girdi_dizi('p_ad_en', 'post'); $p_fiyat = girdi_dizi('p_fiyat', 'post'); $p_sil = girdi_dizi('p_sil', 'post');
        foreach ($p_ad as $i => $pa) {
            $pa = mb_substr(trim((string)$pa), 0, 60);
            $fiyat_ham = isset($p_fiyat[$i]) ? trim((string)$p_fiyat[$i]) : '';
            if (isset($p_sil[$i]) || ($pa === '' && $fiyat_ham === '')) continue;
            $fiyat = tutar_oku($fiyat_ham);
            if ($fiyat === null || $fiyat < 0 || $fiyat > 9999999) panel_hata(t('%d. porsiyonun fiyatı geçersiz.', count($porsiyonlar) + 1), $don, 'p-fiyat-' . $i);
            $porsiyonlar[] = array($pa !== '' ? $pa : 'Porsiyon', mb_substr(trim((string)($p_en[$i] ?? '')), 0, 60) ?: null, round($fiyat, 2));
        }
        if (!$porsiyonlar) panel_hata(t('En az bir porsiyon ve fiyat gir. Tek fiyatlı üründe porsiyon adını boş bırakabilirsin.'), $don, 'p-fiyat-0');
        // Seçenek grupları: her grubun adı, türü (seçim, ekstra, çıkarılacak malzeme), en az ve en çok seçimi.
        // Seçenekler düz dizide gelir, her birinin s_grup değeri bağlı olduğu grubun sırasıdır.
        $gruplar = array();
        $g_ad = girdi_dizi('g_ad_tr', 'post'); $g_en = girdi_dizi('g_ad_en', 'post'); $g_tur = girdi_dizi('g_tur', 'post');
        $g_az = girdi_dizi('g_en_az', 'post'); $g_cok = girdi_dizi('g_en_cok', 'post'); $g_sil = girdi_dizi('g_sil', 'post');
        $s_ad = girdi_dizi('s_ad_tr', 'post'); $s_en = girdi_dizi('s_ad_en', 'post'); $s_fiyat = girdi_dizi('s_fiyat', 'post');
        $s_grup = girdi_dizi('s_grup', 'post'); $s_sil = girdi_dizi('s_sil', 'post');
        $gecici = array();
        foreach ($g_ad as $gi => $ga) {
            if (isset($g_sil[$gi])) continue;
            $tur = isset($g_tur[$gi]) && isset(secenek_grup_turleri()[$g_tur[$gi]]) ? $g_tur[$gi] : 'ekle';
            $gecici[(string)$gi] = array('ad_tr' => mb_substr(trim((string)$ga), 0, 60), 'ad_en' => mb_substr(trim((string)($g_en[$gi] ?? '')), 0, 60) ?: null,
                'tur' => $tur, 'en_az' => max(0, min(20, (int)($g_az[$gi] ?? 0))), 'en_cok' => max(0, min(20, (int)($g_cok[$gi] ?? 0))), 'secenekler' => array());
        }
        foreach ($s_ad as $i => $sa) {
            $sa = mb_substr(trim((string)$sa), 0, 60);
            $gi = isset($s_grup[$i]) ? (string)$s_grup[$i] : '';
            if ($sa === '' || isset($s_sil[$i]) || !isset($gecici[$gi])) continue;
            $ek_ham = isset($s_fiyat[$i]) ? trim((string)$s_fiyat[$i]) : '';
            $ek = $ek_ham === '' ? 0.0 : tutar_oku($ek_ham);
            if ($ek === null || $ek > 999999) panel_hata(t('%s seçeneğinin ek fiyatı geçersiz.', $sa), $don, 's-fiyat-' . $i);
            $gecici[$gi]['secenekler'][] = array($sa, mb_substr(trim((string)($s_en[$i] ?? '')), 0, 60) ?: null, max(0, min(999999, round($ek, 2))));
        }
        foreach ($gecici as $gi => $g) {
            if (!$g['secenekler']) continue;
            if ($g['ad_tr'] === '') panel_hata(t('Seçenek grubuna bir ad ver (örneğin Sos seçimi, Ekstralar, Çıkarılacaklar).'), $don, 'g-ad-' . $gi);
            $n = count($g['secenekler']);
            if ($g['en_az'] > $n) panel_hata(t('%s grubunda en az %d seçim istenmiş ama %d seçenek var.', $g['ad_tr'], $g['en_az'], $n), $don, 'g-az-' . $gi);
            if ($g['en_cok'] > 0 && $g['en_cok'] < $g['en_az']) panel_hata(t('%s grubunda en çok seçim, en az seçimden küçük olamaz.', $g['ad_tr']), $don, 'g-cok-' . $gi);
            if ($g['tur'] === 'cikar') { $g['en_az'] = 0; }
            $gruplar[] = $g;
        }
        if (count($gruplar) > 10) panel_hata(t('Bir üründe en fazla 10 seçenek grubu olabilir.'), $don);
        $gorsel_veri = menu_gorsel_isle('urun', $eski, $don, 'u-gorsel');
        $alerjen = alerjen_temizle(girdi_dizi('alerjen', 'post'));
        $veri = array($kat, $ad, metin_girdisi('ad_en', 120), metin_girdisi('aciklama_tr', 1000), metin_girdisi('aciklama_en', 1000), metin_girdisi('miktar', 40), $alerjen ?: null);
        foreach (array_keys(urun_isaretleri()) as $isaret) $veri[] = evet_mi($isaret) ? 1 : 0;
        if (!empty($veri[8])) $veri[7] = 1; // vegan olan vejetaryendir
        $veri = array_merge($veri, $gorsel_veri);
        $veri[] = sayi_girdisi('sira', 0, 99999);
        $veri[] = evet_mi('aktif') ? 1 : 0;
        islem(function () use ($id, $veri, $porsiyonlar, $gruplar, $ad, &$yeni_id) {
            if ($id) {
                sorgu('UPDATE urunler SET kategori_id = ?, ad_tr = ?, ad_en = ?, aciklama_tr = ?, aciklama_en = ?, miktar = ?, alerjenler = ?, vejetaryen = ?, vegan = ?, glutensiz = ?, aci = ?, sef_onerisi = ?, gorsel = ?, gorsel_alt_tr = ?, gorsel_alt_en = ?, gorsel_susleme = ?, sira = ?, aktif = ?, ornek = 0 WHERE id = ?',
                    array_merge($veri, array($id)));
                $yeni_id = $id;
            } else {
                sorgu('INSERT INTO urunler (kategori_id, ad_tr, ad_en, aciklama_tr, aciklama_en, miktar, alerjenler, vejetaryen, vegan, glutensiz, aci, sef_onerisi, gorsel, gorsel_alt_tr, gorsel_alt_en, gorsel_susleme, sira, aktif, ornek) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)', $veri);
                $yeni_id = (int)son_id();
            }
            // Siparişlerde ad ve fiyat ayrıca saklandığı için porsiyonları yeniden yazmak eski hesapları etkilemez.
            // Değişen fiyatlar fiyat geçmişine yazılır ve ürünün fiyat güncelleme tarihi yenilenir.
            urun_fiyatlarini_yaz($yeni_id, $ad, $porsiyonlar, $gruplar, 'elle');
        });
        islem_kaydet('menu', t('Ürün kaydedildi: %s', $ad));
        if (yerinde_istek_mi()) json_yaz(array('tamam' => true, 'mesaj' => t('%s kaydedildi.', $ad), 'git' => bag('mekan/menu.php?urun=' . (int)$yeni_id)));
        kutu_bildir(t('%s kaydedildi.', $ad));
        yonlendir('mekan/menu.php?urun=' . (int)$yeni_id);
    }
    if ($islem === 'urun_sil') {
        $u = tek_satir('SELECT * FROM urunler WHERE id = ?', array(sayi_girdisi('id')));
        if (!$u) panel_hata(t('Ürün bulunamadı.'), $dosya);
        islem(function () use ($u) {
            sorgu('DELETE FROM porsiyonlar WHERE urun_id = ?', array($u['id']));
            sorgu('DELETE FROM secenekler WHERE urun_id = ?', array($u['id']));
            sorgu('DELETE FROM secenek_gruplari WHERE urun_id = ?', array($u['id']));
            sorgu('DELETE FROM urunler WHERE id = ?', array($u['id']));
        });
        urun_gorsel_sil($u['gorsel'], 'urun');
        islem_kaydet('menu', t('Ürün silindi: %s', $u['ad_tr']));
        if (yerinde_istek_mi()) json_yaz(array('tamam' => true, 'mesaj' => t('%s silindi.', $u['ad_tr']), 'git' => bag($dosya)));
        kutu_bildir(t('%s silindi.', $u['ad_tr']));
        yonlendir($dosya);
    }
    if ($islem === 'ornek_onayla') {
        $n = sorgu('UPDATE urunler SET ornek = 0 WHERE ornek = 1')->rowCount();
        islem_kaydet('menu', t('Örnek fiyatlar onaylandı: %d ürün', $n));
        panel_sonuc(t('%d ürünün fiyatı onaylandı, uyarı kalktı.', $n), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'ice_aktar') {
        $f = isset($_FILES['dosya']) && is_array($_FILES['dosya']) ? $_FILES['dosya'] : null;
        if (!$f || !isset($f['error']) || is_array($f['error']) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) panel_hata(t('Dosya yüklenemedi.'), $dosya, 'ice-dosya');
        if ($f['size'] > 2 * 1024 * 1024) panel_hata(t('Dosya 2 megabayttan büyük olamaz.'), $dosya, 'ice-dosya');
        $hata = '';
        $bas = ltrim(preg_replace('/^\xEF\xBB\xBF/', '', (string)file_get_contents($f['tmp_name'], false, null, 0, 64)));
        if (substr($bas, 0, 1) === '{') {
            $json = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($f['tmp_name'])), true);
            $veri = is_array($json) && isset($json['kategoriler']) && is_array($json['kategoriler']) ? $json['kategoriler'] : null;
            if ($veri === null) $hata = t('JSON dosyası tanınmadı.');
        } else {
            $veri = menu_csv_oku($f['tmp_name'], $hata);
        }
        if ($veri === null) panel_hata($hata, $dosya, 'ice-dosya');
        list($e, $g, $aktar_hata) = menu_ice_aktar($veri);
        if ($aktar_hata !== '') panel_hata($aktar_hata, $dosya, 'ice-dosya');
        islem_kaydet('menu', t('Menü içe aktarıldı: %d yeni, %d güncellendi', $e, $g));
        panel_sonuc(t('İçe aktarım bitti: %d yeni ürün, %d ürün güncellendi.', $e, $g), $dosya, '', array('yenile' => true));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

$kategoriler = menu_verisi(false);
$hedefler = hazirlama_yerleri();

/* ---------- Ürün düzenleme ---------- */
if (isset($_GET['urun'])) {
    $id = sayi_girdisi('urun');
    $u = $id ? urun_getir($id) : null;
    if ($id && !$u) { bildir('hata', t('Ürün bulunamadı.')); yonlendir($dosya); }
    panel_ust($u ? t('Ürünü düzenle: %s', $u['ad_tr']) : t('Yeni ürün'));
    echo '<div class="dugmeler">'; panel_dugmesi($dosya, t('Menüye dön')); echo '</div>';
    if ($u && $u['ornek']) echo '<p class="mesaj mesaj-uyari" role="note">' . e(t('Bu ürünün fiyatı kurulumdan gelen örnek fiyattır. Kontrol edip kaydedince uyarı kalkar.')) . '</p>';
    $deger = function ($alan) use ($u) { return e($u ? (string)$u[$alan] : ''); };
    $secili_kat = $u ? $u['kategori_id'] : sayi_girdisi('kategori');
    ?>
<form method="post" action="<?php echo e(bag($dosya)); ?>" class="form" enctype="multipart/form-data" data-yerinde="evet">
  <?php echo csrf_alan(); ?><input type="hidden" name="islem" value="urun_kaydet"><input type="hidden" name="id" value="<?php echo $u ? (int)$u['id'] : 0; ?>">
  <fieldset><legend><?php echo e(t('Temel bilgiler')); ?></legend>
    <div class="alan"><label for="u-kategori"><?php echo e(t('Kategori')); ?></label><select id="u-kategori" name="kategori" required>
      <?php foreach ($kategoriler as $k) echo '<option value="' . (int)$k['id'] . '"' . sec($secili_kat, $k['id']) . '>' . e($k['ad_tr']) . '</option>'; ?></select></div>
    <div class="alan"><label for="u-ad_tr"><?php echo e(t('Ürün adı, Türkçe')); ?></label><input id="u-ad_tr" name="ad_tr" maxlength="120" required value="<?php echo $deger('ad_tr'); ?>"></div>
    <div class="alan"><label for="u-ad_en"><?php echo e(t('Ürün adı, İngilizce')); ?></label><input id="u-ad_en" name="ad_en" maxlength="120" lang="en" value="<?php echo $deger('ad_en'); ?>"></div>
    <div class="alan"><label for="u-aciklama_tr"><?php echo e(t('Açıklama, Türkçe')); ?></label><textarea id="u-aciklama_tr" name="aciklama_tr" maxlength="1000" rows="3"><?php echo $deger('aciklama_tr'); ?></textarea></div>
    <div class="alan"><label for="u-aciklama_en"><?php echo e(t('Açıklama, İngilizce')); ?></label><textarea id="u-aciklama_en" name="aciklama_en" maxlength="1000" rows="3" lang="en"><?php echo $deger('aciklama_en'); ?></textarea></div>
    <div class="alan"><label for="u-miktar"><?php echo e(t('Miktar ya da gramaj, isteğe bağlı (örnek: 250 gr)')); ?></label><input id="u-miktar" name="miktar" maxlength="40" value="<?php echo $deger('miktar'); ?>"></div>
    <div class="alan alan-kisa"><label for="u-sira"><?php echo e(t('Sıra')); ?></label><input id="u-sira" name="sira" type="number" min="0" max="99999" value="<?php echo $u ? (int)$u['sira'] : 0; ?>"></div>
    <div class="alan onay"><input type="checkbox" id="u-aktif" name="aktif" value="1"<?php echo isaret(!$u || $u['aktif']); ?>><label for="u-aktif"><?php echo e(t('Menüde göster')); ?></label></div>
  </fieldset>
  <fieldset><legend><?php echo e(t('Porsiyonlar ve fiyatlar')); ?></legend>
    <p class="ipucu"><?php echo e(t('Tek fiyatlı üründe porsiyon adını boş bırak. İçkilerde tek, duble, 35 lik gibi porsiyonlar ekleyebilirsin.')); ?></p>
    <?php
    $porsiyonlar = $u ? $u['porsiyonlar'] : array();
    $toplam = count($porsiyonlar) + 3;
    for ($i = 0; $i < $toplam; $i++) {
        $p = isset($porsiyonlar[$i]) ? $porsiyonlar[$i] : null;
        echo '<fieldset class="satir-grubu"><legend>' . e($p ? t('Porsiyon %d: %s', $i + 1, $p['ad_tr']) : t('Yeni porsiyon %d', $i + 1)) . '</legend>';
        echo '<div class="alan"><label for="p-ad-' . $i . '">' . e(t('Porsiyon adı, Türkçe')) . '</label><input id="p-ad-' . $i . '" name="p_ad_tr[' . $i . ']" maxlength="60" value="' . e($p && $p['ad_tr'] !== 'Porsiyon' ? $p['ad_tr'] : '') . '"></div>';
        echo '<div class="alan"><label for="p-en-' . $i . '">' . e(t('Porsiyon adı, İngilizce')) . '</label><input id="p-en-' . $i . '" name="p_ad_en[' . $i . ']" maxlength="60" lang="en" value="' . e($p ? (string)$p['ad_en'] : '') . '"></div>';
        echo '<div class="alan alan-kisa"><label for="p-fiyat-' . $i . '">' . e(t('Fiyat')) . '</label><input id="p-fiyat-' . $i . '" name="p_fiyat[' . $i . ']" inputmode="decimal" value="' . e($p ? rtrim(rtrim(number_format((float)$p['fiyat'], 2, ',', ''), '0'), ',') : '') . '"></div>';
        if ($p) echo '<div class="alan onay"><input type="checkbox" id="p-sil-' . $i . '" name="p_sil[' . $i . ']" value="1"><label for="p-sil-' . $i . '">' . e(t('Bu porsiyonu sil')) . '</label></div>';
        echo '</fieldset>';
    }
    ?>
  </fieldset>
  <fieldset><legend><?php echo e(t('Seçenek grupları, isteğe bağlı')); ?></legend>
    <p class="ipucu"><?php echo e(t('Örnekler: "Sos seçimi" zorunlu, en az 1 en çok 1; "Ekstralar" en çok 3 ve ücretli; "Çıkarılacak malzemeler" (soğansız, turşusuz) ücretsiz. En çok 0 sınırsız demektir. Seçeneği olmayan grup kaydedilmez.')); ?></p>
    <?php
    $gruplar = $u ? array_values($u['gruplar']) : array();
    $gruplar[] = null;
    $si = 0;
    foreach ($gruplar as $gi => $g) {
        echo '<fieldset class="satir-grubu"><legend>' . e($g ? t('Grup %d: %s', $gi + 1, cift($g, 'ad')) : t('Yeni grup')) . '</legend>';
        echo '<div class="alan"><label for="g-ad-' . $gi . '">' . e(t('Grup adı, Türkçe')) . '</label><input id="g-ad-' . $gi . '" name="g_ad_tr[' . $gi . ']" maxlength="60" value="' . e($g ? $g['ad_tr'] : '') . '"></div>';
        echo '<div class="alan"><label for="g-en-' . $gi . '">' . e(t('Grup adı, İngilizce')) . '</label><input id="g-en-' . $gi . '" name="g_ad_en[' . $gi . ']" maxlength="60" lang="en" value="' . e($g ? (string)$g['ad_en'] : '') . '"></div>';
        echo '<div class="alan"><label for="g-tur-' . $gi . '">' . e(t('Grubun türü')) . '</label><select id="g-tur-' . $gi . '" name="g_tur[' . $gi . ']">';
        foreach (secenek_grup_turleri() as $tk => $tad) echo '<option value="' . e($tk) . '"' . sec($g ? $g['tur'] : 'ekle', $tk) . '>' . e($tad) . '</option>';
        echo '</select></div>';
        echo '<div class="alan alan-kisa"><label for="g-az-' . $gi . '">' . e(t('En az seçim (0: isteğe bağlı)')) . '</label><input type="number" min="0" max="20" id="g-az-' . $gi . '" name="g_en_az[' . $gi . ']" value="' . ($g ? (int)$g['en_az'] : 0) . '"></div>';
        echo '<div class="alan alan-kisa"><label for="g-cok-' . $gi . '">' . e(t('En çok seçim (0: sınırsız)')) . '</label><input type="number" min="0" max="20" id="g-cok-' . $gi . '" name="g_en_cok[' . $gi . ']" value="' . ($g ? (int)$g['en_cok'] : 0) . '"></div>';
        if ($g) echo '<div class="alan onay"><input type="checkbox" id="g-sil-' . $gi . '" name="g_sil[' . $gi . ']" value="1"><label for="g-sil-' . $gi . '">' . e(t('Bu grubu seçenekleriyle birlikte sil')) . '</label></div>';
        $liste = $g ? $g['secenekler'] : array();
        $toplam = count($liste) + ($g ? 2 : 4);
        for ($j = 0; $j < $toplam; $j++, $si++) {
            $o = isset($liste[$j]) ? $liste[$j] : null;
            echo '<fieldset class="satir-grubu"><legend>' . e($o ? t('Seçenek: %s', $o['ad_tr']) : t('Yeni seçenek %d', $j + 1)) . '</legend>';
            echo '<input type="hidden" name="s_grup[' . $si . ']" value="' . $gi . '">';
            echo '<div class="alan"><label for="s-ad-' . $si . '">' . e(t('Seçenek adı, Türkçe')) . '</label><input id="s-ad-' . $si . '" name="s_ad_tr[' . $si . ']" maxlength="60" value="' . e($o ? $o['ad_tr'] : '') . '"></div>';
            echo '<div class="alan"><label for="s-en-' . $si . '">' . e(t('Seçenek adı, İngilizce')) . '</label><input id="s-en-' . $si . '" name="s_ad_en[' . $si . ']" maxlength="60" lang="en" value="' . e($o ? (string)$o['ad_en'] : '') . '"></div>';
            echo '<div class="alan alan-kisa"><label for="s-fiyat-' . $si . '">' . e(t('Ek fiyat, yoksa boş (çıkarılacak malzemede kullanılmaz)')) . '</label><input id="s-fiyat-' . $si . '" name="s_fiyat[' . $si . ']" inputmode="decimal" value="' . e($o && (float)$o['ek_fiyat'] ? rtrim(rtrim(number_format((float)$o['ek_fiyat'], 2, ',', ''), '0'), ',') : '') . '"></div>';
            if ($o) echo '<div class="alan onay"><input type="checkbox" id="s-sil-' . $si . '" name="s_sil[' . $si . ']" value="1"><label for="s-sil-' . $si . '">' . e(t('Bu seçeneği sil')) . '</label></div>';
            echo '</fieldset>';
        }
        echo '</fieldset>';
    }
    ?>
    <p class="ipucu"><?php echo e(t('Daha fazla grup ya da seçenek için kaydedip sayfayı yeniden aç; her kayıttan sonra yeni boş alanlar eklenir.')); ?></p>
  </fieldset>
  <fieldset><legend><?php echo e(t('Alerjenler')); ?></legend>
    <?php $var = $u ? array_keys(alerjen_coz($u['alerjenler'])) : array();
    foreach (alerjen_listesi() as $k => $ad) echo '<div class="alan onay"><input type="checkbox" id="al-' . e($k) . '" name="alerjen[]" value="' . e($k) . '"' . isaret(in_array($k, $var, true)) . '><label for="al-' . e($k) . '">' . e($ad) . '</label></div>'; ?>
  </fieldset>
  <fieldset><legend><?php echo e(t('Özellikler')); ?></legend>
    <?php foreach (urun_isaretleri() as $k => $ad) echo '<div class="alan onay"><input type="checkbox" id="is-' . e($k) . '" name="' . e($k) . '" value="1"' . isaret($u && $u[$k]) . '><label for="is-' . e($k) . '">' . e($ad) . '</label></div>'; ?>
  </fieldset>
  <?php menu_gorsel_alanlari_bas('urun', $u, 'u-gorsel', t('Fotoğraf')); ?>
  <button type="submit" class="dugme birincil"><?php echo e(t('Kaydet')); ?></button>
</form>
<?php
    if ($u) {
        echo '<div class="dugmeler"><a class="dugme" href="' . e(bag('mekan/toplu-zam.php?urun=' . (int)$u['id'] . '#fiyat-gecmisi')) . '">' . e(t('Bu ürünün fiyat geçmişi')) . '</a></div>';
        panel_islem($dosya, 'urun_sil', t('Ürünü sil'), array('id' => $u['id']), 'dugme tehlike', t('%s menüden silinsin mi?', $u['ad_tr']));
    }
    panel_alt();
    exit;
}

/* ---------- Menü listesi ---------- */
panel_ust(t('Menü'));
$ornek = (int)tek_deger('SELECT COUNT(*) FROM urunler WHERE ornek = 1');
if ($ornek) {
    echo '<div class="mesaj mesaj-uyari" role="note"><p>' . e(t('%d ürünün fiyatı kurulumdan gelen örnek fiyat. Ürünleri tek tek kaydedince ya da hepsini kontrol edip aşağıdan onaylayınca uyarı kalkar.', $ornek)) . '</p>';
    if (girdi('ornek') !== '1') panel_dugmesi($dosya, t('Yalnızca örnek fiyatlıları göster'), array('ornek' => '1'));
    panel_islem($dosya, 'ornek_onayla', t('Fiyatları kontrol ettim, uyarıyı kaldır'), array(), 'dugme', t('Bütün örnek fiyatlar gerçek fiyat olarak kabul edilsin mi?'));
    echo '</div>';
}
$yalniz_ornek = girdi('ornek') === '1';
echo '<div class="dugmeler">';
panel_dugmesi($dosya, t('Yeni ürün ekle'), array('urun' => '0'), 'dugme birincil');
if (yetki_var('stok')) panel_dugmesi('mekan/stok.php', t('Stok ve bugün yok'));
echo '</div>';

foreach ($kategoriler as $k) {
    $urunler = $yalniz_ornek ? array_filter($k['urunler'], function ($u) { return $u['ornek']; }) : $k['urunler'];
    if ($yalniz_ornek && !$urunler) continue;
    $hid = 'kat-' . (int)$k['id'];
    echo '<section aria-labelledby="' . $hid . '"><h2 id="' . $hid . '">' . e($k['ad_tr']) . '</h2>';
    $bilgi = array($hedefler[$k['hedef']] ?? $k['hedef'], t('%d ürün', count($k['urunler'])));
    if (!$k['aktif']) $bilgi[] = t('menüde gizli');
    if ($k['saat_bas']) $bilgi[] = kategori_saat_metni($k);
    echo '<p>' . e(implode(', ', $bilgi)) . '</p>';
    if ($urunler) {
        echo '<ul class="urun-listesi">';
        foreach ($urunler as $u) {
            $fiyatlar = array();
            foreach ($u['porsiyonlar'] as $p) $fiyatlar[] = ($p['ad_tr'] !== 'Porsiyon' ? $p['ad_tr'] . ' ' : '') . fiyat_yaz($p['fiyat']);
            $ek = array();
            if (!$u['aktif']) $ek[] = t('gizli');
            if ($u['ornek']) $ek[] = t('örnek fiyat');
            if (urun_bugun_yok_mu($u)) $ek[] = t('bugün yok');
            echo '<li><span>' . e($u['ad_tr'] . ': ' . ($fiyatlar ? implode(', ', $fiyatlar) : t('fiyat yok')) . ($ek ? ' (' . implode(', ', $ek) . ')' : '')) . '</span> ';
            panel_dugmesi($dosya, t('Düzenle'), array('urun' => $u['id']), 'dugme kucuk');
            echo '</li>';
        }
        echo '</ul>';
    }
    if (!$yalniz_ornek) {
        panel_dugmesi($dosya, t('%s kategorisine ürün ekle', $k['ad_tr']), array('urun' => '0', 'kategori' => $k['id']), 'dugme kucuk');
        echo '<details class="kutu"><summary>' . e(t('Kategoriyi düzenle: %s', $k['ad_tr'])) . '</summary>';
        kategori_formu($dosya, $k, $hedefler);
        if (!$k['urunler']) panel_islem($dosya, 'kategori_sil', t('Kategoriyi sil'), array('id' => $k['id']), 'dugme tehlike', t('%s silinsin mi?', $k['ad_tr']));
        echo '</details>';
    }
    echo '</section>';
}

function kategori_formu($dosya, $k, $hedefler) {
    $id = $k ? (int)$k['id'] : 0;
    $v = function ($a) use ($k) { return e($k ? (string)$k[$a] : ''); };
    echo '<form method="post" action="' . e(bag($dosya)) . '" class="form" enctype="multipart/form-data" data-yerinde="evet">' . csrf_alan() . '<input type="hidden" name="islem" value="kategori_kaydet"><input type="hidden" name="id" value="' . $id . '">';
    echo '<div class="alan"><label for="kat-ad-' . $id . '">' . e(t('Kategori adı, Türkçe')) . '</label><input id="kat-ad-' . $id . '" name="ad_tr" maxlength="100" required value="' . $v('ad_tr') . '"></div>';
    echo '<div class="alan"><label for="kat-en-' . $id . '">' . e(t('Kategori adı, İngilizce')) . '</label><input id="kat-en-' . $id . '" name="ad_en" maxlength="100" lang="en" value="' . $v('ad_en') . '"></div>';
    echo '<div class="alan"><label for="kat-act-' . $id . '">' . e(t('Kısa açıklama, Türkçe, isteğe bağlı')) . '</label><input id="kat-act-' . $id . '" name="aciklama_tr" maxlength="500" value="' . $v('aciklama_tr') . '"></div>';
    echo '<div class="alan"><label for="kat-ace-' . $id . '">' . e(t('Kısa açıklama, İngilizce, isteğe bağlı')) . '</label><input id="kat-ace-' . $id . '" name="aciklama_en" maxlength="500" lang="en" value="' . $v('aciklama_en') . '"></div>';
    echo '<div class="alan"><label for="kat-hedef-' . $id . '">' . e(t('Siparişleri kim hazırlar')) . '</label><select id="kat-hedef-' . $id . '" name="hedef">';
    foreach ($hedefler as $h => $ad) echo '<option value="' . e($h) . '"' . sec($k ? $k['hedef'] : 'mutfak', $h) . '>' . e($ad) . '</option>';
    echo '</select><p class="ipucu">' . e(t('Bar ekranı ayarlardan kapalıysa bar ürünleri doğrudan garsona düşer.')) . '</p></div>';
    if (servis_sirasi_acik_mi()) {
        echo '<div class="alan"><label for="kat-servis-' . $id . '">' . e(t('Servis sırası')) . '</label><select id="kat-servis-' . $id . '" name="servis" aria-describedby="kat-servis-ipucu-' . $id . '">';
        foreach (servis_siralari() as $sk => $sad) echo '<option value="' . (int)$sk . '"' . sec($k ? (string)(int)$k['servis'] : '0', (string)$sk) . '>' . e($sad) . '</option>';
        echo '</select><p class="ipucu" id="kat-servis-ipucu-' . $id . '">' . e(t('Sırası olan ürünler, masada önceki servis bitip garson "Sonraki servisi başlat" diyene kadar mutfakta bekler. İçecekler için "Sırası yok" seç.')) . '</p></div>';
    } else echo '<input type="hidden" name="servis" value="' . ($k ? (int)$k['servis'] : 0) . '">';
    echo '<fieldset><legend>' . e(t('Servis saatleri, isteğe bağlı (örneğin kahvaltı 08:00 ile 12:00)')) . '</legend>';
    echo '<div class="alan alan-kisa"><label for="kat-bas-' . $id . '">' . e(t('Başlangıç')) . '</label><input type="time" id="kat-bas-' . $id . '" name="saat_bas" value="' . $v('saat_bas') . '"></div>';
    echo '<div class="alan alan-kisa"><label for="kat-bit-' . $id . '">' . e(t('Bitiş')) . '</label><input type="time" id="kat-bit-' . $id . '" name="saat_bit" value="' . $v('saat_bit') . '"></div></fieldset>';
    echo '<div class="alan alan-kisa"><label for="kat-sira-' . $id . '">' . e(t('Sıra')) . '</label><input type="number" id="kat-sira-' . $id . '" name="sira" min="0" max="99999" value="' . ($k ? (int)$k['sira'] : 0) . '"></div>';
    echo '<div class="alan onay"><input type="checkbox" id="kat-alk-' . $id . '" name="alkollu" value="1"' . isaret($k && $k['alkollu']) . '><label for="kat-alk-' . $id . '">' . e(t('Alkollü içecek kategorisi')) . '</label></div>';
    echo '<div class="alan onay"><input type="checkbox" id="kat-aktif-' . $id . '" name="aktif" value="1"' . isaret(!$k || $k['aktif']) . '><label for="kat-aktif-' . $id . '">' . e(t('Menüde göster')) . '</label></div>';
    menu_gorsel_alanlari_bas('kategori', $k, 'kat-gorsel-' . $id, t('Kategori görseli, isteğe bağlı'));
    echo '<button type="submit" class="dugme birincil">' . e($k ? t('Kategoriyi kaydet') : t('Kategoriyi ekle')) . '</button></form>';
}

if (!$yalniz_ornek) {
    echo '<section aria-labelledby="yeni-kat"><h2 id="yeni-kat">' . e(t('Yeni kategori')) . '</h2>';
    kategori_formu($dosya, null, $hedefler);
    echo '</section>';
    echo '<section aria-labelledby="aktarim"><h2 id="aktarim">' . e(t('İçe ve dışa aktarım')) . '</h2>';
    echo '<p>' . e(t('Menüyü CSV (Excel) ya da JSON olarak indirebilir, düzenleyip geri yükleyebilirsin. Aynı kategoride aynı adlı ürün güncellenir, yenileri eklenir; hiçbir şey silinmez.')) . '</p><div class="dugmeler">';
    echo '<a class="dugme" href="' . e(bag('mekan/menu.php?disa=csv')) . '" download>' . e(t('CSV olarak indir')) . '</a>';
    echo '<a class="dugme" href="' . e(bag('mekan/menu.php?disa=json')) . '" download>' . e(t('JSON olarak indir')) . '</a></div>';
    echo '<form method="post" action="' . e(bag($dosya)) . '" class="form" enctype="multipart/form-data" data-yerinde="evet" data-onay="' . e(t('Dosyadaki menü içe aktarılsın mı?')) . '">' . csrf_alan()
        . '<input type="hidden" name="islem" value="ice_aktar"><div class="alan"><label for="ice-dosya">' . e(t('CSV ya da JSON dosyası (en fazla 2 MB)')) . '</label>'
        . '<input type="file" id="ice-dosya" name="dosya" accept=".csv,.json,text/csv,application/json" required></div><button type="submit" class="dugme">' . e(t('İçe aktar')) . '</button></form>';
    echo '</section>';
}
panel_alt();
