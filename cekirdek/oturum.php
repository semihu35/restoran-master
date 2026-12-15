<?php
// Giriş, roller ve yetki kontrolü. Panel adresi: site adresi bölü mekan.

function rol_adlari() {
    return array('yonetici' => t('Yönetici'), 'garson' => t('Garson'), 'mutfak' => t('Mutfak'), 'bar' => t('Bar'));
}

/*
 * Kişiye özel yetkiler. Her personelin rolü varsayılan kutuları belirler; yönetici kutuları tek tek açıp kapatabilir.
 * Yönetici rolü her zaman tam yetkilidir, kısıtlanamaz.
 * Personel, sistem ayarları, yedek ve veri tabanı güncellemesi yalnızca yöneticinindir: bu yetkiler
 * kutu olarak hiç gösterilmez ve başka role verilemez. İptal ve işlem kayıtlarını kimse silemez.
 */
function yetki_gruplari() {
    return array(
        'ekran' => array(t('Ekranlar'), array(
            'garson' => t('Garson ekranı: çağrılar, onay bekleyen ve servise hazır siparişler'),
            'mutfak' => t('Mutfak ekranı'),
            'bar' => t('Bar ekranı'))),
        'masa' => array(t('Masa ve sipariş'), array(
            'siparis' => t('Sipariş alma, masaları ve adisyonları görme'),
            'masa_yonet' => t('Masa açma, kapatma, taşıma ve birleştirme'),
            'iptal' => t('Kalem ve sipariş iptali (neden yazmak zorunlu)'),
            'qr' => t('QR kod çıktısı alma'))),
        'hesap' => array(t('Hesap ve ödeme'), array(
            'odeme' => t('Hesap bölme ve ödeme alma'),
            'duzeltme' => t('Hesabı elle düşürme ve indirim (ek ücret yalnızca yöneticidedir)'),
            'ikram' => t('Kalem ikramı ve kalem indirimi'),
            'odeme_iptal' => t('Alınmış ödemeyi iptal etme'),
            'bahsis' => t('Bahşiş kaydetme'),
            'gun_sonu' => t('Gün sonu raporları ve kasa kapanışı'))),
        'menu' => array(t('Menü ve stok'), array(
            'menu' => t('Menü, fiyat, toplu zam ve kategori düzenleme'),
            'stok' => t('Günlük stok ve "bugün yok" işaretleme'),
            'kampanya' => t('Günün menüsü ve kampanyalar'))),
        'misafir' => array(t('Misafirler'), array(
            'rezervasyon' => t('Rezervasyon yönetimi'),
            'bekleme' => t('Bekleme listesi'),
            'yorum' => t('Değerlendirme onayı ve yanıtı'),
            'mesaj' => t('İletişim mesajlarını okuma'))),
        'icerik' => array(t('Site içeriği'), array(
            'duyuru' => t('Duyurular'),
            'sayfa' => t('Özel sayfalar'))),
        'rapor' => array(t('Raporlar'), array(
            'panel' => t('Panel ana sayfasındaki günlük özet'),
            'rapor' => t('Raporları, iptal ve işlem kayıtlarını görme')))
    );
}

// Yalnızca yöneticinin yetkileri: hiçbir role kutu olarak çıkmaz.
function yonetici_yetkileri() {
    return array('kullanici', 'ayar', 'saglik');
}

function tum_yetkiler() {
    $liste = array();
    foreach (yetki_gruplari() as $g) foreach ($g[1] as $k => $ad) $liste[$k] = $ad;
    return $liste;
}

// Bir role verilebilecek yetkiler. Mutfak ve bar yalnızca ekranlarını ve stoku alabilir.
function role_verilebilir_yetkiler($rol) {
    if ($rol === 'yonetici') return array_keys(tum_yetkiler());
    if ($rol === 'garson') return array_keys(tum_yetkiler());
    if ($rol === 'mutfak' || $rol === 'bar') return array('mutfak', 'bar', 'stok');
    return array();
}

function rol_varsayilan_yetkileri($rol) {
    $v = array(
        'garson' => array('garson', 'siparis', 'masa_yonet', 'iptal', 'odeme', 'stok', 'bahsis'),
        'mutfak' => array('mutfak'),
        'bar' => array('bar'),
    );
    return isset($v[$rol]) ? $v[$rol] : array();
}

