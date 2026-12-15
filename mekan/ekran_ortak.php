<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Canlı ekranların (mutfak, bar, garson) ortak parçaları. Sayfa ilk açılışta bu işlevlerle çizilir;
 * sonra canlı uç (api/canli.php) aynı işlevlerle yalnızca değişen parçaları gönderir. Böylece ekran
 * yenilenmez, odak yerinde kalır; yeni gelen sipariş listenin sonuna kapalı başlık olarak eklenir.
 */
require_once __DIR__ . '/ortak.php';

// Ekranların yoklama aralığı (saniye): ayarlardan 5, 10 ya da 15. Varsayılan 10.
function canli_aralik() {
    $a = (int)ayar('canli_aralik', '10');
    return in_array($a, array(5, 10, 15), true) ? $a : 10;
}

function ekran_adlari() {
    return array('mutfak' => t('Mutfak ekranı'), 'bar' => t('Bar ekranı'), 'garson' => t('Garson ekranı'));
}

// Ekranın parçası: anahtar, html ve yeni geldiğinde ekran okuyucunun okuyacağı kısa duyuru.
function ekran_parcasi($anahtar, $html, $duyuru = '') {
    return array('anahtar' => $anahtar, 'html' => $html, 'imza' => substr(md5($html), 0, 12), 'duyuru' => $duyuru);
}

function gecen_zaman_bas($utc) {
    $iso = gmdate('Y-m-d\TH:i:s\Z', strtotime($utc . ' UTC'));
    echo '<time datetime="' . e($iso) . '">' . e(saat_yaz($utc)) . '</time> <span class="gecen" data-zaman="' . e($iso) . '"></span>';
}

// Mutfak ya da bar: bekleyen ve hazırlanan kalemler, sipariş sipariş.
function hazirlama_parcalari($ekran) {
    $parcalar = array();
    foreach (aktif_siparisler(array($ekran), array('bekliyor', 'hazirlaniyor')) as $s) {
        $durumlar = kalem_durumlari();
        $bekleyen = 0;
        $ilk = null;
        foreach ($s['kalemler'] as $k) {
            if ($k['durum'] === 'bekliyor') $bekleyen++;
            $g = $k['gonderim_tarih'] ?: $s['tarih'];
            if ($ilk === null || $g < $ilk) $ilk = $g;
        }
        // Gecikme uyarısı: süre tarayıcıda sayılır; sınır aşılınca ekran bir kez sesli ve ekran okuyucuyla uyarır.
        $gecikme = '';
        if (modul_acik('gecikme_uyarisi')) {
            $sinir = max(1, min(240, (int)ayar('gecikme_' . $ekran, $ekran === 'bar' ? '10' : '20')));
            $gecikme = ' data-gecikme-sinir="' . $sinir . '" data-gecikme-bas="' . e(gmdate('Y-m-d\TH:i:s\Z', strtotime($ilk . ' UTC'))) . '"'
                . ' data-gecikme-metin="' . e(t('Gecikme: %s, sipariş %s, %d dakikayı geçti.', $s['masa_adi'], '#' . $s['id'], $sinir)) . '"';
        }
        ob_start(); ?>
<details class="ekran-siparis" data-anahtar="s<?php echo (int)$s['id']; ?>"<?php echo $gecikme; ?>>
  <summary><h2 class="ekran-baslik"><span class="gecikme-etiketi" hidden><?php echo e(t('Gecikti')); ?>, </span><?php echo e(t('%s, sipariş %s', $s['masa_adi'], '#' . $s['id'])); ?>,
    <?php echo e(t('%d kalem', count($s['kalemler']))); ?>, <?php gecen_zaman_bas($s['tarih']); ?></h2></summary>
  <?php if (!empty($s['notu'])): ?><p class="not"><?php echo e(t('Sipariş notu: %s', $s['notu'])); ?></p><?php endif; ?>
  <ul class="kalem-listesi">
  <?php foreach ($s['kalemler'] as $k): ?>
    <li><span class="kalem-metni"><?php echo e(siparis_kalem_metni($k)); ?></span>. <?php echo e(t('Durum')); ?>: <?php echo e($durumlar[$k['durum']]); ?>
      <?php panel_islem('mekan/mutfak.php', 'durum', t('Bu kalem hazır'), array('ekran' => $ekran, 'siparis' => $s['id'], 'kalem' => $k['id'], 'yeni' => 'hazir'), 'dugme kucuk'); ?></li>
  <?php endforeach; ?>
  </ul>
  <div class="dugmeler">
    <?php if ($bekleyen) panel_islem('mekan/mutfak.php', 'durum', t('Hazırlanmaya başla'), array('ekran' => $ekran, 'siparis' => $s['id'], 'yeni' => 'hazirlaniyor'));
          panel_islem('mekan/mutfak.php', 'durum', t('Tümü hazır'), array('ekran' => $ekran, 'siparis' => $s['id'], 'yeni' => 'hazir'), 'dugme birincil'); ?>
    <a class="dugme" href="<?php echo e(bag('mekan/yazdir.php?tur=fis&siparis=' . (int)$s['id'] . '&hedef=' . $ekran)); ?>" target="_blank" rel="noopener"><?php echo e(t('Fişi yazdır')); ?><span class="gorunmez"> <?php echo e(t('(yeni pencerede açılır)')); ?></span></a>
  </div>
</details>
<?php
        $parcalar[] = ekran_parcasi('s' . $s['id'], ob_get_clean(), t('Yeni sipariş: %s, %d kalem', $s['masa_adi'], count($s['kalemler'])));
    }
    return $parcalar;
}

