<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Çıkış yalnızca POST ve geçerli oturum anahtarıyla yapılır; başka siteden bağlantıyla kimse çıkışa zorlanamaz.
 */
require __DIR__ . '/ortak.php';
if (post_mu() && csrf_gecerli() && oturum_kullanici()) {
    islem_kaydet('cikis');
    cikis_yap();
    kutu_bildir(t('Çıkış yapıldı.'));
}
yonlendir('mekan/giris.php');
