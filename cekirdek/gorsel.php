<?php
// Site görselleri (logo, favicon, banner) ve ürün fotoğrafları.
// Dosyalar kök dizindeki yukleme klasöründe durur, adları script tarafından belirlenir.

function gorsel_turleri() {
    return array(
        'logo' => array('ad' => t('Logo'), 'en' => 600, 'uzantilar' => array('jpg', 'png', 'webp', 'gif')),
        'favicon' => array('ad' => t('Favicon'), 'en' => 180, 'uzantilar' => array('png', 'webp', 'ico')),
        'banner' => array('ad' => t('Banner'), 'en' => 1600, 'uzantilar' => array('jpg', 'png', 'webp', 'gif')),
        'urun' => array('ad' => t('Ürün fotoğrafı'), 'en' => 900, 'uzantilar' => array('jpg', 'png', 'webp')),
        'kategori' => array('ad' => t('Kategori görseli'), 'en' => 1200, 'uzantilar' => array('jpg', 'png', 'webp'))
    );
}

function yukleme_klasoru() {
    return dirname(__DIR__) . '/yukleme';
}

// Klasör yoksa oluşturur ve içine korumayı yazar.
// Bu klasörde PHP çalıştırma kapalıdır: biri resim kılığında kod yüklerse çalışmaz.
function yukleme_klasorunu_hazirla() {
    $klasor = yukleme_klasoru();
    if (!is_dir($klasor)) @mkdir($klasor, 0755, true);

    $koruma = $klasor . '/.htaccess';
    if (!file_exists($koruma)) {
        $icerik = "Options -Indexes\n"
            . "<IfModule mod_php.c>\n  php_flag engine off\n</IfModule>\n"
            . "<IfModule mod_php7.c>\n  php_flag engine off\n</IfModule>\n"
            . "<IfModule mod_php8.c>\n  php_flag engine off\n</IfModule>\n"
            . "<FilesMatch \"\\.(php|php3|php4|php5|php7|php8|phtml|phar|cgi|pl|py|sh)$\">\n"
            . "  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n"
            . "  <IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n  </IfModule>\n"
            . "</FilesMatch>\n";
        @file_put_contents($koruma, $icerik);
    }
    if (!file_exists($klasor . '/index.html')) {
        @file_put_contents($klasor . '/index.html', '');
    }
    return is_dir($klasor);
}

// Ayarda kayıtlı dosya adı. Dosya diskte yoksa boş döner, kırık görsel basılmaz.
function gorsel_dosyasi($tur) {
    $ad = basename((string)ayar('gorsel_' . $tur));
    if (!$ad) return '';
    // Ad yalnızca scriptin kendi ürettiği kalıba uyuyorsa kabul edilir.
    if (!preg_match('/^(logo|favicon|banner)-[a-f0-9]{6}\.(jpg|jpeg|png|webp|gif|ico)$/', $ad)) return '';
    if (!file_exists(yukleme_klasoru() . '/' . $ad)) return '';
    return $ad;
}

function gorsel_bagi($tur) {
    $ad = gorsel_dosyasi($tur);
    return $ad ? bag('yukleme/' . $ad) : '';
}

function gorsel_var_mi($tur) {
    return gorsel_dosyasi($tur) !== '';
}

function gorsel_kaldir($tur) {
    $ad = gorsel_dosyasi($tur);
    if ($ad) {
        $yol = yukleme_klasoru() . '/' . $ad;
        if (file_exists($yol)) @unlink($yol);
    }
    ayar_kaydet('gorsel_' . $tur, '');
}

