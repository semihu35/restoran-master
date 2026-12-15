<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Kurulum sihirbazı. Zip sunucuya açıldıktan sonra site adresine girilince burası açılır.
 * Kurulum bitince bu klasör kendini siler.
 */
ini_set('display_errors', '0');
mb_internal_encoding('UTF-8');
date_default_timezone_set('UTC');
session_name('restoran_kurulum');
session_set_cookie_params(array('httponly' => true, 'samesite' => 'Lax'));
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');

$kok = dirname(__DIR__);
require $kok . '/cekirdek/sema.php';
require $kok . '/cekirdek/surum.php';
require $kok . '/cekirdek/hazir_menu.php';
$yapilandirma = $kok . '/yapilandirma/ayarlar.php';

if (isset($_GET['dil']) && in_array($_GET['dil'], array('tr', 'en'), true)) $_SESSION['kurulum_dil'] = $_GET['dil'];
$dil = isset($_SESSION['kurulum_dil']) ? $_SESSION['kurulum_dil'] : 'tr';

function kt($metin, ...$degerler) {
    static $tablo = null;
    global $dil, $kok;
    if ($tablo === null) $tablo = ($dil === 'en' && file_exists($kok . '/dil/en.php')) ? require $kok . '/dil/en.php' : array();
    $sonuc = isset($tablo[$metin]) ? $tablo[$metin] : $metin;
    return $degerler ? vsprintf($sonuc, $degerler) : $sonuc;
}
function ke($m) { return htmlspecialchars((string)$m, ENT_QUOTES, 'UTF-8'); }

function kurulum_taban() {
    $yol = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'])));
    return rtrim($yol, '/');
}

function kurulum_klasorunu_sil() {
    $klasor = __DIR__;
    $tamam = true;
    foreach (scandir($klasor) as $d) {
        if ($d === '.' || $d === '..') continue;
        if (is_file($klasor . '/' . $d) && !@unlink($klasor . '/' . $d)) $tamam = false;
    }
    return @rmdir($klasor) && $tamam;
}

function sayfa_bas($baslik, $icerik) {
    global $dil;
    $diger = $dil === 'tr' ? 'en' : 'tr';
    echo '<!DOCTYPE html><html lang="' . ke($dil) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
       . '<title>' . ke($baslik) . ' - Restoran Master</title><link rel="stylesheet" href="../varliklar/stil.css"></head><body>'
       . '<p id="duyurucu" class="gorunmez" aria-live="polite" aria-atomic="true"></p>'
       . '<a class="atla" href="#icerik">' . ke(kt('İçeriğe atla')) . '</a>'
       . '<header class="ust"><div class="sarmal"><p class="ust-ad">Restoran Master</p>'
       . '<form method="get" action="" class="gezinme-formu"><input type="hidden" name="dil" value="' . $diger . '"><button type="submit" class="dugme" lang="' . $diger . '">' . ($diger === 'en' ? 'English' : 'Türkçe') . '</button></form>'
       . '</div></header><main id="icerik" tabindex="-1"><div class="sarmal"><h1>' . ke($baslik) . '</h1>' . $icerik . '</div></main>'
       . '<footer class="alt"><div class="sarmal"><p class="imza">' . ke(kt('Tasarım ve kodlama:')) . ' <a href="https://semihuzunoglu.com" target="_blank" rel="noopener">Semih Uzunoğlu<span class="gorunmez"> ' . ke(kt('(yeni pencerede açılır)')) . '</span></a></p></div></footer>'
       . '<script src="../varliklar/kurulum.js"></script></body></html>';
    exit;
}

// Zaten kuruluysa: sihirbaz kilitlidir (403) ve kendini silmeyi dener. Güncelleme sırasında bu klasör
// yeniden gelirse de böyledir. Silinemezse panel, yöneticiye klasörü elle silmesini söyler.
if (file_exists($yapilandirma)) {
    http_response_code(403);
    $silindi = kurulum_klasorunu_sil();
    sayfa_bas(kt('Kurulum zaten yapılmış'), '<p>' . ke(kt('Bu site zaten kurulu. Kurulum sihirbazı yeniden çalıştırılamaz.')) . '</p>'
        . ($silindi ? '<p>' . ke(kt('Kurulum klasörü silindi.')) . '</p>' : '<p class="mesaj mesaj-hata" role="alert">' . ke(kt('Kurulum klasörü silinemedi. Lütfen sunucudan kurulum klasörünü elle sil.')) . '</p>')
        . '<p><a class="dugme" href="' . ke(kurulum_taban() . '/mekan/') . '">' . ke(kt('Yönetim paneline git')) . '</a></p>');
}

