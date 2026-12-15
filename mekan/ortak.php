<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Yönetim paneli (/mekan) ortak çerçevesi. Yönetici, garson, mutfak ve bar aynı adresten girer;
 * her rol yalnızca kendi bölümlerini görür. Her işlem ayrıca sunucuda rol izniyle denetlenir.
 */
require_once dirname(__DIR__) . '/cekirdek/baslat.php';
panel_baglami(true);
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

// Panel menüsü: [dosya, ad, izin, görünür mü]
function panel_menusu() {
    return array(
        array('mekan/index.php', t('Ana sayfa'), 'panel', true),
        array('mekan/garson.php', t('Garson ekranı'), 'garson', true),
        array('mekan/mutfak.php', t('Mutfak ekranı'), 'mutfak', true),
        array('mekan/mutfak.php?ekran=bar', t('Bar ekranı'), 'bar', modul_acik('bar_ekrani')),
        array('mekan/masalar.php', t('Masalar ve adisyonlar'), 'siparis', true),
        array('mekan/gun-sonu.php', t('Gün sonu raporları'), 'gun_sonu', true),
        array('mekan/rezervasyonlar.php', t('Rezervasyonlar'), 'rezervasyon', modul_acik('rez_acik')),
        array('mekan/bekleme.php', t('Bekleme listesi'), 'bekleme', modul_acik('bekleme_listesi')),
        array('mekan/stok.php', t('Stok ve bugün yok'), 'stok', true),
        array('mekan/menu.php', t('Menü'), 'menu', true),
        array('mekan/toplu-zam.php', t('Toplu zam ve fiyat geçmişi'), 'menu', true),
        array('mekan/qr-kodlari.php', t('QR kodları'), 'qr', true),
        array('mekan/kampanyalar.php', t('Günün menüsü ve kampanyalar'), 'kampanya', true),
        array('mekan/duyurular.php', t('Duyurular'), 'duyuru', true),
        array('mekan/sayfalar.php', t('Sayfalar'), 'sayfa', true),
        array('mekan/yorumlar.php', t('Değerlendirmeler'), 'yorum', modul_acik('yorumlar_acik')),
        array('mekan/mesajlar.php', t('İletişim mesajları'), 'mesaj', modul_acik('iletisim_acik')),
        array('mekan/raporlar.php', t('Raporlar'), 'rapor', true),
        array('mekan/kayitlar.php', t('İptal ve işlem kayıtları'), 'rapor', true),
        array('mekan/kullanicilar.php', t('Kullanıcılar'), 'kullanici', true),
        array('mekan/ayarlar.php', t('Ayarlar'), 'ayar', true),
        array('mekan/saglik.php', t('Sistem ve yedek'), 'saglik', true),
        array('mekan/hesabim.php', t('Hesabım'), null, true),
    );
}

// GET formu olarak gezinme düğmesi. $dosya içinde sorgu varsa gizli alanlara çevrilir.
function panel_dugmesi($dosya, $ad, $ek = array(), $sinif = 'dugme', $mevcut = false) {
    $parca = explode('?', $dosya, 2);
    if (isset($parca[1])) { parse_str($parca[1], $sorgu); $ek = array_merge($sorgu, $ek); }
    echo '<form method="get" action="' . e(bag($parca[0])) . '" class="gezinme-formu">';
    foreach ($ek as $a => $d) echo '<input type="hidden" name="' . e($a) . '" value="' . e($d) . '">';
    echo '<button type="submit" class="' . e($sinif) . '"' . ($mevcut ? ' aria-current="page"' : '') . '>' . e($ad) . '</button></form>';
}

