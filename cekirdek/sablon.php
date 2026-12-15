<?php
// Ziyaretçi sayfalarının ortak çerçevesi.
// Sayfanın değişen bölümü #sayfa kabının içindedir; sayfa yenilemeden gezinmede yalnızca o değişir.

function menu_hedefleri() {
    $liste = array(array('yol' => '', 'ad' => t('Ana sayfa')), array('yol' => 'menu', 'ad' => t('Menü')));
    if (rezervasyon_acik_mi()) $liste[] = array('yol' => 'rezervasyon', 'ad' => t('Rezervasyon'));
    if (modul_acik('yorumlar_acik')) $liste[] = array('yol' => 'yorumlar', 'ad' => t('Değerlendirmeler'));
    if (ayar_dil('hakkimizda_metni') !== '') $liste[] = array('yol' => 'hakkimizda', 'ad' => t('Hakkımızda'));
    foreach (tum_satirlar('SELECT slug, baslik_tr, baslik_en FROM sayfalar WHERE menude = 1 ORDER BY sira, id') as $s) {
        $liste[] = array('yol' => 'sayfa/' . $s['slug'], 'ad' => cift($s, 'baslik'));
    }
    if (aktif_duyurular()) $liste[] = array('yol' => 'duyurular', 'ad' => t('Duyurular'));
    $liste[] = array('yol' => 'iletisim', 'ad' => t('İletişim'));
    return $liste;
}

// Bağlantı yerine düğme: ekran okuyucuda düğme listesinden gezilebilir, JavaScript kapalıyken de çalışır.
function gezinme_dugmesi($yol, $ad, $sinif = 'dugme', $ek = array(), $mevcut = false) {
    echo '<form method="get" action="' . e(bag('index.php')) . '" class="gezinme-formu">';
    if ($yol !== '') echo '<input type="hidden" name="yol" value="' . e($yol) . '">';
    foreach ($ek as $a => $d) echo '<input type="hidden" name="' . e($a) . '" value="' . e($d) . '">';
    echo '<button type="submit" class="' . e($sinif) . '"' . ($mevcut ? ' aria-current="page"' : '') . '>' . e($ad) . '</button>';
    echo '</form>';
}

// Durum değiştiren küçük POST formu (tek düğme).
function islem_dugmesi($yol, $islem, $ad, $sinif = 'dugme', $ek = array(), $yerinde = false) {
    echo '<form method="post" action="' . e(yol_bagi($yol)) . '" class="islem-formu"' . ($yerinde ? ' data-yerinde="evet"' : '') . '>';
    echo csrf_alan() . '<input type="hidden" name="islem" value="' . e($islem) . '">';
    foreach ($ek as $a => $d) echo '<input type="hidden" name="' . e($a) . '" value="' . e($d) . '">';
    echo '<button type="submit" class="' . e($sinif) . '">' . e($ad) . '</button></form>';
}

// Form gönderiminin sonucu. Sayfa yenilemeden gönderilen formlara JSON, diğerlerine yönlendirme.
function yerinde_istek_mi() {
    return isset($_SERVER['HTTP_X_ISTEK']) && $_SERVER['HTTP_X_ISTEK'] === 'yerinde';
}

function sonuc_ver($mesaj, $yol, $ek = array(), $alan = '', $veri = array(), $basarili = true) {
    if (yerinde_istek_mi()) json_yaz(array_merge(array('tamam' => $basarili, 'mesaj' => $mesaj, 'alan' => $alan), $veri), 200);
    if ($mesaj !== '') kutu_bildir($mesaj, $alan);
    rota_yonlendir($yol, $ek);
}