$gerekenler = array(
    kt('PHP 8.1 ya da daha yenisi (sunucunda %s var)', PHP_VERSION) => version_compare(PHP_VERSION, '8.1.0', '>='),
    kt('MySQL ya da MariaDB bağlantısı (pdo_mysql)') => extension_loaded('pdo_mysql'),
    kt('Türkçe karakter desteği (mbstring)') => extension_loaded('mbstring'),
    kt('Şifreleme desteği (openssl)') => extension_loaded('openssl'),
    kt('Sayfa içeriği temizleme (dom)') => class_exists('DOMDocument'),
    kt('yapilandirma klasörüne yazma izni') => is_writable($kok . '/yapilandirma'),
    kt('yukleme klasörüne yazma izni') => is_writable($kok . '/yukleme'),
);
$istege_bagli = array(kt('Görsel işleme (gd), yoksa menüye görsel yüklenemez; logo küçültülmeden kaydedilir') => extension_loaded('gd'));
$hazir = !in_array(false, $gerekenler, true);

if (empty($_SESSION['kurulum_anahtari'])) $_SESSION['kurulum_anahtari'] = bin2hex(random_bytes(24));
$hatalar = array();
$v = function ($ad, $varsayilan = '') { return isset($_POST[$ad]) && is_string($_POST[$ad]) ? trim($_POST[$ad]) : $varsayilan; };

