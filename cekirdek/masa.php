<?php
// Masadaki misafirin oturumu ve sepeti.
// QR kodu okutan misafirin tarayıcısı o masaya bağlanır. Hesap kapanınca bağ kopar;
// böylece dün akşam kodu okutmuş biri bugünkü misafirlerin hesabına sipariş ekleyemez.

// QR sipariş açık mı. Masa yalnızca garson açınca siparişe açılır; "kodu okutan herkes sipariş verir" kipi yoktur.
function qr_kipi() {
    return modul_acik('qr_siparis') ? 'masa_acik' : 'kapali';
}

/*
 * Masa güvenlik kipi (ayarlarda seçilir):
 *  yok: garsonun açtığı masada sabit QR'ı okutan misafir doğrudan hesaba bağlanır.
 *  pin: sabit QR'ı okutan misafir, garsonun söylediği 4 haneli masa kodunu girer (varsayılan).
 *  fis: misafir, garsonun masayı açınca verdiği oturum QR fişini okutur. Sabit QR yalnızca menüyü gösterir.
 * Oturum QR'ı her kipte geçerlidir: tek kullanımlık değildir, masadaki bütün telefonlar okutabilir,
 * hesap kapanınca hepsiyle birlikte geçersiz olur.
 */
function qr_guvenlik() {
    $k = ayar('qr_guvenlik', 'pin');
    return in_array($k, array('yok', 'pin', 'fis'), true) ? $k : 'pin';
}

function qr_guvenlik_kipleri() {
    return array(
        'yok' => t('PIN yok: garsonun açtığı masada sabit QR kodu okutan sipariş verebilir'),
        'pin' => t('Sabit QR ve 4 haneli masa PIN\'i: misafir, garsonun söylediği kodu girer (önerilen)'),
        'fis' => t('Oturuma özel QR fişi: misafir, masa açılınca verilen fişteki QR kodu okutur')
    );
}

// Misafir siparişleri garson onayına düşsün mü: yok, ilk (her telefonun ilk siparişi), hepsi.
function qr_onay_kipi() {
    $k = ayar('qr_onay', 'ilk');
    return in_array($k, array('yok', 'ilk', 'hepsi'), true) ? $k : 'ilk';
}

function qr_onay_kipleri() {
    return array(
        'ilk' => t('Her telefondan gelen ilk sipariş garson onayından sonra mutfağa gider (önerilen)'),
        'hepsi' => t('Bütün QR siparişleri garson onayından sonra mutfağa gider'),
        'yok' => t('Onay beklenmez, siparişler doğrudan mutfağa gider')
    );
}

function qr_pin_acik() {
    return qr_guvenlik() === 'pin';
}

// Garsonun ekranında ve fişte gösterilen oturum QR adresi.
function oturum_qr_adresi($masa, $adisyon) {
    return tam_rota('masa', array('k' => $masa['kod'], 'o' => $adisyon['qr_anahtar']));
}

// Ekran okuyucunun rakam rakam okuması için PIN araya boşluk konarak yazılır: "4 7 1 2"
function pin_okunur($pin) {
    return implode(' ', str_split((string)$pin));
}

// QR kodu okutulunca çağrılır. $anahtar, oturum QR'ından gelen anahtardır (sabit QR'da boş).
function masa_oturumu_baslat($masa, $anahtar = '') {
    $ayni = isset($_SESSION['masa']['id']) && (int)$_SESSION['masa']['id'] === (int)$masa['id'];
    $acik = siparis_acik_mi() ? acik_adisyon($masa['id']) : null;
    $bagli = 0;
    $anahtar_gecerli = false;
    if ($acik) {
        if ($anahtar !== '' && !empty($acik['qr_anahtar']) && hash_equals((string)$acik['qr_anahtar'], (string)$anahtar)) {
            $bagli = (int)$acik['id'];
            $anahtar_gecerli = true;
        } elseif (qr_guvenlik() === 'yok') {
            $bagli = (int)$acik['id'];
        } elseif ($ayni && (int)$_SESSION['masa']['adisyon'] === (int)$acik['id']) {
            // Daha önce PIN girmiş ya da fişi okutmuş misafir aynı hesaba bağlı kalır.
            $bagli = (int)$acik['id'];
        }
    }
    $_SESSION['masa'] = array('id' => (int)$masa['id'], 'adisyon' => $bagli, 'zaman' => time(),
                              'kod' => $ayni && !empty($_SESSION['masa']['kod']) ? $_SESSION['masa']['kod'] : bin2hex(random_bytes(12)));
    if (!$ayni) $_SESSION['sepet'] = array();
    return $anahtar === '' || $anahtar_gecerli;
}

