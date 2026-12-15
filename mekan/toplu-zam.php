<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Toplu zam ve fiyat geçmişi.
 * Bir kategoriye ya da bütün menüye yüzde ya da tutar olarak zam (eksi değerle indirim) uygulanır.
 * Önce önizleme gösterilir; zam hemen ya da ileri bir tarih ve saatte uygulanabilir, bekleyen zam iptal edilebilir.
 * Her fiyat değişikliği (elle, toplu, içe aktarma) fiyat geçmişine yazılır.
 */
require_once __DIR__ . '/ortak.php';
giris_zorunlu('menu');
$dosya = 'mekan/toplu-zam.php';
$kategoriler = tum_satirlar('SELECT id, ad_tr FROM kategoriler ORDER BY sira, id');
$kat_adlari = array();
foreach ($kategoriler as $k) $kat_adlari[(int)$k['id']] = $k['ad_tr'];

// Formdaki değerleri okur ve denetler. Hata varsa [null, mesaj, alan] döner.
function zam_formunu_oku($kat_adlari) {
    $z = array();
    $z['kategori_id'] = sayi_girdisi('kategori');
    if ($z['kategori_id'] && !isset($kat_adlari[$z['kategori_id']])) return array(null, t('Kategori bulunamadı.'), 'zam-kategori');
    $z['tur'] = girdi('tur') === 'tutar' ? 'tutar' : 'yuzde';
    $ham = str_replace(array(' ', '%'), '', trim(girdi_metin('deger', 40)));
    $eksi = $ham !== '' && ($ham[0] === '-' || $ham[0] === '+') ? $ham[0] === '-' : false;
    if ($ham !== '' && ($ham[0] === '-' || $ham[0] === '+')) $ham = substr($ham, 1);
    $deger = tutar_oku($ham);
    if ($deger === null || $deger <= 0) return array(null, t('Zam miktarını yaz. İndirim için başına eksi işareti koy.'), 'zam-deger');
    if ($eksi) $deger = -$deger;
    if ($z['tur'] === 'yuzde' && ($deger < -90 || $deger > 500)) return array(null, t('Yüzde, eksi 90 ile 500 arasında olmalı.'), 'zam-deger');
    if ($z['tur'] === 'tutar' && abs($deger) > 100000) return array(null, t('Tutar en fazla 100.000 olabilir.'), 'zam-deger');
    $z['deger'] = $deger;
    $y = sayi_girdisi('yuvarlama', 0, 10);
    $z['yuvarlama'] = in_array($y, array(1, 5, 10), true) ? $y : 0;
    $z['secenekler'] = girdi('secenekler') === '1' ? 1 : 0;
    $z['zaman'] = girdi('zaman') === 'ileri' ? 'ileri' : 'simdi';
    $z['tarih'] = girdi_metin('tarih', 20);
    $z['saat'] = girdi_metin('saat', 10);
    $z['uygulama'] = gmdate('Y-m-d H:i:s');
    if ($z['zaman'] === 'ileri') {
        if (!tarih_gecerli($z['tarih'])) return array(null, t('Uygulama tarihini yaz.'), 'zam-tarih');
        if (!saat_gecerli($z['saat'])) return array(null, t('Uygulama saatini yaz.'), 'zam-saat');
        $z['uygulama'] = yerelden_utc($z['tarih'] . ' ' . $z['saat'] . ':00');
        if ($z['uygulama'] <= gmdate('Y-m-d H:i:s')) return array(null, t('Uygulama zamanı ileride olmalı. Hemen uygulamak için "Hemen" seçeneğini seç.'), 'zam-tarih');
        if ($z['uygulama'] > gmdate('Y-m-d H:i:s', time() + 366 * 86400)) return array(null, t('Uygulama zamanı en fazla bir yıl sonrası olabilir.'), 'zam-tarih');
    }
    return array($z, '', '');
}

