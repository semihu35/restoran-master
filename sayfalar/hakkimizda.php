<?php
$metin = ayar_dil('hakkimizda_metni');
if ($metin === '') { http_response_code(404); require __DIR__ . '/bulunamadi.php'; exit; }
ust_bilgi(t('Hakkımızda'), $metin);
echo '<h1>' . e(t('Hakkımızda')) . '</h1>';
icerik_bas($metin, ayar('hakkimizda_bicim', 'markdown'));
alt_bilgi();
