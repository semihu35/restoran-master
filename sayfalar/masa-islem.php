<?php
// Masadaki misafirin işlemleri: garson çağırma, hesap isteme, sepet ve sipariş.
// Hepsi POST ve oturum doğrulamalıdır.
if (!post_mu()) rota_yonlendir('menu');
if (!csrf_gecerli()) sonuc_ver(t('Oturum doğrulaması başarısız. Sayfayı yenileyip yeniden dene.'), 'menu', array(), '', array(), false);

$oturum = masa_oturumu();
$islem = girdi('islem');
if (!$oturum) sonuc_ver(t('Bu işlem için masadaki QR kodu okutman gerekiyor.'), 'menu', array(), '', array(), false);
$masa = $oturum['masa'];
$ip = ip_adresi();

if ($islem === 'garson' || $islem === 'hesap') {
    $engel = masa_cagri_engeli($masa, $islem);
    if ($engel !== '') sonuc_ver($engel, 'menu', array(), '', array(), false);
    if (sinir_asildi('cagri:' . $ip, 12, 600)) sonuc_ver(t('Çok sık istek gönderildi. Garsonumuz birazdan masanda olacak.'), 'menu', array(), '', array(), false);
    $masa_siniri = masa_cagri_siniri_var_mi($masa);
    if ($masa_siniri && sinir_asildi('cagri-masa:' . $masa['id'], 1, 300)) {
        sonuc_ver(t('Bu masadan az önce çağrı yapıldı. Garsonumuz birazdan masanda olacak.'), 'menu', array(), '', array(), false);
    }
    sinir_kaydet('cagri:' . $ip);
    if ($masa_siniri) sinir_kaydet('cagri-masa:' . $masa['id']);
    $odeme = $islem === 'hesap' ? girdi('odeme') : '';
    cagri_olustur($masa['id'], $islem, is_string($odeme) ? $odeme : '');
    sonuc_ver($islem === 'garson' ? t('Garson çağrıldı. Birazdan masanda olacak.') : t('Hesap isteğin garsona iletildi.'), 'menu');
}

if ($islem === 'pin') {
    if (qr_kipi() === 'kapali') sonuc_ver(masa_siparis_engeli($oturum), 'menu', array(), '', array(), false);
    $hata = masa_pin_dene(girdi_metin('pin', 20));
    if ($hata !== '') sonuc_ver($hata, 'menu', array(), 'masa-pin', array(), false);
    sonuc_ver(t('Masa kodu doğru. Artık sipariş verebilirsin.'), 'menu', array(), '', array('yenile' => true));
}

if (in_array($islem, array('sepete-ekle', 'sepet-guncelle', 'sepet-sil', 'siparis-ver'), true) && qr_kipi() === 'kapali') {
    sonuc_ver(masa_siparis_engeli($oturum), 'menu', array(), '', array(), false);
}

if ($islem === 'sepete-ekle') {
    $engel = masa_siparis_engeli($oturum);
    $urun = (int)girdi('urun');
    if ($engel !== '') sonuc_ver($engel, 'menu', array(), '', array(), false);
    $hata = sepete_ekle($urun, (int)girdi('porsiyon'), secenek_girdisi('secenek'), (int)girdi('adet', '1'), girdi_metin('not', 120));
    if ($hata !== '') sonuc_ver($hata, 'menu', array(), '', array(), false);
    $u = urun_getir($urun);
    $adet = sepet_adet();
    $mesaj = t('Sepete eklendi: %d x %s. Sepette %d ürün var.', max(1, min(20, (int)girdi('adet', '1'))), cift($u, 'ad'), $adet);
    if (yerinde_istek_mi()) json_yaz(array('tamam' => true, 'mesaj' => $mesaj, 'sepet' => t('(%d ürün)', $adet)));
    kutu_bildir($mesaj);
    header('Location: ' . yol_bagi('menu') . '#urun-' . $urun, true, 303);
    exit;
}

if ($islem === 'sepet-guncelle') {
    $sepet = sepet();
    foreach (girdi_dizi('adet') as $anahtar => $adet) {
        if (!is_string($anahtar) || !isset($sepet[$anahtar])) continue;
        $adet = (int)$adet;
        if ($adet <= 0) unset($sepet[$anahtar]);
        else $sepet[$anahtar]['adet'] = min(20, $adet);
    }
    $_SESSION['sepet'] = $sepet;
    sonuc_ver(t('Sepet güncellendi.'), 'sepet');
}

if ($islem === 'sepet-sil') {
    $sepet = sepet();
    $anahtar = girdi('anahtar');
    if (is_string($anahtar)) unset($sepet[$anahtar]);
    $_SESSION['sepet'] = $sepet;
    sonuc_ver(t('Ürün sepetten çıkarıldı.'), 'sepet');
}

if ($islem === 'siparis-ver') {
    $engel = masa_siparis_engeli($oturum);
    if ($engel !== '') sonuc_ver($engel, 'sepet', array(), '', array(), false);
    if (sinir_asildi('siparis:' . $oturum['kod'], 8, 600) || sinir_asildi('siparis-ip:' . $ip, 20, 600)) {
        sonuc_ver(t('Kısa sürede çok fazla sipariş gönderildi. Lütfen garsona haber ver.'), 'sepet', array(), '', array(), false);
    }
    $ayrinti = sepet_ayrintili();
    if (!$ayrinti['satirlar']) sonuc_ver(t('Sepet boş.'), 'menu', array(), '', array(), false);
    foreach ($ayrinti['satirlar'] as $s) {
        if ($s['engel'] !== '') sonuc_ver($s['engel'] . ' ' . t('Bu ürünü sepetten çıkarıp yeniden dene.'), 'sepet', array(), '', array(), false);
    }
    $kalemler = array();
    foreach (sepet() as $s) $kalemler[] = array('urun' => $s['urun'], 'porsiyon' => $s['porsiyon'], 'secenek' => $s['secenek'], 'adet' => $s['adet'], 'not' => $s['not']);
    $onay = qr_onay_gerekli_mi($oturum);
    $sonuc = siparis_olustur($masa['id'], $oturum['adisyon'], $kalemler, 'qr', girdi_metin('genel_not', 300), $oturum['kod'], $onay);
    if (!is_array($sonuc)) sonuc_ver($sonuc, 'sepet', array(), '', array(), false);
    sinir_kaydet('siparis:' . $oturum['kod']);
    sinir_kaydet('siparis-ip:' . $ip);
    $_SESSION['masa']['adisyon'] = (int)$sonuc['adisyon'];
    $_SESSION['sepet'] = array();
    $mesaj = $onay ? t('Siparişin alındı. Garsonumuz onayladıktan sonra hazırlanmaya başlanacak.') : t('Siparişin alındı ve mutfağa iletildi. Durumunu Siparişlerim sayfasından izleyebilirsin.');
    kutu_bildir($mesaj);
    rota_yonlendir('siparislerim');
}

rota_yonlendir('menu');
