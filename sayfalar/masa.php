<?php
// QR kodun açtığı adres: tarayıcıyı masaya bağlar ve menüye geçer.
// Sabit QR: ?k=masa kodu. Oturum QR'ı (garsonun fişi ya da tableti): ?k=masa kodu&o=oturum anahtarı.
if (sinir_asildi('qr:' . ip_adresi(), 60, 600)) {
    http_response_code(429);
    exit(e(t('Çok fazla deneme yapıldı. Biraz bekleyip yeniden dene.')));
}
sinir_kaydet('qr:' . ip_adresi());
$masa = masa_kodla_bul(girdi_metin('k', 64));
if (!$masa) {
    http_response_code(404);
    ust_bilgi(t('Masa bulunamadı'));
    echo '<h1 tabindex="-1">' . e(t('Masa bulunamadı')) . '</h1><p>' . e(t('Bu QR kod artık geçerli değil. Lütfen garsonumuza haber ver.')) . '</p>';
    echo '<div class="dugmeler">'; gezinme_dugmesi('menu', t('Menüyü gör'), 'dugme birincil'); echo '</div>';
    alt_bilgi();
    exit;
}
$anahtar = girdi_metin('o', 64);
$anahtar = preg_match('/^[a-f0-9]{32}$/', $anahtar) ? $anahtar : ($anahtar !== '' ? 'gecersiz' : '');
if (!masa_oturumu_baslat($masa, $anahtar)) {
    // Eski bir fişin QR'ı: hesap kapanmış ya da masa yeniden açılmış.
    kutu_bildir(t('Bu fişin geçerliliği bitti; fiş yalnızca verildiği masa oturumunda geçerlidir. Menüyü inceleyebilir, sipariş için garsonumuzdan yeni fiş isteyebilirsin.'));
}
rota_yonlendir('menu');
