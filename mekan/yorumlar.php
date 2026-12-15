<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Değerlendirmeler: onaylanmadan sitede görünmez. Onaylanan değerlendirmeye restoran adına yanıt yazılabilir.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/yorumlar.php';
giris_zorunlu('yorum');

if (panel_post_denetle($dosya)) {
    panel_izin('yorum', $dosya);
    $islem = girdi('islem');
    $y = tek_satir('SELECT * FROM yorumlar WHERE id = ?', array(sayi_girdisi('id')));
    if (!$y) panel_hata(t('Değerlendirme bulunamadı.'), $dosya);
    if ($islem === 'onayla' || $islem === 'gizle') {
        sorgu('UPDATE yorumlar SET onayli = ? WHERE id = ?', array($islem === 'onayla' ? 1 : 0, $y['id']));
        islem_kaydet('yorum', $y['ad'] . ': ' . ($islem === 'onayla' ? t('onaylandı') : t('gizlendi')));
        panel_sonuc($islem === 'onayla' ? t('%s adlı misafirin değerlendirmesi yayında.', $y['ad']) : t('%s adlı misafirin değerlendirmesi gizlendi.', $y['ad']), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'yanit') {
        $yanit = trim(girdi_metin('yanit', 1000));
        sorgu('UPDATE yorumlar SET yanit = ? WHERE id = ?', array($yanit !== '' ? $yanit : null, $y['id']));
        islem_kaydet('yorum', t('Yanıt yazıldı: %s', $y['ad']));
        panel_sonuc($yanit !== '' ? t('Yanıt kaydedildi.') : t('Yanıt kaldırıldı.'), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'sil') {
        sorgu('DELETE FROM yorumlar WHERE id = ?', array($y['id']));
        islem_kaydet('yorum', t('Silindi: %s', $y['ad']));
        panel_sonuc(t('Değerlendirme silindi.'), $dosya, '', array('yenile' => true));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

panel_ust(t('Değerlendirmeler'));
if (!modul_acik('yorumlar_acik')) echo '<p class="mesaj mesaj-uyari" role="note">' . e(t('Değerlendirmeler ayarlardan kapalı; sitede form ve liste görünmüyor.')) . '</p>';
$gorunum = girdi('gorunum') === 'yayinda' ? 'yayinda' : 'bekleyen';
$bekleyen = (int)tek_deger('SELECT COUNT(*) FROM yorumlar WHERE onayli = 0');
echo '<div class="dugmeler">';
panel_dugmesi($dosya, t('Onay bekleyenler (%d)', $bekleyen), array(), 'dugme', $gorunum === 'bekleyen');
panel_dugmesi($dosya, t('Yayındakiler'), array('gorunum' => 'yayinda'), 'dugme', $gorunum === 'yayinda');
echo '</div>';
$liste = tum_satirlar('SELECT * FROM yorumlar WHERE onayli = ? ORDER BY tarih DESC LIMIT 200', array($gorunum === 'yayinda' ? 1 : 0));
if (!$liste) echo '<p>' . e($gorunum === 'yayinda' ? t('Yayında değerlendirme yok.') : t('Onay bekleyen değerlendirme yok.')) . '</p>';
echo '<ul class="kart-listesi">';
foreach ($liste as $y) {
    $id = (int)$y['id'];
    echo '<li><h2>' . e(t('%s, %d üzerinden %d puan', $y['ad'], 5, $y['puan'])) . '</h2><p>' . e(tarih_yaz($y['tarih'])) . '</p><p class="on-satir">' . nl2br(e($y['metin']), false) . '</p>';
    echo '<div class="dugmeler">';
    if ($y['onayli']) panel_islem($dosya, 'gizle', t('Gizle: %s', $y['ad']), array('id' => $id), 'dugme kucuk');
    else panel_islem($dosya, 'onayla', t('Onayla: %s', $y['ad']), array('id' => $id), 'dugme birincil kucuk');
    panel_islem($dosya, 'sil', t('Sil: %s', $y['ad']), array('id' => $id), 'dugme tehlike kucuk', t('Bu değerlendirme silinsin mi?'));
    echo '</div>';
    echo '<form method="post" action="' . e(bag($dosya)) . '" class="form" data-yerinde="evet">' . csrf_alan() . '<input type="hidden" name="islem" value="yanit"><input type="hidden" name="id" value="' . $id . '">'
       . '<div class="alan"><label for="yn-' . $id . '">' . e(t('Restoranın yanıtı, isteğe bağlı')) . '</label><textarea id="yn-' . $id . '" name="yanit" rows="3" maxlength="1000">' . e((string)$y['yanit']) . '</textarea></div>'
       . '<button type="submit" class="dugme kucuk">' . e(t('Yanıtı kaydet')) . '</button></form>';
    echo '</li>';
}
echo '</ul>';
panel_alt();
