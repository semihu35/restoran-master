<?php
// Saat yönetimi. Veri tabanı UTC tutar, ekranda yerel saat gösterilir.
// Saat dilimi tablosu eksik sunucular için panelden elle saat girilebilir.

function saat_kaydirmasi() {
    static $dakika = null;
    if ($dakika !== null) return $dakika;
    if (ayar('saat_yontemi', 'dilim') === 'elle') {
        $dakika = (int)ayar('saat_farki_dakika', '180');
        return $dakika;
    }
    try {
        $bolge = new DateTimeZone(ayar('zaman_dilimi', 'Europe/Istanbul'));
        $dakika = (int)($bolge->getOffset(new DateTime('now', new DateTimeZone('UTC'))) / 60);
    } catch (Exception $ex) {
        $dakika = (int)ayar('saat_farki_dakika', '180');
    }
    return $dakika;
}

// UTC zamanı yerel zamana çevirir. Dönen nesnenin saat dilimi etiketi UTC'dir ama değeri yereldir.
function yerel_zaman($utc = 'now') {
    try {
        $zaman = new DateTime((string)$utc, new DateTimeZone('UTC'));
    } catch (Exception $ex) {
        $zaman = new DateTime('now', new DateTimeZone('UTC'));
    }
    $zaman->modify(sprintf('%+d minutes', saat_kaydirmasi()));
    return $zaman;
}

// Yerel tarih ve saati UTC'ye çevirir (veri tabanına yazmak için).
function yerelden_utc($yerel) {
    $z = new DateTime($yerel, new DateTimeZone('UTC'));
    $z->modify(sprintf('%+d minutes', -saat_kaydirmasi()));
    return $z->format('Y-m-d H:i:s');
}

function bugun() {
    return yerel_zaman()->format('Y-m-d');
}

function tarih_yaz($utc) {
    if (!$utc) return '';
    return yerel_zaman($utc)->format('d.m.Y H:i');
}

function saat_yaz($utc) {
    if (!$utc) return '';
    return yerel_zaman($utc)->format('H:i');
}

// Yerel bir tarihi (Y-m-d) okunur yazar: 14 Aralık 2026, Pazartesi
function gun_yaz($tarih) {
    $z = DateTime::createFromFormat('!Y-m-d', (string)$tarih, new DateTimeZone('UTC'));
    if (!$z) return (string)$tarih;
    $aylar = ay_adlari();
    $gunler = gun_adlari();
    if (aktif_dil() === 'en') return $gunler[(int)$z->format('N')] . ', ' . $aylar[(int)$z->format('n')] . ' ' . $z->format('j') . ', ' . $z->format('Y');
    return $z->format('j') . ' ' . $aylar[(int)$z->format('n')] . ' ' . $z->format('Y') . ', ' . $gunler[(int)$z->format('N')];
}

function tarih_gecerli($tarih) {
    $z = DateTime::createFromFormat('!Y-m-d', (string)$tarih);
    return $z && $z->format('Y-m-d') === $tarih;
}

function saat_gecerli($saat) {
    return is_string($saat) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $saat);
}

function saat_farkini_hesapla($gun, $ay, $yil, $saat, $dakika) {
    $gun = (int)$gun; $ay = (int)$ay; $yil = (int)$yil; $saat = (int)$saat; $dakika = (int)$dakika;
    if ($ay < 1 || $ay > 12 || $gun < 1 || $gun > 31 || $yil < 2024 || $yil > 2100) return null;
    if ($saat < 0 || $saat > 23 || $dakika < 0 || $dakika > 59) return null;
    $girilen = new DateTime(sprintf('%04d-%02d-%02d %02d:%02d:00', $yil, $ay, $gun, $saat, $dakika), new DateTimeZone('UTC'));
    $fark = (int)round(($girilen->getTimestamp() - time()) / 60);
    $fark = (int)(round($fark / 15) * 15);
    if ($fark < -14 * 60 || $fark > 14 * 60) return null;
    return $fark;
}

// Çalışma saatleri. Gün numarası 1 pazartesi, 7 pazar.
function calisma_saatleri() {
    $kayit = json_decode((string)ayar('calisma_saatleri'), true);
    $liste = array();
    for ($g = 1; $g <= 7; $g++) {
        $s = isset($kayit[$g]) && is_array($kayit[$g]) ? $kayit[$g] : array();
        $liste[$g] = array(
            'acik' => !empty($s['acik']),
            'ac' => isset($s['ac']) && saat_gecerli($s['ac']) ? $s['ac'] : '12:00',
            'kapa' => isset($s['kapa']) && saat_gecerli($s['kapa']) ? $s['kapa'] : '23:00'
        );
    }
    return $liste;
}

function kapali_gun_mu($tarih) {
    return (bool)tek_satir('SELECT id FROM kapali_gunler WHERE tarih = ?', array($tarih));
}

// Bugünün çalışma bilgisi: kapalı mı, açılış ve kapanış saatleri.
function gunun_saatleri($tarih) {
    $z = DateTime::createFromFormat('!Y-m-d', $tarih);
    $saatler = calisma_saatleri();
    $g = $saatler[(int)$z->format('N')];
    $kapali = tek_satir('SELECT aciklama_tr, aciklama_en FROM kapali_gunler WHERE tarih = ?', array($tarih));
    if ($kapali) return array('acik' => false, 'neden' => cift($kapali, 'aciklama'));
    return array('acik' => $g['acik'], 'ac' => $g['ac'], 'kapa' => $g['kapa'], 'neden' => '');
}

// Şu anki yerel saat, verilen aralığın içinde mi? Gece yarısını aşan aralıklar desteklenir.
function saat_araliginda($simdi, $bas, $bit) {
    if ($bas === $bit) return true;
    if ($bas < $bit) return $simdi >= $bas && $simdi < $bit;
    return $simdi >= $bas || $simdi < $bit;
}

// Yerel bir günün (ya da gün aralığının) UTC başlangıç ve bitişi: raporlar ve günlük özetler için.
function gun_utc_araligi($bas_tarih, $bit_tarih = null) {
    if ($bit_tarih === null) $bit_tarih = $bas_tarih;
    $son = new DateTime($bit_tarih . ' 00:00:00', new DateTimeZone('UTC'));
    $son->modify('+1 day');
    return array(yerelden_utc($bas_tarih . ' 00:00:00'), yerelden_utc($son->format('Y-m-d H:i:s')));
}
