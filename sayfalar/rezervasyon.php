<?php
// Rezervasyon formu. İki adımlıdır ve JavaScript gerektirmez:
// önce gün ve kişi sayısı seçilir, sonra o gün için boş saatler ve iletişim bilgileri gelir.
if (!rezervasyon_acik_mi()) {
    ust_bilgi(t('Rezervasyon'));
    echo '<h1>' . e(t('Rezervasyon')) . '</h1><p>' . e(t('Şu anda internetten rezervasyon alınmıyor. Telefonla ulaşabilirsin.')) . '</p>';
    iletisim_bilgi_bas();
    alt_bilgi();
    exit;
}

if (post_mu()) {
    $form = array(
        'tarih' => girdi_metin('tarih', 10), 'kisi' => (int)girdi('kisi'), 'saat' => girdi_metin('saat', 5), 'alan' => girdi_metin('alan', 20),
        'ad' => girdi_metin('ad', 80), 'telefon' => girdi_metin('telefon', 30), 'eposta' => girdi_metin('eposta', 120),
        'notu' => girdi_metin('notu', 500), 'mama_sandalyesi' => (int)girdi('mama_sandalyesi'), 'tekerlekli' => girdi('tekerlekli') === '1'
    );
    $_SESSION['rez_form'] = $form;
    $geri = array('tarih' => $form['tarih'], 'kisi' => $form['kisi']);
    if (!csrf_gecerli()) sonuc_ver(t('Oturum doğrulaması başarısız. Formu tekrar gönder.'), 'rezervasyon', $geri, '', array(), false);
    if (tuzak_dolu_mu()) rota_yonlendir('rezervasyon');
    if (sinir_asildi('rez:' . ip_adresi(), 5, 3600)) sonuc_ver(t('Kısa sürede çok fazla rezervasyon isteği gönderildi. Lütfen bizi arayın.'), 'rezervasyon', $geri, '', array(), false);
    if (girdi('onay') !== '1') sonuc_ver(t('Devam etmek için kişisel verilerin işlenmesine onay vermelisin.'), 'rezervasyon', $geri, 'rez-onay', array(), false);
    $d = rezervasyon_denetle($form);
    if (isset($d['hata'])) sonuc_ver($d['hata'][1], 'rezervasyon', $geri, 'rez-' . $d['hata'][0], array(), false);
    sinir_kaydet('rez:' . ip_adresi());
    $r = rezervasyon_kaydet($d['veri']);
    unset($_SESSION['rez_form']);
    $_SESSION['son_rezervasyon'] = (int)$r['id'];
    rota_yonlendir('rezervasyon', array('tamam' => 1));
}

$form = isset($_SESSION['rez_form']) && is_array($_SESSION['rez_form']) ? $_SESSION['rez_form'] : array();
$deger = function ($ad, $varsayilan = '') use ($form) { return isset($form[$ad]) ? $form[$ad] : $varsayilan; };
$bugun = bugun();
$son_gun = (new DateTime($bugun))->modify('+' . rez_en_cok_gun() . ' days')->format('Y-m-d');
$tarih = girdi_metin('tarih', 10);
$kisi = (int)girdi('kisi');
$adim2 = tarih_gecerli($tarih) && $kisi >= 1 && $kisi <= rez_en_cok_kisi() && $tarih >= $bugun && $tarih <= $son_gun;
$saatler = $adim2 ? rezervasyon_saatleri($tarih, $kisi) : array();

