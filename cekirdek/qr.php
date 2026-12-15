<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * QR kod üretici. Dış bir hizmete bağlanmaz, masa adresleri sunucunun dışına çıkmaz.
 * Bayt kipi, orta düzey hata düzeltme (M), sürüm 1-40. Çıktı SVG'dir.
 */

function qr_ecc_kod_sayisi() {
    return array(-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28);
}

function qr_blok_sayisi() {
    return array(-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49);
}

function qr_ham_modul($s) {
    $sonuc = (16 * $s + 128) * $s + 64;
    if ($s >= 2) {
        $hizalama = intdiv($s, 7) + 2;
        $sonuc -= (25 * $hizalama - 10) * $hizalama - 55;
        if ($s >= 7) $sonuc -= 36;
    }
    return $sonuc;
}

function qr_veri_kod_sayisi($s) {
    $e = qr_ecc_kod_sayisi();
    $b = qr_blok_sayisi();
    return intdiv(qr_ham_modul($s), 8) - $e[$s] * $b[$s];
}

function qr_carp($x, $y) {
    $z = 0;
    for ($i = 7; $i >= 0; $i--) {
        $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
        $z ^= (($y >> $i) & 1) * $x;
    }
    return $z;
}

function qr_rs_bolen($derece) {
    $sonuc = array_fill(0, $derece, 0);
    $sonuc[$derece - 1] = 1;
    $kok = 1;
    for ($i = 0; $i < $derece; $i++) {
        for ($j = 0; $j < $derece; $j++) {
            $sonuc[$j] = qr_carp($sonuc[$j], $kok);
            if ($j + 1 < $derece) $sonuc[$j] ^= $sonuc[$j + 1];
        }
        $kok = qr_carp($kok, 0x02);
    }
    return $sonuc;
}

function qr_rs_kalan($veri, $bolen) {
    $sonuc = array_fill(0, count($bolen), 0);
    foreach ($veri as $b) {
        $carpan = $b ^ array_shift($sonuc);
        $sonuc[] = 0;
        foreach ($bolen as $i => $k) $sonuc[$i] ^= qr_carp($k, $carpan);
    }
    return $sonuc;
}