// Dosyanın gerçekten resim olup olmadığı içeriğinden doğrulanır, uzantıya güvenilmez.
function gorsel_yukle($tur, $dosya, &$hata = null, $eski_ad = null) {
    $turler = gorsel_turleri();
    if (!isset($turler[$tur])) { $hata = t('Bilinmeyen görsel türü.'); return false; }
    if (!isset($dosya['error']) || $dosya['error'] === UPLOAD_ERR_NO_FILE) return null;

    if ($dosya['error'] !== UPLOAD_ERR_OK) {
        $hata = t('%s yüklenemedi. Dosya sunucunun izin verdiğinden büyük olabilir.', $turler[$tur]['ad']);
        return false;
    }
    // Menü fotoğrafları telefondan gelir ve büyük olur; yüklenince küçültüldüğü için sınır daha geniştir.
    $liste_mi = menu_gorsel_turu_mu($tur);
    // Menü görselleri her zaman yeniden kodlanır (içine gizlenmiş kod ve konum bilgisi silinir); bunun için GD şarttır.
    if ($liste_mi && !function_exists('imagecreatetruecolor')) {
        $hata = t('Sunucuda görsel işleme eklentisi (GD) yok; menü görseli yüklenemez. Barındırma firmandan GD eklentisini açmasını iste.');
        return false;
    }
    $sinir_mb = $liste_mi ? 8 : 2;
    if ($dosya['size'] > $sinir_mb * 1024 * 1024) {
        $hata = t('%s için dosya %d megabayttan büyük olamaz.', $turler[$tur]['ad'], $sinir_mb);
        return false;
    }
    if (!is_uploaded_file($dosya['tmp_name'])) {
        $hata = t('Dosya doğrulanamadı.');
        return false;
    }

    $bilgi = @getimagesize($dosya['tmp_name']);
    $ico_mu = false;
    if (!$bilgi) {
        // ico dosyalarını getimagesize tanımaz, imzasından bakılır.
        $bas = @file_get_contents($dosya['tmp_name'], false, null, 0, 4);
        $ico_mu = ($tur === 'favicon' && $bas === "\x00\x00\x01\x00");
        if (!$ico_mu) {
            $hata = t('Yüklenen dosya geçerli bir resim değil.');
            return false;
        }
    }

    $uzanti = 'png';
    if ($ico_mu) {
        $uzanti = 'ico';
    } else {
        $harita = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif');
        if (!isset($harita[$bilgi[2]])) {
            $hata = t('Bu resim biçimi kabul edilmiyor. JPG, PNG ya da WEBP kullan.');
            return false;
        }
        $uzanti = $harita[$bilgi[2]];
        if (!in_array($uzanti, $turler[$tur]['uzantilar'], true)) {
            $hata = t('Bu resim biçimi bu alan için kabul edilmiyor.');
            return false;
        }
    }

    // Çok büyük piksel ölçüleri sunucunun belleğini doldurur; böyle dosyalar reddedilir.
    if ($bilgi && ($bilgi[0] < 1 || $bilgi[1] < 1 || $bilgi[0] > 10000 || $bilgi[1] > 10000 || $bilgi[0] * $bilgi[1] > 50000000)) {
        $hata = t('Resmin ölçüleri çok büyük. En fazla 10.000 piksel genişlik ve yükseklik kabul edilir.');
        return false;
    }

    if (!yukleme_klasorunu_hazirla()) {
        $hata = t('Yükleme klasörü oluşturulamadı. yukleme klasörüne yazma izni ver.');
        return false;
    }

    $eski = $liste_mi ? menu_gorsel_adi($eski_ad, $tur) : gorsel_dosyasi($tur);
    $yeni_ad = $tur . '-' . ($liste_mi ? bin2hex(random_bytes(6)) : substr(bin2hex(random_bytes(4)), 0, 6)) . '.' . $uzanti;
    $hedef = yukleme_klasoru() . '/' . $yeni_ad;

    // Yeni dosya yerine konmadan eskisi silinmez; taşıma başarısız olursa eldeki görsel kaybolmaz.
    if (!@move_uploaded_file($dosya['tmp_name'], $hedef)) {
        $hata = t('Dosya yükleme klasörüne taşınamadı. Klasör izni 755 olmalı.');
        return false;
    }
    @chmod($hedef, 0644);
    if ($eski && $eski !== $yeni_ad) {
        $eski_yol = yukleme_klasoru() . '/' . $eski;
        if (file_exists($eski_yol)) @unlink($eski_yol);
    }

    if ($liste_mi) {
        // Menü fotoğrafı her zaman yeniden kodlanır: telefonun yazdığı konum gibi bilgiler silinir,
        // yan yatık çekilen fotoğraf düzeltilir, dosya küçülür. GD yoksa dosya olduğu gibi kalır.
        gorseli_kucult($hedef, $turler[$tur]['en'], $uzanti, true);
        return $yeni_ad;
    }
    if (!$ico_mu) gorseli_kucult($hedef, $turler[$tur]['en'], $uzanti);
    ayar_kaydet('gorsel_' . $tur, $yeni_ad);
    return true;
}

