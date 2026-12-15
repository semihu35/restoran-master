<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Veri tabanı güncellemesi. Yeni sürümün dosyaları yüklendikten sonra çalıştırılır:
 * önce kendiliğinden yedek alınır, sonra eksik tablolar kurulur ve numaralı göçler sırayla çalışır.
 * Göçler bir kez çalışır; düğmeye iki kez basmak zarar vermez.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/guncelle.php';
giris_zorunlu('saglik');

if (panel_post_denetle($dosya)) {
    panel_izin('saglik', $dosya);
    if (girdi('islem') !== 'guncelle') panel_hata(t('Geçersiz işlem.'), $dosya);
    if (!guncelleme_gerekli_mi()) panel_sonuc(t('Veri tabanı zaten güncel.'), 'mekan/index.php');
    $kilit = (int)tek_deger("SELECT GET_LOCK(CONCAT('rm_gn_', MD5(DATABASE())), 0)");
    if ($kilit !== 1) panel_hata(t('Güncelleme şu anda başka bir oturumda çalışıyor. Bir dakika sonra sayfayı yenile.'), $dosya);
    @set_time_limit(600);
    $yedek = vt_yedegi_al('guncelleme');
    if (!$yedek && !evet_mi('yedeksiz')) {
        tek_deger("SELECT RELEASE_LOCK(CONCAT('rm_gn_', MD5(DATABASE())))");
        panel_hata(t('Güncellemeden önce yedek alınamadı. Yapılandırma klasörünün yazılabilir olduğunu denetle ya da barındırma panelinden elle yedek alıp "Yedeksiz devam et" kutusunu işaretle.'), $dosya);
    }
    $eski = vt_surumu();
    $yapilanlar = array();
    try {
        gocleri_calistir($yapilanlar);
    } catch (Throwable $e) {
        hata_yaz('Güncelleme hatası: ' . $e->getMessage());
        tek_deger("SELECT RELEASE_LOCK(CONCAT('rm_gn_', MD5(DATABASE())))");
        panel_hata(t('Güncelleme yarıda kaldı. Ayrıntı Sistem ve yedek sayfasındaki hata kaydında. Alınan yedek: %s', $yedek ?: t('yok')), $dosya);
    }
    tek_deger("SELECT RELEASE_LOCK(CONCAT('rm_gn_', MD5(DATABASE())))");
    islem_kaydet('yedek', t('Veri tabanı %d sürümünden %d sürümüne güncellendi. Yedek: %s', $eski, VT_SURUMU, $yedek ?: t('yok')));
    panel_sonuc(t('Veri tabanı güncellendi. Site yeniden açık.'), 'mekan/index.php');
}

panel_ust(t('Veri tabanını güncelle'));
if (!guncelleme_gerekli_mi()) {
    echo '<p>' . e(t('Veri tabanı güncel. Yapılacak bir şey yok.')) . '</p>';
    panel_dugmesi('mekan/index.php', t('Panele dön'));
    panel_alt();
    exit;
}
echo '<p>' . e(t('Yüklü kod sürümü %s, veri tabanı sürümü %d, gereken veri tabanı sürümü %d.', KOD_SURUMU, vt_surumu(), VT_SURUMU)) . '</p>';
echo '<p>' . e(t('Düğmeye basınca önce veri tabanının yedeği alınır, sonra tablolar yeni sürüme göre güncellenir. Bu sırada ziyaretçi tarafı bakım sayfası gösterir. İşlem genellikle birkaç saniye sürer; sayfayı kapatma.')) . '</p>';
echo '<form method="post" action="' . e(bag($dosya)) . '" class="islem-formu">' . csrf_alan()
   . '<input type="hidden" name="islem" value="guncelle">'
   . '<p><input type="checkbox" id="yedeksiz" name="yedeksiz" value="evet"> <label for="yedeksiz">' . e(t('Yedek alınamazsa yedeksiz devam et (yalnızca elle yedek aldıysan işaretle)')) . '</label></p>'
   . '<button type="submit" class="dugme birincil">' . e(t('Veri tabanını güncelle')) . '</button></form>';
panel_alt();
