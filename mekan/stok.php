<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Günlük stok ve "bugün yok". Günlük stok sıfırsa sınırsızdır; her gün kendiliğinden yenilenir.
 * Mutfak ve bar personeline de verilebilir.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/stok.php';
giris_zorunlu('stok');

if (panel_post_denetle($dosya)) {
    panel_izin('stok', $dosya);
    $islem = girdi('islem');
    if ($islem === 'kaydet') {
        $gunluk = girdi_dizi('gunluk', 'post');
        $kalan = girdi_dizi('kalan', 'post');
        $yok = girdi_dizi('yok', 'post');
        $n = 0;
        islem(function () use ($gunluk, $kalan, $yok, &$n) {
            foreach (tum_satirlar('SELECT id, stok_gunluk, stok_kalan, stok_tarih, bugun_yok FROM urunler FOR UPDATE') as $u) {
                $id = (int)$u['id'];
                if (!array_key_exists($id, $gunluk)) continue;
                $g = ctype_digit((string)$gunluk[$id]) ? min(100000, (int)$gunluk[$id]) : 0;
                $bugun_yok = isset($yok[$id]) ? bugun() : null;
                $k = isset($kalan[$id]) && ctype_digit((string)$kalan[$id]) ? min($g, (int)$kalan[$id]) : null;
                if ($g <= 0) { $k_deger = 0; $tarih = null; }
                elseif ($k !== null) { $k_deger = $k; $tarih = bugun(); }
                elseif ($u['stok_tarih'] === bugun()) { $k_deger = min($g, (int)$u['stok_kalan']); $tarih = bugun(); }
                else { $k_deger = $g; $tarih = bugun(); }
                $eski_yok = $u['bugun_yok'] === bugun() ? bugun() : null;
                if ((int)$u['stok_gunluk'] === $g && $eski_yok === $bugun_yok && ($g <= 0 || ($u['stok_tarih'] === $tarih && (int)$u['stok_kalan'] === $k_deger))) continue;
                sorgu('UPDATE urunler SET stok_gunluk = ?, stok_kalan = ?, stok_tarih = ?, bugun_yok = ? WHERE id = ?', array($g, $k_deger, $tarih, $bugun_yok, $id));
                $n++;
            }
        });
        if ($n) { islem_kaydet('stok', t('Stok güncellendi: %d ürün', $n)); canli_damga_yenile(); }
        panel_sonuc($n ? t('%d ürünün stoku güncellendi.', $n) : t('Değişiklik yok.'), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'yok' || $islem === 'var') {
        $u = tek_satir('SELECT id, ad_tr FROM urunler WHERE id = ?', array(sayi_girdisi('id')));
        if (!$u) panel_hata(t('Ürün bulunamadı.'), $dosya);
        if ($islem === 'yok') sorgu('UPDATE urunler SET bugun_yok = ? WHERE id = ?', array(bugun(), $u['id']));
        else sorgu('UPDATE urunler SET bugun_yok = NULL, stok_kalan = IF(stok_gunluk > 0 AND stok_tarih = ? AND stok_kalan = 0, stok_gunluk, stok_kalan) WHERE id = ?', array(bugun(), $u['id']));
        islem_kaydet('stok', ($islem === 'yok' ? t('Bugün yok: %s', $u['ad_tr']) : t('Yeniden var: %s', $u['ad_tr'])));
        canli_damga_yenile();
        panel_sonuc($islem === 'yok' ? t('%s bugün yok olarak işaretlendi.', $u['ad_tr']) : t('%s yeniden menüde.', $u['ad_tr']), $dosya, '', array('yenile' => true));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

panel_ust(t('Stok ve bugün yok'));
$stok_acik = modul_acik('stok_takibi');
if (!$stok_acik) echo '<p>' . e(t('Günlük adet stoğu ayarlardan kapalı. Burada yalnızca "bugün yok" işaretlenir.')) . '</p>';
else echo '<p>' . e(t('Günlük stok boşsa ya da sıfırsa ürün sınırsızdır. Sayı yazarsan her sabah o sayıdan başlar, sipariş geldikçe düşer ve bitince ürün menüde "bugün yok" olur. "Bugün yok" işareti gece yarısı kendiliğinden kalkar.')) . '</p>';
$kategoriler = menu_verisi(false);
$yoklar = array();
foreach ($kategoriler as $k) foreach ($k['urunler'] as $u) if (urun_bugun_yok_mu($u)) $yoklar[] = $u;
echo '<section aria-labelledby="bugun-yok"><h2 id="bugun-yok">' . e(t('Şu an bugün yok olanlar: %d', count($yoklar))) . '</h2>';
if ($yoklar) {
    echo '<ul>';
    foreach ($yoklar as $u) {
        echo '<li>' . e($u['ad_tr']) . ' ';
        panel_islem($dosya, 'var', t('%s yeniden var', $u['ad_tr']), array('id' => $u['id']), 'dugme kucuk');
        echo '</li>';
    }
    echo '</ul>';
} else {
    echo '<p>' . e(t('Hepsi var.')) . '</p>';
}
echo '</section>';

echo '<form method="post" action="' . e(bag($dosya)) . '" class="form" data-yerinde="evet">' . csrf_alan() . '<input type="hidden" name="islem" value="kaydet">';
foreach ($kategoriler as $k) {
    if (!$k['urunler']) continue;
    echo '<fieldset><legend>' . e($k['ad_tr']) . '</legend>';
    foreach ($k['urunler'] as $u) {
        $id = (int)$u['id'];
        $kalan = urun_kalan($u);
        echo '<fieldset class="satir-grubu"><legend>' . e($u['ad_tr'] . ($kalan !== null ? ', ' . t('bugün kalan %d', $kalan) : '')) . '</legend>';
        if ($stok_acik) echo '<div class="alan alan-kisa"><label for="g-' . $id . '">' . e(t('Günlük stok, boş ya da 0 sınırsız')) . '</label><input type="number" min="0" max="100000" id="g-' . $id . '" name="gunluk[' . $id . ']" value="' . ((int)$u['stok_gunluk'] ?: '') . '"></div>';
        else echo '<input type="hidden" name="gunluk[' . $id . ']" value="' . (int)$u['stok_gunluk'] . '">';
        if ($kalan !== null) echo '<div class="alan alan-kisa"><label for="k-' . $id . '">' . e(t('Bugün kalan')) . '</label><input type="number" min="0" max="100000" id="k-' . $id . '" name="kalan[' . $id . ']" value="' . $kalan . '"></div>';
        echo '<div class="alan onay"><input type="checkbox" id="y-' . $id . '" name="yok[' . $id . ']" value="1"' . isaret($u['bugun_yok'] === bugun()) . '><label for="y-' . $id . '">' . e(t('Bugün yok')) . '</label></div>';
        echo '</fieldset>';
    }
    echo '</fieldset>';
}
echo '<button type="submit" class="dugme birincil">' . e(t('Kaydet')) . '</button></form>';
panel_alt();
