<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Ziyaretçi tarafının tek giriş kapısı. Sayfalar index.php?yol=... ile açılır.
 */
require __DIR__ . '/cekirdek/baslat.php';

$yol = isset($_GET['yol']) && is_string($_GET['yol']) ? trim($_GET['yol'], '/') : '';
$GLOBALS['gecerli_yol'] = $yol;

// Arama motorlarının dil bağlantıları için: ?dil=en
if (isset($_GET['dil']) && is_string($_GET['dil']) && isset(dil_kodlari()[$_GET['dil']]) && ayar_acik('cok_dilli', '1')) {
    ziyaretci_dilini_ayarla($_GET['dil']);
}

if ($yol === 'robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /mekan/\nDisallow: /api/\nDisallow: /kurulum/\nDisallow: /yapilandirma/\n";
    echo 'Disallow: ' . bag('index.php?yol=masa') . "\nSitemap: " . tam_rota('site-haritasi.xml') . "\n";
    exit;
}

// Bakım ya da veri tabanı güncellemesi bekleniyorsa ziyaretçiye bakım sayfası gösterilir; personel siteyi görebilir.
if ((guncelleme_gerekli_mi() || ayar_acik('bakim_modu')) && !oturum_kullanici()) {
    require __DIR__ . '/sayfalar/bakim.php';
    exit;
}

zamanli_isler();

$rotalar = array(
    '' => 'anasayfa', 'menu' => 'menu', 'masa' => 'masa', 'masa-islem' => 'masa-islem', 'sepet' => 'sepet',
    'siparislerim' => 'siparislerim', 'rezervasyon' => 'rezervasyon', 'rezervasyon-iptal' => 'rezervasyon-iptal',
    'yorumlar' => 'yorumlar', 'duyurular' => 'duyurular', 'iletisim' => 'iletisim', 'hakkimizda' => 'hakkimizda',
    'dil' => 'dil', 'site-haritasi.xml' => 'site-haritasi'
);

$dosya = null;
$sayfa_slug = '';
if (isset($rotalar[$yol])) {
    $dosya = $rotalar[$yol];
} elseif (preg_match('#^sayfa/([a-z0-9\-]{1,60})$#', $yol, $m)) {
    $dosya = 'sayfa';
    $sayfa_slug = $m[1];
}

if ($dosya === null) {
    http_response_code(404);
    $dosya = 'bulunamadi';
}
if (!in_array($dosya, array('masa-islem', 'dil', 'site-haritasi', 'masa'), true) && !post_mu()) ziyaret_say($yol);
require __DIR__ . '/sayfalar/' . $dosya . '.php';