// Tek düğmeli POST formu. $onay verilirse betik açıkken önce onay sorulur.
function panel_islem($dosya, $islem, $ad, $ek = array(), $sinif = 'dugme', $onay = '', $yerinde = true) {
    echo '<form method="post" action="' . e(bag($dosya)) . '" class="islem-formu"' . ($yerinde ? ' data-yerinde="evet"' : '')
       . ($onay !== '' ? ' data-onay="' . e($onay) . '"' : '') . '>' . csrf_alan()
       . '<input type="hidden" name="islem" value="' . e($islem) . '">';
    foreach ($ek as $a => $d) echo '<input type="hidden" name="' . e($a) . '" value="' . e($d) . '">';
    echo '<button type="submit" class="' . e($sinif) . '">' . e($ad) . '</button></form>';
}

// İşlem sonucu: sayfa yenilemeden gönderilen formlara JSON, diğerlerine uyarı kutusu ve yönlendirme.
// $veri['yenile'] = true ise betik sayfayı yerinde yeniden yükler.
function panel_sonuc($mesaj, $dosya, $alan = '', $veri = array(), $basarili = true) {
    if (yerinde_istek_mi()) json_yaz(array_merge(array('tamam' => $basarili, 'mesaj' => $mesaj, 'alan' => $alan), $veri));
    if ($mesaj !== '') kutu_bildir($mesaj, $alan);
    yonlendir($dosya);
}

function panel_hata($mesaj, $dosya, $alan = '') {
    panel_sonuc($mesaj, $dosya, $alan, array(), false);
}

// POST ve CSRF denetimi. Geçmezse işlem yapılmaz.
function panel_post_denetle($dosya) {
    if (!post_mu()) return false;
    $sinir = istek_sinir_asimi_mb();
    if ($sinir) panel_hata(t('Gönderdiğin dosya sunucunun kabul ettiği boyuttan (%d megabayt) büyük. Daha küçük bir dosya seç ya da barındırma panelinden post_max_size ve upload_max_filesize değerlerini artır.', $sinir), $dosya);
    if (!csrf_gecerli()) panel_hata(t('Oturum doğrulaması başarısız. Sayfayı yenileyip yeniden dene.'), $dosya);
    return true;
}

function sec($a, $b) { return (string)$a === (string)$b ? ' selected' : ''; }
function isaret($kosul) { return $kosul ? ' checked' : ''; }
function evet_mi($ad) { return girdi($ad) === 'evet' || girdi($ad) === '1'; }

