<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 */
// Ortak yardımcı işlevler.

function e($metin) {
    return htmlspecialchars((string)$metin, ENT_QUOTES, 'UTF-8');
}

// Sitenin sunucudaki kök yolunu bulur. Alt klasöre kurulsa da bağlantılar çalışır.
function taban_yol() {
    static $taban = null;
    if ($taban !== null) return $taban;
    $kok = str_replace('\\', '/', (string)realpath(dirname(__DIR__)));
    $belge = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $taban = '';
    if ($belge && strpos($kok, $belge) === 0) {
        $taban = rtrim(substr($kok, strlen($belge)), '/');
    }
    return $taban;
}

function bag($yol = '') {
    return taban_yol() . '/' . ltrim((string)$yol, '/');
}

// Sayfa bağlantıları her zaman index.php üzerinden kurulur; temiz adres desteği kapalıysa da kırılmaz.
function yol_bagi($yol = '', $ek = array()) {
    $yol = trim((string)$yol, '/');
    $sorgu = $yol === '' ? array() : array('yol' => $yol);
    $sorgu = array_merge($sorgu, $ek);
    return bag('index.php') . ($sorgu ? '?' . http_build_query($sorgu, '', '&', PHP_QUERY_RFC3986) : '');
}

function rota_yonlendir($yol, $ek = array()) {
    header('Location: ' . yol_bagi($yol, $ek), true, 303);
    exit;
}

function yonlendir($yol) {
    header('Location: ' . bag($yol), true, 303);
    exit;
}

// Tam adres. Önce kurulumda kaydedilen site adresi kullanılır; sunucudan gelen Host bilgisine güvenilmez.
function tam_adres($yol = '') {
    $kayitli = rtrim((string)ayar('site_adresi'), '/');
    if ($kayitli !== '' && preg_match('#^https?://[^\s/]+(/[^\s]*)?$#i', $kayitli)) {
        return $kayitli . '/' . ltrim((string)$yol, '/');
    }
    $sema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $alan = isset($_SERVER['HTTP_HOST']) && preg_match('/^[a-z0-9.\-:\[\]]+$/i', $_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    return $sema . '://' . $alan . bag($yol);
}

function https_mi() {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
}

function girdi($ad, $varsayilan = '') {
    $deger = isset($_POST[$ad]) ? $_POST[$ad] : (isset($_GET[$ad]) ? $_GET[$ad] : $varsayilan);
    // Yalnızca metin kabul edilir; dizi ya da başka tür gelirse varsayılan döner. NUL baytları atılır.
    return is_string($deger) ? trim(str_replace("\0", '', $deger)) : $varsayilan;
}

// Dizi beklenen alanlar için. Dizi değilse boş dizi döner.
// Dizi girdisi. İç içe diziler ve metin olmayan değerler atılır; en fazla 200 öğe.
function girdi_dizi($ad, $kaynak = '') {
    if ($kaynak === 'get') $deger = isset($_GET[$ad]) ? $_GET[$ad] : array();
    elseif ($kaynak === 'post') $deger = isset($_POST[$ad]) ? $_POST[$ad] : array();
    else $deger = isset($_POST[$ad]) ? $_POST[$ad] : (isset($_GET[$ad]) ? $_GET[$ad] : array());
    if (!is_array($deger)) return array();
    $sonuc = array();
    foreach ($deger as $k => $v) {
        if (is_string($v) || is_int($v)) $sonuc[$k] = (string)$v;
        if (count($sonuc) >= 200) break;
    }
    return $sonuc;
}

function girdi_metin($ad, $uzunluk) {
    $d = girdi($ad);
    if (!is_string($d)) return '';
    $d = str_replace("\0", '', $d);
    return mb_substr($d, 0, $uzunluk);
}

// Tam sayı girdisi: yalnızca rakamlar kabul edilir, sınırların dışı sınıra çekilir.
function sayi_girdisi($ad, $en_az = 0, $en_cok = 1000000) {
    $d = girdi($ad);
    if (!is_string($d) || !preg_match('/^\d{1,9}$/', $d)) return $en_az;
    return max($en_az, min($en_cok, (int)$d));
}

function post_mu() {
    return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
}

function json_yaz($veri, $kod = 200) {
    http_response_code($kod);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($veri, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    exit;
}

// Ekranda bir kez gösterilip kaybolan bildirimler.
function bildir($tip, $metin) {
    if (!isset($_SESSION['bildirimler'])) $_SESSION['bildirimler'] = array();
    $_SESSION['bildirimler'][] = array('tip' => $tip, 'metin' => $metin);
}

// Tarayıcının onay kutusuyla duyurulacak mesaj. Ekran okuyucu kutuyu mutlaka okur.
// $alan verilirse kutu kapanınca odak o alana gider.
function kutu_bildir($metin, $alan = '') {
    $_SESSION['kutu_mesaji'] = array('metin' => $metin, 'alan' => $alan);
}

function kutu_mesajini_bas() {
    if (empty($_SESSION['kutu_mesaji'])) return;
    $m = $_SESSION['kutu_mesaji'];
    if (!is_array($m)) $m = array('metin' => (string)$m, 'alan' => '');
    echo '<div id="kutu-mesaji" data-metin="' . e($m['metin']) . '" data-alan="' . e($m['alan']) . '" hidden></div>';
    unset($_SESSION['kutu_mesaji']);
}

function bildirimleri_bas() {
    if (empty($_SESSION['bildirimler'])) return;
    foreach ($_SESSION['bildirimler'] as $i => $b) {
        $hata = $b['tip'] === 'hata';
        $on = $hata ? t('Hata') . ': ' : t('Tamam') . ': ';
        echo '<p class="mesaj mesaj-' . ($hata ? 'hata' : 'basari') . '" role="' . ($hata ? 'alert' : 'status') . '" tabindex="-1"'
           . ($i === 0 ? ' id="ilk-bildirim"' : '') . '>' . e($on . $b['metin']) . '</p>';
    }
    $_SESSION['bildirimler'] = array();
}

function csrf_anahtari() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_alan() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_anahtari()) . '">';
}

