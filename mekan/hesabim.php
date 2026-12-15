<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Hesabım: herkes kendi şifresini, e-postasını ve panel dilini değiştirir.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/hesabim.php';
$ben = giris_zorunlu();

if (panel_post_denetle($dosya)) {
    $mevcut = isset($_POST['mevcut']) && is_string($_POST['mevcut']) ? $_POST['mevcut'] : '';
    $anahtar = 'hesabim:' . $ben['id'];
    if (sinir_asildi($anahtar, 8, 900)) panel_hata(t('Çok fazla hatalı deneme yapıldı. 15 dakika sonra yeniden dene.'), $dosya, 'h-mevcut');
    if (!password_verify($mevcut, $ben['sifre'])) { sinir_kaydet($anahtar); panel_hata(t('Şu anki şifren yanlış.'), $dosya, 'h-mevcut'); }
    $eposta = trim(girdi_metin('eposta', 120));
    if ($eposta !== '' && !filter_var($eposta, FILTER_VALIDATE_EMAIL)) panel_hata(t('E-posta adresi geçersiz.'), $dosya, 'h-eposta');
    $dil = girdi('dil') === 'en' ? 'en' : 'tr';
    $yeni = isset($_POST['yeni']) && is_string($_POST['yeni']) ? $_POST['yeni'] : '';
    $tekrar = isset($_POST['tekrar']) && is_string($_POST['tekrar']) ? $_POST['tekrar'] : '';
    if ($yeni !== '' && (mb_strlen($yeni) < 10 || mb_strlen($yeni) > 200)) panel_hata(t('Yeni şifre en az 10 karakter olmalı.'), $dosya, 'h-yeni');
    if ($yeni !== $tekrar) panel_hata(t('Yeni şifreler birbirini tutmuyor.'), $dosya, 'h-tekrar');
    sinir_temizle($anahtar);
    sorgu('UPDATE kullanicilar SET eposta = ?, dil = ? WHERE id = ?', array($eposta ?: null, $dil, $ben['id']));
    if ($yeni !== '') {
        sorgu('UPDATE kullanicilar SET sifre = ? WHERE id = ?', array(sifre_hashle($yeni), $ben['id']));
        session_regenerate_id(true);
        $_SESSION['oturum_imza'] = oturum_imzasi(tek_satir('SELECT * FROM kullanicilar WHERE id = ?', array($ben['id'])));
        islem_kaydet('kullanici', t('Kendi şifresini değiştirdi'));
    }
    panel_sonuc($yeni !== '' ? t('Bilgilerin ve şifren kaydedildi. Diğer cihazlardaki oturumların kapandı.') : t('Bilgilerin kaydedildi.'), $dosya, '', array('yenile' => true));
}

panel_ust(t('Hesabım'));
?>
<p><?php echo e(t('Kullanıcı adın: %s. Rolün: %s.', $ben['kullanici_adi'], rol_adlari()[$ben['rol']])); ?></p>
<form method="post" action="<?php echo e(bag($dosya)); ?>" class="form" data-yerinde="evet">
  <?php echo csrf_alan(); ?>
  <div class="alan"><label for="h-eposta"><?php echo e(t('E-posta, isteğe bağlı')); ?></label><input id="h-eposta" name="eposta" type="email" maxlength="120" value="<?php echo e((string)$ben['eposta']); ?>"></div>
  <div class="alan"><label for="h-dil"><?php echo e(t('Panel dili')); ?></label><select id="h-dil" name="dil"><option value="tr"<?php echo sec($ben['dil'], 'tr'); ?>>Türkçe</option><option value="en" lang="en"<?php echo sec($ben['dil'], 'en'); ?>>English</option></select></div>
  <fieldset><legend><?php echo e(t('Şifre değiştir, değiştirmeyeceksen boş bırak')); ?></legend>
    <div class="alan"><label for="h-yeni"><?php echo e(t('Yeni şifre, en az 10 karakter')); ?></label><input id="h-yeni" name="yeni" type="password" autocomplete="new-password" maxlength="200"></div>
    <div class="alan"><label for="h-tekrar"><?php echo e(t('Yeni şifre, tekrar')); ?></label><input id="h-tekrar" name="tekrar" type="password" autocomplete="new-password" maxlength="200"></div>
  </fieldset>
  <div class="alan"><label for="h-mevcut"><?php echo e(t('Kaydetmek için şu anki şifren')); ?></label><input id="h-mevcut" name="mevcut" type="password" autocomplete="current-password" required></div>
  <button type="submit" class="dugme birincil"><?php echo e(t('Kaydet')); ?></button>
</form>
<?php
panel_alt();
