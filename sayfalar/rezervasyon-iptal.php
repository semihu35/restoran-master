<?php
// E-postadaki bağlantıyla rezervasyon iptali. Bağlantıyı açmak iptal etmez; ayrıca düğmeye basmak gerekir.
$kod = girdi_metin('k', 40);
if (sinir_asildi('rez-iptal:' . ip_adresi(), 30, 3600)) { http_response_code(429); exit(e(t('Çok fazla deneme yapıldı. Biraz bekleyip yeniden dene.'))); }
sinir_kaydet('rez-iptal:' . ip_adresi());
$r = rezervasyon_kodla_bul($kod);
$iptal_edilebilir = $r && in_array($r['durum'], array('bekliyor', 'onayli'), true) && $r['tarih'] >= bugun();
$sure_gecti = $iptal_edilebilir && rezervasyon_iptal_suresi_gecti_mi($r);
if ($sure_gecti) $iptal_edilebilir = false;

if (post_mu() && $r) {
    if (!csrf_gecerli()) sonuc_ver(t('Oturum doğrulaması başarısız. Formu tekrar gönder.'), 'rezervasyon-iptal', array('k' => $r['kod']), '', array(), false);
    if ($iptal_edilebilir) {
        rezervasyon_durum_degistir($r['id'], 'iptal');
        $adres = bildirim_adresi();
        if ($adres) { $h = ''; eposta_gonder($adres, t('Rezervasyon iptal edildi: %s, %s %s', $r['ad'], $r['tarih'], $r['saat']), rezervasyon_ozeti($r), $h); }
        sonuc_ver(t('Rezervasyonun iptal edildi.'), 'rezervasyon-iptal', array('k' => $r['kod']));
    }
    rota_yonlendir('rezervasyon-iptal', array('k' => $r['kod']));
}

ust_bilgi(t('Rezervasyon iptali'));
echo '<h1>' . e(t('Rezervasyon iptali')) . '</h1>';
if (!$r) {
    echo '<p>' . e(t('Rezervasyon bulunamadı. Bağlantıyı e-postadan eksiksiz kopyaladığından emin ol ya da bizi ara.')) . '</p>';
} else {
    echo '<ul>';
    foreach (explode("\n", rezervasyon_ozeti($r)) as $satir) echo '<li>' . e($satir) . '</li>';
    echo '<li>' . e(t('Durum') . ': ' . rezervasyon_durumlari()[$r['durum']]) . '</li></ul>';
    if ($iptal_edilebilir) {
        echo '<form method="post" action="' . e(yol_bagi('rezervasyon-iptal', array('k' => $r['kod']))) . '">' . csrf_alan()
           . '<button type="submit" class="dugme tehlike">' . e(t('Rezervasyonu iptal et')) . '</button></form>';
    } else {
        if ($sure_gecti) {
            $tel = ayar('iletisim_telefon');
            echo '<p>' . e(t('Rezervasyon saatine %d saatten az kaldığı için bu bağlantıyla iptal edilemiyor.', (int)ayar('rez_iptal_son_saat', '2'))
                . ($tel !== '' ? ' ' . t('Gelemeyeceksen lütfen bizi ara: %s', $tel) : ' ' . t('Gelemeyeceksen lütfen bizi ara.'))) . '</p>';
        } else {
            echo '<p>' . e(t('Bu rezervasyon artık iptal edilemez.')) . '</p>';
        }
    }
}
alt_bilgi();