function masa_oturumu_bitir() {
    unset($_SESSION['masa'], $_SESSION['sepet']);
}

// Geçerli masa oturumu: ['masa' => satır, 'adisyon' => id ya da 0, 'kod' => oturum kodu, 'pin_gerek' => bool, 'fis_gerek' => bool]
function masa_oturumu() {
    static $sonuc = false;
    if ($sonuc !== false) return $sonuc;
    $sonuc = null;
    if (empty($_SESSION['masa']) || !is_array($_SESSION['masa'])) return null;
    $o = $_SESSION['masa'];
    $masa = masa_getir($o['id']);
    $saat = max(1, min(24, (int)ayar('qr_oturum_saat', '4')));
    if (!$masa || !$masa['aktif'] || time() - (int)$o['zaman'] > $saat * 3600) { masa_oturumu_bitir(); return null; }
    $acik = acik_adisyon($masa['id']);
    $pin_gerek = false;
    $fis_gerek = false;
    if ($o['adisyon']) {
        if (!$acik || (int)$acik['id'] !== (int)$o['adisyon']) {
            // Hesap kapandı ya da masa taşındı/birleşti: oturum biter, oturum QR'ı da geçersizdir.
            masa_oturumu_bitir();
            kutu_bildir(t('Masanın hesabı kapandı. Yeniden sipariş vermek için masadaki QR kodu tekrar okut.'));
            return null;
        }
    } elseif ($acik && qr_kipi() !== 'kapali') {
        $kip = qr_guvenlik();
        if ($kip === 'pin') $pin_gerek = true;
        elseif ($kip === 'fis') $fis_gerek = true;
        elseif (time() - (int)$o['zaman'] < 20 * 60) $_SESSION['masa']['adisyon'] = (int)$acik['id'];
    }
    $sonuc = array('masa' => $masa, 'adisyon' => (int)$_SESSION['masa']['adisyon'], 'kod' => $o['kod'], 'pin_gerek' => $pin_gerek, 'fis_gerek' => $fis_gerek);
    return $sonuc;
}

// Misafirin girdiği masa PIN'ini dener. Başarılıysa hesaba bağlar. Yalnızca PIN kipinde çalışır.
function masa_pin_dene($pin) {
    $o = masa_oturumu();
    if (!$o) return t('Bu işlem için masadaki QR kodu okutman gerekiyor.');
    if (qr_guvenlik() !== 'pin') return t('Bu restoranda masa kodu kullanılmıyor.');
    $acik = acik_adisyon($o['masa']['id']);
    if (!$acik) return t('Masanız henüz açılmadı, sipariş için lütfen garsonunuzu bekleyin.');
    $a1 = 'pin:' . $o['kod'];
    $a2 = 'pin-masa:' . $o['masa']['id'];
    $a3 = 'pin-ip:' . ip_adresi();
    if (sinir_asildi($a1, 5, 600) || sinir_asildi($a2, 15, 600) || sinir_asildi($a3, 20, 600)) return t('Çok fazla yanlış deneme yapıldı. Lütfen garsona haber ver.');
    $pin = preg_replace('/[^0-9]/', '', (string)$pin);
    if (strlen($pin) !== 4 || empty($acik['pin']) || !hash_equals((string)$acik['pin'], $pin)) {
        sinir_kaydet($a1);
        sinir_kaydet($a2);
        sinir_kaydet($a3);
        return t('Masa kodu yanlış. Kodu garsonumuza sorabilirsin.');
    }
    $_SESSION['masa']['adisyon'] = (int)$acik['id'];
    $_SESSION['masa']['zaman'] = time();
    return '';
}