// Son 10 dakikada hazır olanlar: yanlışlıkla basılan "hazır" geri alınabilsin.
function son_hazir_parcalari($ekran) {
    $satirlar = tum_satirlar("SELECT k.*, m.ad AS masa_adi FROM siparis_kalemleri k JOIN siparisler s ON s.id = k.siparis_id
        JOIN adisyonlar a ON a.id = k.adisyon_id JOIN masalar m ON m.id = s.masa_id
        WHERE k.hedef = ? AND k.durum = 'hazir' AND a.durum = 'acik' AND k.hazir_tarih > (UTC_TIMESTAMP() - INTERVAL 10 MINUTE) ORDER BY k.hazir_tarih DESC LIMIT 20", array($ekran));
    $parcalar = array();
    foreach ($satirlar as $k) {
        ob_start(); ?>
<li data-anahtar="h<?php echo (int)$k['id']; ?>"><?php echo e($k['masa_adi'] . ': ' . siparis_kalem_metni($k)); ?>
  <?php panel_islem('mekan/mutfak.php', 'durum', t('Geri al'), array('ekran' => $ekran, 'siparis' => $k['siparis_id'], 'kalem' => $k['id'], 'yeni' => 'hazirlaniyor'), 'dugme kucuk'); ?></li>
<?php
        $parcalar[] = ekran_parcasi('h' . $k['id'], ob_get_clean());
    }
    return $parcalar;
}

function cagri_parcalari() {
    $cagrilar = tum_satirlar("SELECT c.*, m.ad AS masa_adi FROM cagrilar c JOIN masalar m ON m.id = c.masa_id WHERE c.durum = 'bekliyor' ORDER BY c.id");
    $turler = cagri_turleri();
    $odemeler = odeme_turleri();
    $parcalar = array();
    foreach ($cagrilar as $c) {
        $metin = $c['masa_adi'] . ': ' . $turler[$c['tur']];
        if ($c['tur'] === 'hesap' && $c['odeme'] && isset($odemeler[$c['odeme']])) $metin .= ' (' . $odemeler[$c['odeme']] . ')';
        ob_start(); ?>
<li data-anahtar="c<?php echo (int)$c['id']; ?>"><span><?php echo e($metin); ?>, <?php gecen_zaman_bas($c['tarih']); ?></span>
  <?php panel_islem('mekan/garson.php', 'cagri', t('İlgilenildi'), array('cagri' => $c['id']), 'dugme kucuk birincil'); ?>
  <?php panel_dugmesi('mekan/masa.php', t('Adisyonu aç'), array('masa' => $c['masa_id']), 'dugme kucuk'); ?></li>
<?php
        $parcalar[] = ekran_parcasi('c' . $c['id'], ob_get_clean(), $metin);
    }
    return $parcalar;
}

function onay_parcalari() {
    $parcalar = array();
    foreach (onay_bekleyen_siparisler() as $s) {
        ob_start(); ?>
<details class="ekran-siparis" data-anahtar="o<?php echo (int)$s['id']; ?>">
  <summary><h3 class="ekran-baslik"><?php echo e(t('%s, QR siparişi %s onay bekliyor', $s['masa_adi'], '#' . $s['id'])); ?>, <?php gecen_zaman_bas($s['tarih']); ?></h3></summary>
  <ul class="kalem-listesi"><?php foreach ($s['kalemler'] as $k): ?><li><?php echo e(siparis_kalem_metni($k, true)); ?></li><?php endforeach; ?></ul>
  <?php if (!empty($s['notu'])): ?><p class="not"><?php echo e(t('Sipariş notu: %s', $s['notu'])); ?></p><?php endif; ?>
  <div class="dugmeler">
    <?php panel_islem('mekan/garson.php', 'onayla', t('Onayla ve gönder'), array('siparis' => $s['id']), 'dugme birincil'); ?>
    <form method="post" action="<?php echo e(bag('mekan/garson.php')); ?>" class="satir-formu" data-yerinde="evet">
      <?php echo csrf_alan(); ?><input type="hidden" name="islem" value="reddet"><input type="hidden" name="siparis" value="<?php echo (int)$s['id']; ?>">
      <label for="red-<?php echo (int)$s['id']; ?>"><?php echo e(t('Reddetme nedeni')); ?></label>
      <input type="text" id="red-<?php echo (int)$s['id']; ?>" name="neden" maxlength="200" required>
      <button type="submit" class="dugme tehlike"><?php echo e(t('Reddet')); ?></button>
    </form>
  </div>
</details>
<?php
        $parcalar[] = ekran_parcasi('o' . $s['id'], ob_get_clean(), t('Onay bekleyen QR siparişi: %s', $s['masa_adi']));
    }
    return $parcalar;
}

// Servise hazır kalemler (mutfaktan, bardan ya da doğrudan servis).
function servis_parcalari() {
    $parcalar = array();
    $yerler = array('mutfak' => t('Mutfak'), 'bar' => t('Bar'), 'servis' => t('Servis'));
    foreach (aktif_siparisler(array('mutfak', 'bar', 'servis'), array('hazir')) as $s) {
        ob_start(); ?>
<details class="ekran-siparis" data-anahtar="r<?php echo (int)$s['id']; ?>">
  <summary><h3 class="ekran-baslik"><?php echo e(t('%s, servise hazır: %d kalem', $s['masa_adi'], count($s['kalemler']))); ?>, <?php echo e('#' . $s['id']); ?></h3></summary>
  <ul class="kalem-listesi">
  <?php foreach ($s['kalemler'] as $k): ?>
    <li><?php echo e($yerler[$k['hedef']] . ': ' . siparis_kalem_metni($k)); ?>
      <?php panel_islem('mekan/garson.php', 'servis', t('Servis edildi'), array('siparis' => $s['id'], 'kalem' => $k['id']), 'dugme kucuk'); ?></li>
  <?php endforeach; ?>
  </ul>
  <?php panel_islem('mekan/garson.php', 'servis', t('Tümü servis edildi'), array('siparis' => $s['id']), 'dugme birincil'); ?>
</details>
<?php
        $parcalar[] = ekran_parcasi('r' . $s['id'], ob_get_clean(), t('Servise hazır: %s, %d kalem', $s['masa_adi'], count($s['kalemler'])));
    }
    return $parcalar;
}

// Açık masaların istasyon özeti ve QR masa kodu (PIN açıksa).
function acik_masa_parcalari() {
    $parcalar = array();
    $pin = qr_pin_acik();
    foreach (tum_satirlar("SELECT a.id, a.pin, a.acilis, m.ad AS masa_adi, m.id AS masa_id FROM adisyonlar a JOIN masalar m ON m.id = a.masa_id WHERE a.durum = 'acik' ORDER BY m.sira, m.ad") as $a) {
        $kalemler = tum_satirlar("SELECT k.hedef, k.durum FROM siparis_kalemleri k JOIN siparisler s ON s.id = k.siparis_id WHERE k.adisyon_id = ? AND s.durum = 'aktif'", array($a['id']));
        $ozet = istasyon_ozeti($kalemler);
        ob_start(); ?>
<li data-anahtar="m<?php echo (int)$a['id']; ?>"><?php echo e($a['masa_adi']); ?>:
  <?php echo e($ozet !== '' ? $ozet : t('henüz sipariş yok')); ?><?php if ($pin && $a['pin']) echo '. ' . e(t('Masa kodu: %s', pin_okunur($a['pin']))); ?>
  <?php panel_dugmesi('mekan/masa.php', t('Adisyon'), array('masa' => $a['masa_id']), 'dugme kucuk'); ?></li>
<?php
        $parcalar[] = ekran_parcasi('m' . $a['id'], ob_get_clean());
    }
    return $parcalar;
}

function ekran_bolumleri($ekran) {
    if ($ekran === 'garson') {
        if (!siparis_acik_mi()) return array('cagrilar' => cagri_parcalari());
        return array('cagrilar' => cagri_parcalari(), 'onaylar' => onay_parcalari(), 'servis' => servis_parcalari(), 'masalar' => acik_masa_parcalari());
    }
    return array('siparisler' => hazirlama_parcalari($ekran), 'son' => son_hazir_parcalari($ekran));
}

// Bir bölümün ilk çizimi. Canlı uç aynı parçaları gönderir; betik anahtarlara göre ekler, günceller, siler.
function bolum_bas($ad, $parcalar, $etiket, $bos, $etiket_tur = 'div') {
    echo '<' . $etiket_tur . ' class="canli-liste" data-liste="' . e($ad) . '" aria-label="' . e($etiket) . '">';
    foreach ($parcalar as $p) {
        // Parçanın ilk etiketi imzayı taşır; betik değişen parçayı bu imzadan anlar.
        echo preg_replace('/^(\s*<[a-z]+)/', '$1 data-imza="' . $p['imza'] . '"', $p['html'], 1);
    }
    echo '</' . $etiket_tur . '>';
    echo '<p class="bos-liste" data-bos="' . e($ad) . '"' . ($parcalar ? ' hidden' : '') . '>' . e($bos) . '</p>';
}

// Ekranların canlı kısmının üst bilgisi: yoklama aralığı, ses düğmesi, son güncelleme.
function canli_ust_bas($ekran) {
    ?>
<div class="canli-arac" data-canli="<?php echo e($ekran); ?>" data-adres="<?php echo e(bag('api/canli.php')); ?>"
     data-aralik="<?php echo canli_aralik(); ?>" data-damga="<?php echo e(canli_damga()); ?>"
     data-baglanti-yok="<?php echo e(t('Bağlantı kurulamadı. Yeniden deneniyor.')); ?>" data-baglanti-geldi="<?php echo e(t('Bağlantı geri geldi.')); ?>"
     data-dk="<?php echo e(t('%d dakika önce')); ?>" data-simdi="<?php echo e(t('az önce')); ?>">
  <button type="button" class="dugme" data-ses aria-pressed="true"><?php echo e(t('Sesli uyarı')); ?></button>
  <button type="button" class="dugme" data-hepsini-ac><?php echo e(t('Tüm siparişleri genişlet')); ?></button>
  <p class="kucuk" data-durum-satiri><?php echo e(t('Ekran her %d saniyede bir kendiliğinden güncellenir. Yeni sipariş gelince sesli uyarı verilir ve ekran okuyucu duyurur.', canli_aralik())); ?></p>
</div>
<?php
}
