<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Panelin uygulama bildirimi (PWA). Personel paneli telefonda ana ekrana eklenince tam ekran açılır.
 * Simge olarak favicon, yoksa logo kullanılır. Oturum gerekmez; içinde gizli bilgi yoktur.
 */
require dirname(__DIR__) . '/cekirdek/baslat.php';
$ad = ayar('site_adi', 'Restoran');
$simgeler = array();
foreach (array('favicon', 'logo') as $tur) {
    $ad_dosya = gorsel_dosyasi($tur);
    if (!$ad_dosya) continue;
    $uzanti = strtolower(pathinfo($ad_dosya, PATHINFO_EXTENSION));
    $mime = array('png' => 'image/png', 'webp' => 'image/webp', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'ico' => 'image/x-icon');
    $boyut = @getimagesize(yukleme_klasoru() . '/' . $ad_dosya);
    $simgeler[] = array('src' => bag('yukleme/' . $ad_dosya), 'type' => $mime[$uzanti] ?? 'image/png',
                        'sizes' => $boyut ? $boyut[0] . 'x' . $boyut[1] : 'any', 'purpose' => 'any');
}
header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: max-age=3600');
echo json_encode(array(
    'name' => $ad . ' - ' . t('Yönetim'),
    'short_name' => mb_substr($ad, 0, 12),
    'lang' => aktif_dil(),
    'start_url' => bag('mekan/index.php'),
    'scope' => bag('mekan/'),
    'display' => 'standalone',
    'background_color' => '#ffffff',
    'theme_color' => '#7a2e0e',
    'icons' => $simgeler,
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