$onizleme = null;
$form = array('kategori_id' => 0, 'tur' => 'yuzde', 'deger' => '', 'yuvarlama' => 0, 'secenekler' => 0, 'zaman' => 'simdi', 'tarih' => '', 'saat' => '');
if (panel_post_denetle($dosya)) {
    $islem = girdi('islem');
    if ($islem === 'iptal') {
        $id = sayi_girdisi('zam');
        $n = sorgu("UPDATE toplu_zamlar SET durum = 'iptal' WHERE id = ? AND durum = 'bekliyor'", array($id))->rowCount();
        if (!$n) panel_hata(t('Bekleyen zam bulunamadı; uygulanmış ya da iptal edilmiş olabilir.'), $dosya);
        islem_kaydet('toplu_zam', t('Bekleyen toplu zam iptal edildi'));
        panel_sonuc(t('Bekleyen zam iptal edildi.'), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'onizle' || $islem === 'kaydet') {
        list($z, $hata, $alan) = zam_formunu_oku($kat_adlari);
        if (!$z) {
            if ($islem === 'kaydet') panel_hata($hata, $dosya, $alan);
            bildir('hata', $hata);
            yonlendir($dosya);
        }
        if ($islem === 'kaydet') {
            $u = oturum_kullanici();
            sorgu('INSERT INTO toplu_zamlar (kategori_id, tur, deger, yuvarlama, secenekler, uygulama, durum, olusturan_id, olusturma) VALUES (?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
                array($z['kategori_id'] ?: null, $z['tur'], $z['deger'], $z['yuvarlama'], $z['secenekler'], $z['uygulama'], 'bekliyor', $u['id']));
            $id = (int)son_id();
            if ($z['zaman'] === 'simdi') {
                $adet = toplu_zam_uygula($id);
                panel_sonuc(t('Toplu zam uygulandı: %d fiyat değişti.', $adet), $dosya, '', array('yenile' => true));
            }
            islem_kaydet('toplu_zam', t('Toplu zam zamanlandı: %s', tarih_yaz($z['uygulama'])));
            panel_sonuc(t('Zam %s tarihinde uygulanmak üzere kaydedildi.', tarih_yaz($z['uygulama'])), $dosya, '', array('yenile' => true));
        }
        $form = $z;
        $onizleme = toplu_zam_hesapla($z['kategori_id'], $z['tur'], $z['deger'], $z['yuvarlama'], $z['secenekler']);
    } else {
        panel_hata(t('Geçersiz işlem.'), $dosya);
    }
}

panel_ust(t('Toplu zam ve fiyat geçmişi'));
echo '<div class="dugmeler">';
panel_dugmesi('mekan/menu.php', t('Menüye dön'));
echo '</div>';

// Önizleme sonucu
if ($onizleme !== null) {
    $metin = toplu_zam_metni(array('kategori_id' => $form['kategori_id'], 'tur' => $form['tur'], 'deger' => $form['deger'], 'yuvarlama' => $form['yuvarlama'], 'secenekler' => $form['secenekler']));
    echo '<section aria-labelledby="zam-onizleme" class="kutu"><h2 id="zam-onizleme" tabindex="-1">' . e(t('Önizleme: %d fiyat değişecek', count($onizleme))) . '</h2>';
    echo '<p>' . e(ucfirst($metin) . ', ' . ($form['zaman'] === 'ileri' ? t('%s tarihinde uygulanacak', tarih_yaz($form['uygulama'])) : t('hemen uygulanacak')) . '.') . '</p>';
    if (!$onizleme) {
        echo '<p>' . e(t('Bu ayarlarla değişecek fiyat yok.')) . '</p>';
    } else {
        echo '<ul class="kayit-listesi">';
        foreach (array_slice($onizleme, 0, 300) as $d) {
            echo '<li>' . e(t('%s, %s: %s yerine %s', $d['urun_adi'], $d['kalem_adi'], fiyat_yaz($d['eski']), fiyat_yaz($d['yeni']))) . '</li>';
        }
        echo '</ul>';
        if (count($onizleme) > 300) echo '<p>' . e(t('ve %d fiyat daha.', count($onizleme) - 300)) . '</p>';
        echo '<p class="ipucu">' . e(t('Zamanlanmış zamda fiyatlar uygulama anındaki fiyatlar üzerinden yeniden hesaplanır.')) . '</p>';
        echo '<form method="post" action="' . e(bag($dosya)) . '" class="form" data-yerinde="evet" data-onay="' . e(t('Zam kaydedilsin mi?')) . '">' . csrf_alan()
            . '<input type="hidden" name="islem" value="kaydet">';
        foreach (array('kategori' => $form['kategori_id'], 'tur' => $form['tur'], 'deger' => number_format($form['deger'], 2, ',', ''), 'yuvarlama' => $form['yuvarlama'],
                       'secenekler' => $form['secenekler'], 'zaman' => $form['zaman'], 'tarih' => $form['tarih'], 'saat' => $form['saat']) as $ad => $deger) {
            echo '<input type="hidden" name="' . e($ad) . '" value="' . e((string)$deger) . '">';
        }
        echo '<button type="submit" class="dugme birincil">' . e($form['zaman'] === 'ileri' ? t('Zammı zamanla') : t('Zammı şimdi uygula')) . '</button></form>';
    }
    echo '</section>';
}

// Zam formu (önizleme normal POST ile sayfayı yeniden çizer)
echo '<section aria-labelledby="zam-yeni"><h2 id="zam-yeni">' . e(t('Yeni toplu zam')) . '</h2>';
echo '<form method="post" action="' . e(bag($dosya)) . '" class="form">' . csrf_alan() . '<input type="hidden" name="islem" value="onizle">';
echo '<div class="alan"><label for="zam-kategori">' . e(t('Hangi ürünlere')) . '</label><select id="zam-kategori" name="kategori"><option value="0">' . e(t('Bütün menü')) . '</option>';
foreach ($kategoriler as $k) echo '<option value="' . (int)$k['id'] . '"' . sec($form['kategori_id'], $k['id']) . '>' . e($k['ad_tr']) . '</option>';
echo '</select></div>';
echo '<fieldset><legend>' . e(t('Zam türü')) . '</legend>';
echo '<div class="secim"><input type="radio" id="tur-yuzde" name="tur" value="yuzde"' . ($form['tur'] === 'yuzde' ? ' checked' : '') . '><label for="tur-yuzde">' . e(t('Yüzde')) . '</label></div>';
echo '<div class="secim"><input type="radio" id="tur-tutar" name="tur" value="tutar"' . ($form['tur'] === 'tutar' ? ' checked' : '') . '><label for="tur-tutar">' . e(t('Tutar (her fiyata eklenir)')) . '</label></div></fieldset>';
echo '<div class="alan alan-kisa"><label for="zam-deger">' . e(t('Miktar (indirim için başına eksi koy, örneğin -10)')) . '</label><input type="text" inputmode="decimal" id="zam-deger" name="deger" required value="'
    . e($form['deger'] === '' ? '' : number_format($form['deger'], 2, ',', '')) . '"></div>';
echo '<div class="alan alan-kisa"><label for="zam-yuvarlama">' . e(t('Yuvarlama')) . '</label><select id="zam-yuvarlama" name="yuvarlama">';
foreach (array(0 => t('Yuvarlama yok, kuruşlu'), 1 => t('En yakın 1 liraya'), 5 => t('En yakın 5 liraya'), 10 => t('En yakın 10 liraya')) as $k => $ad) echo '<option value="' . $k . '"' . sec($form['yuvarlama'], $k) . '>' . e($ad) . '</option>';
echo '</select></div>';
echo '<div class="secim"><input type="checkbox" id="zam-secenek" name="secenekler" value="1"' . ($form['secenekler'] ? ' checked' : '') . '><label for="zam-secenek">' . e(t('Ücretli seçeneklere de uygula (ekstra peynir gibi)')) . '</label></div>';
echo '<fieldset><legend>' . e(t('Ne zaman uygulansın')) . '</legend>';
echo '<div class="secim"><input type="radio" id="zaman-simdi" name="zaman" value="simdi"' . ($form['zaman'] === 'simdi' ? ' checked' : '') . '><label for="zaman-simdi">' . e(t('Hemen')) . '</label></div>';
echo '<div class="secim"><input type="radio" id="zaman-ileri" name="zaman" value="ileri"' . ($form['zaman'] === 'ileri' ? ' checked' : '') . '><label for="zaman-ileri">' . e(t('İleri bir tarih ve saatte')) . '</label></div>';
echo '<div class="alan alan-kisa"><label for="zam-tarih">' . e(t('Tarih (ileri tarih seçildiyse)')) . '</label><input type="date" id="zam-tarih" name="tarih" value="' . e($form['tarih']) . '"></div>';
echo '<div class="alan alan-kisa"><label for="zam-saat">' . e(t('Saat (ileri tarih seçildiyse)')) . '</label><input type="time" id="zam-saat" name="saat" value="' . e($form['saat']) . '"></div>';
echo '</fieldset>';
echo '<button type="submit" class="dugme birincil">' . e(t('Önizle')) . '</button></form>';
echo '<p class="ipucu">' . e(t('Önizlemeden sonra zammı onaylarsın. Menüde ürünün yanında fiyat güncelleme tarihi gösterilmesi ayarlardan açılabilir. Basılı fiyat listesini güncellemek işletmenin sorumluluğundadır.')) . '</p>';
echo '</section>';

// Bekleyen ve geçmiş zamlar
$zamlar = tum_satirlar('SELECT z.*, u.ad_soyad FROM toplu_zamlar z LEFT JOIN kullanicilar u ON u.id = z.olusturan_id ORDER BY z.id DESC LIMIT 30');
if ($zamlar) {
    $durumlar = array('bekliyor' => t('bekliyor'), 'uygulandi' => t('uygulandı'), 'iptal' => t('iptal edildi'));
    echo '<section aria-labelledby="zam-liste"><h2 id="zam-liste">' . e(t('Toplu zamlar')) . '</h2><ul class="kayit-listesi">';
    foreach ($zamlar as $z) {
        $metin = ucfirst(toplu_zam_metni($z)) . '. ';
        if ($z['durum'] === 'uygulandi') $metin .= t('%s tarihinde uygulandı, %d fiyat değişti', tarih_yaz($z['uygulanma']), $z['etkilenen']);
        elseif ($z['durum'] === 'bekliyor') $metin .= t('%s tarihinde uygulanacak', tarih_yaz($z['uygulama']));
        else $metin .= $durumlar['iptal'];
        if ($z['ad_soyad']) $metin .= ', ' . t('kaydeden: %s', $z['ad_soyad']);
        echo '<li>' . e($metin);
        if ($z['durum'] === 'bekliyor') { echo ' '; zam_iptal_formu($dosya, $z['id']); }
        echo '</li>';
    }
    echo '</ul></section>';
}

function zam_iptal_formu($dosya, $id) {
    echo '<form method="post" action="' . e(bag($dosya)) . '" class="satir-formu" data-yerinde="evet" data-onay="' . e(t('Bekleyen zam iptal edilsin mi?')) . '">' . csrf_alan()
        . '<input type="hidden" name="islem" value="iptal"><input type="hidden" name="zam" value="' . (int)$id . '"><button type="submit" class="dugme kucuk tehlike">' . e(t('İptal et')) . '</button></form>';
}

// Fiyat geçmişi
$urun = sayi_girdisi('urun');
$sayfa = sayi_girdisi('sayfa', 1, 1000) ?: 1;
$adet = 50;
$kosul = $urun ? 'WHERE f.urun_id = ' . (int)$urun : '';
$toplam = (int)tek_deger("SELECT COUNT(*) FROM fiyat_gecmisi f $kosul");
$gecmis = tum_satirlar("SELECT f.*, u.ad_soyad FROM fiyat_gecmisi f LEFT JOIN kullanicilar u ON u.id = f.personel_id $kosul ORDER BY f.id DESC LIMIT $adet OFFSET " . (($sayfa - 1) * $adet));
$kaynaklar = array('elle' => t('elle'), 'toplu' => t('toplu zam'), 'aktar' => t('içe aktarma'), 'kurulum' => t('kurulum'));
echo '<section aria-labelledby="fiyat-gecmisi"><h2 id="fiyat-gecmisi">' . e(t('Fiyat geçmişi')) . '</h2>';
if ($urun) {
    $ad = tek_deger('SELECT ad_tr FROM urunler WHERE id = ?', array($urun));
    echo '<p>' . e(t('Yalnızca şu ürün gösteriliyor: %s.', $ad ? $ad : t('silinmiş ürün'))) . ' <a href="' . e(bag($dosya . '#fiyat-gecmisi')) . '">' . e(t('Bütün ürünleri göster')) . '</a></p>';
}
if (!$gecmis) {
    echo '<p>' . e(t('Henüz fiyat değişikliği yok.')) . '</p>';
} else {
    echo '<ul class="kayit-listesi">';
    foreach ($gecmis as $f) {
        $kalem = $f['kalem_adi'] ? $f['urun_adi'] . ', ' . $f['kalem_adi'] : $f['urun_adi'];
        if ($f['eski_fiyat'] === null) $degisim = t('eklendi: %s', fiyat_yaz($f['yeni_fiyat']));
        elseif ($f['yeni_fiyat'] === null) $degisim = t('kaldırıldı (eski fiyat %s)', fiyat_yaz($f['eski_fiyat']));
        else $degisim = t('%s yerine %s', fiyat_yaz($f['eski_fiyat']), fiyat_yaz($f['yeni_fiyat']));
        $metin = tarih_yaz($f['tarih']) . ', ' . $kalem . ': ' . $degisim . ', ' . ($kaynaklar[$f['kaynak']] ?? $f['kaynak']);
        if ($f['ad_soyad']) $metin .= ', ' . $f['ad_soyad'];
        echo '<li>' . e($metin) . '</li>';
    }
    echo '</ul>';
    $sayfa_sayisi = (int)ceil($toplam / $adet);
    if ($sayfa_sayisi > 1) {
        echo '<nav aria-label="' . e(t('Fiyat geçmişi sayfaları')) . '" class="dugmeler">';
        $ek = $urun ? '&urun=' . (int)$urun : '';
        if ($sayfa > 1) echo '<a class="dugme" href="' . e(bag($dosya . '?sayfa=' . ($sayfa - 1) . $ek . '#fiyat-gecmisi')) . '">' . e(t('Önceki sayfa')) . '</a>';
        echo '<span>' . e(t('Sayfa %d / %d', $sayfa, $sayfa_sayisi)) . '</span>';
        if ($sayfa < $sayfa_sayisi) echo '<a class="dugme" href="' . e(bag($dosya . '?sayfa=' . ($sayfa + 1) . $ek . '#fiyat-gecmisi')) . '">' . e(t('Sonraki sayfa')) . '</a>';
        echo '</nav>';
    }
}
echo '</section>';
panel_alt();