$algilanan = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://'
    . (isset($_SERVER['HTTP_HOST']) && preg_match('/^[a-z0-9.\-:\[\]]+$/i', $_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost') . kurulum_taban();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $hazir) {
    if (!isset($_POST['anahtar']) || !is_string($_POST['anahtar']) || !hash_equals($_SESSION['kurulum_anahtari'], $_POST['anahtar'])) {
        $hatalar[] = array('', kt('Form süresi doldu. Sayfayı yenileyip yeniden dene.'));
    }
    $sunucu = $v('sunucu', 'localhost') ?: 'localhost';
    $port = (int)($v('port', '3306') ?: 3306);
    $vt = $v('veritabani');
    $vt_kullanici = $v('vt_kullanici');
    $vt_sifre = isset($_POST['vt_sifre']) && is_string($_POST['vt_sifre']) ? $_POST['vt_sifre'] : '';
    $site_adi = $v('site_adi');
    $site_adresi = rtrim($v('site_adresi', $algilanan), '/');
    $site_dili = $v('site_dili') === 'en' ? 'en' : 'tr';
    $panel_dili = $v('panel_dili') === 'en' ? 'en' : 'tr';
    $zaman = $v('zaman_dilimi', 'Europe/Istanbul');
    $para = $v('para_birimi', 'TL');
    $alkol = $v('alkol');
    $yemek = $v('hazir_menu');
    $siparis = $v('siparis');
    $masa_sayisi = (int)$v('masa_sayisi', '10');
    $ad_soyad = $v('ad_soyad');
    $kadi = $v('kullanici_adi');
    $eposta = $v('eposta');
    $sifre = isset($_POST['sifre']) && is_string($_POST['sifre']) ? $_POST['sifre'] : '';
    $sifre2 = isset($_POST['sifre2']) && is_string($_POST['sifre2']) ? $_POST['sifre2'] : '';
    // E-posta (SMTP) isteğe bağlıdır; "Sonra ayarla" seçilirse alanlar yok sayılır.
    $smtp_simdi = $v('smtp_zaman') === 'simdi';
    $smtp_sunucu = $v('smtp_sunucu');
    $smtp_port = (int)$v('smtp_port', '587');
    $smtp_guvenlik = in_array($v('smtp_guvenlik'), array('yok', 'ssl', 'tls'), true) ? $v('smtp_guvenlik') : 'tls';
    $smtp_kullanici = $v('smtp_kullanici');
    $smtp_sifre = isset($_POST['smtp_sifre']) && is_string($_POST['smtp_sifre']) ? $_POST['smtp_sifre'] : '';
    $smtp_gonderen = $v('smtp_gonderen');

    if (!preg_match('/^[A-Za-z0-9.\-]{1,100}$/', $sunucu)) $hatalar[] = array('sunucu', kt('Veri tabanı sunucusu geçersiz. Çoğu sunucuda localhost yazılır.'));
    if ($port < 1 || $port > 65535) $hatalar[] = array('port', kt('Port geçersiz. Çoğu sunucuda 3306 olur.'));
    if (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $vt)) $hatalar[] = array('veritabani', kt('Veri tabanı adını yaz. Yalnızca harf, rakam, alt çizgi ve tire olabilir.'));
    if ($vt_kullanici === '' || mb_strlen($vt_kullanici) > 80) $hatalar[] = array('vt_kullanici', kt('Veri tabanı kullanıcı adını yaz.'));
    if ($site_adi === '' || mb_strlen($site_adi) > 80) $hatalar[] = array('site_adi', kt('Restoranın adını yaz (en fazla 80 karakter).'));
    if (!preg_match('#^https?://[A-Za-z0-9.\-:\[\]]+(/[A-Za-z0-9._~\-/%]*)?$#', $site_adresi)) $hatalar[] = array('site_adresi', kt('Site adresi http:// ya da https:// ile başlamalı.'));
    if (!in_array($zaman, timezone_identifiers_list(), true)) $hatalar[] = array('zaman_dilimi', kt('Saat dilimi geçersiz. Örnek: Europe/Istanbul'));
    if ($para === '' || mb_strlen($para) > 8) $hatalar[] = array('para_birimi', kt('Para birimini yaz. Örnek: TL'));
    if (!in_array($alkol, array('evet', 'hayir'), true)) $hatalar[] = array('alkol-evet', kt('Alkol servisi olup olmadığını seç.'));
    if (!in_array($siparis, array('evet', 'hayir'), true)) $hatalar[] = array('siparis-evet', kt('Sipariş alınıp alınmayacağını seç.'));
    if (!in_array($yemek, array('evet', 'hayir'), true)) $hatalar[] = array('menu-evet', kt('Hazır menünün yüklenip yüklenmeyeceğini seç.'));
    if ($masa_sayisi < 0 || $masa_sayisi > 300) $hatalar[] = array('masa_sayisi', kt('Masa sayısı 0 ile 300 arasında olmalı.'));
    if ($ad_soyad === '' || mb_strlen($ad_soyad) > 80) $hatalar[] = array('ad_soyad', kt('Yöneticinin adını ve soyadını yaz.'));
    if (!preg_match('/^[A-Za-z0-9_.\-]{3,40}$/', $kadi)) $hatalar[] = array('kullanici_adi', kt('Kullanıcı adı 3 ile 40 karakter olmalı; harf, rakam, nokta, alt çizgi ve tire kullanılabilir.'));
    if ($eposta !== '' && !filter_var($eposta, FILTER_VALIDATE_EMAIL)) $hatalar[] = array('eposta', kt('E-posta adresi geçersiz.'));
    if (mb_strlen($sifre) < 10) $hatalar[] = array('sifre', kt('Şifre en az 10 karakter olmalı.'));
    elseif ($sifre !== $sifre2) $hatalar[] = array('sifre2', kt('Şifreler aynı değil.'));
    if ($smtp_simdi) {
        if (!preg_match('/^[A-Za-z0-9.\-]{1,190}$/', $smtp_sunucu)) $hatalar[] = array('smtp_sunucu', kt('SMTP sunucusunu yaz. Örnek: mail.alanadin.com'));
        if ($smtp_port < 1 || $smtp_port > 65535) $hatalar[] = array('smtp_port', kt('SMTP portu geçersiz. Genellikle 587 ya da 465 olur.'));
        if ($smtp_gonderen !== '' && !filter_var($smtp_gonderen, FILTER_VALIDATE_EMAIL)) $hatalar[] = array('smtp_gonderen', kt('Gönderen adresi geçersiz.'));
    }

    $pdo = null;
    if (!$hatalar) {
        try {
            $pdo = new PDO('mysql:host=' . $sunucu . ';port=' . $port . ';dbname=' . $vt . ';charset=utf8mb4', $vt_kullanici, $vt_sifre, array(
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 8));
            $pdo->exec("SET time_zone = '+00:00'");
        } catch (PDOException $ex) {
            $hatalar[] = array('sunucu', kt('Veri tabanına bağlanılamadı. Sunucu, veri tabanı adı, kullanıcı adı ve şifreyi denetle.'));
        }
    }
    if (!$hatalar) {
        $var = $pdo->query("SHOW TABLES LIKE 'ayarlar'")->fetchColumn();
        if ($var && (int)$pdo->query('SELECT COUNT(*) FROM ayarlar')->fetchColumn() > 0) {
            $hatalar[] = array('veritabani', kt('Bu veri tabanında zaten bir Restoran Master kurulumu var. Boş bir veri tabanı seç.'));
        }
    }
    if (!$hatalar) {
        try {
            sema_kur($pdo);
            $pdo->beginTransaction();
            $saatler = array();
            for ($g = 1; $g <= 7; $g++) $saatler[$g] = array('acik' => true, 'ac' => '12:00', 'kapa' => '23:00');
            $ayarlar = array(
                'site_adi' => $site_adi, 'site_adresi' => $site_adresi, 'site_dili' => $site_dili, 'panel_dili' => $panel_dili,
                'zaman_dilimi' => $zaman, 'saat_yontemi' => 'dilim', 'para_birimi' => $para, 'para_kodu' => $para === 'TL' || $para === '₺' ? 'TRY' : '',
                'iletisim_telefon' => mb_substr($v('telefon'), 0, 30), 'iletisim_eposta' => $eposta, 'bildirim_eposta' => $eposta,
                'calisma_saatleri' => json_encode($saatler), 'qr_kipi' => 'masa_acik', 'rez_acik' => '1', 'rez_elle_onay' => '1',
                'yorumlar_acik' => '1', 'iletisim_acik' => '1', 'cok_dilli' => '1', 'alkol_servisi' => $alkol === 'evet' ? '1' : '0',
                'vt_surumu' => (string)VT_SURUMU, 'kod_surumu' => KOD_SURUMU, 'kurulum_tarihi' => gmdate('Y-m-d H:i:s'),
                'surum_denetimi' => '1', 'ziyaret_sayaci' => '1', 'cron_anahtari' => bin2hex(random_bytes(20)),
                'siparis_acik' => $siparis === 'evet' ? '1' : '0', 'garson_cagri' => '1', 'hesap_iste' => $siparis === 'evet' ? '1' : '0',
                'qr_siparis' => '1', 'qr_onay' => 'ilk', 'qr_guvenlik' => 'pin', 'acilmamis_masada_cagri' => '0', 'canli_aralik' => '10',
                'bar_ekrani' => '0', 'bekleme_listesi' => '1',
                'rez_hatirlatma' => '1', 'mesaj_bildirimi' => '1',
                'karsilama_metni' => 'Hoş geldiniz. Menümüze göz atabilir, masanızdaki QR kodla sipariş verebilir ya da rezervasyon yapabilirsiniz.',
                'karsilama_metni_en' => 'Welcome. Browse our menu, order with the QR code on your table, or book a table.',
            );
            $gizli_anahtar = bin2hex(random_bytes(32));
            if ($smtp_simdi) {
                $ayarlar['smtp_sunucu'] = $smtp_sunucu;
                $ayarlar['smtp_port'] = (string)$smtp_port;
                $ayarlar['smtp_guvenlik'] = $smtp_guvenlik;
                $ayarlar['smtp_kullanici'] = mb_substr($smtp_kullanici, 0, 190);
                $ayarlar['smtp_gonderen'] = $smtp_gonderen;
                $ayarlar['smtp_gonderen_adi'] = $site_adi;
                if ($smtp_sifre !== '') {
                    // Panelin gizle() işleviyle aynı biçim: AES-256-GCM, anahtar yapılandırma dosyasındaki gizli anahtardan türetilir.
                    $iv = random_bytes(12);
                    $etiket = '';
                    $sifreli = openssl_encrypt($smtp_sifre, 'aes-256-gcm', hash('sha256', $gizli_anahtar, true), OPENSSL_RAW_DATA, $iv, $etiket);
                    $ayarlar['smtp_sifre'] = 'g1:' . base64_encode($iv . $etiket . $sifreli);
                }
            }
            $ekle = $pdo->prepare('INSERT INTO ayarlar (anahtar, deger) VALUES (?, ?)');
            foreach ($ayarlar as $a => $d) $ekle->execute(array($a, $d));
            $pdo->prepare("INSERT INTO kullanicilar (kullanici_adi, ad_soyad, eposta, rol, sifre, dil, aktif, olusturma) VALUES (?, ?, ?, 'yonetici', ?, ?, 1, UTC_TIMESTAMP())")
                ->execute(array($kadi, $ad_soyad, $eposta !== '' ? $eposta : null, password_hash($sifre, PASSWORD_DEFAULT), $panel_dili));
            $m_ekle = $pdo->prepare("INSERT INTO masalar (ad, alan, kapasite, kod, sira, aktif) VALUES (?, 'ic', 4, ?, ?, 1)");
            for ($i = 1; $i <= $masa_sayisi; $i++) $m_ekle->execute(array(($panel_dili === 'en' ? 'Table ' : 'Masa ') . $i, bin2hex(random_bytes(16)), $i * 10));
            if ($yemek === 'evet') hazir_menu_yukle($pdo, hazir_yemek_menusu());
            if ($alkol === 'evet') hazir_menu_yukle($pdo, hazir_alkol_menusu());
            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $hatalar[] = array('', kt('Tablolar kurulurken bir sorun oluştu: %s', $ex->getMessage()));
        }
    }
    if (!$hatalar) {
        $icerik = "<?php\n// Restoran Master yapılandırması. Bu dosyayı kimseyle paylaşma.\nreturn " . var_export(array(
            'sunucu' => $sunucu, 'port' => $port, 'veritabani' => $vt, 'kullanici' => $vt_kullanici, 'sifre' => $vt_sifre,
            'gizli_anahtar' => $gizli_anahtar), true) . ";\n";
        if (@file_put_contents($yapilandirma, $icerik, LOCK_EX) === false) {
            $hatalar[] = array('', kt('Yapılandırma dosyası yazılamadı. yapilandirma klasörünün yazma iznini denetle.'));
        } else {
            @chmod($yapilandirma, 0640);
            unset($_SESSION['kurulum_anahtari']);
            $silindi = kurulum_klasorunu_sil();
            $taban = kurulum_taban();
            sayfa_bas(kt('Kurulum tamamlandı'),
                '<p role="status">' . ke(kt('%s hazır. Afiyet olsun!', $site_adi)) . '</p>'
                . ($silindi ? '<p>' . ke(kt('Güvenlik için kurulum klasörü silindi.')) . '</p>' : '<p class="mesaj mesaj-hata" role="alert">' . ke(kt('Kurulum klasörü silinemedi. Lütfen sunucudan kurulum klasörünü elle sil.')) . '</p>')
                . '<h2>' . ke(kt('Sırada ne var?')) . '</h2><ul>'
                . '<li>' . ke(kt('Yönetim paneline site adresinin sonuna /mekan yazarak girersin.')) . '</li>'
                . '<li>' . ke(kt('Menüdeki fiyatlar örnektir. Panelde Menü bölümünden kendi fiyatlarını gir.')) . '</li>'
                . '<li>' . ke(kt('Ayarlardan çalışma saatlerini, adresini ve e-posta (SMTP) bilgilerini doldur.')) . '</li>'
                . '<li>' . ke(kt('Masalar bölümünden QR kodlarını yazdırıp masalara koy.')) . '</li></ul>'
                . '<p><a class="dugme birincil" href="' . ke($taban . '/mekan/') . '">' . ke(kt('Yönetim paneline git')) . '</a> '
                . '<a class="dugme" href="' . ke($taban . '/') . '">' . ke(kt('Siteyi aç')) . '</a></p>');
        }
    }
}