// Kullanıcının geçerli yetkileri. Kayıtlı seçim yoksa rolün varsayılanları kullanılır.
function kullanici_yetkileri($k) {
    if (!$k) return array();
    if ($k['rol'] === 'yonetici') return array_merge(array_keys(tum_yetkiler()), yonetici_yetkileri());
    $secili = null;
    if (isset($k['yetkiler']) && $k['yetkiler'] !== null && $k['yetkiler'] !== '') {
        $c = json_decode($k['yetkiler'], true);
        if (is_array($c)) $secili = $c;
    }
    if ($secili === null) $secili = rol_varsayilan_yetkileri($k['rol']);
    return array_values(array_intersect(role_verilebilir_yetkiler($k['rol']), $secili));
}

// Eski adlarla uyumluluk için rol izin tablosu (varsayılanlar).
function rol_izinleri() {
    $s = array('yonetici' => array_merge(array_keys(tum_yetkiler()), yonetici_yetkileri()));
    foreach (array('garson', 'mutfak', 'bar') as $r) $s[$r] = rol_varsayilan_yetkileri($r);
    return $s;
}

// Her rolün girişten sonra açılan ilk ekranı.
// Yetkisi olan ilk ekran seçilir; hiçbir ekran yetkisi yoksa Hesabım açılır (yönlendirme döngüsü olmaz).
function rol_ana_sayfasi($rol) {
    $k = oturum_kullanici();
    if (!$k) return 'mekan/giris.php';
    if ($k['rol'] === 'yonetici') return 'mekan/index.php';
    $sira = array('garson' => 'mekan/garson.php', 'mutfak' => 'mekan/mutfak.php', 'bar' => 'mekan/mutfak.php?ekran=bar',
                  'siparis' => 'mekan/masalar.php', 'panel' => 'mekan/index.php');
    if ($k['rol'] === 'bar') $sira = array('bar' => 'mekan/mutfak.php?ekran=bar') + $sira;
    foreach ($sira as $izin => $yer) if (yetki_var($izin)) return $yer;
    return 'mekan/hesabim.php';
}

function sifre_hashle($sifre) {
    return password_hash($sifre, PASSWORD_DEFAULT);
}

function oturum_kullanici($yenile = false) {
    static $kullanici = null;
    static $yuklendi = false;
    if ($yenile) { $yuklendi = false; $kullanici = null; }
    if ($yuklendi) return $kullanici;
    $yuklendi = true;
    if (empty($_SESSION['kullanici_id'])) return null;
    $satir = tek_satir('SELECT * FROM kullanicilar WHERE id = ? AND aktif = 1', array((int)$_SESSION['kullanici_id']));
    // Şifre değişince eski oturumlar geçersiz olur.
    if (!$satir || !isset($_SESSION['oturum_imza']) || !hash_equals(oturum_imzasi($satir), (string)$_SESSION['oturum_imza'])) {
        unset($_SESSION['kullanici_id'], $_SESSION['oturum_imza']);
        return null;
    }
    $kullanici = $satir;
    return $kullanici;
}

function oturum_imzasi($satir) {
    return hash('sha256', $satir['id'] . '|' . $satir['sifre']);
}

function yetki_var($izin) {
    static $onbellek = array();
    $k = oturum_kullanici();
    if (!$k) return false;
    $anahtar = $k['id'] . '|' . md5((string)$k['yetkiler'] . $k['rol']);
    if (!isset($onbellek[$anahtar])) $onbellek[$anahtar] = kullanici_yetkileri($k);
    // Ayarlardan kapatılan özelliğin yetkisi kimsede, yöneticide de çalışmaz.
    return in_array($izin, $onbellek[$anahtar], true) && yetki_modulu_acik_mi($izin);
}

// Yetkisiz istek reddedilir ve işlem kaydına düşer. Kayıt taşmasın diye kişi başına saatte en fazla 30 satır.
function yetkisiz_kaydet($izin) {
    $k = oturum_kullanici();
    $anahtar = 'yetkisiz:' . ($k ? $k['id'] : ip_adresi());
    if (sinir_asildi($anahtar, 30, 3600)) return;
    sinir_kaydet($anahtar);
    $yer = isset($_SERVER['SCRIPT_NAME']) ? basename((string)$_SERVER['SCRIPT_NAME']) : '';
    $islem = isset($_POST['islem']) && is_string($_POST['islem']) ? ' ' . preg_replace('/[^a-z0-9_\-]/', '', substr($_POST['islem'], 0, 30)) : '';
    islem_kaydet('yetkisiz', $yer . $islem . ' (' . $izin . ')');
}

// Sayfanın içindeki tek bir işlem için yetki denetimi. Yetki yoksa kaydeder ve true döner (işlem yapılmaz).
function yetki_yok_mu($izin) {
    if (yetki_var($izin)) return false;
    if (yetki_modulu_acik_mi($izin)) yetkisiz_kaydet($izin);
    return true;
}