// Büyük dosyalar siteyi yavaşlatmasın diye küçültülür. GD yoksa dosya olduğu gibi kalır.
function gorseli_kucult($yol, $enbuyuk_en, $uzanti, $her_zaman = false) {
    if (!function_exists('imagecreatetruecolor')) return;
    $bilgi = @getimagesize($yol);
    if (!$bilgi || (!$her_zaman && $bilgi[0] <= $enbuyuk_en)) return;

    switch ($bilgi[2]) {
        case IMAGETYPE_JPEG: $kaynak = @imagecreatefromjpeg($yol); break;
        case IMAGETYPE_PNG: $kaynak = @imagecreatefrompng($yol); break;
        case IMAGETYPE_WEBP: $kaynak = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($yol) : null; break;
        case IMAGETYPE_GIF: $kaynak = @imagecreatefromgif($yol); break;
        default: $kaynak = null;
    }
    if (!$kaynak) return;

    // Telefon fotoğrafındaki yön bilgisi uygulanır; yeniden kodlayınca bu bilgi kaybolacağı için önce döndürülür.
    if ($bilgi[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif = @exif_read_data($yol);
        $yon = is_array($exif) && isset($exif['Orientation']) ? (int)$exif['Orientation'] : 1;
        $aci = array(3 => 180, 6 => -90, 8 => 90);
        if (isset($aci[$yon])) {
            $donmus = @imagerotate($kaynak, $aci[$yon], 0);
            if ($donmus) { imagedestroy($kaynak); $kaynak = $donmus; }
        }
    }
    $kaynak_en = imagesx($kaynak);
    $kaynak_boy = imagesy($kaynak);
    $yeni_en = min($enbuyuk_en, $kaynak_en);
    $yeni_boy = max(1, (int)round($kaynak_boy * $yeni_en / $kaynak_en));

    $hedef = imagecreatetruecolor($yeni_en, $yeni_boy);
    if ($bilgi[2] === IMAGETYPE_PNG || $bilgi[2] === IMAGETYPE_WEBP || $bilgi[2] === IMAGETYPE_GIF) {
        imagealphablending($hedef, false);
        imagesavealpha($hedef, true);
    }
    imagecopyresampled($hedef, $kaynak, 0, 0, 0, 0, $yeni_en, $yeni_boy, $kaynak_en, $kaynak_boy);

    if ($uzanti === 'jpg') { imageinterlace($hedef, true); imagejpeg($hedef, $yol, 82); }
    elseif ($uzanti === 'png') imagepng($hedef, $yol, 6);
    elseif ($uzanti === 'webp' && function_exists('imagewebp')) imagewebp($hedef, $yol, 85);
    elseif ($uzanti === 'gif') imagegif($hedef, $yol);

    imagedestroy($hedef);
    imagedestroy($kaynak);
}

function menu_gorsel_turu_mu($tur) {
    return $tur === 'urun' || $tur === 'kategori';
}

// Ürün ve kategori görselinin adı yalnızca scriptin ürettiği kalıba uyuyorsa ve dosya varsa kabul edilir.
function menu_gorsel_adi($ad, $tur = 'urun') {
    if (!menu_gorsel_turu_mu($tur)) return '';
    $ad = basename((string)$ad);
    if (!preg_match('/^' . $tur . '-[a-f0-9]{12}\.(jpg|png|webp)$/', $ad)) return '';
    if (!file_exists(yukleme_klasoru() . '/' . $ad)) return '';
    return $ad;
}

function urun_gorsel_adi($ad) { return menu_gorsel_adi($ad, 'urun'); }

function urun_gorsel_bagi($ad, $tur = 'urun') {
    $ad = menu_gorsel_adi($ad, $tur);
    return $ad ? bag('yukleme/' . $ad) : '';
}

function urun_gorsel_sil($ad, $tur = 'urun') {
    $ad = menu_gorsel_adi($ad, $tur);
    if ($ad) @unlink(yukleme_klasoru() . '/' . $ad);
}

// Menüde basılacak img etiketi. Süs olarak işaretliyse ekran okuyucu atlar (alt boş);
// değilse dile göre açıklama, o da boşsa ürünün ya da kategorinin adı okunur.
function menu_gorsel_etiketi($satir, $tur, $sinif) {
    $ad = menu_gorsel_adi($satir['gorsel'] ?? '', $tur);
    if ($ad === '') return '';
    $yol = yukleme_klasoru() . '/' . $ad;
    $olcu = @getimagesize($yol);
    $alt = '';
    if (empty($satir['gorsel_susleme'])) {
        $alt = cift($satir, 'gorsel_alt');
        if ($alt === '') $alt = cift($satir, 'ad');
    }
    return '<img class="' . e($sinif) . '" src="' . e(bag('yukleme/' . $ad)) . '?v=' . (int)@filemtime($yol) . '" alt="' . e($alt) . '"'
        . ($olcu ? ' width="' . (int)$olcu[0] . '" height="' . (int)$olcu[1] . '"' : '') . ' loading="lazy" decoding="async">';
}