function csrf_gecerli() {
    $gelen = isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : '';
    return $gelen !== '' && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $gelen);
}

// Gönderilen istek sunucunun post_max_size sınırını aştıysa PHP formu tamamen boşaltır.
// Bu durumda "oturum doğrulaması" yerine dosyanın büyük olduğu söylenir. Sınırı megabayt olarak döndürür, aşılmadıysa 0.
function istek_sinir_asimi_mb() {
    if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST' || $_POST || $_FILES) return 0;
    $uzunluk = isset($_SERVER['CONTENT_LENGTH']) ? (int)$_SERVER['CONTENT_LENGTH'] : 0;
    $ham = trim((string)ini_get('post_max_size'));
    if ($ham === '' || $uzunluk <= 0) return 0;
    $sayi = (int)$ham;
    $birim = strtolower(substr($ham, -1));
    $bayt = $birim === 'g' ? $sayi * 1073741824 : ($birim === 'm' ? $sayi * 1048576 : ($birim === 'k' ? $sayi * 1024 : $sayi));
    if ($bayt <= 0 || $uzunluk <= $bayt) return 0;
    return max(1, (int)round($bayt / 1048576));
}

function csrf_dogrula() {
    if (!csrf_gecerli()) {
        bildir('hata', t('Oturum doğrulaması başarısız. Formu tekrar gönder.'));
        return false;
    }
    return true;
}

function slug_yap($metin) {
    $harf = array('ç'=>'c','ğ'=>'g','ı'=>'i','ö'=>'o','ş'=>'s','ü'=>'u','Ç'=>'c','Ğ'=>'g','İ'=>'i','Ö'=>'o','Ş'=>'s','Ü'=>'u');
    $metin = strtr((string)$metin, $harf);
    $metin = mb_strtolower($metin, 'UTF-8');
    $metin = preg_replace('/[^a-z0-9]+/', '-', $metin);
    return trim(substr($metin, 0, 60), '-');
}

function ip_adresi() {
    return isset($_SERVER['REMOTE_ADDR']) ? substr((string)$_SERVER['REMOTE_ADDR'], 0, 45) : '';
}

function rastgele_kod($bayt = 16) {
    return bin2hex(random_bytes($bayt));
}

// Para: 1.250 TL ya da 1.250,50 TL. İngilizce arayüzde 1,250.50 TL.
function fiyat_yaz($tutar) {
    $tutar = round((float)$tutar, 2);
    $kurus = abs($tutar - floor($tutar)) > 0.001;
    if (aktif_dil() === 'en') $metin = number_format($tutar, $kurus ? 2 : 0, '.', ',');
    else $metin = number_format($tutar, $kurus ? 2 : 0, ',', '.');
    return $metin . ' ' . ayar('para_birimi', 'TL');
}

// Kullanıcının yazdığı tutar: 1.250,50 ya da 1250.50 kabul edilir.
function tutar_oku($metin) {
    if (!is_scalar($metin)) return null;
    $metin = trim(str_replace(array(' ', 'TL', '₺'), '', (string)$metin));
    if ($metin === '') return null;
    if (strpos($metin, ',') !== false) {
        $metin = str_replace('.', '', $metin);
        $metin = str_replace(',', '.', $metin);
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $metin)) return null;
    return round((float)$metin, 2);
}

// Güvenlik başlıkları her yanıtta gönderilir.
function guvenlik_basliklari() {
    if (headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    // İçerik güvenlik politikası: yalnızca kendi dosyalarımızdan betik ve stil. Satır içi betik yoktur.
    // Eklenen sayfalardaki HTML temizlense bile, gözden kaçan bir şey olursa tarayıcı onu çalıştırmaz.
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: https:; "
         . "font-src 'self'; connect-src 'self'; media-src 'self'; object-src 'none'; frame-src 'none'; "
         . "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; manifest-src 'self'");
    if (https_mi()) header('Strict-Transport-Security: max-age=15552000');
}

// Bir sayfanın tam adresi (e-postalar, site haritası, QR kodları için).
function tam_rota($yol = '', $ek = array()) {
    $yol = trim((string)$yol, '/');
    $sorgu = array_merge($yol === '' ? array() : array('yol' => $yol), $ek);
    return tam_adres('index.php' . ($sorgu ? '?' . http_build_query($sorgu, '', '&', PHP_QUERY_RFC3986) : ''));
}