// Misafir şu an sipariş verebilir mi? Veremiyorsa nedenini döndürür.
function masa_siparis_engeli($oturum) {
    if (!$oturum) return t('Sipariş vermek için masadaki QR kodu okut.');
    if (guncelleme_gerekli_mi() || ayar_acik('bakim_modu')) return t('Şu anda sipariş alınamıyor. Lütfen garsona haber ver.');
    $kip = qr_kipi();
    if (!siparis_acik_mi()) return t('Bu restoranda QR menüden sipariş alınmıyor. Siparişini garsonumuza verebilirsin.');
    if ($kip === 'kapali') return modul_acik('garson_cagri') ? t('Siparişlerinizi garsonumuz alacak. Garson çağır düğmesini kullanabilirsin.') : t('Siparişlerinizi garsonumuz alacak.');
    if (!empty($oturum['pin_gerek'])) return t('Sipariş verebilmek için garsonumuzun söyleyeceği 4 haneli masa kodunu gir.');
    if (!empty($oturum['fis_gerek'])) return t('Sipariş verebilmek için garsonumuzun verdiği fişteki QR kodu okut.');
    if (!$oturum['adisyon'] && $kip === 'masa_acik') {
        if (acik_adisyon($oturum['masa']['id'])) return t('Masa açıldı. Sipariş verebilmek için masadaki QR kodu yeniden okut.');
        return t('Masanız henüz açılmadı, sipariş için lütfen garsonunuzu bekleyin.');
    }
    if (!restoran_acik_mi()) return t('Şu anda mutfağımız kapalı.');
    return '';
}

/*
 * Garson çağırma ve hesap isteme kuralı. İkisi de ayarlardan ayrı ayrı kapatılabilir (garson_cagri, hesap_iste).
 * Siparişli kullanımda, misafir QR'dan sipariş verebiliyorsa açılmamış masada (açık adisyon yok) çağrı kapalıdır;
 * böylece masadan uzakta QR fotoğrafıyla çağrı yağdırılamaz. "Açılmamış masada garson çağrılabilsin" açıksa,
 * misafir QR'dan sipariş veremiyorsa ya da site sadece QR menü olarak çalışıyorsa çağrı yapılabilir; ancak
 * açılmamış masada masa başına 5 dakikada en fazla 1 çağrı kabul edilir.
 */
function masa_cagri_acik_mi($tur) {
    return $tur === 'hesap' ? modul_acik('hesap_iste') : modul_acik('garson_cagri');
}

function masa_cagri_engeli($masa, $tur = 'garson') {
    if (!masa_cagri_acik_mi($tur)) return t('Bu restoranda bu özellik kullanılmıyor.');
    if (!siparis_acik_mi()) return '';
    if (acik_adisyon($masa['id'])) return '';
    if ($tur === 'hesap') return t('Masanızda açık bir hesap görünmüyor. Garsonumuza haber verebilirsin.');
    if (qr_kipi() === 'masa_acik' && !ayar_acik('acilmamis_masada_cagri', '0')) return t('Masanız henüz açılmadı, sipariş için lütfen garsonunuzu bekleyin.');
    return '';
}

function masa_cagri_siniri_var_mi($masa) {
    return !siparis_acik_mi() || !acik_adisyon($masa['id']);
}

// Bu siparişin garson onayına düşmesi gerekiyor mu?
function qr_onay_gerekli_mi($oturum) {
    $kip = qr_onay_kipi();
    if ($kip === 'hepsi') return true;
    if ($kip === 'yok') return false;
    if (!$oturum['adisyon']) return true;
    $onceki = tek_deger("SELECT COUNT(*) FROM siparisler WHERE adisyon_id = ? AND oturum_kodu = ? AND durum NOT IN ('onay', 'iptal')",
        array($oturum['adisyon'], $oturum['kod']));
    return (int)$onceki === 0;
}

