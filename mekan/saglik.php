<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Sistem ve yedek: sunucu denetimleri, veri tabanı yedekleri ve son hata kayıtları.
 * Yedekler tarayıcıdan doğrudan açılamayan bir klasörde durur; yalnızca buradan, oturum ve izinle indirilir.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/saglik.php';
giris_zorunlu('saglik');

if (panel_post_denetle($dosya)) {
    panel_izin('saglik', $dosya);
    $islem = girdi('islem');
    if ($islem === 'yedek_al') {
        if (sinir_asildi('yedek', 5, 600)) panel_hata(t('Çok sık yedek alındı. Birkaç dakika sonra yeniden dene.'), $dosya);
        sinir_kaydet('yedek');
        $ad = vt_yedegi_al('elle');
        if (!$ad) panel_hata(t('Yedek alınamadı. Yapılandırma klasörünün yazılabilir olduğunu denetle.'), $dosya);
        islem_kaydet('yedek', t('Elle yedek alındı: %s', $ad));
        panel_sonuc(t('Yedek alındı: %s', $ad), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'yedek_indir') {
        $yol = yedek_yolu(girdi('ad'));
        if (!$yol) panel_hata(t('Yedek bulunamadı.'), $dosya);
        islem_kaydet('yedek', t('Yedek indirildi: %s', basename($yol)));
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . basename($yol) . '"');
        header('Content-Length: ' . filesize($yol));
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($yol);
        exit;
    }
    if ($islem === 'yedek_sil') {
        $yol = yedek_yolu(girdi('ad'));
        if (!$yol) panel_hata(t('Yedek bulunamadı.'), $dosya);
        @unlink($yol);
        islem_kaydet('yedek', t('Yedek silindi: %s', basename($yol)));
        panel_sonuc(t('Yedek silindi.'), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'hatalari_temizle') {
        @file_put_contents(hata_dosyasi(), "<?php exit; ?>\n");
        islem_kaydet('yedek', t('Hata kaydı temizlendi'));
        panel_sonuc(t('Hata kaydı temizlendi.'), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'zamanli') {
        $s = zamanli_isler(true);
        panel_sonuc(t('Zamanlı işler çalıştırıldı.'), $dosya, '', array('yenile' => true));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

$kok = dirname(__DIR__);
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);
$vt_surum = '';
try { $vt_surum = (string)pdo()->query('SELECT VERSION()')->fetchColumn(); } catch (Throwable $e) { $vt_surum = '?'; }
$gd = extension_loaded('gd');
$denetimler = array(
    array(t('PHP sürümü'), PHP_VERSION, version_compare(PHP_VERSION, '8.1.0', '>='), t('8.1 ya da üstü gerekir.')),
    array(t('Veri tabanı'), $vt_surum, true, t('MySQL 5.7, MySQL 8 ya da MariaDB 10.3 ve üstü önerilir.')),
    array(t('Türkçe karakter desteği (mbstring)'), extension_loaded('mbstring') ? t('var') : t('yok'), extension_loaded('mbstring'), t('Metinlerin doğru kısaltılması için gerekir.')),
    array(t('Görsel işleme (GD)'), $gd ? t('var') : t('yok'), $gd, t('Ürün ve kategori görselleri için gerekir. Yoksa menüye görsel yüklenemez; logo ve banner küçültülmeden kaydedilir.')),
    array(t('WebP desteği'), $gd && function_exists('imagewebp') ? t('var') : t('yok'), $gd && function_exists('imagewebp'), t('Yoksa WebP görseller yüklenemez; JPEG ve PNG çalışır.')),
    array(t('Dış bağlantı (curl)'), function_exists('curl_init') ? t('var') : t('yok'), function_exists('curl_init'), t('Yeni sürüm denetimi için kullanılır. Yoksa denetim sessizce atlanır.')),
    array(t('Yapılandırma klasörü yazılabilir'), is_writable($kok . '/yapilandirma') ? t('evet') : t('hayır'), is_writable($kok . '/yapilandirma'), t('Hata kaydı ve yedekler buraya yazılır.')),
    array(t('Yükleme klasörü yazılabilir'), is_writable($kok . '/yukleme') ? t('evet') : t('hayır'), is_writable($kok . '/yukleme'), t('Logo ve ürün görselleri buraya yüklenir.')),
    array(t('Kurulum klasörü'), is_dir($kok . '/kurulum') ? t('hâlâ duruyor') : t('silinmiş'), !is_dir($kok . '/kurulum'), t('Duruyorsa dosya yöneticisinden sil. Kilit dosyası olsa da silinmesi en güvenlisidir.')),
    array(t('Güvenli bağlantı (https)'), $https ? t('açık') : t('kapalı'), $https, t('Personel girişi ve QR siparişleri için https şiddetle önerilir.')),
    array(t('Veri tabanı sürümü'), (string)vt_surumu(), !guncelleme_gerekli_mi(), t('Kod ile veri tabanı aynı sürümde olmalı. Değilse "Veri tabanını güncelle" düğmesi çıkar.')),
);
$son_zamanli = (int)ayar('zamanli_son', '0');
$sorunlu = 0;
foreach ($denetimler as $d) if (!$d[2]) $sorunlu++;

$son_hatalar = array();
$hata_boyut = is_file(hata_dosyasi()) ? (int)filesize(hata_dosyasi()) : 0;
if ($hata_boyut > 0) {
    $satirlar = array_filter((array)@file(hata_dosyasi()), function ($s) { return strpos($s, '<?php') !== 0 && trim($s) !== ''; });
    $son_hatalar = array_reverse(array_slice($satirlar, -20));
}

panel_ust(t('Sistem ve yedek'));
echo '<p>' . e($sorunlu === 0 ? t('Her şey yolunda görünüyor.') : t('%d maddede sorun var, aşağıda işaretli.', $sorunlu)) . ' ' . e(t('Bir aksaklık yaşarsan önce bu sayfaya bak.')) . '</p>';

echo '<section aria-labelledby="s-denetim"><h2 id="s-denetim">' . e(t('Denetimler')) . '</h2><ul class="ozet-liste">';
foreach ($denetimler as $d) {
    echo '<li><p>' . e($d[0] . ': ' . $d[1]) . ($d[2] ? '' : ' <strong>' . e(t('Sorun var')) . '</strong>') . '</p><p class="ipucu">' . e($d[3]) . '</p></li>';
}
echo '</ul></section>';

echo '<section aria-labelledby="s-surum"><h2 id="s-surum">' . e(t('Sürüm')) . '</h2>';
echo '<p>' . e(t('Kullanılan sürüm: %s.', KOD_SURUMU)) . '</p>';
$yeni = yeni_surum_bilgisi();
if ($yeni) echo '<p>' . e(t('Yeni sürüm çıktı: %s. Güncelleme adımları README.tr.md dosyasında anlatılıyor.', $yeni)) . '</p>';
elseif (GITHUB_DEPO === '' || !ayar_acik('surum_denetimi', '0')) echo '<p>' . e(t('GitHub\'da yeni sürüm kontrolü kapalı. Açmak için Ayarlar sayfasının Sistem sekmesine bak.')) . '</p>';
else echo '<p>' . e(t('Bilinen daha yeni bir sürüm yok.')) . '</p>';
echo '<p class="ipucu">' . e(t('Güncelleme kısaca: yedek al, yapilandirma ve yukleme klasörlerine dokunmadan öteki dosyaları sil, yeni sürümün dosyalarını yükle, panele girip "Veri tabanını güncelle" düğmesine bas.')) . '</p></section>';

echo '<section aria-labelledby="s-zaman"><h2 id="s-zaman">' . e(t('Zamanlı işler')) . '</h2>';
echo '<p>' . e($son_zamanli ? t('Son çalışma: %s.', tarih_yaz(gmdate('Y-m-d H:i:s', $son_zamanli))) : t('Henüz çalışmadı.')) . '</p>';
echo '<p class="ipucu">' . e(t('Rezervasyon hatırlatmaları, ileri tarihli toplu zamlar ve gün sonu raporları sayfalar açıldıkça kendiliğinden çalışır. Sunucunda zamanlanmış görev (cron) kurarsan gece de tam zamanında çalışır. Adresi Ayarlar sayfasının Gelişmiş sekmesinde.')) . '</p>';
panel_islem($dosya, 'zamanli', t('Zamanlı işleri şimdi çalıştır'));
echo '</section>';

echo '<section aria-labelledby="s-yedek"><h2 id="s-yedek">' . e(t('Veri tabanı yedekleri')) . '</h2>';
echo '<p>' . e(t('Yedek, bu yazılımın bütün tablolarını tek bir SQL dosyası olarak alır: menü, masalar, hesaplar, rezervasyonlar, kullanıcılar ve ayarlar. Yüklenen görseller yedeğe girmez; yukleme klasörünü ayrıca indir. En yeni 10 yedek saklanır. Veri tabanı güncellemesinden önce de kendiliğinden yedek alınır.')) . '</p>';
panel_islem($dosya, 'yedek_al', t('Şimdi yedek al'), array(), 'dugme birincil');
$liste = yedek_listesi();
if (!$liste) echo '<p>' . e(t('Henüz yedek yok.')) . '</p>';
else {
    echo '<ul class="ozet-liste">';
    foreach ($liste as $y) {
        echo '<li><p>' . e(t('%s, %s kilobayt, %s', $y['ad'], number_format($y['boyut'] / 1024, 1, ',', '.'), tarih_yaz(gmdate('Y-m-d H:i:s', $y['zaman'])))) . '</p><div class="dugmeler">';
        panel_islem($dosya, 'yedek_indir', t('İndir'), array('ad' => $y['ad']), 'dugme', '', false);
        panel_islem($dosya, 'yedek_sil', t('Sil'), array('ad' => $y['ad']), 'dugme tehlike', t('Bu yedek silinsin mi? Geri alınamaz.'));
        echo '</div></li>';
    }
    echo '</ul>';
}
echo '<p class="ipucu">' . e(t('Geri yüklemek için yedek dosyasını barındırma panelindeki phpMyAdmin ile içe aktar. Adımlar README.tr.md dosyasında.')) . '</p></section>';

echo '<section aria-labelledby="s-hata"><h2 id="s-hata">' . e(t('Son hata kayıtları')) . '</h2>';
if (!$son_hatalar) echo '<p>' . e(t('Kayıtlı hata yok.')) . '</p>';
else {
    echo '<p>' . e(t('Dosya boyutu %s kilobayt. En yeni %d kayıt, en yenisi başta:', number_format($hata_boyut / 1024, 1, ',', '.'), count($son_hatalar))) . '</p><ul class="ozet-liste">';
    foreach ($son_hatalar as $s) echo '<li>' . e(trim($s)) . '</li>';
    echo '</ul>';
    panel_islem($dosya, 'hatalari_temizle', t('Hata kaydını temizle'), array(), 'dugme', t('Hata kaydı silinsin mi?'));
}
echo '</section>';
panel_alt();
