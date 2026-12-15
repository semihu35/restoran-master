<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Mutfak ve bar ekranı (?ekran=bar). Her ekran yalnızca kendi kalemlerini görür.
 */
require_once __DIR__ . '/ekran_ortak.php';
$ekran = girdi('ekran') === 'bar' ? 'bar' : 'mutfak';
$dosya = 'mekan/mutfak.php' . ($ekran === 'bar' ? '?ekran=bar' : '');
giris_zorunlu($ekran);

if (panel_post_denetle($dosya)) {
    panel_izin($ekran, $dosya);
    if (girdi('islem') !== 'durum') panel_hata(t('Geçersiz işlem.'), $dosya);
    $yeni = girdi('yeni');
    if (!in_array($yeni, array('hazirlaniyor', 'hazir'), true)) panel_hata(t('Geçersiz durum.'), $dosya);
    $n = kalem_durum_degistir(sayi_girdisi('siparis'), $ekran, $yeni, sayi_girdisi('kalem'));
    if (!$n) panel_hata(t('Değiştirilecek kalem bulunamadı. Sipariş iptal edilmiş ya da başka biri güncellemiş olabilir.'), $dosya);
    panel_sonuc($yeni === 'hazir' ? t('Hazır olarak işaretlendi, garsona bildirildi.') : t('Hazırlanıyor olarak işaretlendi.'), $dosya, '', array('canli' => true));
}

$bolumler = ekran_bolumleri($ekran);
panel_ust(ekran_adlari()[$ekran], 'ekran');
canli_ust_bas($ekran);
echo '<section aria-labelledby="b-siparisler"><h2 id="b-siparisler">' . e(t('Bekleyen ve hazırlanan siparişler')) . '</h2>';
bolum_bas('siparisler', $bolumler['siparisler'], t('Bekleyen ve hazırlanan siparişler'), t('Bekleyen sipariş yok.'));
echo '</section><section aria-labelledby="b-son"><h2 id="b-son">' . e(t('Son 10 dakikada hazır olanlar')) . '</h2>';
bolum_bas('son', $bolumler['son'], t('Son 10 dakikada hazır olanlar'), t('Son 10 dakikada hazırlanan yok.'), 'ul');
echo '</section>';
panel_alt();
