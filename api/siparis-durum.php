<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Misafirin Siparişlerim sayfasının yoklama ucu. Tarayıcı son gördüğü damgayı gönderir;
 * hiçbir şey değişmediyse 204 (boş yanıt) döner ve sipariş sorgusu çalışmaz.
 */
require dirname(__DIR__) . '/cekirdek/baslat.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
$oturum = masa_oturumu();
if (!$oturum) json_yaz(array('tamam' => false, 'bitti' => true), 403);
$gelen = isset($_GET['d']) && is_string($_GET['d']) ? substr($_GET['d'], 0, 40) : '';
if ($gelen !== '' && hash_equals(canli_damga(), $gelen)) {
    http_response_code(204);
    exit;
}
$veri = misafir_siparis_durumu($oturum);
$durumlar = kalem_durumlari();
foreach ($veri['siparisler'] as $i => $s) {
    foreach ($s['kalemler'] as $j => $k) $veri['siparisler'][$i]['kalemler'][$j]['durum_adi'] = $durumlar[$k['durum']];
}
$veri['tamam'] = true;
json_yaz($veri);
