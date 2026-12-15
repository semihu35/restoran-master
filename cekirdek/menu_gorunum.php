<?php
// Menünün ziyaretçi görünümü. Her ürün daraltılmış gelir; açınca porsiyonlar ayrı satırlarda okunur.

function porsiyon_adi_goster($p) {
    $ad = cift($p, 'ad');
    return ($ad === '' || $ad === 'Porsiyon' || $ad === 'Portion') ? '' : $ad;
}

// Menü filtresi: ?diyet[]=vegan&haric[]=sut gibi. Sunucuda süzülür; betik kapalıyken de çalışır.
function menu_filtresi() {
    $diyetler = array('vejetaryen' => t('Vejetaryen'), 'vegan' => t('Vegan'), 'glutensiz' => t('Glutensiz'));
    $diyet = array_values(array_intersect(array_keys($diyetler), girdi_dizi('diyet', 'get')));
    $haric = array_values(array_intersect(array_keys(alerjen_listesi()), girdi_dizi('haric', 'get')));
    return array('diyet' => $diyet, 'haric' => $haric, 'diyetler' => $diyetler);
}

function urun_filtreye_uyar_mi($u, $f) {
    foreach ($f['diyet'] as $d) if (empty($u[$d])) return false;
    if ($f['haric']) {
        $alerjen = array_keys(alerjen_coz($u['alerjenler']));
        if (array_intersect($alerjen, $f['haric'])) return false;
    }
    return true;
}

function menu_filtre_formu_bas($f, $adet, $toplam) {
    $aktif = $f['diyet'] || $f['haric'];
    ?>
<details class="kutu menu-filtresi"<?php echo $aktif ? ' open' : ''; ?>>
  <summary><?php echo e(t('Diyet ve alerjen filtresi')); ?></summary>
  <form method="get" action="<?php echo e(bag('index.php')); ?>" class="form">
    <input type="hidden" name="yol" value="menu">
    <fieldset>
      <legend><?php echo e(t('Yalnızca şunları göster')); ?></legend>
      <?php foreach ($f['diyetler'] as $k => $ad): ?>
      <div class="secim"><input type="checkbox" id="diyet-<?php echo $k; ?>" name="diyet[]" value="<?php echo $k; ?>"<?php echo in_array($k, $f['diyet'], true) ? ' checked' : ''; ?>><label for="diyet-<?php echo $k; ?>"><?php echo e($ad); ?></label></div>
      <?php endforeach; ?>
    </fieldset>
    <fieldset>
      <legend><?php echo e(t('Şu alerjenleri içerenleri gizle')); ?></legend>
      <?php foreach (alerjen_listesi() as $k => $ad): ?>
      <div class="secim"><input type="checkbox" id="haric-<?php echo $k; ?>" name="haric[]" value="<?php echo $k; ?>"<?php echo in_array($k, $f['haric'], true) ? ' checked' : ''; ?>><label for="haric-<?php echo $k; ?>"><?php echo e($ad); ?></label></div>
      <?php endforeach; ?>
    </fieldset>
    <p class="ipucu"><?php echo e(t('Alerjen bilgileri restoran tarafından girilir. Ciddi bir alerjin varsa sipariş vermeden önce garsonumuza mutlaka danış.')); ?></p>
    <div class="dugmeler">
      <button type="submit" class="dugme birincil"><?php echo e(t('Filtreyi uygula')); ?></button>
      <?php if ($aktif) gezinme_dugmesi('menu', t('Filtreyi temizle')); ?>
    </div>
  </form>
</details>
<?php if ($aktif): ?><p class="mesaj mesaj-bilgi"><?php echo e(t('Filtre açık: %d üründen %d tanesi gösteriliyor.', $toplam, $adet)); ?></p><?php endif;
}

