<?php
// Yöneticinin eklediği sayfalar (örneğin Etkinliklerimiz).
$s = tek_satir('SELECT * FROM sayfalar WHERE slug = ?', array($sayfa_slug));
if (!$s) { http_response_code(404); require __DIR__ . '/bulunamadi.php'; exit; }
$icerik = cift($s, 'icerik');
ust_bilgi(cift($s, 'baslik'), $icerik);
echo '<h1>' . e(cift($s, 'baslik')) . '</h1>';
icerik_bas($icerik, $s['bicim']);
alt_bilgi();
