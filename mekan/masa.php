<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Bir masanın adisyonu: masa açma, sipariş ekleme, kalem iptali, ikram ve indirim, hesabı elle ayarlama,
 * ödeme alma (kalem bazlı, eşit bölme, tutar, tamamı), ödeme iptali, masa taşıma ve birleştirme, kapatma.
 * Her işlem sunucuda ayrıca izinle denetlenir ve işlem kaydına yazılır.
 */
require_once __DIR__ . '/ortak.php';
giris_zorunlu('siparis');
$masa = masa_getir(sayi_girdisi('masa'));
if (!$masa) {
    bildir('hata', t('Masa bulunamadı.'));
    yonlendir('mekan/masalar.php');
}
$dosya = 'mekan/masa.php?masa=' . (int)$masa['id'];
$a = acik_adisyon($masa['id']);
if (!isset($_SESSION['gsepet']) || !is_array($_SESSION['gsepet'])) $_SESSION['gsepet'] = array();
$sepet_anahtari = 'm' . (int)$masa['id'];
$gsepet = isset($_SESSION['gsepet'][$sepet_anahtari]) && is_array($_SESSION['gsepet'][$sepet_anahtari]) ? $_SESSION['gsepet'][$sepet_anahtari] : array();

function masa_sonuc($mesaj, $dosya) {
    panel_sonuc($mesaj, $dosya, '', array('yenile' => true));
}

function acik_adisyon_gerek($a, $dosya) {
    if (!$a) panel_hata(t('Masa açık değil.'), $dosya);
    if ((int)sayi_girdisi('adisyon') !== (int)$a['id']) panel_hata(t('Adisyon bu arada değişti. Sayfayı yenileyip yeniden dene.'), $dosya);
}

