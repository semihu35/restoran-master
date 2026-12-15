<?php
// Personel işlem kaydı ve ziyaretçi sayacı.

// İşlem kaydı yalnızca eklenir; panelde silme ya da düzenleme yoktur.
function islem_kaydet($islem, $ayrinti = '') {
    $k = oturum_kullanici();
    sorgu('INSERT INTO islem_kaydi (kullanici_id, kullanici_adi, islem, ayrinti, tarih, ip) VALUES (?, ?, ?, ?, UTC_TIMESTAMP(), ?)',
        array($k ? $k['id'] : null, $k ? $k['ad_soyad'] : null, substr($islem, 0, 40), mb_substr((string)$ayrinti, 0, 500), ip_adresi()));
}

function islem_adlari() {
    return array(
        'giris' => t('Giriş yaptı'), 'cikis' => t('Çıkış yaptı'), 'kalem_iptal' => t('Kalem iptal etti'),
        'siparis_iptal' => t('Sipariş iptal etti'), 'odeme' => t('Ödeme aldı'), 'odeme_iptal' => t('Ödeme iptal etti'),
        'duzeltme' => t('Hesabı düzeltti'), 'duzeltme_iptal' => t('Hesap düzeltmesini iptal etti'), 'yetkisiz' => t('Yetkisi olmayan bir işlem denedi'), 'adisyon_kapat' => t('Adisyon kapattı'), 'masa_tasi' => t('Masa taşıdı'),
        'masa_birlestir' => t('Masa birleştirdi'), 'masa_ac' => t('Masa açtı'), 'siparis_ekle' => t('Sipariş ekledi'),
        'siparis_onay' => t('QR siparişini onayladı'), 'rezervasyon' => t('Rezervasyon işlemi'), 'ayar' => t('Ayarları değiştirdi'),
        'kullanici' => t('Kullanıcı işlemi'), 'menu' => t('Menüyü değiştirdi'), 'yedek' => t('Yedek işlemi'), 'bakim' => t('Bakım modunu değiştirdi'), 'qr' => t('QR kodlarını yeniledi'),
        'guncelleme' => t('Veri tabanını güncelledi'), 'adisyon_ac' => t('Adisyonu yeniden açtı'), 'stok' => t('Stok değiştirdi'),
        'bekleme' => t('Bekleme listesi işlemi'), 'kampanya' => t('Kampanya işlemi'), 'duyuru' => t('Duyuru işlemi'), 'sayfa' => t('Sayfa işlemi'),
        'yorum' => t('Değerlendirme işlemi'), 'mesaj' => t('Mesaj işlemi'), 'kalem_ikram' => t('İkram etti')
    );
}

// Yalnızca ziyaretçi sayfaları sayılır; kişisel bilgi tutulmaz, yalnızca günlük adetler.
function ziyaret_say($yol) {
    if (!modul_acik('ziyaret_sayaci') || oturum_kullanici()) return;
    $ajan = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower($_SERVER['HTTP_USER_AGENT']) : '';
    if ($ajan === '' || preg_match('/bot|crawl|spider|slurp|preview|monitor|curl|wget|python/', $ajan)) return;
    $gun = bugun();
    $yol = substr(preg_replace('/[^a-z0-9\-\/]/', '', strtolower($yol)) ?: 'anasayfa', 0, 80);
    sorgu('INSERT INTO ziyaretler (gun, yol, adet) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE adet = adet + 1', array($gun, $yol));
    if (!isset($_SESSION['sayildi']) || $_SESSION['sayildi'] !== $gun) {
        $_SESSION['sayildi'] = $gun;
        sorgu('INSERT INTO ziyaretci_gunluk (gun, tekil) VALUES (?, 1) ON DUPLICATE KEY UPDATE tekil = tekil + 1', array($gun));
    }
}