function menu_listesi_bas($siparis_acik) {
    $menu = menu_verisi(true);
    if (!$menu) {
        echo '<p>' . e(t('Menü henüz hazırlanıyor.')) . '</p>';
        return;
    }
    $f = menu_filtresi();
    $toplam = 0;
    $adet = 0;
    foreach ($menu as $i => $k) {
        $toplam += count($k['urunler']);
        $menu[$i]['urunler'] = array_values(array_filter($k['urunler'], function ($u) use ($f) { return urun_filtreye_uyar_mi($u, $f); }));
        $adet += count($menu[$i]['urunler']);
        if (!$menu[$i]['urunler']) unset($menu[$i]);
    }
    menu_filtre_formu_bas($f, $adet, $toplam);
    if (!$menu) {
        echo '<p>' . e(t('Bu filtreye uyan ürün yok.')) . '</p>';
        return;
    }
    $alerjen_notu = ayar_dil('alerjen_notu');
    if ($alerjen_notu === '') $alerjen_notu = t('Alerjiniz varsa sipariş vermeden önce lütfen garsonumuza söyleyin.');
    ?>
<p><?php echo e(t('Her ürün daraltılmış olarak listelenir. Ayrıntı, porsiyon ve fiyatlar için ürünün adına dokun.')); ?></p>
<p><?php echo e($alerjen_notu); ?></p>
<div class="dugmeler tumu-dugmeleri" hidden>
  <button type="button" class="dugme" data-tumu="ac"><?php echo e(t('Tüm ürünleri genişlet')); ?></button>
  <button type="button" class="dugme" data-tumu="kapa"><?php echo e(t('Tüm ürünleri daralt')); ?></button>
</div>
<nav class="kategori-gezinme" aria-labelledby="kategoriler-baslik">
  <h2 id="kategoriler-baslik" tabindex="-1"><?php echo e(t('Kategoriler')); ?></h2>
  <ul>
  <?php foreach ($menu as $k): ?>
    <li><a href="#kategori-<?php echo (int)$k['id']; ?>-baslik" data-kategori="1"><?php echo e(cift($k, 'ad')); ?><span class="gorunmez">, <?php echo e(t('%d ürün', count($k['urunler']))); ?></span></a></li>
  <?php endforeach; ?>
  </ul>
</nav>
<?php foreach ($menu as $k):
    $saatte = kategori_saatte_mi($k); ?>
<section class="kategori" id="kategori-<?php echo (int)$k['id']; ?>" aria-labelledby="kategori-<?php echo (int)$k['id']; ?>-baslik">
  <h2 id="kategori-<?php echo (int)$k['id']; ?>-baslik" tabindex="-1"><?php echo e(cift($k, 'ad')); ?></h2>
  <?php echo menu_gorsel_etiketi($k, 'kategori', 'kategori-gorsel menu-gorseli'); ?>
  <?php if (cift($k, 'aciklama') !== ''): ?><p><?php echo e(cift($k, 'aciklama')); ?></p><?php endif; ?>
  <?php if (kategori_saat_metni($k) !== ''): ?><p class="kucuk"><?php echo e(kategori_saat_metni($k)); ?><?php if (!$saatte) echo '. ' . e(t('Şu an servis dışı.')); ?></p><?php endif; ?>
  <?php foreach ($k['urunler'] as $u) urun_bas($u, $k, $siparis_acik && $saatte); ?>
  <p class="kategorilere-don"><a href="#kategoriler-baslik" data-kategori="1"><?php echo e(t('Kategorilere dön')); ?></a></p>
</section>
<?php endforeach;
}

function urun_bas($u, $k, $siparis_acik) {
    $id = (int)$u['id'];
    $yok = urun_bugun_yok_mu($u);
    $tek = count($u['porsiyonlar']) === 1 ? $u['porsiyonlar'][0] : null;
    $ozet = cift($u, 'ad');
    if ($tek && porsiyon_adi_goster($tek) === '') $ozet .= ', ' . fiyat_yaz($tek['fiyat']);
    if ($yok) $ozet .= ', ' . t('bugün yok');
    $isaret = urun_ozellik_metni($u);
    $alerjen = alerjen_coz($u['alerjenler']);
    ?>
<details class="urun<?php echo $yok ? ' urun-yok' : ''; ?>" id="urun-<?php echo $id; ?>">
  <summary><?php echo e($ozet); ?></summary>
  <div class="urun-ayrinti">
    <?php echo menu_gorsel_etiketi($u, 'urun', 'urun-gorsel menu-gorseli'); ?>
    <?php if (cift($u, 'aciklama') !== ''): ?><p><?php echo e(cift($u, 'aciklama')); ?></p><?php endif; ?>
    <?php if ($u['miktar'] !== null && $u['miktar'] !== ''): ?><p><?php echo e(t('Miktar') . ': ' . $u['miktar']); ?></p><?php endif; ?>
    <?php if (!$tek || porsiyon_adi_goster($tek) !== ''): ?>
    <ul class="porsiyonlar" aria-label="<?php echo e(t('Porsiyonlar ve fiyatlar')); ?>">
      <?php foreach ($u['porsiyonlar'] as $p): ?><li><?php echo e(porsiyon_adi_goster($p) . ', ' . fiyat_yaz($p['fiyat'])); ?></li><?php endforeach; ?>
    </ul>
    <?php else: ?>
    <p><?php echo e(t('Fiyat') . ': ' . fiyat_yaz($tek['fiyat'])); ?></p>
    <?php endif; ?>
    <?php foreach ($u['gruplar'] as $g): $kural = grup_kural_metni($g); ?>
    <p><?php echo e(cift($g, 'ad') . ($kural !== '' ? ' (' . $kural . ')' : '') . ': ' . implode(', ', array_map(function ($s) use ($g) {
        return cift($s, 'ad') . ($g['tur'] !== 'cikar' && (float)$s['ek_fiyat'] > 0 ? ' (+' . fiyat_yaz($s['ek_fiyat']) . ')' : '');
    }, $g['secenekler']))); ?></p>
    <?php endforeach; ?>
    <?php if (modul_acik('fiyat_tarihi_goster') && fiyat_tarihi_metni($u) !== ''): ?><p class="kucuk"><?php echo e(fiyat_tarihi_metni($u)); ?></p><?php endif; ?>
    <?php if ($isaret !== ''): ?><p><?php echo e($isaret); ?></p><?php endif; ?>
    <?php if ($alerjen): ?><p><?php echo e(t('Alerjenler') . ': ' . implode(', ', $alerjen)); ?></p><?php endif; ?>
    <?php if ($yok): ?><p class="mesaj mesaj-uyari"><?php echo e(t('Bu ürün bugün tükendi.')); ?></p>
    <?php elseif ($siparis_acik): sepete_ekle_formu_bas($u); endif; ?>
  </div>
</details>
<?php
}

