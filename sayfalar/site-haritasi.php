<?php
// Arama motorları için site haritası.
header('Content-Type: application/xml; charset=utf-8');
$adresler = array('', 'menu');
if (rezervasyon_acik_mi()) $adresler[] = 'rezervasyon';
if (modul_acik('yorumlar_acik')) $adresler[] = 'yorumlar';
if (ayar_dil('hakkimizda_metni') !== '') $adresler[] = 'hakkimizda';
$adresler[] = 'iletisim';
foreach (tum_satirlar('SELECT slug FROM sayfalar ORDER BY sira, id') as $s) $adresler[] = 'sayfa/' . $s['slug'];
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
foreach ($adresler as $a) {
    echo '<url><loc>' . e(tam_rota($a)) . '</loc>';
    if (ayar_acik('cok_dilli', '1')) foreach (dil_kodlari() as $k => $ad) echo '<xhtml:link rel="alternate" hreflang="' . e($k) . '" href="' . e(tam_rota($a, array('dil' => $k))) . '"/>';
    echo "</url>\n";
}
echo "</urlset>\n";