function ust_bilgi($baslik = '', $aciklama = '', $ek_bas = '') {
    $site = ayar('site_adi', 'Restoran');
    $tam_baslik = $baslik !== '' ? $baslik . ' - ' . $site : $site . (ayar_dil('site_basligi') !== '' ? ' - ' . ayar_dil('site_basligi') : '');
    $acik = $aciklama !== '' ? sayfa_aciklamasi($aciklama) : ayar_dil('site_aciklamasi');
    $yol = isset($GLOBALS['gecerli_yol']) ? $GLOBALS['gecerli_yol'] : '';
    $dil = aktif_dil();
    ?>
<!DOCTYPE html>
<html lang="<?php echo e($dil); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo e($tam_baslik); ?></title>
<meta name="description" content="<?php echo e($acik); ?>">
<script src="<?php echo e(bag('varliklar/tercih.js')); ?>"></script>
<link rel="stylesheet" href="<?php echo e(bag('varliklar/stil.css')); ?>?s=<?php echo e(KOD_SURUMU); ?>">
<?php if (gorsel_var_mi('favicon')): ?><link rel="icon" href="<?php echo e(gorsel_bagi('favicon')); ?>">
<?php endif; ?>
<?php
    $paylasim = gorsel_var_mi('banner') ? tam_adres('yukleme/' . gorsel_dosyasi('banner')) : (gorsel_var_mi('logo') ? tam_adres('yukleme/' . gorsel_dosyasi('logo')) : '');
    if ($paylasim) echo '<meta property="og:image" content="' . e($paylasim) . '">' . "\n";
?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?php echo e($site); ?>">
<meta property="og:title" content="<?php echo e($tam_baslik); ?>">
<meta property="og:description" content="<?php echo e($acik); ?>">
<?php foreach (dil_kodlari() as $k => $ad): ?>
<link rel="alternate" hreflang="<?php echo e($k); ?>" href="<?php echo e(tam_rota($yol, array('dil' => $k))); ?>">
<?php endforeach; ?>
<?php echo $ek_bas; ?>
</head>
<body data-betik="site" data-taban="<?php echo e(bag('')); ?>">
<p id="duyurucu" class="gorunmez" aria-live="polite" aria-atomic="true"></p>
<p id="duyurucu-acil" class="gorunmez" aria-live="assertive" aria-atomic="true"></p>
<div id="sayfa" data-yukleniyor="<?php echo e(t('Sayfa yükleniyor')); ?>" data-yuklendi="<?php echo e(t('Sayfa yüklendi')); ?>" data-hata="<?php echo e(t('Sayfa yüklenemedi. Bağlantını denetleyip yeniden dene.')); ?>">
<?php kutu_mesajini_bas(); ?>
<a class="atla" href="#icerik"><?php echo e(t('İçeriğe atla')); ?></a>
<?php masa_cubugu_bas(); ?>
<header class="ust">
  <div class="sarmal">
    <?php if (gorsel_var_mi('logo')): ?><img class="site-logosu" src="<?php echo e(gorsel_bagi('logo')); ?>" alt=""><?php endif; ?>
    <p class="ust-ad"><?php echo e($site); ?></p>
    <?php if (ayar_dil('site_basligi') !== ''): ?><p class="ust-aciklama"><?php echo e(ayar_dil('site_basligi')); ?></p><?php endif; ?>
    <nav class="menu" aria-label="<?php echo e(t('Ana menü')); ?>">
      <button type="button" class="dugme menu-dugmesi" aria-expanded="false" aria-controls="menu-listesi" hidden><?php echo e(t('Site menüsü')); ?></button>
      <ul id="menu-listesi" class="menu-listesi">
      <?php foreach (menu_hedefleri() as $h): ?>
        <li><?php gezinme_dugmesi($h['yol'], $h['ad'], 'dugme', array(), $h['yol'] === $yol); ?></li>
      <?php endforeach; ?>
      </ul>
    </nav>
    <?php dil_secici_bas($yol); ?>
  </div>
</header>
<main id="icerik" tabindex="-1">
<div class="sarmal">
<?php
    if (guncelleme_gerekli_mi() || ayar_acik('bakim_modu')) {
        echo '<p class="mesaj mesaj-uyari" role="note">' . e(ayar_dil('bakim_metni') !== '' ? ayar_dil('bakim_metni') : t('Sitemizde kısa bir bakım çalışması var. Bu sırada sipariş ve rezervasyon alınmıyor.')) . '</p>';
    }
}

// Dil değiştirme: tek düğme, diğer dile geçer. Dil değişince sayfa tam yenilenir.
function dil_secici_bas($yol) {
    $kodlar = dil_kodlari();
    if (!ayar_acik('cok_dilli', '1')) return;
    foreach ($kodlar as $k => $ad) {
        if ($k === aktif_dil()) continue;
        $sorgu = $_GET;
        unset($sorgu['yol'], $sorgu['dil'], $sorgu['k']);
        $geri = $yol . ($sorgu ? '?' . http_build_query($sorgu) : '');
        echo '<form method="get" action="' . e(bag('index.php')) . '" class="gezinme-formu dil-secici" data-ajax="hayir">'
           . '<input type="hidden" name="yol" value="dil"><input type="hidden" name="kod" value="' . e($k) . '">'
           . '<input type="hidden" name="geri" value="' . e($geri) . '">'
           . '<button type="submit" class="dugme" lang="' . e($k) . '">' . e($k === 'en' ? 'English' : 'Türkçe') . '</button></form>';
    }
}