// PIN formu: menü ve sepet sayfalarında, PIN gerekiyorsa görünür.
function masa_pin_formu_bas($oturum) {
    if (!$oturum || empty($oturum['pin_gerek']) || qr_kipi() === 'kapali') return;
    ?>
<form method="post" action="<?php echo e(yol_bagi('masa-islem')); ?>" class="form kutu pin-formu" data-yerinde="evet" data-yenile="evet">
  <?php echo csrf_alan(); ?>
  <input type="hidden" name="islem" value="pin">
  <div class="alan alan-kisa">
    <label for="masa-pin"><?php echo e(t('Masa kodu, 4 hane')); ?></label>
    <input id="masa-pin" name="pin" type="text" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off" required aria-describedby="masa-pin-ipucu">
    <p class="ipucu" id="masa-pin-ipucu"><?php echo e(t('Kodu masanı açan garsonumuz söyler. Bu kod, masana başkasının uzaktan sipariş vermesini önler.')); ?></p>
  </div>
  <button type="submit" class="dugme birincil"><?php echo e(t('Kodu gönder')); ?></button>
</form>
<?php
}

// Şu an çalışma saatleri içinde miyiz?
function restoran_acik_mi() {
    if (!ayar_acik('saat_disi_siparis_engeli', '1')) return true;
    $simdi = yerel_zaman();
    $bugun = $simdi->format('Y-m-d');
    $saat = $simdi->format('H:i');
    $g = gunun_saatleri($bugun);
    if (!empty($g['acik']) && saat_araliginda($saat, $g['ac'], $g['kapa'])) return true;
    // Gece yarısını aşan dünkü çalışma saatleri.
    $dun = (clone $simdi)->modify('-1 day')->format('Y-m-d');
    $d = gunun_saatleri($dun);
    return !empty($d['acik']) && $d['kapa'] <= $d['ac'] && $saat < $d['kapa'];
}

function sepet() {
    return isset($_SESSION['sepet']) && is_array($_SESSION['sepet']) ? $_SESSION['sepet'] : array();
}

function sepet_adet() {
    $n = 0;
    foreach (sepet() as $s) $n += (int)$s['adet'];
    return $n;
}

// Sepetteki satırları menüyle eşleştirip fiyatlarıyla döndürür; menüden kalkan satırlar düşer.
function sepet_ayrintili() {
    $sonuc = array();
    $toplam = 0;
    foreach (sepet() as $anahtar => $s) {
        $u = urun_getir($s['urun']);
        if (!$u) continue;
        $porsiyon = null;
        foreach ($u['porsiyonlar'] as $p) if ((int)$p['id'] === (int)$s['porsiyon']) $porsiyon = $p;
        if (!$porsiyon) continue;
        $secim = secenek_secimini_coz($u, $s['secenek']);
        if (!is_array($secim)) continue;
        $fiyat = (float)$porsiyon['fiyat'] + $secim['ek'];
        $secenek_ad = $secim['metin'] !== '' ? array($secim['metin']) : array();
        $satir = array('anahtar' => $anahtar, 'urun' => $u, 'porsiyon' => $porsiyon, 'secenekler' => $secenek_ad,
                       'adet' => (int)$s['adet'], 'not' => $s['not'], 'birim' => $fiyat, 'tutar' => $fiyat * (int)$s['adet'],
                       'engel' => urun_siparis_engeli($u));
        $toplam += $satir['tutar'];
        $sonuc[] = $satir;
    }
    return array('satirlar' => $sonuc, 'toplam' => $toplam);
}

