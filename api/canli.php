<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Canlı ekranların yoklama ucu. ?ekran=mutfak|bar|garson&d=son damga
 * Değişiklik yoksa 204 (boş yanıt). Varsa ekranın bütün parçaları anahtar ve imzalarıyla gönderilir;
 * betik yalnızca imzası değişen parçaları yeniler.
 */
require_once dirname(__DIR__) . '/mekan/ekran_ortak.php';
$ekran = girdi('ekran');
if (!in_array($ekran, array('mutfak', 'bar', 'garson'), true)) json_yaz(array('tamam' => false, 'mesaj' => t('Geçersiz ekran.')), 400);
api_yetki($ekran, false);
session_write_close();
// Ekranlar gece boyunca açık kalır; zamanlanmış işler (gün sonu, toplu zam) cron yoksa buradan da tetiklenir.
zamanli_isler();
$damga = canli_damga();
$gelen = girdi_metin('d', 40);
if ($gelen !== '' && hash_equals($damga, $gelen)) {
    http_response_code(204);
    exit;
}
$bolumler = array();
foreach (ekran_bolumleri($ekran) as $ad => $parcalar) {
    $liste = array();
    foreach ($parcalar as $p) $liste[] = array('anahtar' => $p['anahtar'], 'imza' => $p['imza'], 'duyuru' => $p['duyuru'],
        'html' => preg_replace('/^(\s*<[a-z]+)/', '$1 data-imza="' . $p['imza'] . '"', $p['html'], 1));
    $bolumler[$ad] = $liste;
}
json_yaz(array('tamam' => true, 'damga' => $damga, 'bolumler' => $bolumler));
