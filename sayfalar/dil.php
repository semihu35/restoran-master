<?php
// Dil değiştirme. Geri dönülecek adres yalnızca bu sitenin bir sayfası olabilir.
$kod = girdi('kod');
if (is_string($kod)) ziyaretci_dilini_ayarla($kod);
$geri = girdi('geri');
$hedef = bag('index.php');
if (is_string($geri) && preg_match('#^([a-z0-9\-/.]{0,80})(\?[A-Za-z0-9_\-=&%.]{0,300})?$#', $geri, $m) && strpos($geri, '//') === false && strpos($m[1], '..') === false) {
    $hedef = yol_bagi($m[1]);
    if (!empty($m[2])) $hedef .= ($m[1] === '' ? '?' : '&') . substr($m[2], 1);
}
header('Location: ' . $hedef, true, 303);
exit;