function sepete_ekle($urun_id, $porsiyon_id, $secenekler, $adet, $not) {
    $u = urun_getir($urun_id);
    $engel = urun_siparis_engeli($u);
    if ($engel) return $engel;
    $porsiyon = null;
    foreach ($u['porsiyonlar'] as $p) if ((int)$p['id'] === (int)$porsiyon_id) $porsiyon = $p;
    if (!$porsiyon) {
        // Porsiyon gönderilmediyse ve tek porsiyon varsa o seçilir; başka ürünün porsiyonu gönderildiyse reddedilir.
        if ((int)$porsiyon_id <= 0 && count($u['porsiyonlar']) === 1) $porsiyon = $u['porsiyonlar'][0];
        else return t('%s için bir porsiyon seç.', cift($u, 'ad'));
    }
    $gecerli = array();
    foreach ((array)$secenekler as $sid) if (is_scalar($sid) && ctype_digit((string)$sid)) $gecerli[] = (int)$sid;
    $gecerli = array_values(array_unique($gecerli));
    sort($gecerli);
    if (count($gecerli) > 40) return t('Çok fazla seçenek seçildi.');
    $secim = secenek_secimini_coz($u, $gecerli);
    if (!is_array($secim)) return $secim;
    $adet = max(1, min(20, (int)$adet));
    $not = trim(mb_substr(str_replace(array("\r", "\n"), ' ', (string)$not), 0, 200));
    $sepet = sepet();
    if (count($sepet) >= 30) return t('Sepette en fazla 30 farklı satır olabilir.');
    $anahtar = substr(sha1($u['id'] . '|' . $porsiyon['id'] . '|' . implode(',', $gecerli) . '|' . $not), 0, 16);
    if (isset($sepet[$anahtar])) $sepet[$anahtar]['adet'] = min(20, $sepet[$anahtar]['adet'] + $adet);
    else $sepet[$anahtar] = array('urun' => (int)$u['id'], 'porsiyon' => (int)$porsiyon['id'], 'secenek' => $gecerli, 'adet' => $adet, 'not' => $not);
    $_SESSION['sepet'] = $sepet;
    return '';
}

// Ekranlarda geçen süre: "3 dakika önce"
function gecen_sure($utc) {
    $fark = max(0, time() - strtotime($utc . ' UTC'));
    if ($fark < 60) return t('az önce');
    if ($fark < 3600) return t('%d dakika önce', intdiv($fark, 60));
    return t('%d saat %d dakika önce', intdiv($fark, 3600), intdiv($fark % 3600, 60));
}

/*
 * Misafirin kendi siparişlerinin durumu. Yalnızca bu QR oturumunun (oturum_kodu) siparişleri gelir;
 * başka masanın ya da aynı masadaki başka telefonun siparişi görünmez.
 * bitti: tüm kalemler servis edildi ya da iptal edildi; yoklama durur.
 */
function misafir_siparis_durumu($oturum) {
    $sonuc = array('damga' => canli_damga(), 'siparisler' => array(), 'bitti' => true);
    if (!$oturum || !$oturum['adisyon']) return $sonuc;
    $siparisler = tum_satirlar('SELECT * FROM siparisler WHERE adisyon_id = ? AND oturum_kodu = ? ORDER BY id', array($oturum['adisyon'], $oturum['kod']));
    if (!$siparisler) return $sonuc;
    $durumlar = siparis_durumlari();
    foreach ($siparisler as $s) {
        $kalemler = tum_satirlar('SELECT * FROM siparis_kalemleri WHERE siparis_id = ? ORDER BY id', array($s['id']));
        if ($s['durum'] === 'onay') $ozet = $durumlar['onay'];
        elseif ($s['durum'] === 'iptal') $ozet = $durumlar['iptal'];
        else $ozet = istasyon_ozeti($kalemler) ?: $durumlar['iptal'];
        $liste = array();
        foreach ($kalemler as $k) {
            $liste[] = array('id' => (int)$k['id'], 'metin' => siparis_kalem_metni($k, true), 'durum' => $k['durum']);
            if ($s['durum'] !== 'iptal' && !in_array($k['durum'], array('teslim', 'iptal'), true)) $sonuc['bitti'] = false;
        }
        $sonuc['siparisler'][] = array('id' => (int)$s['id'], 'saat' => saat_yaz($s['tarih']), 'durum' => $s['durum'], 'ozet' => $ozet, 'kalemler' => $liste);
    }
    return $sonuc;
}