function panel_ust($baslik, $betik = 'panel') {
    if (oturum_kullanici()) zamanli_isler();
    $k = oturum_kullanici();
    $site = ayar('site_adi', 'Restoran');
    $gecerli = basename($_SERVER['SCRIPT_NAME']) . (isset($_GET['ekran']) && $_GET['ekran'] === 'bar' ? '?ekran=bar' : '');
    ?>
<!DOCTYPE html>
<html lang="<?php echo e(aktif_dil()); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo e($baslik . ' - ' . $site . ' - ' . t('Yönetim')); ?></title>
<script src="<?php echo e(bag('varliklar/tercih.js')); ?>"></script>
<link rel="stylesheet" href="<?php echo e(bag('varliklar/stil.css')); ?>?s=<?php echo e(KOD_SURUMU); ?>">
<link rel="manifest" href="<?php echo e(bag('mekan/manifest.php')); ?>">
<?php if (gorsel_var_mi('favicon')): ?><link rel="icon" href="<?php echo e(gorsel_bagi('favicon')); ?>"><?php endif; ?>
</head>
<body class="panel" data-betik="<?php echo e($betik); ?>" data-taban="<?php echo e(bag('')); ?>">
<p id="duyurucu" class="gorunmez" aria-live="polite" aria-atomic="true"></p>
<p id="duyurucu-acil" class="gorunmez" aria-live="assertive" aria-atomic="true"></p>
<div id="sayfa" data-yukleniyor="<?php echo e(t('Sayfa yükleniyor')); ?>" data-yuklendi="<?php echo e(t('Sayfa yüklendi')); ?>" data-hata="<?php echo e(t('Sayfa yüklenemedi. Bağlantını denetleyip yeniden dene.')); ?>" data-csrf="<?php echo e(csrf_anahtari()); ?>">
<?php kutu_mesajini_bas(); ?>
<a class="atla" href="#icerik"><?php echo e(t('İçeriğe atla')); ?></a>
<header class="ust">
  <div class="sarmal">
    <p class="ust-ad"><?php echo e($site); ?>, <?php echo e(t('Yönetim')); ?></p>
    <?php if ($k): ?>
    <p class="ust-aciklama"><?php echo e(t('Giriş yapan: %s (%s)', $k['ad_soyad'], rol_adlari()[$k['rol']])); ?></p>
    <nav class="menu" aria-label="<?php echo e(t('Panel menüsü')); ?>">
      <button type="button" class="dugme menu-dugmesi" aria-expanded="false" aria-controls="menu-listesi" hidden><?php echo e(t('Panel menüsü')); ?></button>
      <ul id="menu-listesi" class="menu-listesi">
      <?php foreach (panel_menusu() as $m):
          if (!$m[3] || ($m[2] !== null && !yetki_var($m[2]))) continue; ?>
        <li><?php panel_dugmesi($m[0], $m[1], array(), 'dugme', basename($m[0]) === $gecerli); ?></li>
      <?php endforeach; ?>
        <li><?php panel_islem('mekan/cikis.php', 'cikis', t('Çıkış yap'), array(), 'dugme', '', false); ?></li>
      </ul>
    </nav>
    <?php endif; ?>
  </div>
</header>
<main id="icerik" tabindex="-1">
<div class="sarmal">
<?php
    if ($k && yetki_var('saglik') && is_dir(dirname(__DIR__) . '/kurulum')) {
        echo '<p class="mesaj mesaj-hata" role="alert">' . e(t('Kurulum klasörü sunucuda duruyor. Güvenlik için kurulum klasörünü hemen elle sil.')) . '</p>';
    }
    if ($k && guncelleme_gerekli_mi() && basename($_SERVER['SCRIPT_NAME']) !== 'guncelle.php') {
        echo '<div class="mesaj mesaj-uyari" role="note"><p>' . e(t('Yeni sürümün dosyaları yüklendi ama veri tabanı henüz güncellenmedi. Ziyaretçi tarafı bu sırada bakımda görünür.')) . '</p>';
        if (yetki_var('saglik')) panel_dugmesi('mekan/guncelle.php', t('Veri tabanını güncelle'), array(), 'dugme birincil');
        echo '</div>';
    }
    echo '<h1 tabindex="-1">' . e($baslik) . '</h1>';
}

function panel_alt() {
    ?>
</div>
</main>
<footer class="alt"><div class="sarmal">
  <p><?php echo e(t('Restoran Master, sürüm %s', KOD_SURUMU)); ?></p>
  <?php imza_bas(); ?>
</div></footer>
</div>
<script src="<?php echo e(bag('varliklar/site.js')); ?>?s=<?php echo e(KOD_SURUMU); ?>"></script>
<script src="<?php echo e(bag('varliklar/panel.js')); ?>?s=<?php echo e(KOD_SURUMU); ?>"></script>
</body>
</html>
<?php
}

// Tarih ve saat alanları için yardımcılar.
function panel_tarih_girdisi($ad) {
    $d = girdi($ad);
    return is_string($d) && tarih_gecerli($d) ? $d : '';
}

function para_girdisi($ad) {
    return tutar_oku(girdi($ad));
}

// İşlem izni: yoksa işlem yapılmaz, deneme işlem kaydına yazılır.
function panel_izin($izin, $dosya) {
    if (yetki_yok_mu($izin)) panel_hata(yetki_modulu_acik_mi($izin) ? t('Bu işlem için yetkin yok.') : t('Bu özellik ayarlardan kapalı.'), $dosya);
}