// Form
$p = function ($ad, $varsayilan = '') use ($v) { return ke($v($ad, $varsayilan)); };
$sec = function ($ad, $deger, $varsayilan = '') use ($v) { return $v($ad, $varsayilan) === $deger ? ' checked' : ''; };
ob_start();
?>
<p><?php echo ke(kt('Restoran Master kurulumuna hoş geldin. Bu formu bir kez doldurman yeterli. Bütün ayarları sonradan yönetim panelinden değiştirebilirsin.')); ?></p>
<?php if ($hatalar): ?>
<div class="mesaj mesaj-hata" role="alert" tabindex="-1" id="kurulum-hatalari" data-alan="<?php echo ke($hatalar[0][0]); ?>">
  <p><?php echo ke(kt('Kurulum tamamlanamadı. Şunları düzelt:')); ?></p>
  <ul><?php foreach ($hatalar as $h) echo '<li>' . ke($h[1]) . '</li>'; ?></ul>
</div>
<?php endif; ?>
<section class="kutu" aria-labelledby="gereksinim-baslik">
  <h2 id="gereksinim-baslik"><?php echo ke(kt('Sunucu denetimi')); ?></h2>
  <ul>
  <?php foreach ($gerekenler as $ad => $tamam) echo '<li>' . ke($ad) . ': ' . ke($tamam ? kt('uygun') : kt('EKSİK')) . '</li>'; ?>
  <?php foreach ($istege_bagli as $ad => $tamam) echo '<li>' . ke($ad) . ': ' . ke($tamam ? kt('uygun') : kt('yok')) . '</li>'; ?>
  </ul>
  <?php if (!$hazir): ?><p class="mesaj mesaj-hata" role="alert"><?php echo ke(kt('Eksikler giderilmeden kurulum yapılamaz. Hosting firmandan yardım isteyebilirsin.')); ?></p><?php endif; ?>