// Metni QR matrisine çevirir. Dönen dizi [satır][sütun] => true (koyu) / false.
function qr_matris($metin) {
    $baytlar = array_values(unpack('C*', (string)$metin) ?: array());
    $uzunluk = count($baytlar);
    $surum = 0;
    for ($s = 1; $s <= 40; $s++) {
        $bitler = 4 + ($s <= 9 ? 8 : 16) + $uzunluk * 8;
        if ($bitler <= qr_veri_kod_sayisi($s) * 8) { $surum = $s; break; }
    }
    if (!$surum) return null;

    $bit = array();
    $ekle = function ($deger, $adet) use (&$bit) {
        for ($i = $adet - 1; $i >= 0; $i--) $bit[] = ($deger >> $i) & 1;
    };
    $ekle(0x4, 4);
    $ekle($uzunluk, $surum <= 9 ? 8 : 16);
    foreach ($baytlar as $b) $ekle($b, 8);
    $kapasite = qr_veri_kod_sayisi($surum) * 8;
    $ekle(0, min(4, $kapasite - count($bit)));
    $ekle(0, (8 - count($bit) % 8) % 8);
    for ($dolgu = 0xEC; count($bit) < $kapasite; $dolgu ^= 0xEC ^ 0x11) $ekle($dolgu, 8);
    $veri = array();
    for ($i = 0; $i < count($bit); $i += 8) {
        $d = 0;
        for ($j = 0; $j < 8; $j++) $d = ($d << 1) | $bit[$i + $j];
        $veri[] = $d;
    }

    // Hata düzeltme kodları ve araya serpme.
    $eccler = qr_ecc_kod_sayisi();
    $bloklar_s = qr_blok_sayisi();
    $blok_sayisi = $bloklar_s[$surum];
    $ecc_uz = $eccler[$surum];
    $ham = intdiv(qr_ham_modul($surum), 8);
    $kisa_blok = $blok_sayisi - $ham % $blok_sayisi;
    $kisa_uz = intdiv($ham, $blok_sayisi);
    $bolen = qr_rs_bolen($ecc_uz);
    $bloklar = array();
    $k = 0;
    for ($i = 0; $i < $blok_sayisi; $i++) {
        $parca = array_slice($veri, $k, $kisa_uz - $ecc_uz + ($i < $kisa_blok ? 0 : 1));
        $k += count($parca);
        $ecc = qr_rs_kalan($parca, $bolen);
        if ($i < $kisa_blok) $parca[] = 0;
        $bloklar[] = array_merge($parca, $ecc);
    }
    $kodlar = array();
    for ($i = 0; $i < count($bloklar[0]); $i++) {
        foreach ($bloklar as $j => $blok) {
            if ($i != $kisa_uz - $ecc_uz || $j >= $kisa_blok) $kodlar[] = $blok[$i];
        }
    }

    $boyut = $surum * 4 + 17;
    $m = array_fill(0, $boyut, array_fill(0, $boyut, false));
    $islev = $m;
    $koy = function ($x, $y, $koyu) use (&$m, &$islev) { $m[$y][$x] = $koyu; $islev[$y][$x] = true; };

    for ($i = 0; $i < $boyut; $i++) { $koy(6, $i, $i % 2 == 0); $koy($i, 6, $i % 2 == 0); }
    foreach (array(array(3, 3), array($boyut - 4, 3), array(3, $boyut - 4)) as $merkez) {
        for ($dy = -4; $dy <= 4; $dy++) for ($dx = -4; $dx <= 4; $dx++) {
            $x = $merkez[0] + $dx; $y = $merkez[1] + $dy;
            $uzak = max(abs($dx), abs($dy));
            if ($x >= 0 && $x < $boyut && $y >= 0 && $y < $boyut) $koy($x, $y, $uzak != 2 && $uzak != 4);
        }
    }
    $hiz = array();
    if ($surum > 1) {
        $adet = intdiv($surum, 7) + 2;
        $adim = intdiv($surum * 8 + $adet * 3 + 5, $adet * 4 - 4) * 2;
        $hiz = array(6);
        for ($p = $boyut - 7; count($hiz) < $adet; $p -= $adim) array_splice($hiz, 1, 0, array($p));
    }
    $n = count($hiz);
    for ($i = 0; $i < $n; $i++) for ($j = 0; $j < $n; $j++) {
        if (($i == 0 && $j == 0) || ($i == 0 && $j == $n - 1) || ($i == $n - 1 && $j == 0)) continue;
        for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++) $koy($hiz[$i] + $dx, $hiz[$j] + $dy, max(abs($dx), abs($dy)) != 1);
    }
    $bicim = function ($maske) use (&$koy, $boyut) {
        $veri = (0 << 3) | $maske; // M düzeyinin biçim bitleri 00
        $kalan = $veri;
        for ($i = 0; $i < 10; $i++) $kalan = ($kalan << 1) ^ (($kalan >> 9) * 0x537);
        $b = (($veri << 10) | $kalan) ^ 0x5412;
        $g = function ($i) use ($b) { return (($b >> $i) & 1) != 0; };
        for ($i = 0; $i <= 5; $i++) $koy(8, $i, $g($i));
        $koy(8, 7, $g(6)); $koy(8, 8, $g(7)); $koy(7, 8, $g(8));
        for ($i = 9; $i < 15; $i++) $koy(14 - $i, 8, $g($i));
        for ($i = 0; $i < 8; $i++) $koy($boyut - 1 - $i, 8, $g($i));
        for ($i = 8; $i < 15; $i++) $koy(8, $boyut - 15 + $i, $g($i));
        $koy(8, $boyut - 8, true);
    };
    $bicim(0);
    if ($surum >= 7) {
        $kalan = $surum;
        for ($i = 0; $i < 12; $i++) $kalan = ($kalan << 1) ^ (($kalan >> 11) * 0x1F25);
        $b = ($surum << 12) | $kalan;
        for ($i = 0; $i < 18; $i++) {
            $d = (($b >> $i) & 1) != 0;
            $a = $boyut - 11 + $i % 3; $c = intdiv($i, 3);
            $koy($a, $c, $d); $koy($c, $a, $d);
        }
    }

    $i = 0;
    $toplam_bit = count($kodlar) * 8;
    for ($sag = $boyut - 1; $sag >= 1; $sag -= 2) {
        if ($sag == 6) $sag = 5;
        for ($dik = 0; $dik < $boyut; $dik++) for ($j = 0; $j < 2; $j++) {
            $x = $sag - $j;
            $yukari = (($sag + 1) & 2) == 0;
            $y = $yukari ? $boyut - 1 - $dik : $dik;
            if (!$islev[$y][$x] && $i < $toplam_bit) {
                $m[$y][$x] = (($kodlar[$i >> 3] >> (7 - ($i & 7))) & 1) != 0;
                $i++;
            }
        }
    }

    $maskele = function ($maske) use (&$m, &$islev, $boyut) {
        for ($y = 0; $y < $boyut; $y++) for ($x = 0; $x < $boyut; $x++) {
            switch ($maske) {
                case 0: $ters = ($x + $y) % 2 == 0; break;
                case 1: $ters = $y % 2 == 0; break;
                case 2: $ters = $x % 3 == 0; break;
                case 3: $ters = ($x + $y) % 3 == 0; break;
                case 4: $ters = (intdiv($x, 3) + intdiv($y, 2)) % 2 == 0; break;
                case 5: $ters = $x * $y % 2 + $x * $y % 3 == 0; break;
                case 6: $ters = ($x * $y % 2 + $x * $y % 3) % 2 == 0; break;
                default: $ters = (($x + $y) % 2 + $x * $y % 3) % 2 == 0;
            }
            if ($ters && !$islev[$y][$x]) $m[$y][$x] = !$m[$y][$x];
        }
    };
    $en_iyi = 0; $en_az = PHP_INT_MAX;
    for ($maske = 0; $maske < 8; $maske++) {
        $maskele($maske);
        $bicim($maske);
        $ceza = qr_ceza($m, $boyut);
        if ($ceza < $en_az) { $en_az = $ceza; $en_iyi = $maske; }
        $maskele($maske);
    }
    $maskele($en_iyi);
    $bicim($en_iyi);
    return $m;
}