ust_bilgi(t('Rezervasyon'), t('%s için masa ayırtın: gün, saat ve kişi sayısını seçin.', ayar('site_adi', 'Restoran')));
?>
<h1><?php echo e(t('Rezervasyon')); ?></h1>
<?php
if (girdi('tamam') === '1' && !empty($_SESSION['son_rezervasyon'])) {
    $r = tek_satir('SELECT * FROM rezervasyonlar WHERE id = ?', array((int)$_SESSION['son_rezervasyon']));
    if ($r) {
        echo '<section class="kutu" aria-labelledby="rez-tamam"><h2 id="rez-tamam" tabindex="-1">' . e($r['durum'] === 'onayli' ? t('Rezervasyonun onaylandı') : t('Rezervasyon isteğin alındı')) . '</h2>';
        echo '<p>' . e($r['durum'] === 'onayli' ? t('Seni bekliyoruz.') : t('Restoran onayladığında sana haber vereceğiz.')) . '</p>';
        echo '<ul>';
        foreach (explode("\n", rezervasyon_ozeti($r)) as $satir) echo '<li>' . e($satir) . '</li>';
        echo '</ul>';
        if ($r['eposta']) echo '<p>' . e(t('Ayrıntılar ve iptal bağlantısı e-posta adresine gönderildi.')) . '</p>';
        echo '</section>';
    }
}
$tanitim = ayar_dil('rez_metni');
if ($tanitim !== '') icerik_bas($tanitim, 'markdown');
?>
<form method="get" action="<?php echo e(bag('index.php')); ?>" class="form" id="rez-adim1">
  <input type="hidden" name="yol" value="rezervasyon">
  <h2><?php echo e(t('1. Gün ve kişi sayısı')); ?></h2>
  <div class="alan">
    <label for="rez-gun"><?php echo e(t('Gün')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
    <input type="date" id="rez-gun" name="tarih" required min="<?php echo e($bugun); ?>" max="<?php echo e($son_gun); ?>" value="<?php echo e($adim2 ? $tarih : ''); ?>" aria-describedby="rez-gun-ipucu">
    <p class="ipucu" id="rez-gun-ipucu"><?php echo e(t('En fazla %d gün sonrası için rezervasyon yapılabilir.', rez_en_cok_gun())); ?></p>
  </div>
  <div class="alan alan-kisa">
    <label for="rez-kac"><?php echo e(t('Kişi sayısı')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
    <select id="rez-kac" name="kisi" required>
      <?php for ($i = 1; $i <= rez_en_cok_kisi(); $i++): ?><option value="<?php echo $i; ?>"<?php echo ($adim2 ? $kisi : 2) === $i ? ' selected' : ''; ?>><?php echo e(t('%d kişi', $i)); ?></option><?php endfor; ?>
    </select>
  </div>
  <button type="submit" class="dugme<?php echo $adim2 ? '' : ' birincil'; ?>"><?php echo e(t('Uygun saatleri göster')); ?></button>
</form>

<?php if ($adim2): ?>
<section aria-labelledby="rez-adim2-baslik">
<h2 id="rez-adim2-baslik" tabindex="-1"><?php echo e(t('2. Saat ve iletişim bilgileri')); ?></h2>
<?php
  $gun = gunun_saatleri($tarih);
  if (empty($gun['acik'])): ?>
  <p class="mesaj mesaj-uyari" role="alert"><?php echo e(t('%s günü kapalıyız.', gun_yaz($tarih))); ?><?php if (!empty($gun['neden'])) echo ' ' . e($gun['neden']); ?> <?php echo e(t('Başka bir gün seç.')); ?></p>
<?php elseif (!$saatler): ?>
  <p class="mesaj mesaj-uyari" role="alert"><?php echo e(t('%s için %d kişilik boş saat kalmadı. Başka bir gün ya da daha az kişi dene, ya da bizi ara.', gun_yaz($tarih), $kisi)); ?></p>
<?php else: ?>
  <p><?php echo e(t('%s, %d kişi için %d uygun saat var.', gun_yaz($tarih), $kisi, count($saatler))); ?></p>
  <form method="post" action="<?php echo e(yol_bagi('rezervasyon')); ?>" class="form" id="rez-formu">
    <?php echo csrf_alan(); echo tuzak_alani(); ?>
    <input type="hidden" name="tarih" value="<?php echo e($tarih); ?>">
    <input type="hidden" name="kisi" value="<?php echo (int)$kisi; ?>">
    <div class="alan alan-kisa">
      <label for="rez-saat"><?php echo e(t('Saat')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
      <select id="rez-saat" name="saat" required>
        <?php foreach ($saatler as $s): ?><option value="<?php echo e($s); ?>"<?php echo $deger('saat') === $s ? ' selected' : ''; ?>><?php echo e($s); ?></option><?php endforeach; ?>
      </select>
    </div>
    <?php $alanlar = rezervasyon_alanlari(); if (count($alanlar) > 1): ?>
    <fieldset id="rez-alan">
      <legend><?php echo e(t('Nerede oturmak istersin?')); ?></legend>
      <div class="secim"><input type="radio" name="alan" value="" id="rez-alan-yok"<?php echo $deger('alan') === '' ? ' checked' : ''; ?>><label for="rez-alan-yok"><?php echo e(t('Fark etmez')); ?></label></div>
      <?php foreach ($alanlar as $k => $ad): ?>
      <div class="secim"><input type="radio" name="alan" value="<?php echo e($k); ?>" id="rez-alan-<?php echo e($k); ?>"<?php echo $deger('alan') === $k ? ' checked' : ''; ?>><label for="rez-alan-<?php echo e($k); ?>"><?php echo e($ad); ?></label></div>
      <?php endforeach; ?>
    </fieldset>
    <?php endif; ?>
    <div class="alan">
      <label for="rez-ad"><?php echo e(t('Adın ve soyadın')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
      <input type="text" id="rez-ad" name="ad" required maxlength="80" autocomplete="name" value="<?php echo e($deger('ad')); ?>">
    </div>
    <div class="alan">
      <label for="rez-telefon"><?php echo e(t('Telefon numaran')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
      <input type="tel" id="rez-telefon" name="telefon" required maxlength="30" autocomplete="tel" inputmode="tel" value="<?php echo e($deger('telefon')); ?>">
    </div>
    <div class="alan">
      <label for="rez-eposta"><?php echo e(t('E-posta adresin')); ?> (<?php echo e(ayar_acik('rez_eposta_zorunlu', '0') ? t('zorunlu') : t('isteğe bağlı')); ?>)</label>
      <input type="email" id="rez-eposta" name="eposta" maxlength="120" autocomplete="email"<?php echo ayar_acik('rez_eposta_zorunlu', '0') ? ' required' : ''; ?> value="<?php echo e($deger('eposta')); ?>" aria-describedby="rez-eposta-ipucu">
      <p class="ipucu" id="rez-eposta-ipucu"><?php echo e(t('Yazarsan onay, hatırlatma ve iptal bağlantısı bu adrese gelir.')); ?></p>
    </div>
    <div class="alan alan-kisa">
      <label for="rez-mama_sandalyesi"><?php echo e(t('Kaç mama sandalyesi gerekiyor?')); ?></label>
      <input type="number" id="rez-mama_sandalyesi" name="mama_sandalyesi" min="0" max="10" value="<?php echo (int)$deger('mama_sandalyesi', 0); ?>" inputmode="numeric">
    </div>
    <div class="secim">
      <input type="checkbox" id="rez-tekerlekli" name="tekerlekli" value="1"<?php echo $deger('tekerlekli') ? ' checked' : ''; ?>>
      <label for="rez-tekerlekli"><?php echo e(t('Aramızda tekerlekli sandalye kullanan biri var')); ?></label>
    </div>
    <div class="alan">
      <label for="rez-notu"><?php echo e(t('Notun, isteğe bağlı')); ?></label>
      <textarea id="rez-notu" name="notu" rows="3" maxlength="500" aria-describedby="rez-notu-ipucu"><?php echo e($deger('notu')); ?></textarea>
      <p class="ipucu" id="rez-notu-ipucu"><?php echo e(t('Örneğin doğum günü, alerji ya da özel bir istek.')); ?></p>
    </div>
    <div class="secim">
      <input type="checkbox" id="rez-onay" name="onay" value="1" required>
      <label for="rez-onay"><?php echo e(ayar_dil('kvkk_metni') !== '' ? ayar_dil('kvkk_metni') : t('Bilgilerimin yalnızca bu rezervasyon için kullanılmasına onay veriyorum.')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
    </div>
    <button type="submit" class="dugme birincil"><?php echo e(t('Rezervasyonu gönder')); ?></button>
  </form>
<?php endif; ?>
</section>
<?php endif;
alt_bilgi();