// QR kodu okutan misafir için sayfanın en üstünde duran masa çubuğu.
function masa_cubugu_bas() {
    $o = masa_oturumu();
    if (!$o) return;
    $adet = sepet_adet();
    ?>
<section class="masa-cubugu" aria-label="<?php echo e(t('Masa işlemleri')); ?>">
  <div class="sarmal">
    <p class="masa-adi"><?php echo e(t('Masa: %s', $o['masa']['ad'])); ?></p>
    <?php
    $garson_engeli = masa_cagri_engeli($o['masa'], 'garson');
    $hesap_engeli = masa_cagri_engeli($o['masa'], 'hesap');
    $uyari = '';
    if (masa_cagri_acik_mi('garson') && $garson_engeli !== '') $uyari = $garson_engeli;
    $wifi = trim((string)ayar('wifi_adi', ''));
    ?>
    <?php if ($uyari !== ''): ?><p class="uyari-satiri"><?php echo e($uyari); ?></p><?php endif; ?>
    <?php if ($wifi !== ''): ?><p class="wifi-bilgisi"><?php echo e(t('Wi-Fi ağı: %s', $wifi)); ?><?php $ws = trim((string)ayar('wifi_sifre', '')); if ($ws !== ''): ?>. <?php echo e(t('Parola:')); ?> <span class="wifi-sifre" translate="no"><?php echo e($ws); ?></span><?php endif; ?></p><?php endif; ?>
    <div class="dugmeler">
      <?php if ($garson_engeli === ''): ?>
      <?php islem_dugmesi('masa-islem', 'garson', t('Garson çağır'), 'dugme birincil', array(), true); ?>
      <?php endif; ?>
      <?php if ($hesap_engeli === ''): ?>
      <?php islem_dugmesi('masa-islem', 'hesap', t('Hesabı iste'), 'dugme', array(), true); ?>
      <?php endif; ?>
      <?php if (qr_kipi() !== 'kapali'): ?>
      <form method="get" action="<?php echo e(bag('index.php')); ?>" class="gezinme-formu"><input type="hidden" name="yol" value="sepet">
        <button type="submit" class="dugme"><?php echo e(t('Sepetim')); ?> <span class="sepet-adet" data-sepet-adet><?php echo $adet ? '(' . t('%d ürün', $adet) . ')' : '(' . t('boş') . ')'; ?></span></button></form>
      <?php gezinme_dugmesi('siparislerim', t('Siparişlerim')); ?>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php
}

function erisilebilirlik_araclari_bas() {
    $secenekler = array(
        'karsitlik' => t('Yüksek karşıtlık'), 'koyu' => t('Koyu tema'), 'sade' => t('Sade görünüm: resimleri gizle'),
        'satir' => t('Geniş satır aralığı'), 'odak' => t('Belirgin odak çerçevesi'), 'hareketsiz' => t('Hareketleri durdur')
    );
    ?>
<section class="erisim" aria-label="<?php echo e(t('Erişilebilirlik')); ?>">
  <button type="button" class="dugme erisim-dugmesi" aria-expanded="false" aria-controls="erisim-paneli"><?php echo e(t('Erişilebilirlik ayarları')); ?></button>
  <div id="erisim-paneli" class="erisim-paneli" hidden>
    <h2 class="erisim-baslik"><?php echo e(t('Erişilebilirlik ayarları')); ?></h2>
    <p><?php echo e(t('Seçimlerin bu cihazda hatırlanır.')); ?></p>
    <div class="dugmeler" role="group" aria-label="<?php echo e(t('Yazı boyutu')); ?>">
      <button type="button" class="dugme" data-erisim="buyut"><?php echo e(t('Yazıyı büyüt')); ?></button>
      <button type="button" class="dugme" data-erisim="kucult"><?php echo e(t('Yazıyı küçült')); ?></button>
    </div>
    <div class="dugmeler">
      <?php foreach ($secenekler as $k => $ad): ?>
      <button type="button" class="dugme" data-erisim="<?php echo e($k); ?>" aria-pressed="false"><?php echo e($ad); ?></button>
      <?php endforeach; ?>
      <button type="button" class="dugme" data-erisim="sifirla"><?php echo e(t('Ayarları sıfırla')); ?></button>
    </div>
  </div>
</section>
<?php
}

// Her sayfanın altındaki imza. Kaldırılmaması rica edilir (bkz. README.tr.md).
function imza_bas() {
    echo '<p class="imza">' . e(t('Tasarım ve kodlama:')) . ' <a href="https://semihuzunoglu.com" target="_blank" rel="noopener">Semih Uzunoğlu'
       . '<span class="gorunmez"> ' . e(t('(yeni pencerede açılır)')) . '</span></a></p>';
}