function sepete_ekle_formu_bas($u) {
    $id = (int)$u['id'];
    $ad = cift($u, 'ad');
    ?>
<form method="post" action="<?php echo e(yol_bagi('masa-islem')); ?>" class="sepet-formu" data-yerinde="evet">
  <?php echo csrf_alan(); ?>
  <input type="hidden" name="islem" value="sepete-ekle">
  <input type="hidden" name="urun" value="<?php echo $id; ?>">
  <?php if (count($u['porsiyonlar']) > 1): ?>
  <fieldset>
    <legend><?php echo e(t('Porsiyon seç')); ?></legend>
    <?php foreach ($u['porsiyonlar'] as $i => $p): ?>
    <div class="secim"><input type="radio" name="porsiyon" id="p-<?php echo $id . '-' . (int)$p['id']; ?>" value="<?php echo (int)$p['id']; ?>"<?php echo $i === 0 ? ' checked' : ''; ?>>
      <label for="p-<?php echo $id . '-' . (int)$p['id']; ?>"><?php echo e(porsiyon_adi_goster($p) . ', ' . fiyat_yaz($p['fiyat'])); ?></label></div>
    <?php endforeach; ?>
  </fieldset>
  <?php else: ?>
  <input type="hidden" name="porsiyon" value="<?php echo (int)$u['porsiyonlar'][0]['id']; ?>">
  <?php endif; ?>
  <?php secenek_alanlari_bas($u, 's-' . $id); ?>
  <div class="alan alan-kisa">
    <label for="adet-<?php echo $id; ?>"><?php echo e(t('Adet')); ?></label>
    <input type="number" name="adet" id="adet-<?php echo $id; ?>" value="1" min="1" max="20" inputmode="numeric">
  </div>
  <div class="alan">
    <label for="not-<?php echo $id; ?>"><?php echo e(t('Not, isteğe bağlı')); ?></label>
    <input type="text" name="not" id="not-<?php echo $id; ?>" maxlength="120" autocomplete="off">
  </div>
  <button type="submit" class="dugme birincil"><?php echo e(t('Sepete ekle: %s', $ad)); ?></button>
</form>
<?php
}

/*
 * Seçenek grupları: her grup kendi fieldset ve legend'ıyla. Tek seçimli zorunlu grup radyo düğmesi, diğerleri
 * onay kutusu. Kural ("Zorunlu, bir tane seç", "en fazla 3") legend'ın içinde okunur. Kurallar sunucuda da denetlenir.
 * Misafirin sepet formu ve garsonun sipariş formu aynı alanları kullanır: name="secenek[]".
 */
function secenek_alanlari_bas($u, $onek, $ad = 'secenek[]') {
    foreach ($u['gruplar'] as $gi => $g) {
        $tek = grup_tek_secim_mi($g);
        $kural = grup_kural_metni($g);
        if ($kural === '') $kural = $g['tur'] === 'cikar' ? t('İsteğe bağlı, istemediklerini işaretle') : t('İsteğe bağlı');
        $gid = $onek . '-g' . $gi;
        echo '<fieldset class="secenek-grubu"' . ($tek ? '' : ' data-en-cok="' . (int)$g['en_cok'] . '"') . '><legend>' . e(cift($g, 'ad')) . ', ' . e($kural) . '</legend>';
        foreach ($g['secenekler'] as $s) {
            $sid = $onek . '-' . (int)$s['id'];
            $etiket = $g['tur'] === 'cikar' ? t('%s olmasın', cift($s, 'ad')) : cift($s, 'ad') . ((float)$s['ek_fiyat'] > 0 ? ', +' . fiyat_yaz($s['ek_fiyat']) : '');
            $tip = $tek ? 'radio' : 'checkbox';
            $isim = $tek ? str_replace('[]', '', $ad) . '_r' . $gi : $ad;
            echo '<div class="secim"><input type="' . $tip . '" name="' . e($isim) . '" id="' . e($sid) . '" value="' . (int)$s['id'] . '"' . ($tek ? ' required' : '') . '>'
               . '<label for="' . e($sid) . '">' . e($etiket) . '</label></div>';
        }
        echo '</fieldset>';
    }
}

// Radyo düğmeli gruplar (secenek_r0, secenek_r1...) ile onay kutularını tek listede toplar.
function secenek_girdisi($ad = 'secenek') {
    $liste = girdi_dizi($ad, 'post');
    foreach ($_POST as $k => $v) {
        if (is_string($k) && preg_match('/^' . preg_quote($ad, '/') . '_r\d{1,2}$/', $k) && is_string($v) && ctype_digit($v)) $liste[] = $v;
    }
    return array_slice($liste, 0, 60);
}
