<?php
// Her istekte ilk çalışan dosya: oturum, güvenlik başlıkları, kitaplıklar, kurulum ve bakım denetimi.

if (version_compare(PHP_VERSION, '8.1.0', '<')) {
    http_response_code(500);
    exit('Restoran Master needs PHP 8.1 or newer. / Restoran Master için PHP 8.1 ya da daha yenisi gerekir.');
}

date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');
ini_set('display_errors', '0');

require_once __DIR__ . '/hata.php';
hata_yakalayicilarini_kur();
require_once __DIR__ . '/yardimci.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('restoran_oturum');
    session_set_cookie_params(array('lifetime' => 0, 'path' => bag(''), 'httponly' => true, 'samesite' => 'Lax', 'secure' => https_mi()));
    session_start();
}
guvenlik_basliklari();

foreach (array('veritabani', 'ayarlar', 'dil', 'saat', 'sinir', 'oturum', 'kayit', 'gorsel', 'temizle', 'icerik', 'sema',
               'moduller', 'surum', 'yedek', 'eposta', 'duyuru', 'menu', 'menu_gorunum', 'menu_aktar', 'siparis', 'hesap', 'masa', 'rezervasyon', 'gun_sonu', 'zamanli', 'qr', 'sablon') as $dosya) {
    require_once __DIR__ . '/' . $dosya . '.php';
}

// Kurulum yapılmadıysa sihirbaza gönder.
if (!file_exists(yapilandirma_dosyasi())) {
    header('Location: ' . bag('kurulum/'), true, 302);
    exit;
}