</section>
<?php if ($hazir): ?>
<form method="post" action="" class="form" autocomplete="off">
  <input type="hidden" name="anahtar" value="<?php echo ke($_SESSION['kurulum_anahtari']); ?>">
  <fieldset>
    <legend><?php echo ke(kt('1. Veri tabanı')); ?></legend>
    <p class="ipucu"><?php echo ke(kt('Bu bilgileri hosting panelinde veri tabanı oluştururken alırsın.')); ?></p>
    <div class="alan"><label for="sunucu"><?php echo ke(kt('Veri tabanı sunucusu')); ?></label><input id="sunucu" name="sunucu" value="<?php echo $p('sunucu', 'localhost'); ?>" required></div>
    <div class="alan alan-kisa"><label for="port"><?php echo ke(kt('Port')); ?></label><input id="port" name="port" inputmode="numeric" value="<?php echo $p('port', '3306'); ?>"></div>
    <div class="alan"><label for="veritabani"><?php echo ke(kt('Veri tabanı adı')); ?></label><input id="veritabani" name="veritabani" value="<?php echo $p('veritabani'); ?>" required></div>
    <div class="alan"><label for="vt_kullanici"><?php echo ke(kt('Veri tabanı kullanıcı adı')); ?></label><input id="vt_kullanici" name="vt_kullanici" value="<?php echo $p('vt_kullanici'); ?>" required></div>
    <div class="alan"><label for="vt_sifre"><?php echo ke(kt('Veri tabanı şifresi')); ?></label><input id="vt_sifre" name="vt_sifre" type="password"></div>
  </fieldset>
  <fieldset>
    <legend><?php echo ke(kt('2. Restoran')); ?></legend>
    <div class="alan"><label for="site_adi"><?php echo ke(kt('Restoranın adı')); ?></label><input id="site_adi" name="site_adi" maxlength="80" value="<?php echo $p('site_adi'); ?>" required></div>
    <div class="alan"><label for="site_adresi"><?php echo ke(kt('Site adresi')); ?></label><input id="site_adresi" name="site_adresi" type="url" value="<?php echo $p('site_adresi', $algilanan); ?>" required aria-describedby="site-adresi-ipucu">
      <p class="ipucu" id="site-adresi-ipucu"><?php echo ke(kt('QR kodlar ve e-postalardaki bağlantılar bu adresle oluşturulur. Kendiliğinden bulundu; doğruysa dokunma.')); ?></p></div>
    <div class="alan"><label for="telefon"><?php echo ke(kt('Restoranın telefonu, isteğe bağlı')); ?></label><input id="telefon" name="telefon" type="tel" maxlength="30" value="<?php echo $p('telefon'); ?>"></div>
    <div class="alan"><label for="site_dili"><?php echo ke(kt('Sitenin varsayılan dili')); ?></label><select id="site_dili" name="site_dili"><option value="tr">Türkçe</option><option value="en"<?php echo $v('site_dili', $dil) === 'en' ? ' selected' : ''; ?>>English</option></select></div>
    <div class="alan"><label for="panel_dili"><?php echo ke(kt('Yönetim panelinin dili')); ?></label><select id="panel_dili" name="panel_dili"><option value="tr">Türkçe</option><option value="en"<?php echo $v('panel_dili', $dil) === 'en' ? ' selected' : ''; ?>>English</option></select></div>
    <div class="alan"><label for="zaman_dilimi"><?php echo ke(kt('Saat dilimi')); ?></label><input id="zaman_dilimi" name="zaman_dilimi" value="<?php echo $p('zaman_dilimi', 'Europe/Istanbul'); ?>"></div>
    <div class="alan alan-kisa"><label for="para_birimi"><?php echo ke(kt('Para birimi')); ?></label><input id="para_birimi" name="para_birimi" maxlength="8" value="<?php echo $p('para_birimi', 'TL'); ?>"></div>
    <div class="alan alan-kisa"><label for="masa_sayisi"><?php echo ke(kt('Kaç masan var?')); ?></label><input id="masa_sayisi" name="masa_sayisi" type="number" min="0" max="300" value="<?php echo $p('masa_sayisi', '10'); ?>" aria-describedby="masa-ipucu">
      <p class="ipucu" id="masa-ipucu"><?php echo ke(kt('Her masa için bir QR kod hazırlanır. Masaların adını ve alanını sonradan değiştirebilirsin.')); ?></p></div>
  </fieldset>
  <fieldset>
    <legend><?php echo ke(kt('3. Menü ve kullanım biçimi')); ?></legend>
    <fieldset>
      <legend><?php echo ke(kt('Sipariş alınsın mı?')); ?></legend>
      <div class="secim"><input type="radio" id="siparis-evet" name="siparis" value="evet"<?php echo $sec('siparis', 'evet', 'evet'); ?> required><label for="siparis-evet"><?php echo ke(kt('Evet: garson ekranı, mutfak, adisyon, ödeme ve gün sonu çalışsın; misafir de QR menüden sipariş verebilsin')); ?></label></div>
      <div class="secim"><input type="radio" id="siparis-hayir" name="siparis" value="hayir"<?php echo $sec('siparis', 'hayir'); ?>><label for="siparis-hayir"><?php echo ke(kt('Hayır, sadece QR menü: masadaki QR kod yalnızca menüyü göstersin')); ?></label></div>
      <p class="ipucu"><?php echo ke(kt('Bunu daha sonra panelde Ayarlar, Özellikler sekmesinden değiştirebilirsin.')); ?></p>
    </fieldset>
    <fieldset>
      <legend><?php echo ke(kt('Restoranında alkol servisi var mı?')); ?></legend>
      <div class="secim"><input type="radio" id="alkol-evet" name="alkol" value="evet"<?php echo $sec('alkol', 'evet'); ?> required><label for="alkol-evet"><?php echo ke(kt('Evet, rakı, viski, şarap gibi hazır içki menüsü yüklensin')); ?></label></div>
      <div class="secim"><input type="radio" id="alkol-hayir" name="alkol" value="hayir"<?php echo $sec('alkol', 'hayir'); ?>><label for="alkol-hayir"><?php echo ke(kt('Hayır')); ?></label></div>
    </fieldset>
    <fieldset>
      <legend><?php echo ke(kt('Hazır yemek ve içecek menüsü yüklensin mi?')); ?></legend>
      <div class="secim"><input type="radio" id="menu-evet" name="hazir_menu" value="evet"<?php echo $sec('hazir_menu', 'evet', 'evet'); ?> required><label for="menu-evet"><?php echo ke(kt('Evet, örnek kategoriler ve ürünlerle başlayayım')); ?></label></div>
      <div class="secim"><input type="radio" id="menu-hayir" name="hazir_menu" value="hayir"<?php echo $sec('hazir_menu', 'hayir'); ?>><label for="menu-hayir"><?php echo ke(kt('Hayır, menüyü kendim oluşturacağım')); ?></label></div>
    </fieldset>
    <p class="ipucu"><?php echo ke(kt('Hazır menülerdeki fiyatlar örnektir. Panel, sen düzenleyene kadar seni uyarır.')); ?></p>
  </fieldset>
  <fieldset>
    <legend><?php echo ke(kt('4. Yönetici hesabı')); ?></legend>
    <div class="alan"><label for="ad_soyad"><?php echo ke(kt('Adın ve soyadın')); ?></label><input id="ad_soyad" name="ad_soyad" maxlength="80" value="<?php echo $p('ad_soyad'); ?>" required autocomplete="name"></div>
    <div class="alan"><label for="kullanici_adi"><?php echo ke(kt('Kullanıcı adı')); ?></label><input id="kullanici_adi" name="kullanici_adi" maxlength="40" value="<?php echo $p('kullanici_adi'); ?>" required autocomplete="username"></div>
    <div class="alan"><label for="eposta"><?php echo ke(kt('E-posta adresin, isteğe bağlı')); ?></label><input id="eposta" name="eposta" type="email" maxlength="120" value="<?php echo $p('eposta'); ?>" aria-describedby="eposta-ipucu">
      <p class="ipucu" id="eposta-ipucu"><?php echo ke(kt('Yeni rezervasyon ve mesaj bildirimleri bu adrese gelir.')); ?></p></div>
    <div class="alan"><label for="sifre"><?php echo ke(kt('Şifre, en az 10 karakter')); ?></label><input id="sifre" name="sifre" type="password" minlength="10" required autocomplete="new-password"></div>
    <div class="alan"><label for="sifre2"><?php echo ke(kt('Şifre tekrar')); ?></label><input id="sifre2" name="sifre2" type="password" minlength="10" required autocomplete="new-password"></div>
  </fieldset>
  <fieldset>
    <legend><?php echo ke(kt('5. E-posta (SMTP), isteğe bağlı')); ?></legend>
    <p class="ipucu" id="smtp-ipucu"><?php echo ke(kt('Rezervasyon onayları ve bildirimler e-postayla gider. SMTP ayarlamazsan sunucunun kendi e-posta işlevi denenir. Bu adımı geçip sonra Ayarlar, E-posta sekmesinden de doldurabilirsin.')); ?></p>
    <fieldset>
      <legend><?php echo ke(kt('SMTP ayarları')); ?></legend>
      <div class="secim"><input type="radio" id="smtp-sonra" name="smtp_zaman" value="sonra"<?php echo $sec('smtp_zaman', 'sonra', 'sonra'); ?>><label for="smtp-sonra"><?php echo ke(kt('Sonra ayarla')); ?></label></div>
      <div class="secim"><input type="radio" id="smtp-simdi" name="smtp_zaman" value="simdi"<?php echo $sec('smtp_zaman', 'simdi'); ?> aria-controls="smtp-alanlari"><label for="smtp-simdi"><?php echo ke(kt('Şimdi ayarla')); ?></label></div>
    </fieldset>
    <div id="smtp-alanlari" class="smtp-alanlari">
      <div class="alan"><label for="smtp_sunucu"><?php echo ke(kt('SMTP sunucusu')); ?></label><input id="smtp_sunucu" name="smtp_sunucu" maxlength="190" value="<?php echo $p('smtp_sunucu'); ?>" autocomplete="off"></div>
      <div class="alan alan-kisa"><label for="smtp_port"><?php echo ke(kt('Port')); ?></label><input id="smtp_port" name="smtp_port" type="number" min="1" max="65535" value="<?php echo $p('smtp_port', '587'); ?>"></div>
      <div class="alan"><label for="smtp_guvenlik"><?php echo ke(kt('Şifreleme')); ?></label><select id="smtp_guvenlik" name="smtp_guvenlik"><option value="tls">TLS</option><option value="ssl"<?php echo $v('smtp_guvenlik') === 'ssl' ? ' selected' : ''; ?>>SSL</option><option value="yok"<?php echo $v('smtp_guvenlik') === 'yok' ? ' selected' : ''; ?>><?php echo ke(kt('Yok')); ?></option></select></div>
      <div class="alan"><label for="smtp_kullanici"><?php echo ke(kt('SMTP kullanıcı adı')); ?></label><input id="smtp_kullanici" name="smtp_kullanici" maxlength="190" value="<?php echo $p('smtp_kullanici'); ?>" autocomplete="off"></div>
      <div class="alan"><label for="smtp_sifre"><?php echo ke(kt('SMTP parolası')); ?></label><input id="smtp_sifre" name="smtp_sifre" type="password" autocomplete="new-password"></div>
      <div class="alan"><label for="smtp_gonderen"><?php echo ke(kt('Gönderen adresi')); ?></label><input id="smtp_gonderen" name="smtp_gonderen" type="email" maxlength="190" value="<?php echo $p('smtp_gonderen'); ?>"></div>
    </div>
  </fieldset>
  <button type="submit" class="dugme birincil"><?php echo ke(kt('Kurulumu başlat')); ?></button>
</form>
<?php endif;
sayfa_bas(kt('Restoran Master kurulumu'), ob_get_clean());
