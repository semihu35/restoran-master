<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Personel: kullanıcı ekleme, rol ve kişiye özel yetki kutuları. Yalnızca yönetici.
 * Yöneticinin yetkileri kısıtlanamaz; son etkin yönetici silinemez, rolü değiştirilemez, pasifleştirilemez.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/kullanicilar.php';
$ben = giris_zorunlu('kullanici');

function etkin_yonetici_sayisi() {
    return (int)tek_deger("SELECT COUNT(*) FROM kullanicilar WHERE rol = 'yonetici' AND aktif = 1");
}

if (panel_post_denetle($dosya)) {
    panel_izin('kullanici', $dosya);
    $islem = girdi('islem');
    if ($islem === 'kaydet') {
        $id = sayi_girdisi('id');
        $eski = $id ? tek_satir('SELECT * FROM kullanicilar WHERE id = ?', array($id)) : null;
        if ($id && !$eski) panel_hata(t('Kullanıcı bulunamadı.'), $dosya);
        $don = 'mekan/kullanicilar.php?duzenle=' . ($id ?: 'yeni');
        $ad = girdi_metin('kullanici_adi', 40);
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $ad)) panel_hata(t('Kullanıcı adı 3 ile 40 karakter arası olmalı; harf, rakam, nokta, tire ve alt çizgi kullanabilirsin.'), $don, 'k-ad');
        if (tek_deger('SELECT id FROM kullanicilar WHERE kullanici_adi = ? AND id <> ?', array($ad, $id))) panel_hata(t('Bu kullanıcı adı kullanılıyor.'), $don, 'k-ad');
        $ad_soyad = trim(girdi_metin('ad_soyad', 80));
        if ($ad_soyad === '') panel_hata(t('Adı ve soyadı yaz.'), $don, 'k-adsoyad');
        $eposta = trim(girdi_metin('eposta', 120));
        if ($eposta !== '' && !filter_var($eposta, FILTER_VALIDATE_EMAIL)) panel_hata(t('E-posta adresi geçersiz.'), $don, 'k-eposta');
        $roller = rol_adlari();
        $rol = girdi('rol');
        if (!is_string($rol) || !isset($roller[$rol])) panel_hata(t('Rol seç.'), $don, 'k-rol');
        $aktif = evet_mi('aktif') ? 1 : 0;
        $dil = girdi('dil') === 'en' ? 'en' : 'tr';
        $sifre = isset($_POST['sifre']) && is_string($_POST['sifre']) ? $_POST['sifre'] : '';
        if (!$id && $sifre === '') panel_hata(t('Şifre yaz.'), $don, 'k-sifre');
        if ($sifre !== '' && mb_strlen($sifre) < 10) panel_hata(t('Şifre en az 10 karakter olmalı.'), $don, 'k-sifre');
        if (mb_strlen($sifre) > 200) panel_hata(t('Şifre çok uzun.'), $don, 'k-sifre');
        if ($eski && $eski['rol'] === 'yonetici' && $eski['aktif'] && ($rol !== 'yonetici' || !$aktif) && etkin_yonetici_sayisi() <= 1) {
            panel_hata(t('Son etkin yönetici bu. Rolünü değiştirmeden ya da pasifleştirmeden önce başka bir yönetici ekle.'), $don, 'k-rol');
        }
        if ($eski && (int)$eski['id'] === (int)$ben['id'] && !$aktif) panel_hata(t('Kendi hesabını pasifleştiremezsin.'), $don, 'k-aktif');
        // Yetkiler: rolün varsayılanları ya da kutulardaki seçim. Rolün alamayacağı yetkiler atılır.
        $yetkiler = null;
        if ($rol !== 'yonetici' && girdi('yetki_kipi') === 'ozel') {
            $secim = array_values(array_intersect(role_verilebilir_yetkiler($rol), girdi_dizi('yetki', 'post')));
            // Kapalı özelliklerin yetkileri formda görünmez; önceki seçim korunur, özellik açılınca geri gelir.
            $secim = array_values(array_filter($secim, 'yetki_modulu_acik_mi'));
            $onceki = ($eski && $eski['yetkiler'] !== null && $eski['yetkiler'] !== '') ? kullanici_yetkileri($eski)
                : rol_varsayilan_yetkileri($rol);
            foreach ($onceki as $iz) if (!yetki_modulu_acik_mi($iz) && in_array($iz, role_verilebilir_yetkiler($rol), true)) $secim[] = $iz;
            $yetkiler = json_encode(array_values(array_unique($secim)));
        }
        if ($eski) {
            sorgu('UPDATE kullanicilar SET kullanici_adi = ?, ad_soyad = ?, eposta = ?, rol = ?, yetkiler = ?, dil = ?, aktif = ? WHERE id = ?',
                  array($ad, $ad_soyad, $eposta ?: null, $rol, $yetkiler, $dil, $aktif, $id));
            if ($sifre !== '') sorgu('UPDATE kullanicilar SET sifre = ? WHERE id = ?', array(sifre_hashle($sifre), $id));
            if ((int)$id === (int)$ben['id'] && $sifre !== '') {
                session_regenerate_id(true);
                $_SESSION['oturum_imza'] = oturum_imzasi(tek_satir('SELECT * FROM kullanicilar WHERE id = ?', array($id)));
            }
            $degisen = array();
            if ($eski['rol'] !== $rol) $degisen[] = t('rol %s', $roller[$rol]);
            if ((string)$eski['yetkiler'] !== (string)$yetkiler) $degisen[] = t('yetkiler');
            if ((int)$eski['aktif'] !== $aktif) $degisen[] = $aktif ? t('etkin') : t('pasif');
            if ($sifre !== '') $degisen[] = t('şifre');
            islem_kaydet('kullanici', t('Kullanıcı güncellendi: %s', $ad) . ($degisen ? ' (' . implode(', ', $degisen) . ')' : ''));
        } else {
            sorgu('INSERT INTO kullanicilar (kullanici_adi, ad_soyad, eposta, rol, yetkiler, sifre, dil, aktif, olusturma) VALUES (?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
                  array($ad, $ad_soyad, $eposta ?: null, $rol, $yetkiler, sifre_hashle($sifre), $dil, $aktif));
            $id = (int)son_id();
            islem_kaydet('kullanici', t('Kullanıcı eklendi: %s (%s)', $ad, $roller[$rol]));
        }
        if (yerinde_istek_mi()) json_yaz(array('tamam' => true, 'mesaj' => t('%s kaydedildi.', $ad_soyad), 'git' => bag($dosya)));
        kutu_bildir(t('%s kaydedildi.', $ad_soyad));
        yonlendir($dosya);
    }
    if ($islem === 'sil') {
        $k = tek_satir('SELECT * FROM kullanicilar WHERE id = ?', array(sayi_girdisi('id')));
        if (!$k) panel_hata(t('Kullanıcı bulunamadı.'), $dosya);
        if ((int)$k['id'] === (int)$ben['id']) panel_hata(t('Kendi hesabını silemezsin.'), $dosya);
        if ($k['rol'] === 'yonetici' && $k['aktif'] && etkin_yonetici_sayisi() <= 1) panel_hata(t('Son etkin yönetici silinemez.'), $dosya);
        $izi = (int)tek_deger('SELECT COUNT(*) FROM islem_kaydi WHERE kullanici_id = ?', array($k['id']))
             + (int)tek_deger('SELECT COUNT(*) FROM adisyon_odemeleri WHERE personel_id = ?', array($k['id']));
        if ($izi) {
            // Kayıtlarda adı geçtiği için silinmez, pasifleştirilir. Kayıtlar silinemez.
            sorgu('UPDATE kullanicilar SET aktif = 0 WHERE id = ?', array($k['id']));
            islem_kaydet('kullanici', t('Kullanıcı pasifleştirildi: %s', $k['kullanici_adi']));
            panel_sonuc(t('%s kayıtlarda geçtiği için silinmedi, pasifleştirildi. Artık giriş yapamaz.', $k['ad_soyad']), $dosya, '', array('yenile' => true));
        }
        sorgu('DELETE FROM kullanicilar WHERE id = ?', array($k['id']));
        islem_kaydet('kullanici', t('Kullanıcı silindi: %s', $k['kullanici_adi']));
        panel_sonuc(t('%s silindi.', $k['ad_soyad']), $dosya, '', array('yenile' => true));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

$roller = rol_adlari();
$duzenle = girdi('duzenle');
if ($duzenle !== '') {
    $k = $duzenle === 'yeni' ? null : tek_satir('SELECT * FROM kullanicilar WHERE id = ?', array((int)$duzenle));
    if ($duzenle !== 'yeni' && !$k) { bildir('hata', t('Kullanıcı bulunamadı.')); yonlendir($dosya); }
    panel_ust($k ? t('Kullanıcıyı düzenle: %s', $k['ad_soyad']) : t('Yeni kullanıcı'));
    echo '<div class="dugmeler">'; panel_dugmesi($dosya, t('Kullanıcılara dön')); echo '</div>';
    $v = function ($a) use ($k) { return e($k ? (string)$k[$a] : ''); };
    $rol = $k ? $k['rol'] : 'garson';
    $ozel = $k && $k['yetkiler'] !== null && $k['yetkiler'] !== '';
    $secili = $k ? kullanici_yetkileri($k) : rol_varsayilan_yetkileri($rol);
    ?>
<form method="post" action="<?php echo e(bag($dosya)); ?>" class="form" data-yerinde="evet" data-yetki-formu="evet">
  <?php echo csrf_alan(); ?><input type="hidden" name="islem" value="kaydet"><input type="hidden" name="id" value="<?php echo $k ? (int)$k['id'] : 0; ?>">
  <div class="alan"><label for="k-adsoyad"><?php echo e(t('Adı ve soyadı')); ?></label><input id="k-adsoyad" name="ad_soyad" maxlength="80" required value="<?php echo $v('ad_soyad'); ?>"></div>
  <div class="alan"><label for="k-ad"><?php echo e(t('Kullanıcı adı (girişte kullanılır)')); ?></label><input id="k-ad" name="kullanici_adi" maxlength="40" required autocomplete="off" value="<?php echo $v('kullanici_adi'); ?>"></div>
  <div class="alan"><label for="k-eposta"><?php echo e(t('E-posta, isteğe bağlı')); ?></label><input id="k-eposta" name="eposta" type="email" maxlength="120" value="<?php echo $v('eposta'); ?>"></div>
  <div class="alan"><label for="k-sifre"><?php echo e($k ? t('Yeni şifre, değiştirmeyeceksen boş bırak') : t('Şifre, en az 10 karakter')); ?></label><input id="k-sifre" name="sifre" type="password" autocomplete="new-password" maxlength="200"<?php echo $k ? '' : ' required'; ?>></div>
  <div class="alan"><label for="k-dil"><?php echo e(t('Panel dili')); ?></label><select id="k-dil" name="dil"><option value="tr"<?php echo sec($k ? $k['dil'] : 'tr', 'tr'); ?>>Türkçe</option><option value="en" lang="en"<?php echo sec($k ? $k['dil'] : 'tr', 'en'); ?>>English</option></select></div>
  <div class="alan"><label for="k-rol"><?php echo e(t('Rol')); ?></label><select id="k-rol" name="rol" data-rol-secimi="evet">
    <?php foreach ($roller as $r => $ad) echo '<option value="' . e($r) . '"' . sec($rol, $r) . '>' . e($ad) . '</option>'; ?></select>
    <p class="ipucu"><?php echo e(t('Yönetici her şeyi yapabilir, yetkileri kısıtlanamaz. Personel, sistem ayarları, yedek ve veri tabanı güncellemesi yalnızca yöneticinindir. Kayıtları kimse silemez.')); ?></p></div>
  <div class="alan onay"><input type="checkbox" id="k-aktif" name="aktif" value="1"<?php echo isaret(!$k || $k['aktif']); ?>><label for="k-aktif"><?php echo e(t('Etkin, giriş yapabilir')); ?></label></div>
  <fieldset id="yetki-alani"<?php echo $rol === 'yonetici' ? ' data-yonetici="evet"' : ''; ?>><legend><?php echo e(t('Yetkiler')); ?></legend>
    <div class="alan onay"><input type="radio" id="yk-varsayilan" name="yetki_kipi" value="varsayilan"<?php echo isaret(!$ozel); ?>><label for="yk-varsayilan"><?php echo e(t('Rolün varsayılan yetkilerini kullan')); ?></label></div>
    <div class="alan onay"><input type="radio" id="yk-ozel" name="yetki_kipi" value="ozel"<?php echo isaret($ozel); ?>><label for="yk-ozel"><?php echo e(t('Aşağıda işaretlediğim yetkileri kullan')); ?></label></div>
    <p class="ipucu"><?php echo e(t('Rolü değiştirince kutular o rolün varsayılanlarıyla işaretlenir. Bir kutuyu değiştirince kendiliğinden özel seçime geçilir. Mutfak ve bar yalnızca ekranları ve stoku alabilir; alamayacağı kutular kaydedilmez.')); ?></p>
    <?php
    $varsayilanlar = array();
    foreach (array_keys($roller) as $r) $varsayilanlar[$r] = rol_varsayilan_yetkileri($r);
    foreach (yetki_gruplari() as $gk => $g) {
        $gorunen = array_filter(array_keys($g[1]), 'yetki_modulu_acik_mi');
        if (!$gorunen) continue;
        echo '<fieldset><legend>' . e($g[0]) . '</legend>';
        foreach ($g[1] as $izin => $ad) {
            if (!yetki_modulu_acik_mi($izin)) continue;
            $roller_ok = array(); $vars = array();
            foreach (array_keys($roller) as $r) {
                if (in_array($izin, role_verilebilir_yetkiler($r), true)) $roller_ok[] = $r;
                if (in_array($izin, $varsayilanlar[$r], true)) $vars[] = $r;
            }
            echo '<div class="alan onay"><input type="checkbox" id="y-' . e($izin) . '" name="yetki[]" value="' . e($izin) . '" data-roller="' . e(implode(' ', $roller_ok)) . '" data-varsayilan="' . e(implode(' ', $vars)) . '"'
               . isaret(in_array($izin, $secili, true)) . '><label for="y-' . e($izin) . '">' . e($ad) . '</label></div>';
        }
        echo '</fieldset>';
    }
    ?>
  </fieldset>
  <button type="submit" class="dugme birincil"><?php echo e(t('Kaydet')); ?></button>
</form>
<?php
    if ($k && (int)$k['id'] !== (int)$ben['id']) panel_islem($dosya, 'sil', t('Kullanıcıyı sil'), array('id' => $k['id']), 'dugme tehlike', t('%s silinsin mi? Kayıtlarda adı geçiyorsa silinmez, pasifleştirilir.', $k['ad_soyad']));
    panel_alt();
    exit;
}

panel_ust(t('Kullanıcılar'));
echo '<div class="dugmeler">'; panel_dugmesi($dosya, t('Yeni kullanıcı ekle'), array('duzenle' => 'yeni'), 'dugme birincil'); echo '</div>';
$liste = tum_satirlar('SELECT * FROM kullanicilar ORDER BY aktif DESC, rol, ad_soyad');
echo '<ul class="kart-listesi">';
foreach ($liste as $k) {
    $bilgi = array($roller[$k['rol']] ?? $k['rol'], $k['kullanici_adi']);
    if (!$k['aktif']) $bilgi[] = t('pasif');
    if ($k['rol'] !== 'yonetici') $bilgi[] = ($k['yetkiler'] !== null && $k['yetkiler'] !== '') ? t('özel yetkiler') : t('rolün varsayılan yetkileri');
    $bilgi[] = $k['son_giris'] ? t('son giriş %s', tarih_yaz($k['son_giris'])) : t('hiç giriş yapmadı');
    echo '<li><h2>' . e($k['ad_soyad']) . ((int)$k['id'] === (int)$ben['id'] ? ' ' . e(t('(sen)')) : '') . '</h2><p>' . e(implode(', ', $bilgi)) . '</p>';
    panel_dugmesi($dosya, t('Düzenle: %s', $k['ad_soyad']), array('duzenle' => $k['id']), 'dugme kucuk');
    echo '</li>';
}
echo '</ul>';
panel_alt();
