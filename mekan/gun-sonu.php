<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Gün sonu raporları: açık iş gününün anlık özeti, günü elle kapatma, raporların listesi,
 * rapor ayrıntısı, nakit sayımı ve CSV, JSON ya da yazdırılabilir (PDF olarak kaydedilebilir) indirme.
 * Yalnızca sipariş özelliği açıkken vardır.
 */
require_once __DIR__ . '/ortak.php';
giris_zorunlu('gun_sonu');
$dosya = 'mekan/gun-sonu.php';

// Sayfa her açıldığında biten günlerin raporları eksikse oluşturulur.
gun_sonu_otomatik();

// İndirme ve yazdırma
$indir = girdi('indir');
if ($indir !== '') {
    $r = gun_sonu_getir(sayi_girdisi('rapor'));
    if (!$r) {
        bildir('hata', t('Rapor bulunamadı.'));
        yonlendir($dosya);
    }
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    if ($indir === 'csv') {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . gun_sonu_dosya_adi($r, 'csv') . '"');
        echo gun_sonu_csv($r);
        exit;
    }
    if ($indir === 'json') {
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . gun_sonu_dosya_adi($r, 'json') . '"');
        echo gun_sonu_json($r);
        exit;
    }
    if ($indir === 'yazdir') {
        $aciklama = gun_sonu_aciklamasi();
        $baslik = t('Gün sonu raporu') . ', ' . gun_yaz($r['is_gunu']);
        ?>
<!DOCTYPE html>
<html lang="<?php echo e(aktif_dil()); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo e($baslik); ?></title>
<link rel="stylesheet" href="<?php echo e(bag('varliklar/stil.css')); ?>?s=<?php echo e(KOD_SURUMU); ?>">
</head>
<body class="rapor-yazdir">
<main>
<h1><?php echo e(ayar('site_adi', 'Restoran') . ': ' . $baslik); ?></h1>
<div class="rapor-aciklama">
<p lang="tr"><strong><?php echo e($aciklama['tr']); ?></strong></p>
<p lang="en"><strong><?php echo e($aciklama['en']); ?></strong></p>
</div>
<?php foreach (gun_sonu_bolumleri($r) as $bolum): ?>
<section>
<h2><?php echo e($bolum[0]); ?></h2>
<ul class="rapor-listesi">
<?php foreach ($bolum[1] as $satir): ?>
<li><span class="rapor-etiket"><?php echo e($satir[0]); ?>:</span> <?php echo e($satir[1]); ?></li>
<?php endforeach; ?>
</ul>
</section>
<?php endforeach; ?>
<p class="yazdirma-dugmesi"><button type="button" class="dugme birincil" data-yazdir><?php echo e(t('Yazdır ya da PDF olarak kaydet')); ?></button></p>
<p class="yazdirma-dugmesi ipucu"><?php echo e(t('PDF için yazdırma penceresinde yazıcı olarak "PDF olarak kaydet" seçeneğini seç.')); ?></p>
</main>
<script src="<?php echo e(bag('varliklar/yazdir.js')); ?>?s=<?php echo e(KOD_SURUMU); ?>"></script>
</body>
</html>
<?php
        exit;
    }
    bildir('hata', t('Geçersiz istek.'));
    yonlendir($dosya);
}

