<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Personel girişi. Yönetici, garson, mutfak ve bar aynı yerden girer; giriş sonrası her rol kendi ekranına gider.
 * Kaba kuvvet denemeleri adres ve kullanıcı adına göre 15 dakika kilitlenir.
 */
require __DIR__ . '/ortak.php';
$k = oturum_kullanici();
if ($k) yonlendir(rol_ana_sayfasi($k['rol']));

if (post_mu()) {
    if (!csrf_gecerli()) {
        kutu_bildir(t('Oturum doğrulaması başarısız. Formu tekrar gönder.'), 'kullanici_adi');
        yonlendir('mekan/giris.php');
    }
    $ad = girdi_metin('kullanici_adi', 40);
    $kilitli = false;
    $giren = giris_dene($ad, girdi_metin('sifre', 1000), $kilitli);
    if (!$giren) {
        kutu_bildir($kilitli ? t('Çok fazla hatalı deneme yapıldı. 15 dakika sonra yeniden dene.') : t('Kullanıcı adı ya da şifre yanlış.'), 'kullanici_adi');
        yonlendir('mekan/giris.php');
    }
    islem_kaydet('giris');
    yonlendir(rol_ana_sayfasi($giren['rol']));
}

panel_ust(t('Personel girişi'), 'giris');
?>
<p><?php echo e(t('Yönetici, garson, mutfak ve bar çalışanları buradan girer.')); ?></p>
<form method="post" action="<?php echo e(bag('mekan/giris.php')); ?>" class="form" data-ajax="hayir">
  <?php echo csrf_alan(); ?>
  <p class="alan"><label for="kullanici_adi"><?php echo e(t('Kullanıcı adı')); ?></label>
    <input type="text" id="kullanici_adi" name="kullanici_adi" required maxlength="40" autocomplete="username" autocapitalize="none" spellcheck="false"></p>
  <p class="alan"><label for="sifre"><?php echo e(t('Şifre')); ?></label>
    <input type="password" id="sifre" name="sifre" required maxlength="200" autocomplete="current-password"></p>
  <p><button type="submit" class="dugme birincil"><?php echo e(t('Giriş yap')); ?></button></p>
</form>
<p><a href="<?php echo e(bag('')); ?>"><?php echo e(t('Siteye dön')); ?></a></p>
<?php panel_alt();