if (panel_post_denetle($dosya)) {
    $islem = girdi('islem');
    switch ($islem) {
        case 'ac':
            panel_izin('masa_yonet', $dosya);
            if ($a) panel_hata(t('Masa zaten açık.'), $dosya);
            if (!$masa['aktif']) panel_hata(t('Bu masa kullanım dışı.'), $dosya);
            adisyon_ac($masa['id'], sayi_girdisi('kisi', 0, 99) ?: null);
            islem_kaydet('masa_ac', $masa['ad']);
            masa_sonuc(t('%s açıldı.', $masa['ad']), $dosya);
        case 'kisi':
            panel_izin('masa_yonet', $dosya);
            acik_adisyon_gerek($a, $dosya);
            sorgu('UPDATE adisyonlar SET kisi_sayisi = ? WHERE id = ?', array(sayi_girdisi('kisi', 0, 99) ?: null, $a['id']));
            masa_sonuc(t('Kişi sayısı kaydedildi.'), $dosya);
        case 'sepete_ekle':
            panel_izin('siparis', $dosya);
            $u = urun_getir(sayi_girdisi('urun'));
            $engel = urun_siparis_engeli($u);
            if ($engel) panel_hata($engel, $dosya);
            $porsiyon = sayi_girdisi('porsiyon');
            if (!$porsiyon && count($u['porsiyonlar']) === 1) $porsiyon = (int)$u['porsiyonlar'][0]['id'];
            $gecerli = false;
            foreach ($u['porsiyonlar'] as $p) if ((int)$p['id'] === $porsiyon) $gecerli = true;
            if (!$gecerli) panel_hata(t('Porsiyon seç.'), $dosya, 'porsiyon-ilk');
            $secenek = array();
            foreach (secenek_girdisi('secenek') as $s) $secenek[] = (int)$s;
            $secenek = array_values(array_unique($secenek));
            $secim = secenek_secimini_coz($u, $secenek);
            if (!is_array($secim)) panel_hata($secim, $dosya);
            if (count($gsepet) >= 40) panel_hata(t('Bir siparişte en fazla 40 kalem olabilir.'), $dosya);
            $gsepet[] = array('urun' => (int)$u['id'], 'porsiyon' => $porsiyon, 'secenek' => $secenek,
                              'adet' => sayi_girdisi('adet', 1, 50), 'not' => girdi_metin('not', 120),
                              'kisi' => modul_acik('kisi_numarasi') ? sayi_girdisi('kisi', 0, 30) : 0);
            $_SESSION['gsepet'][$sepet_anahtari] = $gsepet;
            panel_sonuc(t('%s eklendi. Sipariş, gönderene kadar bekler.', cift($u, 'ad')), $dosya, '', array('yenile' => true));
        case 'sepetten_cikar':
            panel_izin('siparis', $dosya);
            $i = sayi_girdisi('sira', 0, 100);
            if (isset($gsepet[$i])) array_splice($gsepet, $i, 1);
            $_SESSION['gsepet'][$sepet_anahtari] = $gsepet;
            masa_sonuc(t('Kalem siparişten çıkarıldı.'), $dosya);
        case 'gonder':
            panel_izin('siparis', $dosya);
            if (!$gsepet) panel_hata(t('Gönderilecek kalem yok.'), $dosya);
            if (!$a) panel_izin('masa_yonet', $dosya);
            if (!$masa['aktif']) panel_hata(t('Bu masa kullanım dışı.'), $dosya);
            $sonuc = siparis_olustur($masa['id'], $a ? $a['id'] : 0, $gsepet, 'garson', girdi_metin('siparis_notu', 300));
            if (!is_array($sonuc)) panel_hata($sonuc, $dosya);
            unset($_SESSION['gsepet'][$sepet_anahtari]);
            islem_kaydet('siparis_ekle', $masa['ad'] . ': ' . t('%d kalem', count($gsepet)));
            masa_sonuc(t('Sipariş gönderildi.'), $dosya);
        case 'onayla':
            panel_izin('siparis', $dosya);
            if (!siparis_onayla(sayi_girdisi('siparis'))) panel_hata(t('Sipariş bulunamadı ya da zaten onaylanmış.'), $dosya);
            islem_kaydet('siparis_onay', $masa['ad']);
            masa_sonuc(t('Sipariş onaylandı, hazırlanmaya gönderildi.'), $dosya);
        case 'reddet':
            panel_izin('siparis', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $s = tek_satir("SELECT id FROM siparisler WHERE id = ? AND adisyon_id = ? AND durum = 'onay'", array(sayi_girdisi('siparis'), $a['id']));
            if (!$s) panel_hata(t('Sipariş bulunamadı ya da zaten işlenmiş.'), $dosya);
            $h = siparis_iptal($s['id'], girdi_metin('neden', 200));
            if ($h) panel_hata($h, $dosya);
            masa_sonuc(t('Sipariş reddedildi.'), $dosya);
        case 'servis':
            panel_izin('siparis', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $k = tek_satir('SELECT siparis_id FROM siparis_kalemleri WHERE id = ? AND adisyon_id = ?', array(sayi_girdisi('kalem'), $a['id']));
            if (!$k || !kalem_durum_degistir($k['siparis_id'], null, 'teslim', sayi_girdisi('kalem'))) panel_hata(t('Servis edilecek kalem bulunamadı.'), $dosya);
            masa_sonuc(t('Servis edildi olarak işaretlendi.'), $dosya);
        case 'kalem_iptal':
            panel_izin('iptal', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $kid = sayi_girdisi('kalem');
            if (!tek_deger('SELECT id FROM siparis_kalemleri WHERE id = ? AND adisyon_id = ?', array($kid, $a['id']))) panel_hata(t('Kalem bulunamadı.'), $dosya);
            $h = kalem_iptal($kid, girdi_metin('neden', 200), sayi_girdisi('adet', 0, 500));
            if ($h) panel_hata($h, $dosya, 'neden-' . $kid);
            masa_sonuc(t('Kalem iptal edildi.'), $dosya);
        case 'ikram':
        case 'kalem_indirim':
            panel_izin('ikram', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $kid = sayi_girdisi('kalem');
            if (!tek_deger("SELECT id FROM siparis_kalemleri WHERE id = ? AND adisyon_id = ? AND durum <> 'iptal'", array($kid, $a['id']))) panel_hata(t('Kalem bulunamadı.'), $dosya);
            $adet = sayi_girdisi('adet', 0, 500);
            $neden = girdi_metin('neden', 120);
            if ($islem === 'ikram') {
                $h = duzeltme_ekle($a['id'], 'ikram', -1, $neden, null, $kid, $adet);
            } elseif (girdi('tur') === 'yuzde') {
                $h = duzeltme_yuzde_ekle($a['id'], tutar_oku(girdi('deger')), $neden, $kid, $adet);
            } else {
                $h = duzeltme_ekle($a['id'], 'indirim', -abs(tutar_oku(girdi('deger'))), $neden, null, $kid, $adet);
            }
            if ($h) panel_hata($h, $dosya);
            masa_sonuc($islem === 'ikram' ? t('İkram işlendi.') : t('Kaleme indirim uygulandı.'), $dosya);
        case 'elle':
        case 'indirim':
        case 'ek_ucret':
            panel_izin('duzeltme', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $neden = girdi_metin('neden', 120);
            $tutar_girdi = tutar_oku(girdi($islem === 'elle' ? 'yeni_toplam' : 'deger'));
            if ($tutar_girdi === null) panel_hata(t('Tutarı rakamla yaz, örneğin 250 ya da 250,50.'), $dosya, $islem . '-deger');
            if ($islem === 'elle') $h = hesap_elle_ayarla($a['id'], tutar_oku(girdi('yeni_toplam')), $neden);
            elseif ($islem === 'ek_ucret') $h = duzeltme_ekle($a['id'], 'ek_ucret', abs(tutar_oku(girdi('deger'))), $neden);
            elseif (girdi('tur') === 'yuzde') $h = duzeltme_yuzde_ekle($a['id'], tutar_oku(girdi('deger')), $neden);
            else $h = duzeltme_ekle($a['id'], 'indirim', -abs(tutar_oku(girdi('deger'))), $neden);
            if ($h) panel_hata($h, $dosya, $islem . '-deger');
            masa_sonuc(t('Hesap düzeltildi.'), $dosya);
        case 'duzeltme_iptal':
            acik_adisyon_gerek($a, $dosya);
            $d = tek_satir('SELECT * FROM duzeltmeler WHERE id = ? AND adisyon_id = ?', array(sayi_girdisi('duzeltme'), $a['id']));
            if (!$d) panel_hata(t('Düzeltme bulunamadı.'), $dosya);
            panel_izin($d['kapsam'] === 'kalem' ? 'ikram' : 'duzeltme', $dosya);
            $h = duzeltme_iptal($d['id'], girdi_metin('neden', 200));
            if ($h) panel_hata($h, $dosya);
            masa_sonuc(t('Düzeltme iptal edildi.'), $dosya);
        case 'odeme_kalem':
        case 'odeme_kalem_hesapla':
            panel_izin('odeme', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $secim = array();
            foreach (girdi_dizi('odenecek', 'post') as $kid => $adet) {
                if (is_string($adet) && preg_match('/^\d{1,3}$/', $adet) && (int)$adet > 0) $secim[(int)$kid] = (int)$adet;
            }
            if ($islem === 'odeme_kalem_hesapla') {
                if (!$secim) panel_hata(t('Ödenecek kalem seçilmedi.'), $dosya);
                panel_sonuc(t('Seçilen kalemlerin tutarı: %s', fiyat_yaz(kalem_secimi_tutari($a['id'], $secim))), $dosya);
            }
            $once = adisyon_hesap($a['id']);
            $h = odeme_kalem_al($a['id'], $secim, girdi('yontem'), girdi_metin('aciklama', 200));
            if ($h) panel_hata($h, $dosya);
            $sonra = adisyon_hesap($a['id']);
            masa_sonuc(t('%s ödeme alındı. Kalan: %s', fiyat_yaz($sonra['odenen'] - $once['odenen']), fiyat_yaz($sonra['kalan'])), $dosya);
        case 'odeme_tutar':
        case 'odeme_esit':
        case 'odeme_tamami':
            panel_izin('odeme', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $once = adisyon_hesap($a['id']);
            $yontem = girdi('yontem');
            if ($islem === 'odeme_tutar') $h = odeme_tutar_al($a['id'], tutar_oku(girdi('tutar')), $yontem, girdi_metin('aciklama', 200));
            elseif ($islem === 'odeme_esit') $h = odeme_esit_pay_al($a['id'], sayi_girdisi('kisi', 1, 50), $yontem);
            else $h = odeme_tamami_al($a['id'], $yontem);
            if ($h) panel_hata($h, $dosya);
            $sonra = adisyon_hesap($a['id']);
            masa_sonuc(t('%s ödeme alındı. Kalan: %s', fiyat_yaz($sonra['odenen'] - $once['odenen']), fiyat_yaz($sonra['kalan'])), $dosya);
        case 'odeme_iptal':
            panel_izin('odeme_iptal', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $o = tek_satir('SELECT id FROM adisyon_odemeleri WHERE id = ? AND adisyon_id = ?', array(sayi_girdisi('odeme'), $a['id']));
            if (!$o) panel_hata(t('Ödeme bulunamadı.'), $dosya);
            $h = odeme_iptal($o['id'], girdi_metin('neden', 200));
            if ($h) panel_hata($h, $dosya);
            masa_sonuc(t('Ödeme iptal edildi.'), $dosya);
        case 'tasi':
        case 'birlestir':
            panel_izin('masa_yonet', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $hedef = sayi_girdisi('hedef');
            $h = $islem === 'tasi' ? masa_tasi($a['id'], $hedef) : masa_birlestir($a['id'], $hedef);
            if ($h) panel_hata($h, $dosya);
            $hm = masa_getir($hedef);
            if (yerinde_istek_mi()) json_yaz(array('tamam' => true, 'mesaj' => $islem === 'tasi' ? t('Masa taşındı.') : t('Masalar birleştirildi.'), 'git' => bag('mekan/masa.php?masa=' . (int)$hm['id'])));
            kutu_bildir($islem === 'tasi' ? t('Masa taşındı.') : t('Masalar birleştirildi.'));
            yonlendir('mekan/masa.php?masa=' . (int)$hm['id']);
        case 'kapat':
            panel_izin('masa_yonet', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $h = adisyon_kapat($a['id']);
            if ($h) panel_hata($h, $dosya);
            masa_sonuc(t('Hesap kapandı, masa boşaldı. Masanın QR oturumları ve masa kodu artık geçersiz.'), $dosya);
        case 'yeniden_ac':
            panel_izin('masa_yonet', $dosya);
            $eski = tek_satir("SELECT id FROM adisyonlar WHERE id = ? AND masa_id = ? AND durum = 'kapandi'", array(sayi_girdisi('adisyon'), $masa['id']));
            if (!$eski) panel_hata(t('Adisyon bulunamadı.'), $dosya);
            $h = adisyon_yeniden_ac($eski['id']);
            if ($h) panel_hata($h, $dosya);
            masa_sonuc(t('Adisyon yeniden açıldı.'), $dosya);
        case 'servis_baslat':
        case 'servis_hepsi':
            panel_izin('siparis', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $sira = sonraki_servis($a['id']);
            if (!$sira) panel_hata(t('Sırasını bekleyen kalem yok.'), $dosya);
            $adet = servisi_baslat($a['id'], $islem === 'servis_hepsi');
            $adlar = servis_siralari();
            islem_kaydet('servis', $masa['ad'] . ': ' . ($islem === 'servis_hepsi' ? t('bekleyen bütün servisler gönderildi') : t('%s servisi başlatıldı', $adlar[$sira] ?? $sira)));
            masa_sonuc($islem === 'servis_hepsi' ? t('Bekleyen bütün kalemler mutfağa ve bara gönderildi (%d kalem).', $adet) : t('%s servisi başlatıldı (%d kalem).', $adlar[$sira] ?? $sira, $adet), $dosya);
        case 'kalem_kisi':
            panel_izin('siparis', $dosya);
            acik_adisyon_gerek($a, $dosya);
            if (!modul_acik('kisi_numarasi')) panel_hata(t('Bu özellik ayarlardan kapalı.'), $dosya);
            $kid = sayi_girdisi('kalem');
            if (!tek_deger("SELECT id FROM siparis_kalemleri WHERE id = ? AND adisyon_id = ? AND durum <> 'iptal'", array($kid, $a['id']))) panel_hata(t('Kalem bulunamadı.'), $dosya);
            $kisi_no = sayi_girdisi('kisi', 0, 30);
            sorgu('UPDATE siparis_kalemleri SET kisi = ? WHERE id = ? AND adisyon_id = ?', array($kisi_no ?: null, $kid, $a['id']));
            canli_damga_yenile();
            masa_sonuc($kisi_no ? t('Kalem kişi %d için işaretlendi.', $kisi_no) : t('Kalemin kişi bilgisi kaldırıldı.'), $dosya);
        case 'odeme_kisi':
            panel_izin('odeme', $dosya);
            acik_adisyon_gerek($a, $dosya);
            if (!modul_acik('kisi_numarasi')) panel_hata(t('Bu özellik ayarlardan kapalı.'), $dosya);
            $kisi_no = sayi_girdisi('kisi', 1, 30);
            $secim = array();
            foreach (tum_satirlar("SELECT k.id, k.adet, k.odenen_adet FROM siparis_kalemleri k JOIN siparisler s ON s.id = k.siparis_id
                                   WHERE k.adisyon_id = ? AND k.kisi = ? AND k.durum <> 'iptal' AND s.durum <> 'onay' AND k.odenen_adet < k.adet", array($a['id'], $kisi_no)) as $k) {
                $secim[(int)$k['id']] = (int)$k['adet'] - (int)$k['odenen_adet'];
            }
            if (!$secim) panel_hata(t('Kişi %d için ödenmemiş kalem yok.', $kisi_no), $dosya);
            $once = adisyon_hesap($a['id']);
            $h = odeme_kalem_al($a['id'], $secim, girdi('yontem'), t('Kişi %d', $kisi_no));
            if ($h) panel_hata($h, $dosya);
            $sonra = adisyon_hesap($a['id']);
            masa_sonuc(t('Kişi %d için %s ödeme alındı. Kalan: %s', $kisi_no, fiyat_yaz($sonra['odenen'] - $once['odenen']), fiyat_yaz($sonra['kalan'])), $dosya);
        case 'bahsis':
            panel_izin('bahsis', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $h = bahsis_kaydet($a['id'], sayi_girdisi('garson'), tutar_oku(girdi('tutar')), girdi('yontem'), girdi_metin('notu', 200));
            if ($h) panel_hata($h, $dosya, 'bahsis-tutar');
            masa_sonuc(t('Bahşiş kaydedildi. Hesaba eklenmedi.'), $dosya);
        case 'bahsis_iptal':
            panel_izin('bahsis', $dosya);
            acik_adisyon_gerek($a, $dosya);
            $bid = sayi_girdisi('bahsis');
            if (!tek_deger('SELECT id FROM bahsisler WHERE id = ? AND adisyon_id = ?', array($bid, $a['id']))) panel_hata(t('Bahşiş kaydı bulunamadı.'), $dosya);
            $h = bahsis_iptal($bid);
            if ($h) panel_hata($h, $dosya);
            masa_sonuc(t('Bahşiş kaydı geri alındı.'), $dosya);
        case 'cagri':
            panel_izin('garson', $dosya);
            cagri_coz(sayi_girdisi('cagri'));
            masa_sonuc(t('Çağrı kapatıldı.'), $dosya);
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

/* ---------- Görünüm ---------- */

// Kısa form: gizli alanlar ve tek düğme. $alanlar: ek HTML (etiketli girdiler).
function masa_formu($dosya, $islem, $dugme, $gizli = array(), $alanlar = '', $sinif = 'dugme', $onay = '') {
    echo '<form method="post" action="' . e(bag($dosya)) . '" class="satir-formu" data-yerinde="evet"' . ($onay !== '' ? ' data-onay="' . e($onay) . '"' : '') . '>' . csrf_alan()
        . '<input type="hidden" name="islem" value="' . e($islem) . '">';
    foreach ($gizli as $ad => $deger) echo '<input type="hidden" name="' . e($ad) . '" value="' . e($deger) . '">';
    echo $alanlar . '<button type="submit" class="' . e($sinif) . '">' . e($dugme) . '</button></form>';
}

function yontem_secimi($on) {
    $h = '<div class="alan alan-kisa"><label for="' . e($on) . '-yontem">' . e(t('Ödeme yöntemi')) . '</label><select id="' . e($on) . '-yontem" name="yontem">';
    foreach (odeme_turleri() as $k => $ad) $h .= '<option value="' . e($k) . '">' . e($ad) . '</option>';
    return $h . '</select></div>';
}

function neden_alani($id, $etiket, $zorunlu = true, $uzunluk = 200) {
    return '<div class="alan"><label for="' . e($id) . '">' . e($etiket) . '</label><input type="text" id="' . e($id) . '" name="neden" maxlength="' . (int)$uzunluk . '"' . ($zorunlu ? ' required' : '') . '></div>';
}

function adet_alani($id, $en_cok, $etiket = '') {
    if ($en_cok <= 1) return '<input type="hidden" name="adet" value="1">';
    return '<div class="alan alan-kisa"><label for="' . e($id) . '">' . e($etiket !== '' ? $etiket : t('Kaç adet (en fazla %d)', $en_cok)) . '</label>'
        . '<input type="number" id="' . e($id) . '" name="adet" min="1" max="' . (int)$en_cok . '" value="' . (int)$en_cok . '"></div>';
}

panel_ust($masa['ad']);
$alanlar = masa_alanlari();
echo '<p>' . e(t('%s, %d kişilik.', isset($alanlar[$masa['alan']]) ? $alanlar[$masa['alan']] : $masa['alan'], $masa['kapasite'])) . '</p>';
echo '<div class="dugmeler">';
panel_dugmesi('mekan/masalar.php', t('Masalara dön'));
if (yetki_var('garson')) panel_dugmesi('mekan/garson.php', t('Garson ekranı'));
echo '</div>';

// Bu masanın bekleyen çağrıları
$cagrilar = tum_satirlar("SELECT * FROM cagrilar WHERE masa_id = ? AND durum = 'bekliyor' ORDER BY id", array($masa['id']));
if ($cagrilar) {
    echo '<section aria-labelledby="b-cagri"><h2 id="b-cagri">' . e(t('Bekleyen çağrılar')) . '</h2><ul>';
    foreach ($cagrilar as $c) {
        $metin = cagri_turleri()[$c['tur']];
        if ($c['tur'] === 'hesap' && $c['odeme'] && isset(odeme_turleri()[$c['odeme']])) $metin .= ' (' . odeme_turleri()[$c['odeme']] . ')';
        echo '<li>' . e($metin . ', ' . gecen_sure($c['tarih'])) . ' ';
        if (yetki_var('garson')) masa_formu($dosya, 'cagri', t('İlgilenildi'), array('cagri' => $c['id']), 'dugme kucuk');
        echo '</li>';
    }
    echo '</ul></section>';
}

if (!$a) {
    echo '<section aria-labelledby="b-bos"><h2 id="b-bos">' . e(t('Masa boş')) . '</h2>';
    if ($masa['aktif'] && yetki_var('masa_yonet')) {
        masa_formu($dosya, 'ac', t('Masayı aç'), array(),
            '<div class="alan alan-kisa"><label for="kisi">' . e(t('Kişi sayısı, isteğe bağlı')) . '</label><input type="number" id="kisi" name="kisi" min="0" max="99"></div>', 'dugme birincil');
        echo '<p class="ipucu">' . e(t('Masa açılınca misafirler QR kodla sipariş verebilir. Masa kodu ve oturum QR kodu bu sayfada görünür.')) . '</p>';
    }
    $kapali = tum_satirlar("SELECT * FROM adisyonlar WHERE masa_id = ? AND durum = 'kapandi' AND kapanis > (UTC_TIMESTAMP() - INTERVAL 1 DAY) ORDER BY id DESC LIMIT 5", array($masa['id']));
    if ($kapali) {
        echo '<h3>' . e(t('Son kapanan hesaplar')) . '</h3><ul>';
        foreach ($kapali as $k) {
            $h = adisyon_hesap($k['id']);
            echo '<li>' . e(t('%s kapandı, %s', tarih_yaz($k['kapanis']), fiyat_yaz($h['toplam']))) . ' ';
            echo '<a class="dugme kucuk" href="' . e(bag('mekan/yazdir.php?tur=hesap&adisyon=' . (int)$k['id'])) . '" target="_blank" rel="noopener">' . e(t('Hesap fişi')) . '<span class="gorunmez"> ' . e(t('(yeni pencerede açılır)')) . '</span></a> ';
            if (yetki_var('masa_yonet')) masa_formu($dosya, 'yeniden_ac', t('Yeniden aç'), array('adisyon' => $k['id']), 'dugme kucuk', t('Kapanan hesap yeniden açılsın mı?'));
            echo '</li>';
        }
        echo '</ul>';
    }
    echo '</section>';
}

$adisyon_gizli = $a ? array('adisyon' => $a['id']) : array();

if ($a) {
    $h = adisyon_hesap($a['id']);
    echo '<p class="ozet" role="status">' . e(t('Açık, %s. Hesap: %s, ödenen: %s, kalan: %s.', gecen_sure($a['acilis']), fiyat_yaz($h['toplam']), fiyat_yaz($h['odenen']), fiyat_yaz($h['kalan']))) . '</p>';

    // Masa güvenliği: PIN ve oturum QR'ı
    if (qr_kipi() !== 'kapali') {
        $kip = qr_guvenlik();
        echo '<section aria-labelledby="b-guvenlik"><h2 id="b-guvenlik">' . e(t('Misafirin QR ile bağlanması')) . '</h2>';
        if ($kip === 'pin' && $a['pin']) echo '<p class="pin">' . e(t('Masa kodu: %s', pin_okunur($a['pin']))) . '</p><p class="ipucu">' . e(t('Misafir masadaki QR kodu okutup bu kodu girer. İstersen aşağıdaki oturum QR kodunu da gösterebilirsin.')) . '</p>';
        elseif ($kip === 'fis') echo '<p class="ipucu">' . e(t('Misafir, masadaki sabit QR ile yalnızca menüyü görür. Sipariş için oturum fişini yazdırıp ver ya da bu ekrandaki QR kodu okut.')) . '</p>';
        else echo '<p class="ipucu">' . e(t('Masa açık; masadaki QR kodu okutan misafir sipariş verebilir.')) . '</p>';
        if (!empty($a['qr_anahtar'])) {
            echo '<details class="kutu"><summary>' . e(t('Oturum QR kodunu göster')) . '</summary>';
            echo '<div class="qr-kutusu">' . qr_svg(oturum_qr_adresi($masa, $a), t('%s için oturum QR kodu', $masa['ad'])) . '</div>';
            echo '<p class="ipucu">' . e(t('Bu kod yalnızca bu masa oturumunda geçerlidir; masadaki bütün telefonlar okutabilir. Hesap kapanınca geçersiz olur.')) . '</p></details>';
            echo '<div class="dugmeler"><a class="dugme" href="' . e(bag('mekan/yazdir.php?tur=oturum&adisyon=' . (int)$a['id'])) . '" target="_blank" rel="noopener">' . e(t('Oturum fişini yazdır')) . '<span class="gorunmez"> ' . e(t('(yeni pencerede açılır)')) . '</span></a></div>';
        }
        echo '</section>';
    }

    // Onay bekleyen QR siparişleri
    $onaylar = array_filter(onay_bekleyen_siparisler(), function ($s) use ($a) { return (int)$s['adisyon_id'] === (int)$a['id']; });
    if ($onaylar) {
        echo '<section aria-labelledby="b-onay"><h2 id="b-onay">' . e(t('Onay bekleyen QR siparişleri')) . '</h2>';
        foreach ($onaylar as $s) {
            echo '<div class="kutu"><h3>' . e(t('Sipariş %s, %s', '#' . $s['id'], gecen_sure($s['tarih']))) . '</h3><ul>';
            foreach ($s['kalemler'] as $k) echo '<li>' . e(siparis_kalem_metni($k, true)) . '</li>';
            echo '</ul>';
            if (!empty($s['notu'])) echo '<p class="not">' . e(t('Sipariş notu: %s', $s['notu'])) . '</p>';
            if (yetki_var('siparis')) {
                echo '<div class="dugmeler">';
                masa_formu($dosya, 'onayla', t('Onayla ve gönder'), array('siparis' => $s['id']), 'dugme birincil');
                masa_formu($dosya, 'reddet', t('Reddet'), $adisyon_gizli + array('siparis' => $s['id']), neden_alani('red-' . $s['id'], t('Reddetme nedeni')), 'dugme tehlike');
                echo '</div>';
            }
            echo '</div>';
        }
        echo '</section>';
    }
}

// Sipariş ekleme (garson sepeti)
if (yetki_var('siparis') && $masa['aktif'] && ($a || yetki_var('masa_yonet'))) {
    echo '<section aria-labelledby="b-ekle"><h2 id="b-ekle">' . e(t('Sipariş ekle')) . '</h2>';
    $secili = sayi_girdisi('urun');
    $menu = menu_verisi(true);
    echo '<form method="get" action="' . e(bag('mekan/masa.php')) . '" class="satir-formu"><input type="hidden" name="masa" value="' . (int)$masa['id'] . '">';
    echo '<div class="alan"><label for="urun-sec">' . e(t('Ürün')) . '</label><select id="urun-sec" name="urun">';
    foreach ($menu as $kat) {
        echo '<optgroup label="' . e($kat['ad_tr']) . '">';
        foreach ($kat['urunler'] as $u) {
            $yok = urun_bugun_yok_mu($u) ? ' (' . t('bugün yok') . ')' : '';
            echo '<option value="' . (int)$u['id'] . '"' . sec($secili, $u['id']) . '>' . e($u['ad_tr'] . $yok) . '</option>';
        }
        echo '</optgroup>';
    }
    echo '</select></div><button type="submit" class="dugme">' . e(t('Ürünü seç')) . '</button></form>';
    if ($secili && ($u = urun_getir($secili))) {
        $engel = urun_siparis_engeli($u);
        echo '<form method="post" action="' . e(bag($dosya)) . '" class="form kutu" data-yerinde="evet">' . csrf_alan()
            . '<input type="hidden" name="islem" value="sepete_ekle"><input type="hidden" name="urun" value="' . (int)$u['id'] . '">';
        echo '<h3 tabindex="-1" id="secili-urun">' . e($u['ad_tr']) . '</h3>';
        if ($engel) echo '<p class="mesaj mesaj-uyari">' . e($engel) . '</p>';
        if (count($u['porsiyonlar']) > 1) {
            echo '<fieldset><legend>' . e(t('Porsiyon')) . '</legend>';
            foreach ($u['porsiyonlar'] as $i => $p) {
                $pid = $i === 0 ? 'porsiyon-ilk' : 'porsiyon-' . (int)$p['id'];
                echo '<div class="secim"><input type="radio" id="' . $pid . '" name="porsiyon" value="' . (int)$p['id'] . '"' . ($i === 0 ? ' checked' : '') . '><label for="' . $pid . '">' . e($p['ad_tr'] . ', ' . fiyat_yaz($p['fiyat'])) . '</label></div>';
            }
            echo '</fieldset>';
        } elseif ($u['porsiyonlar']) {
            echo '<p>' . e(fiyat_yaz($u['porsiyonlar'][0]['fiyat'])) . '</p><input type="hidden" name="porsiyon" value="' . (int)$u['porsiyonlar'][0]['id'] . '">';
        }
        secenek_alanlari_bas($u, 'sec');
        if (modul_acik('kisi_numarasi')) {
            $kisi_sayisi = $a && $a['kisi_sayisi'] ? min(30, (int)$a['kisi_sayisi']) : 12;
            echo '<div class="alan alan-kisa"><label for="g-kisi">' . e(t('Kimin için, isteğe bağlı')) . '</label><select id="g-kisi" name="kisi"><option value="0">' . e(t('Masa, kişi belirtilmedi')) . '</option>';
            for ($ki = 1; $ki <= $kisi_sayisi; $ki++) echo '<option value="' . $ki . '">' . e(t('Kişi %d', $ki)) . '</option>';
            echo '</select></div>';
        }
        echo '<div class="alan alan-kisa"><label for="g-adet">' . e(t('Adet')) . '</label><input type="number" id="g-adet" name="adet" min="1" max="50" value="1"></div>';
        echo '<div class="alan"><label for="g-not">' . e(t('Kalem notu, isteğe bağlı (en fazla 120 karakter)')) . '</label><input type="text" id="g-not" name="not" maxlength="120"></div>';
        echo '<button type="submit" class="dugme birincil">' . e(t('Siparişe ekle')) . '</button></form>';
    }
    if ($gsepet) {
        echo '<h3>' . e(t('Gönderilmeyi bekleyen kalemler')) . '</h3><ul>';
        $toplam = 0;
        foreach ($gsepet as $i => $g) {
            $u = urun_getir($g['urun']);
            if (!$u) continue;
            $p_ad = '';
            $fiyat = 0;
            foreach ($u['porsiyonlar'] as $p) if ((int)$p['id'] === (int)$g['porsiyon']) { $p_ad = $p['ad_tr']; $fiyat = (float)$p['fiyat']; }
            $secim = secenek_secimini_coz($u, $g['secenek']);
            $sec = is_array($secim) ? $secim['metin'] : t('seçenekler değişti, bu kalemi çıkarıp yeniden ekle');
            if (is_array($secim)) $fiyat += $secim['ek'];
            $toplam += $fiyat * $g['adet'];
            $metin = siparis_kalem_metni(array('adet' => $g['adet'], 'urun_adi' => $u['ad_tr'], 'porsiyon_adi' => $p_ad, 'secenekler' => $sec, 'notu' => $g['not'], 'birim_fiyat' => $fiyat,
                                               'kisi' => isset($g['kisi']) ? (int)$g['kisi'] : 0), true);
            echo '<li>' . e($metin) . ' ';
            masa_formu($dosya, 'sepetten_cikar', t('Çıkar'), array('sira' => $i), 'dugme kucuk');
            echo '</li>';
        }
        echo '</ul><p>' . e(t('Toplam: %s', fiyat_yaz($toplam))) . '</p>';
        masa_formu($dosya, 'gonder', $a ? t('Siparişi gönder') : t('Masayı aç ve siparişi gönder'), array(),
            '<div class="alan"><label for="siparis_notu">' . e(t('Sipariş notu, isteğe bağlı')) . '</label><input type="text" id="siparis_notu" name="siparis_notu" maxlength="300"></div>', 'dugme birincil');
    }
    echo '</section>';
}

if ($a) {
    $kalemler = adisyon_kalemleri($a['id']);
    $durumlar = kalem_durumlari();
    $yerler = array('mutfak' => t('Mutfak'), 'bar' => t('Bar'), 'servis' => t('Servis'));
    $tablo = duzeltme_tablosu($a['id']);
    $ikramlar = array();
    foreach ($tablo as $d) if ($d['kapsam'] === 'kalem' && $d['kalem_id']) $ikramlar[(int)$d['kalem_id']][] = $d;

    echo '<section aria-labelledby="b-adisyon"><h2 id="b-adisyon">' . e(t('Adisyon')) . '</h2>';
    $kisi_ust = max(12, min(30, (int)$a['kisi_sayisi']));
    if (servis_sirasi_acik_mi() && ($sira = sonraki_servis($a['id'])) && yetki_var('siparis')) {
        $adlar = servis_siralari();
        echo '<div class="kutu servis-sirasi"><p>' . e(t('Sırasını bekleyen kalemler var. Sıradaki servis: %s.', $adlar[$sira] ?? $sira)) . '</p><div class="dugmeler">';
        masa_formu($dosya, 'servis_baslat', t('Sonraki servisi başlat'), $adisyon_gizli, '', 'dugme birincil');
        masa_formu($dosya, 'servis_hepsi', t('Hepsini şimdi gönder'), $adisyon_gizli, '', 'dugme', t('Bekleyen bütün servisler mutfağa ve bara şimdi gönderilsin mi?'));
        echo '</div></div>';
    }
    $aktif_kalem = array_filter($kalemler, function ($k) { return $k['siparis_durum'] !== 'onay'; });
    if (!$aktif_kalem) echo '<p>' . e(t('Henüz sipariş yok.')) . '</p>';
    else echo '<ul class="adisyon-listesi">';
    foreach ($aktif_kalem as $k) {
        $iptal = $k['durum'] === 'iptal';
        $serbest = (int)$k['adet'] - (int)$k['odenen_adet'];
        $parca = array(siparis_kalem_metni($k, true));
        if ($iptal) {
            $parca[] = t('iptal edildi: %s', (string)$k['iptal_nedeni']);
        } else {
            $parca[] = $yerler[$k['hedef']] . ': ' . $durumlar[$k['durum']];
            if ((int)$k['odenen_adet'] > 0) $parca[] = (int)$k['odenen_adet'] >= (int)$k['adet'] ? t('ödendi') : t('%d / %d ödendi', $k['odenen_adet'], $k['adet']);
            if (isset($ikramlar[(int)$k['id']])) foreach ($ikramlar[(int)$k['id']] as $d) $parca[] = $d['tur'] === 'ikram' ? t('ikram') : t('indirim %s', fiyat_yaz(-$d['gecerli']));
        }
        echo '<li class="' . ($iptal ? 'iptal' : '') . '"><span>' . e(implode(', ', $parca)) . '</span>';
        if (!$iptal) {
            $islemler = '';
            ob_start();
            if ($k['durum'] === 'hazir' && yetki_var('siparis')) masa_formu($dosya, 'servis', t('Servis edildi'), $adisyon_gizli + array('kalem' => $k['id']), 'dugme kucuk');
            if (modul_acik('kisi_numarasi') && yetki_var('siparis')) {
                $s_kisi = '<div class="alan alan-kisa"><label for="kk-' . (int)$k['id'] . '">' . e(t('Kimin için')) . '</label><select id="kk-' . (int)$k['id'] . '" name="kisi"><option value="0">' . e(t('Masa, kişi belirtilmedi')) . '</option>';
                for ($ki = 1; $ki <= $kisi_ust; $ki++) $s_kisi .= '<option value="' . $ki . '"' . sec((int)$k['kisi'], $ki) . '>' . e(t('Kişi %d', $ki)) . '</option>';
                masa_formu($dosya, 'kalem_kisi', t('Kişiyi kaydet'), $adisyon_gizli + array('kalem' => $k['id']), $s_kisi . '</select></div>', 'dugme kucuk');
            }
            if ($serbest > 0 && yetki_var('iptal')) {
                masa_formu($dosya, 'kalem_iptal', t('İptal et'), $adisyon_gizli + array('kalem' => $k['id']),
                    adet_alani('iptal-adet-' . $k['id'], $serbest) . neden_alani('neden-' . $k['id'], t('İptal nedeni, zorunlu')), 'dugme kucuk tehlike');
            }
            if ($serbest > 0 && yetki_var('ikram') && !isset($ikramlar[(int)$k['id']])) {
                masa_formu($dosya, 'ikram', t('İkram et'), $adisyon_gizli + array('kalem' => $k['id']),
                    adet_alani('ikram-adet-' . $k['id'], $serbest) . neden_alani('ikram-neden-' . $k['id'], t('Neden, isteğe bağlı'), false, 120), 'dugme kucuk');
                $alan = adet_alani('kind-adet-' . $k['id'], $serbest)
                    . '<div class="alan alan-kisa"><label for="kind-tur-' . (int)$k['id'] . '">' . e(t('İndirim türü')) . '</label><select id="kind-tur-' . (int)$k['id'] . '" name="tur"><option value="yuzde">' . e(t('Yüzde')) . '</option><option value="tutar">' . e(t('Tutar')) . '</option></select></div>'
                    . '<div class="alan alan-kisa"><label for="kind-deger-' . (int)$k['id'] . '">' . e(t('Yüzde ya da tutar')) . '</label><input type="text" inputmode="decimal" id="kind-deger-' . (int)$k['id'] . '" name="deger" required></div>'
                    . neden_alani('kind-neden-' . $k['id'], t('Neden, isteğe bağlı'), false, 120);
                masa_formu($dosya, 'kalem_indirim', t('Kaleme indirim uygula'), $adisyon_gizli + array('kalem' => $k['id']), $alan, 'dugme kucuk');
            }
            $islemler = ob_get_clean();
            if ($islemler !== '') echo '<details class="kalem-islemleri"><summary>' . e(t('İşlemler: %s', $k['urun_adi'])) . '</summary>' . $islemler . '</details>';
        }
        echo '</li>';
    }
    if ($aktif_kalem) echo '</ul>';

    // Hesap özeti ve düzeltmeler
    echo '<h3>' . e(t('Hesap')) . '</h3><ul class="hesap-ozeti">';
    echo '<li>' . e(t('Ara toplam: %s', fiyat_yaz($h['brut']))) . '</li>';
    $duzeltmeler = adisyon_duzeltmeleri($a['id']);
    $odeme_var = aktif_odeme_sayisi($a['id']) > 0;
    $son_odeme = son_odeme_id($a['id']);
    foreach ($duzeltmeler as $d) {
        if ($d['iptal']) continue;
        echo '<li>' . e(duzeltme_metni($d));
        $kilitli = $d['kapsam'] === 'adisyon' ? $odeme_var : $son_odeme > (int)$d['son_odeme_id'];
        if ($kilitli) echo e(', ' . t('ödeme alındığı için kilitli'));
        elseif (yetki_var($d['kapsam'] === 'kalem' ? 'ikram' : 'duzeltme')) {
            echo ' ';
            masa_formu($dosya, 'duzeltme_iptal', t('Geri al'), $adisyon_gizli + array('duzeltme' => $d['id']), neden_alani('dneden-' . $d['id'], t('Geri alma nedeni')), 'dugme kucuk');
        }
        echo '</li>';
    }
    echo '<li><strong>' . e(t('Toplam: %s', fiyat_yaz($h['toplam']))) . '</strong></li>';
    echo '<li>' . e(t('Ödenen: %s', fiyat_yaz($h['odenen']))) . '</li>';
    echo '<li><strong>' . e(t('Kalan: %s', fiyat_yaz($h['kalan']))) . '</strong></li></ul>';
    if ($h['indirim'] > 0 || $h['ek_ucret'] > 0) echo '<p class="ipucu">' . e(t('Kalem fiyatları değişmez; indirim, ikram ve ek ücret ayrı satır olarak tutulur.')) . '</p>';

    if (yetki_var('duzeltme')) {
        echo '<details class="kutu"><summary>' . e(t('Hesabı düzelt: elle ayarla, indirim, ek ücret')) . '</summary>';
        echo '<p class="ipucu">' . e($odeme_var
            ? t('Ödeme başladığı için düzeltme yalnızca kalan bakiyeye uygulanır; alınan ödemeler değişmez. Yeni toplam, alınan ödemelerin altına inemez.')
            : t('Düzeltme bütün adisyona uygulanır. İlk ödeme alınınca kilitlenir.')) . '</p>';
        masa_formu($dosya, 'elle', t('Hesabı elle ayarla'), $adisyon_gizli,
            '<div class="alan alan-kisa"><label for="elle-deger">' . e(t('Yeni toplam tutar (şimdiki: %s)', fiyat_yaz($h['toplam']))) . '</label><input type="text" inputmode="decimal" id="elle-deger" name="yeni_toplam" required></div>'
            . neden_alani('elle-neden', t('Neden, isteğe bağlı (örneğin tanıdık, ikram); tutarı artırmak için zorunlu'), false, 120), 'dugme birincil');
        echo '<p class="ipucu">' . e(t('Elle ayarlamada tutar düşerse fark indirim, artarsa ek ücret olarak yazılır. Tutarı artırmak yalnızca yöneticiye açıktır ve neden yazmak zorunludur.')) . '</p>';
        masa_formu($dosya, 'indirim', t('İndirim uygula'), $adisyon_gizli,
            '<div class="alan alan-kisa"><label for="indirim-tur">' . e(t('İndirim türü')) . '</label><select id="indirim-tur" name="tur"><option value="yuzde">' . e(t('Yüzde')) . '</option><option value="tutar">' . e(t('Tutar')) . '</option></select></div>'
            . '<div class="alan alan-kisa"><label for="indirim-deger">' . e(t('Yüzde ya da tutar')) . '</label><input type="text" inputmode="decimal" id="indirim-deger" name="deger" required></div>'
            . neden_alani('indirim-neden', t('Neden, isteğe bağlı'), false, 120));
        if (oturum_kullanici()['rol'] === 'yonetici') {
            masa_formu($dosya, 'ek_ucret', t('Ek ücret ekle'), $adisyon_gizli,
                '<div class="alan alan-kisa"><label for="ek_ucret-deger">' . e(t('Ek ücret tutarı')) . '</label><input type="text" inputmode="decimal" id="ek_ucret-deger" name="deger" required></div>'
                . neden_alani('ek-neden', t('Neden, zorunlu (örneğin kırılan bardak, özel istek)'), true, 120));
            echo '<p class="ipucu">' . e(t('Ek ücret yalnızca yönetici tarafından ve neden yazılarak eklenebilir. Yazılım servis, kuver ya da masa ücretini hiçbir zaman kendiliğinden eklemez.')) . '</p>';
        }
        echo '</details>';
    }

    // Ödeme
    if (yetki_var('odeme') && $h['kalan'] > 0) {
        echo '<section aria-labelledby="b-odeme"><h3 id="b-odeme">' . e(t('Ödeme al')) . '</h3>';
        $kalem_acik = kalem_bazli_odeme_acik_mi($a['id']);
        $odenmemis = array_filter($kalemler, function ($k) { return $k['durum'] !== 'iptal' && $k['siparis_durum'] !== 'onay' && (int)$k['odenen_adet'] < (int)$k['adet']; });
        masa_formu($dosya, 'odeme_tamami', t('Kalanın tamamını öde (%s)', fiyat_yaz($h['kalan'])), $adisyon_gizli, yontem_secimi('tamami'), 'dugme birincil');
        $kisi = max(2, (int)$a['kisi_sayisi']);
        echo '<details class="kutu"><summary>' . e(t('Kalanı eşit böl')) . '</summary>';
        echo '<p class="ipucu">' . e(t('Her ödemede pay, o anki kalan bakiye üzerinden yeniden hesaplanır; kuruş farkını son ödeyen kapatır. %d kişi için kişi başı: %s', $kisi, fiyat_yaz(esit_pay($a['id'], $kisi)))) . '</p>';
        masa_formu($dosya, 'odeme_esit', t('Bir kişinin payını al'), $adisyon_gizli,
            '<div class="alan alan-kisa"><label for="esit-kisi">' . e(t('Kalan kaç kişiye bölünecek')) . '</label><input type="number" id="esit-kisi" name="kisi" min="1" max="50" value="' . $kisi . '"></div>' . yontem_secimi('esit'));
        echo '</details>';
        if ($kalem_acik && $odenmemis && modul_acik('kisi_numarasi')) {
            $kisiler = array();
            foreach ($odenmemis as $k) if ((int)$k['kisi'] > 0) $kisiler[(int)$k['kisi']] = true;
            ksort($kisiler);
            if ($kisiler) {
                echo '<details class="kutu"><summary>' . e(t('Kişiye göre öde')) . '</summary>';
                echo '<p class="ipucu">' . e(t('Seçilen kişiye yazılmış ve ödenmemiş bütün kalemler ödenir. Kişi belirtilmemiş kalemler masaya aittir.')) . '</p>';
                foreach (array_keys($kisiler) as $kn) {
                    $secim = array();
                    foreach ($odenmemis as $k) if ((int)$k['kisi'] === $kn) $secim[(int)$k['id']] = (int)$k['adet'] - (int)$k['odenen_adet'];
                    masa_formu($dosya, 'odeme_kisi', t('Kişi %d payını öde (%s)', $kn, fiyat_yaz(kalem_secimi_tutari($a['id'], $secim))), $adisyon_gizli + array('kisi' => $kn), yontem_secimi('kisi-' . $kn));
                }
                echo '</details>';
            }
        }
        if ($kalem_acik && $odenmemis) {
            echo '<details class="kutu"><summary>' . e(t('Kalem kalem öde')) . '</summary>';
            echo '<form method="post" action="' . e(bag($dosya)) . '" class="form" data-yerinde="evet">' . csrf_alan() . '<input type="hidden" name="adisyon" value="' . (int)$a['id'] . '">';
            echo '<fieldset><legend>' . e(t('Ödenecek adetler')) . '</legend>';
            foreach ($odenmemis as $k) {
                $kalan_adet = (int)$k['adet'] - (int)$k['odenen_adet'];
                echo '<div class="alan alan-kisa"><label for="ode-' . (int)$k['id'] . '">' . e(t('%s, ödenmemiş %d adet', siparis_kalem_metni(array_merge($k, array('adet' => $kalan_adet, 'notu' => ''))), $kalan_adet)) . '</label>'
                    . '<input type="number" id="ode-' . (int)$k['id'] . '" name="odenecek[' . (int)$k['id'] . ']" min="0" max="' . $kalan_adet . '" value="0"></div>';
            }
            echo '</fieldset>' . yontem_secimi('kalem');
            echo '<div class="dugmeler"><button type="submit" name="islem" value="odeme_kalem_hesapla" class="dugme">' . e(t('Tutarı hesapla')) . '</button>'
                . '<button type="submit" name="islem" value="odeme_kalem" class="dugme birincil">' . e(t('Seçilenleri öde')) . '</button></div></form></details>';
        } elseif (!$kalem_acik) {
            echo '<p class="ipucu">' . e(t('Bu hesaptan tutar bazlı ödeme alındığı için kalem kalem ödeme kapandı. Kalanın tamamı ya da eşit bölme kullanılabilir.')) . '</p>';
        }
        echo '<details class="kutu"><summary>' . e(t('Belirli bir tutar öde')) . '</summary>';
        echo '<p class="ipucu">' . e(t('Tutar bazlı kısmi ödeme alınınca, para hangi kaleme ait belli olmadığı için kalem kalem ödeme kapanır.')) . '</p>';
        masa_formu($dosya, 'odeme_tutar', t('Tutarı öde'), $adisyon_gizli,
            '<div class="alan alan-kisa"><label for="odeme-tutar">' . e(t('Tutar (en fazla %s)', fiyat_yaz($h['kalan']))) . '</label><input type="text" inputmode="decimal" id="odeme-tutar" name="tutar" required></div>'
            . yontem_secimi('tutar') . '<div class="alan"><label for="odeme-aciklama">' . e(t('Açıklama, isteğe bağlı')) . '</label><input type="text" id="odeme-aciklama" name="aciklama" maxlength="200"></div>');
        echo '</details></section>';
    }

    // Bahşiş: hesaba eklenmez, yalnızca kayıt
    if (yetki_var('bahsis')) {
        $bahsisler = tum_satirlar('SELECT b.*, g.ad_soyad AS garson_adi FROM bahsisler b LEFT JOIN kullanicilar g ON g.id = b.garson_id WHERE b.adisyon_id = ? ORDER BY b.id', array($a['id']));
        echo '<details class="kutu"><summary>' . e(t('Bahşiş kaydı (%d)', count(array_filter($bahsisler, function ($b) { return !$b['iptal']; })))) . '</summary>';
        echo '<p class="ipucu">' . e(t('Bahşiş hesaba hiçbir zaman eklenmez; yalnızca kayıt tutulur ve gün sonu raporunda garsonlara göre görünür.')) . '</p>';
        if ($bahsisler) {
            echo '<ul>';
            foreach ($bahsisler as $b) {
                $metin = t('%s, %s, %s', saat_yaz($b['tarih']), fiyat_yaz($b['tutar']), odeme_turleri()[$b['yontem']] ?? $b['yontem']);
                $metin .= ', ' . ($b['garson_adi'] ? $b['garson_adi'] : t('ortak'));
                if ($b['notu']) $metin .= ', ' . $b['notu'];
                if ($b['iptal']) $metin .= '. ' . t('Geri alındı.');
                echo '<li class="' . ($b['iptal'] ? 'iptal' : '') . '">' . e($metin);
                if (!$b['iptal']) { echo ' '; masa_formu($dosya, 'bahsis_iptal', t('Geri al'), $adisyon_gizli + array('bahsis' => $b['id']), '', 'dugme kucuk', t('Bahşiş kaydı geri alınsın mı?')); }
                echo '</li>';
            }
            echo '</ul>';
        }
        $g = '<div class="alan"><label for="bahsis-garson">' . e(t('Kimin için')) . '</label><select id="bahsis-garson" name="garson"><option value="0">' . e(t('Ortak, bütün personel')) . '</option>';
        $ben = oturum_kullanici();
        foreach (bahsis_alabilecekler() as $p) $g .= '<option value="' . (int)$p['id'] . '"' . sec((int)$ben['id'], (int)$p['id']) . '>' . e($p['ad_soyad']) . '</option>';
        $g .= '</select></div><div class="alan alan-kisa"><label for="bahsis-tutar">' . e(t('Bahşiş tutarı')) . '</label><input type="text" inputmode="decimal" id="bahsis-tutar" name="tutar" required></div>'
            . yontem_secimi('bahsis') . '<div class="alan"><label for="bahsis-not">' . e(t('Not, isteğe bağlı')) . '</label><input type="text" id="bahsis-not" name="notu" maxlength="200"></div>';
        masa_formu($dosya, 'bahsis', t('Bahşişi kaydet'), $adisyon_gizli, $g);
        echo '</details>';
    }

    // Ödemeler
    $odemeler = adisyon_odemeleri($a['id']);
    if ($odemeler) {
        echo '<h3>' . e(t('Alınan ödemeler')) . '</h3><ul>';
        foreach ($odemeler as $o) {
            $metin = t('%s, %s, %s, %s', saat_yaz($o['tarih']), fiyat_yaz($o['tutar']), odeme_turleri()[$o['yontem']] ?? $o['yontem'], odeme_tipleri()[$o['tip']] ?? $o['tip']);
            if ($o['aciklama']) $metin .= ', ' . $o['aciklama'];
            if ($o['personel_adi']) $metin .= ', ' . t('alan: %s', $o['personel_adi']);
            if ($o['iptal']) $metin .= '. ' . t('İptal edildi: %s', $o['iptal_nedeni']);
            echo '<li class="' . ($o['iptal'] ? 'iptal' : '') . '">' . e($metin);
            if (!$o['iptal'] && yetki_var('odeme_iptal')) {
                echo ' ';
                masa_formu($dosya, 'odeme_iptal', t('Ödemeyi iptal et'), $adisyon_gizli + array('odeme' => $o['id']), neden_alani('oneden-' . $o['id'], t('İptal nedeni, zorunlu')), 'dugme kucuk tehlike');
            }
            echo '</li>';
        }
        echo '</ul>';
    }
    echo '</section>';

    // Masa işlemleri
    echo '<section aria-labelledby="b-masa"><h2 id="b-masa">' . e(t('Masa işlemleri')) . '</h2><div class="dugmeler">';
    echo '<a class="dugme" href="' . e(bag('mekan/yazdir.php?tur=hesap&adisyon=' . (int)$a['id'])) . '" target="_blank" rel="noopener">' . e(t('Hesap fişini yazdır')) . '<span class="gorunmez"> ' . e(t('(yeni pencerede açılır)')) . '</span></a>';
    echo '</div>';
    if (yetki_var('masa_yonet')) {
        masa_formu($dosya, 'kisi', t('Kişi sayısını kaydet'), $adisyon_gizli,
            '<div class="alan alan-kisa"><label for="kisi-sayisi">' . e(t('Kişi sayısı')) . '</label><input type="number" id="kisi-sayisi" name="kisi" min="0" max="99" value="' . (int)$a['kisi_sayisi'] . '"></div>');
        $bos = array(); $dolu = array();
        foreach (tum_satirlar('SELECT * FROM masalar WHERE aktif = 1 AND id <> ? ORDER BY sira, ad', array($masa['id'])) as $m) {
            if (acik_adisyon($m['id'])) $dolu[] = $m; else $bos[] = $m;
        }
        if ($bos) {
            $s = '<div class="alan"><label for="tasi-hedef">' . e(t('Taşınacak boş masa')) . '</label><select id="tasi-hedef" name="hedef">';
            foreach ($bos as $m) $s .= '<option value="' . (int)$m['id'] . '">' . e($m['ad']) . '</option>';
            masa_formu($dosya, 'tasi', t('Masayı taşı'), $adisyon_gizli, $s . '</select></div>');
        }
        if ($dolu) {
            $s = '<div class="alan"><label for="birlestir-hedef">' . e(t('Birleştirilecek açık masa')) . '</label><select id="birlestir-hedef" name="hedef">';
            foreach ($dolu as $m) $s .= '<option value="' . (int)$m['id'] . '">' . e($m['ad']) . '</option>';
            masa_formu($dosya, 'birlestir', t('Bu masayı seçilen masayla birleştir'), $adisyon_gizli, $s . '</select></div>', 'dugme', t('Bu masanın siparişleri seçilen masanın hesabına aktarılsın mı?'));
        }
        if ($h['kalan'] <= 0.009) masa_formu($dosya, 'kapat', t('Hesabı kapat ve masayı boşalt'), $adisyon_gizli, '', 'dugme birincil');
        else echo '<p class="ipucu">' . e(t('Hesap, kalan tutar ödenince kapatılabilir.')) . '</p>';
    }
    echo '</section>';
}
panel_alt();