if (panel_post_denetle($dosya)) {
    $islem = girdi('islem');
    if ($islem === 'kapat') {
        $sayilan_metin = trim(girdi_metin('sayilan', 40));
        $sayilan = $sayilan_metin === '' ? null : tutar_oku($sayilan_metin);
        if ($sayilan_metin !== '' && $sayilan === null) panel_hata(t('Sayılan nakit tutarı geçersiz.'), $dosya, 'sayilan');
        list($id, $hata) = gun_sonu_elle_kapat($sayilan, girdi_metin('notu', 500));
        if ($hata) panel_hata($hata, $dosya);
        if (yerinde_istek_mi()) json_yaz(array('tamam' => true, 'mesaj' => t('Gün kapatıldı ve rapor oluşturuldu.'), 'git' => bag($dosya . '?rapor=' . (int)$id)));
        kutu_bildir(t('Gün kapatıldı ve rapor oluşturuldu.'));
        yonlendir($dosya . '?rapor=' . (int)$id);
    }
    if ($islem === 'sayim') {
        $id = sayi_girdisi('rapor');
        $sayilan = tutar_oku(girdi('sayilan'));
        if ($sayilan === null) panel_hata(t('Sayılan nakit tutarı geçersiz.'), $dosya . '?rapor=' . $id, 'sayilan');
        $h = gun_sonu_sayim_kaydet($id, $sayilan, girdi_metin('notu', 500));
        if ($h) panel_hata($h, $dosya . '?rapor=' . $id);
        panel_sonuc(t('Nakit sayımı kaydedildi.'), $dosya . '?rapor=' . $id, '', array('yenile' => true));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

function gun_sonu_bolumlerini_bas($bolumler, $duzey = 2) {
    foreach ($bolumler as $i => $bolum) {
        echo '<section aria-labelledby="gs-b' . $i . '"><h' . $duzey . ' id="gs-b' . $i . '">' . e($bolum[0]) . '</h' . $duzey . '><ul class="rapor-listesi">';
        foreach ($bolum[1] as $satir) echo '<li><span class="rapor-etiket">' . e($satir[0]) . ':</span> ' . e($satir[1]) . '</li>';
        echo '</ul></section>';
    }
}

$aciklama = gun_sonu_aciklamasi();
$rapor_id = sayi_girdisi('rapor');
if ($rapor_id) {
    $r = gun_sonu_getir($rapor_id);
    if (!$r) {
        bildir('hata', t('Rapor bulunamadı.'));
        yonlendir($dosya);
    }
    panel_ust(t('Gün sonu raporu: %s', gun_yaz($r['is_gunu'])));
    echo '<div class="dugmeler">';
    panel_dugmesi($dosya, t('Bütün raporlar'));
    echo '</div>';
    echo '<div class="mesaj mesaj-bilgi"><p lang="tr">' . e($aciklama['tr']) . '</p><p lang="en">' . e($aciklama['en']) . '</p></div>';
    echo '<section aria-labelledby="gs-indir"><h2 id="gs-indir">' . e(t('İndir')) . '</h2><ul class="dugme-listesi">';
    echo '<li><a class="dugme" href="' . e(bag($dosya . '?indir=csv&rapor=' . (int)$r['id'])) . '">' . e(t('CSV olarak indir (Excel)')) . '</a></li>';
    echo '<li><a class="dugme" href="' . e(bag($dosya . '?indir=json&rapor=' . (int)$r['id'])) . '">' . e(t('JSON olarak indir')) . '</a></li>';
    echo '<li><a class="dugme" href="' . e(bag($dosya . '?indir=yazdir&rapor=' . (int)$r['id'])) . '" target="_blank" rel="noopener">' . e(t('Yazdır ya da PDF olarak kaydet')) . '<span class="gorunmez"> ' . e(t('(yeni pencerede açılır)')) . '</span></a></li>';
    echo '</ul></section>';
    gun_sonu_bolumlerini_bas(gun_sonu_bolumleri($r));
    if ($r['sayilan_nakit'] === null) {
        echo '<section aria-labelledby="gs-sayim"><h2 id="gs-sayim">' . e(t('Nakit sayımını kaydet')) . '</h2>';
        echo '<p class="ipucu">' . e(t('Kasadaki nakdi sayıp gir; fark rapora eklenir. Sayım bir kez kaydedilir, sonra değiştirilemez. Raporun kendisi değişmez.')) . '</p>';
        echo '<form method="post" action="' . e(bag($dosya)) . '" class="form" data-yerinde="evet">' . csrf_alan()
            . '<input type="hidden" name="islem" value="sayim"><input type="hidden" name="rapor" value="' . (int)$r['id'] . '">'
            . '<div class="alan alan-kisa"><label for="sayilan">' . e(t('Sayılan nakit (sistemdeki: %s)', fiyat_yaz($r['sistem_nakit']))) . '</label><input type="text" inputmode="decimal" id="sayilan" name="sayilan" required></div>'
            . '<div class="alan"><label for="sayim-notu">' . e(t('Not, isteğe bağlı')) . '</label><input type="text" id="sayim-notu" name="notu" maxlength="500"></div>'
            . '<button type="submit" class="dugme birincil">' . e(t('Sayımı kaydet')) . '</button></form></section>';
    }
    panel_alt();
    exit;
}

panel_ust(t('Gün sonu raporları'));
echo '<div class="mesaj mesaj-bilgi"><p lang="tr">' . e($aciklama['tr']) . '</p><p lang="en">' . e($aciklama['en']) . '</p></div>';

$gun = su_anki_is_gunu();
$kapali = tek_satir('SELECT id FROM gun_sonlari WHERE is_gunu = ?', array($gun));
echo '<section aria-labelledby="gs-acik"><h2 id="gs-acik">' . e(t('Açık iş günü')) . '</h2>';
if ($kapali) {
    echo '<p>' . e(t('%s günü elle kapatıldı. Bundan sonraki hesaplar bir sonraki iş gününün raporuna girer.', gun_yaz($gun))) . '</p>';
    echo '<div class="dugmeler">';
    panel_dugmesi($dosya . '?rapor=' . (int)$kapali['id'], t('Bugünün raporunu aç'));
    echo '</div>';
} else {
    $bas = gun_sonu_donem_baslangici();
    $simdi = gmdate('Y-m-d H:i:s');
    $anlik = array('id' => 0, 'is_gunu' => $gun, 'baslangic' => $bas, 'bitis' => $simdi, 'tur' => 'anlik', 'olusturma' => $simdi, 'notu' => null,
                   'personel_adi' => '', 'sayan_adi' => '', 'sayilan_nakit' => null, 'fark' => null, 'sistem_nakit' => 0, 'veri' => gun_sonu_hesapla($bas, $simdi));
    $v = $anlik['veri'];
    echo '<p>' . e(t('İş günü: %s. Otomatik kapanış: %s.', gun_yaz($gun), tarih_yaz(is_gunu_bitisi_utc($gun)))) . '</p>';
    echo '<p class="ozet">' . e(t('Şu ana kadar: %d hesap kapandı, net satış %s, tahsilat %s, kasada olması gereken nakit %s, %d masa açık.',
        $v['adisyon_sayisi'], fiyat_yaz($v['net']), fiyat_yaz($v['odeme_toplam']), fiyat_yaz($v['sistem_nakit']), count($v['acik_masalar']))) . '</p>';
    echo '<details class="kutu"><summary>' . e(t('Anlık ayrıntıları göster (kaydedilmez)')) . '</summary>';
    $bolumler = gun_sonu_bolumleri($anlik);
    array_shift($bolumler);
    gun_sonu_bolumlerini_bas($bolumler, 3);
    echo '</details>';
    echo '<details class="kutu"><summary>' . e(t('Günü şimdi kapat')) . '</summary>';
    echo '<p class="ipucu">' . e(t('Gün, iş günü bitiş saatinde kendiliğinden kapanır; elle kapatmak zorunlu değildir. Elle kapatırsan rapor şu an dondurulur ve bundan sonra kapanan hesaplar bir sonraki iş gününün raporuna girer.')) . '</p>';
    if ($v['acik_masalar']) echo '<p class="mesaj mesaj-uyari">' . e(t('Şu anda %d masa açık. Bu masalar raporda "kapanışta açık olan masalar" olarak listelenir; hesapları kapanınca bir sonraki rapora girer.', count($v['acik_masalar']))) . '</p>';
    echo '<form method="post" action="' . e(bag($dosya)) . '" class="form" data-yerinde="evet" data-onay="' . e(t('Gün şimdi kapatılsın ve rapor dondurulsun mu? Bu işlem geri alınamaz.')) . '">' . csrf_alan()
        . '<input type="hidden" name="islem" value="kapat">'
        . '<div class="alan alan-kisa"><label for="sayilan">' . e(t('Sayılan nakit, isteğe bağlı (sistemdeki: %s)', fiyat_yaz($v['sistem_nakit']))) . '</label><input type="text" inputmode="decimal" id="sayilan" name="sayilan"></div>'
        . '<div class="alan"><label for="kapat-notu">' . e(t('Not, isteğe bağlı')) . '</label><input type="text" id="kapat-notu" name="notu" maxlength="500"></div>'
        . '<button type="submit" class="dugme tehlike">' . e(t('Günü kapat ve raporu oluştur')) . '</button></form>';
    echo '</details>';
}
echo '</section>';

$raporlar = tum_satirlar('SELECT id, is_gunu, tur, net, sistem_nakit, sayilan_nakit, fark, acik_masa FROM gun_sonlari ORDER BY is_gunu DESC LIMIT 400');
$saklama = (int)ayar('gun_sonu_saklama', '60');
echo '<section aria-labelledby="gs-liste"><h2 id="gs-liste">' . e(t('Kayıtlı raporlar')) . '</h2>';
echo '<p class="ipucu">' . e(t('Raporlar %d gün saklanır, sonra kendiliğinden silinir. Süre ayarlardaki Sipariş sekmesinden değiştirilebilir. Hiç hareket olmayan günler için rapor oluşturulmaz.', $saklama)) . '</p>';
if (!$raporlar) {
    echo '<p>' . e(t('Henüz gün sonu raporu yok. İlk rapor, ilk iş günü bitince oluşur.')) . '</p>';
} else {
    echo '<ul class="kayit-listesi">';
    foreach ($raporlar as $r) {
        $metin = t('net satış %s', fiyat_yaz($r['net']));
        if ($r['sayilan_nakit'] !== null && (float)$r['fark'] != 0) $metin .= ', ' . ((float)$r['fark'] > 0 ? t('kasa fazla %s', fiyat_yaz($r['fark'])) : t('kasa eksik %s', fiyat_yaz(-$r['fark'])));
        elseif ($r['sayilan_nakit'] === null) $metin .= ', ' . t('nakit sayımı girilmedi');
        if ($r['tur'] === 'elle') $metin .= ', ' . t('elle kapatıldı');
        echo '<li><a href="' . e(bag($dosya . '?rapor=' . (int)$r['id'])) . '">' . e(gun_yaz($r['is_gunu'])) . '</a>, ' . e($metin) . '</li>';
    }
    echo '</ul>';
}
echo '</section>';
panel_alt();