function giris_zorunlu($izin = null) {
    $k = oturum_kullanici();
    if (!$k) {
        yonlendir('mekan/giris.php');
    }
    if ($izin !== null && !yetki_var($izin)) {
        if (!yetki_modulu_acik_mi($izin)) {
            bildir('hata', t('Bu özellik ayarlardan kapalı.'));
            yonlendir(rol_ana_sayfasi($k['rol']));
        }
        yetkisiz_kaydet($izin);
        bildir('hata', t('Bu bölüm için yetkin yok.'));
        yonlendir(rol_ana_sayfasi($k['rol']));
    }
    return $k;
}

// API uçları için: yetki yoksa JSON hata döner.
function api_yetki($izin, $post = true) {
    $k = oturum_kullanici();
    if (!$k) json_yaz(array('sonuc' => 'yetkisiz', 'mesaj' => t('Oturumun kapanmış. Sayfayı yenile.')), 403);
    if ($izin !== null && !yetki_var($izin)) {
        if (!yetki_modulu_acik_mi($izin)) json_yaz(array('sonuc' => 'kapali', 'mesaj' => t('Bu özellik ayarlardan kapalı.')), 403);
        yetkisiz_kaydet($izin);
        json_yaz(array('sonuc' => 'yetkisiz', 'mesaj' => t('Bu işlem için yetkin yok.')), 403);
    }
    if ($post && (!post_mu() || !csrf_gecerli())) {
        json_yaz(array('sonuc' => 'hata', 'mesaj' => t('İstek doğrulanamadı. Sayfayı yenileyip tekrar dene.')), 400);
    }
    return $k;
}

// Kaba kuvvet denemelerine karşı: aynı adresten 15 dakikada 8, aynı kullanıcı adına 15 dakikada 10 hatalı deneme.
function giris_dene($kullanici_adi, $sifre, &$kilitli = false) {
    // Üç sınır vardır, hepsi 15 dakikalık:
    // aynı cihaz ve aynı kullanıcı adı için 8 yanlış deneme; aynı internet adresinden toplam 30 deneme
    // (restoranda bütün personel aynı adresten çıkar, biri şifresini unutunca herkes kilitlenmesin);
    // aynı kullanıcı adına her yerden toplam 50 deneme (dağıtık tahmini yavaşlatır).
    $ad = mb_strtolower(mb_substr((string)$kullanici_adi, 0, 40));
    $ip_anahtar = 'giris-ip:' . ip_adresi();
    $ad_anahtar = 'giris-ad:' . $ad;
    $ikili_anahtar = 'giris-adip:' . ip_adresi() . ':' . $ad;
    if (sinir_asildi($ikili_anahtar, 8, 900) || sinir_asildi($ip_anahtar, 30, 900) || sinir_asildi($ad_anahtar, 50, 900)) {
        $kilitli = true;
        return false;
    }
    $k = tek_satir('SELECT * FROM kullanicilar WHERE kullanici_adi = ? AND aktif = 1', array((string)$kullanici_adi));
    $hash = $k ? $k['sifre'] : '$2y$10$Z57ouChR.m6bi4aY6WvQFOFZG.ii9OFZ3e2tjNX7N.MRyTFh3OQZ.';
    $dogru = password_verify((string)$sifre, $hash);
    if (!$k || !$dogru) {
        sinir_kaydet($ip_anahtar);
        sinir_kaydet($ad_anahtar);
        sinir_kaydet($ikili_anahtar);
        return false;
    }
    if (password_needs_rehash($k['sifre'], PASSWORD_DEFAULT)) {
        $k['sifre'] = sifre_hashle($sifre);
        sorgu('UPDATE kullanicilar SET sifre = ? WHERE id = ?', array($k['sifre'], $k['id']));
    }
    sinir_temizle($ikili_anahtar);
    session_regenerate_id(true);
    $_SESSION['kullanici_id'] = (int)$k['id'];
    $_SESSION['oturum_imza'] = oturum_imzasi($k);
    unset($_SESSION['csrf']);
    sorgu('UPDATE kullanicilar SET son_giris = UTC_TIMESTAMP() WHERE id = ?', array($k['id']));
    oturum_kullanici(true);
    return $k;
}

function cikis_yap() {
    unset($_SESSION['kullanici_id'], $_SESSION['oturum_imza'], $_SESSION['csrf']);
    session_regenerate_id(true);
}
