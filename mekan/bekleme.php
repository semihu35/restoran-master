<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Bekleme listesi: rezervasyonsuz gelen misafirler sıraya yazılır, masa boşalınca oturtulur.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/bekleme.php';
giris_zorunlu('bekleme');

if (panel_post_denetle($dosya)) {
    panel_izin('bekleme', $dosya);
    $islem = girdi('islem');
    if ($islem === 'ekle') {
        $ad = trim(girdi_metin('ad', 80));
        if ($ad === '') panel_hata(t('Misafirin adını yaz.'), $dosya, 'b-ad');
        $kisi = max(1, min(100, sayi_girdisi('kisi', 1, 100) ?: 2));
        $tel = trim(girdi_metin('telefon', 30));
        if ($tel !== '' && !preg_match('/^[0-9 +()\-]{7,30}$/', $tel)) panel_hata(t('Geçerli bir telefon numarası yaz.'), $dosya, 'b-telefon');
        sorgu("INSERT INTO bekleme_listesi (ad, kisi, telefon, notu, tarih, durum) VALUES (?, ?, ?, ?, UTC_TIMESTAMP(), 'bekliyor')",
              array($ad, $kisi, $tel ?: null, trim(girdi_metin('notu', 200)) ?: null));
        islem_kaydet('bekleme', t('Bekleme listesine eklendi: %s, %d kişi', $ad, $kisi));
        panel_sonuc(t('%s bekleme listesine eklendi.', $ad), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'oturt' || $islem === 'gitti') {
        $b = tek_satir("SELECT * FROM bekleme_listesi WHERE id = ? AND durum = 'bekliyor'", array(sayi_girdisi('id')));
        if (!$b) panel_hata(t('Kayıt bulunamadı ya da zaten kapatılmış.'), $dosya);
        $masa_id = null;
        if ($islem === 'oturt' && sayi_girdisi('masa')) {
            if (yetki_yok_mu('masa_yonet')) panel_hata(t('Masa açma yetkin yok. Masayı seçmeden "oturdu" işaretleyebilirsin.'), $dosya);
            $m = masa_getir(sayi_girdisi('masa'));
            if (!$m || !$m['aktif']) panel_hata(t('Masa bulunamadı.'), $dosya);
            if (acik_adisyon($m['id'])) panel_hata(t('%s dolu.', $m['ad']), $dosya);
            adisyon_ac($m['id'], (int)$b['kisi']);
            $masa_id = (int)$m['id'];
        }
        sorgu('UPDATE bekleme_listesi SET durum = ?, masa_id = ? WHERE id = ?', array($islem === 'oturt' ? 'oturdu' : 'gitti', $masa_id, $b['id']));
        islem_kaydet('bekleme', $b['ad'] . ': ' . ($islem === 'oturt' ? t('oturdu') : t('beklemeden ayrıldı')));
        panel_sonuc($islem === 'oturt' ? t('%s oturtuldu.', $b['ad']) . ($masa_id ? ' ' . t('Masa açıldı.') : '') : t('%s listeden çıkarıldı.', $b['ad']), $dosya, '', array('yenile' => true));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

panel_ust(t('Bekleme listesi'));
$liste = tum_satirlar("SELECT * FROM bekleme_listesi WHERE durum = 'bekliyor' ORDER BY tarih, id");
$bos = tum_satirlar('SELECT m.* FROM masalar m WHERE m.aktif = 1 AND NOT EXISTS (SELECT 1 FROM adisyonlar a WHERE a.masa_id = m.id AND a.durum = \'acik\') ORDER BY m.sira, m.ad');
echo '<section aria-labelledby="bek-liste"><h2 id="bek-liste">' . e(t('Sırada bekleyenler: %d', count($liste))) . '</h2>';
if ($liste) {
    echo '<ol class="kart-listesi">';
    foreach ($liste as $b) {
        echo '<li><h3>' . e($b['ad'] . ', ' . t('%d kişi', $b['kisi'])) . '</h3><p>' . e(t('Sıraya girdi: %s', gecen_sure($b['tarih']))) . ($b['telefon'] ? ', ' . e($b['telefon']) : '') . ($b['notu'] ? '. ' . e($b['notu']) : '') . '</p>';
        echo '<form method="post" action="' . e(bag($dosya)) . '" class="form satir-formu" data-yerinde="evet">' . csrf_alan() . '<input type="hidden" name="islem" value="oturt"><input type="hidden" name="id" value="' . (int)$b['id'] . '">';
        echo '<div class="alan"><label for="b-masa-' . (int)$b['id'] . '">' . e(t('Masa, isteğe bağlı')) . '</label><select id="b-masa-' . (int)$b['id'] . '" name="masa"><option value="0">' . e(t('Masa seçmeden oturdu işaretle')) . '</option>';
        foreach ($bos as $m) echo '<option value="' . (int)$m['id'] . '">' . e($m['ad'] . ($m['kapasite'] ? ', ' . t('%d kişilik', $m['kapasite']) : '')) . '</option>';
        echo '</select></div><button type="submit" class="dugme birincil kucuk">' . e(t('Oturt: %s', $b['ad'])) . '</button></form>';
        panel_islem($dosya, 'gitti', t('Listeden çıkar: %s', $b['ad']), array('id' => $b['id']), 'dugme kucuk');
        echo '</li>';
    }
    echo '</ol>';
} else {
    echo '<p>' . e(t('Bekleyen yok.')) . '</p>';
}
echo '</section>';
?>
<section aria-labelledby="bek-ekle"><h2 id="bek-ekle"><?php echo e(t('Sıraya ekle')); ?></h2>
<form method="post" action="<?php echo e(bag($dosya)); ?>" class="form" data-yerinde="evet">
  <?php echo csrf_alan(); ?><input type="hidden" name="islem" value="ekle">
  <div class="alan"><label for="b-ad"><?php echo e(t('Ad')); ?></label><input id="b-ad" name="ad" maxlength="80" required></div>
  <div class="alan alan-kisa"><label for="b-kisi"><?php echo e(t('Kişi sayısı')); ?></label><input id="b-kisi" name="kisi" type="number" min="1" max="100" value="2" required></div>
  <div class="alan"><label for="b-telefon"><?php echo e(t('Telefon, isteğe bağlı')); ?></label><input id="b-telefon" name="telefon" type="tel" maxlength="30"></div>
  <div class="alan"><label for="b-notu"><?php echo e(t('Not, isteğe bağlı (örneğin teras istiyor)')); ?></label><input id="b-notu" name="notu" maxlength="200"></div>
  <button type="submit" class="dugme birincil"><?php echo e(t('Sıraya ekle')); ?></button>
</form></section>
<?php
panel_alt();