// Maske seçimi için standarttaki ceza kuralları.
function qr_ceza($m, $boyut) {
    $ceza = 0;
    $koyu = 0;
    $desen1 = array(1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 0);
    $desen2 = array(0, 0, 0, 0, 1, 0, 1, 1, 1, 0, 1);
    for ($yon = 0; $yon < 2; $yon++) {
        for ($a = 0; $a < $boyut; $a++) {
            $dizi = array();
            for ($b = 0; $b < $boyut; $b++) $dizi[] = $yon ? ($m[$b][$a] ? 1 : 0) : ($m[$a][$b] ? 1 : 0);
            $seri = 1;
            for ($b = 1; $b <= $boyut; $b++) {
                if ($b < $boyut && $dizi[$b] === $dizi[$b - 1]) { $seri++; continue; }
                if ($seri >= 5) $ceza += 3 + ($seri - 5);
                $seri = 1;
            }
            for ($b = 0; $b + 11 <= $boyut; $b++) {
                $parca = array_slice($dizi, $b, 11);
                if ($parca === $desen1 || $parca === $desen2) $ceza += 40;
            }
        }
    }
    for ($y = 0; $y < $boyut; $y++) for ($x = 0; $x < $boyut; $x++) {
        if ($m[$y][$x]) $koyu++;
        if ($x < $boyut - 1 && $y < $boyut - 1) {
            $r = $m[$y][$x];
            if ($r === $m[$y][$x + 1] && $r === $m[$y + 1][$x] && $r === $m[$y + 1][$x + 1]) $ceza += 3;
        }
    }
    $toplam = $boyut * $boyut;
    $k = intdiv(abs($koyu * 20 - $toplam * 10) + $toplam - 1, $toplam) - 1;
    return $ceza + max(0, $k) * 10;
}

// SVG çıktısı. Erişilebilir ad verilir; görsel taramaya yöneliktir.
function qr_svg($metin, $etiket = '', $kenar = 4) {
    $m = qr_matris($metin);
    if (!$m) return '';
    $boyut = count($m);
    $tum = $boyut + $kenar * 2;
    $yol = '';
    for ($y = 0; $y < $boyut; $y++) for ($x = 0; $x < $boyut; $x++) {
        if ($m[$y][$x]) $yol .= 'M' . ($x + $kenar) . ',' . ($y + $kenar) . 'h1v1h-1z';
    }
    $ad = $etiket !== '' ? ' role="img" aria-label="' . e($etiket) . '"' : ' aria-hidden="true" focusable="false"';
    return '<svg xmlns="http://www.w3.org/2000/svg" class="qr" viewBox="0 0 ' . $tum . ' ' . $tum . '" shape-rendering="crispEdges"' . $ad . '>'
        . '<rect width="100%" height="100%" fill="#fff"/><path fill="#000" d="' . $yol . '"/></svg>';
}
