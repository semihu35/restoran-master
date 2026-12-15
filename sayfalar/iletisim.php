<?php
if (post_mu()) {
    if (!csrf_gecerli()) sonuc_ver(t('Oturum doğrulaması başarısız. Formu tekrar gönder.'), 'iletisim', array(), '', array(), false);
    if (!modul_acik('iletisim_acik')) sonuc_ver(t('İletişim formu şu anda kapalı.'), 'iletisim', array(), '', array(), false);
    if (tuzak_dolu_mu()) rota_yonlendir('iletisim');
    $ad = trim(girdi_metin('ad', 80));
    $eposta = trim(girdi_metin('eposta', 120));
    $konu = trim(girdi_metin('konu', 120));
    $mesaj = trim(girdi_metin('mesaj', 2000));
    if ($ad === '') sonuc_ver(t('Adını yaz.'), 'iletisim', array(), 'il-ad', array(), false);
    if (!filter_var($eposta, FILTER_VALIDATE_EMAIL)) sonuc_ver(t('Geçerli bir e-posta adresi yaz.'), 'iletisim', array(), 'il-eposta', array(), false);
    if ($konu === '') sonuc_ver(t('Konuyu yaz.'), 'iletisim', array(), 'il-konu', array(), false);
    if ($mesaj === '') sonuc_ver(t('Mesajını yaz.'), 'iletisim', array(), 'il-mesaj', array(), false);
    if (sinir_asildi('iletisim:' . ip_adresi(), 5, 3600)) sonuc_ver(t('Kısa sürede çok fazla mesaj gönderildi. Biraz sonra yeniden dene.'), 'iletisim', array(), '', array(), false);
    sinir_kaydet('iletisim:' . ip_adresi());
    sorgu('INSERT INTO mesajlar (ad, eposta, konu, mesaj, ip, tarih, okundu) VALUES (?, ?, ?, ?, ?, UTC_TIMESTAMP(), 0)', array($ad, $eposta, $konu, $mesaj, ip_adresi()));
    $adres = bildirim_adresi();
    if ($adres && ayar_acik('mesaj_bildirimi', '1')) {
        $h = '';
        eposta_gonder($adres, t('Siteden yeni mesaj: %s', $konu), $ad . ' <' . $eposta . ">\n\n" . $mesaj, $h);
    }
    sonuc_ver(t('Mesajın gönderildi. Teşekkürler!'), 'iletisim');
}
ust_bilgi(t('İletişim'), t('%s adres, telefon, çalışma saatleri ve iletişim formu.', ayar('site_adi', 'Restoran')));
?>
<h1><?php echo e(t('İletişim')); ?></h1>
<?php if (ayar_dil('iletisim_metni') !== '') echo '<p>' . e(ayar_dil('iletisim_metni')) . '</p>'; ?>
<?php iletisim_bilgi_bas(); ?>
<?php calisma_saatleri_bas(); ?>
<?php iletisim_formu_bas(); ?>
<?php alt_bilgi(restoran_json_ld(false));
