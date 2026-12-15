<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * İletişim formundan gelen mesajlar. Açılan mesaj okundu sayılır.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/mesajlar.php';
giris_zorunlu('mesaj');

if (panel_post_denetle($dosya)) {
    panel_izin('mesaj', $dosya);
    $islem = girdi('islem');
    $m = tek_satir('SELECT * FROM mesajlar WHERE id = ?', array(sayi_girdisi('id')));
    if (!$m) panel_hata(t('Mesaj bulunamadı.'), $dosya);
    if ($islem === 'okundu' || $islem === 'okunmadi') {
        sorgu('UPDATE mesajlar SET okundu = ? WHERE id = ?', array($islem === 'okundu' ? 1 : 0, $m['id']));
        panel_sonuc($islem === 'okundu' ? t('Okundu olarak işaretlendi.') : t('Okunmadı olarak işaretlendi.'), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'sil') {
        sorgu('DELETE FROM mesajlar WHERE id = ?', array($m['id']));
        islem_kaydet('mesaj', t('Mesaj silindi: %s', $m['konu']));
        panel_sonuc(t('Mesaj silindi.'), $dosya, '', array('yenile' => true));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

panel_ust(t('İletişim mesajları'));
$okunmamis = (int)tek_deger('SELECT COUNT(*) FROM mesajlar WHERE okundu = 0');
echo '<p>' . e(t('%d okunmamış mesaj.', $okunmamis)) . '</p>';
$liste = tum_satirlar('SELECT * FROM mesajlar ORDER BY okundu, tarih DESC LIMIT 300');
if (!$liste) echo '<p>' . e(t('Henüz mesaj yok.')) . '</p>';
foreach ($liste as $m) {
    $id = (int)$m['id'];
    echo '<details class="kutu"><summary>' . e(($m['okundu'] ? '' : t('Okunmadı') . ': ') . $m['konu'] . ', ' . $m['ad'] . ', ' . tarih_yaz($m['tarih'])) . '</summary>';
    echo '<p>' . e(t('Gönderen')) . ': ' . e($m['ad']) . ', <a href="mailto:' . e(rawurlencode($m['eposta'])) . '?subject=' . e(rawurlencode('Re: ' . $m['konu'])) . '">' . e($m['eposta']) . '</a></p>';
    echo '<p class="on-satir">' . nl2br(e($m['mesaj']), false) . '</p><div class="dugmeler">';
    panel_islem($dosya, $m['okundu'] ? 'okunmadi' : 'okundu', $m['okundu'] ? t('Okunmadı yap') : t('Okundu yap'), array('id' => $id), 'dugme kucuk');
    panel_islem($dosya, 'sil', t('Sil'), array('id' => $id), 'dugme tehlike kucuk', t('Bu mesaj silinsin mi?'));
    echo '</div></details>';
}
panel_alt();