function alt_bilgi($json_ld = '') {
    $site = ayar('site_adi', 'Restoran');
    ?>
</div>
</main>
<?php duyuru_penceresi_bas(); ?>
<footer class="alt">
  <div class="sarmal">
    <?php if (ayar('iletisim_adres') !== '' || ayar('iletisim_telefon') !== ''): ?>
    <p><?php echo e($site); ?><?php if (ayar('iletisim_adres') !== '') echo ', ' . e(ayar('iletisim_adres')); ?><?php if (ayar('iletisim_telefon') !== '') echo ', ' . e(t('Telefon')) . ': <a href="tel:' . e(preg_replace('/[^0-9+]/', '', ayar('iletisim_telefon'))) . '">' . e(ayar('iletisim_telefon')) . '</a>'; ?></p>
    <?php endif; ?>
    <?php if (ayar_dil('alt_bilgi') !== ''): ?><p><?php echo e(ayar_dil('alt_bilgi')); ?></p><?php endif; ?>
    <?php erisilebilirlik_araclari_bas(); ?>
    <?php imza_bas(); ?>
  </div>
</footer>
<?php if ($json_ld !== '') echo '<script type="application/ld+json">' . $json_ld . '</script>'; ?>
</div>
<script src="<?php echo e(bag('varliklar/site.js')); ?>?s=<?php echo e(KOD_SURUMU); ?>"></script>
</body>
</html>
<?php
}

// schema.org yapılandırılmış verisi: arama motorları restoranı, adresi, saatleri ve menüyü tanır.
function restoran_json_ld($menu = false) {
    $veri = array('@context' => 'https://schema.org', '@type' => 'Restaurant', 'name' => ayar('site_adi', 'Restoran'), 'url' => tam_adres(''));
    if (ayar_dil('site_aciklamasi') !== '') $veri['description'] = ayar_dil('site_aciklamasi');
    if (ayar('iletisim_telefon') !== '') $veri['telephone'] = ayar('iletisim_telefon');
    if (ayar('iletisim_eposta') !== '') $veri['email'] = ayar('iletisim_eposta');
    if (ayar('iletisim_adres') !== '') $veri['address'] = array('@type' => 'PostalAddress', 'streetAddress' => ayar('iletisim_adres'));
    if (ayar('mutfak_turu') !== '') $veri['servesCuisine'] = ayar('mutfak_turu');
    if (gorsel_var_mi('logo')) $veri['logo'] = tam_adres('yukleme/' . gorsel_dosyasi('logo'));
    $veri['acceptsReservations'] = rezervasyon_acik_mi();
    $gunler = array(1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday');
    $saatler = array();
    foreach (calisma_saatleri() as $g => $s) {
        if (!empty($s['acik'])) $saatler[] = array('@type' => 'OpeningHoursSpecification', 'dayOfWeek' => $gunler[$g], 'opens' => $s['ac'], 'closes' => $s['kapa']);
    }
    if ($saatler) $veri['openingHoursSpecification'] = $saatler;
    if ($menu) {
        $bolumler = array();
        foreach (menu_verisi(true) as $k) {
            $ogeler = array();
            foreach ($k['urunler'] as $u) {
                $oge = array('@type' => 'MenuItem', 'name' => cift($u, 'ad'));
                if (cift($u, 'aciklama') !== '') $oge['description'] = cift($u, 'aciklama');
                $teklif = array();
                foreach ($u['porsiyonlar'] as $p) $teklif[] = array('@type' => 'Offer', 'name' => cift($p, 'ad'), 'price' => number_format((float)$p['fiyat'], 2, '.', ''), 'priceCurrency' => ayar('para_kodu', 'TRY'));
                if ($teklif) $oge['offers'] = $teklif;
                $diyet = array();
                if ($u['vegan']) $diyet[] = 'https://schema.org/VeganDiet';
                elseif ($u['vejetaryen']) $diyet[] = 'https://schema.org/VegetarianDiet';
                if ($u['glutensiz']) $diyet[] = 'https://schema.org/GlutenFreeDiet';
                if ($diyet) $oge['suitableForDiet'] = $diyet;
                $ogeler[] = $oge;
            }
            $bolumler[] = array('@type' => 'MenuSection', 'name' => cift($k, 'ad'), 'hasMenuItem' => $ogeler);
        }
        $veri['hasMenu'] = array('@type' => 'Menu', 'name' => t('Menü'), 'url' => tam_rota('menu'), 'hasMenuSection' => $bolumler);
    } else {
        $veri['hasMenu'] = tam_rota('menu');
    }
    return json_encode($veri, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
}
