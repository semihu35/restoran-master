<?php
$liste = aktif_duyurular();
ust_bilgi(t('Duyurular'));
echo '<h1>' . e(t('Duyurular')) . '</h1>';
if (!$liste) echo '<p>' . e(t('Şu anda duyuru yok.')) . '</p>';
foreach ($liste as $d) {
    echo '<article class="kutu" aria-labelledby="duyuru-' . (int)$d['id'] . '"><h2 id="duyuru-' . (int)$d['id'] . '">' . e(cift($d, 'baslik')) . '</h2>';
    echo '<p class="kucuk">' . e(gun_yaz(yerel_zaman($d['olusturma'])->format('Y-m-d'))) . '</p>';
    echo '<p>' . nl2br(e(cift($d, 'metin'))) . '</p></article>';
}
alt_bilgi();
