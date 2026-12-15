<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Menünün dışa ve içe aktarımı (CSV ve JSON). CSV, Excel'de Türkçe karakterler bozulmasın diye BOM ile
 * yazılır; = + - @ ile başlayan hücrelerin önüne kesme işareti konur (CSV formül enjeksiyonuna karşı).
 *
 * Görseller dosyaya gömülmez, yalnızca adları yazılır (urun-xxxxxxxxxxxx.jpg). İçe aktarırken ad, yukleme
 * klasöründe gerçekten varsa ve adı bu yazılımın verdiği biçimdeyse kullanılır; böylece aynı sitede yedekten
 * geri yüklerken görseller korunur, başka sitenin dosya adı ya da kötü niyetli bir yol işe yaramaz.
 *
 * CSV'de seçenek grupları "secenekler" sütununda yazılır. Gruplar | ile ayrılır, her grup:
 *   Grup adı {tür;en az;en çok}: seçenek=ek fiyat, seçenek=ek fiyat
 * tür: sec (seçim), ekle (ekstra), cikar (çıkarılacak malzeme). En çok 0 ise sınırsızdır. Süslü parantez
 * yazılmazsa grup "ekle, 0, 0" sayılır. İki nokta hiç yoksa eski biçim (a=5; b=0) tek "Ekstralar" grubu olur.
 */

function csv_hucre_guvenli($deger) {
    $deger = (string)$deger;
    // Düz sayılar (eksi tutarlar dahil) formül sayılmaz, olduğu gibi kalır.
    if (preg_match('/^-?\d+([.,]\d+)?$/', $deger)) return $deger;
    if ($deger !== '' && strpbrk($deger[0], "=+-@\t\r") !== false) return "'" . $deger;
    return $deger;
}

function csv_hucre_coz($deger) {
    $deger = (string)$deger;
    if (strlen($deger) > 1 && $deger[0] === "'" && strpbrk($deger[1], "=+-@\t\r") !== false) return substr($deger, 1);
    return $deger;
}

function menu_csv_basliklari() {
    return array('kategori_tr', 'kategori_en', 'hazirlama_yeri', 'servis_sirasi', 'alkollu', 'kategori_gorsel', 'urun_tr', 'urun_en', 'aciklama_tr', 'aciklama_en',
                 'miktar', 'alerjenler', 'isaretler', 'porsiyon_tr', 'porsiyon_en', 'fiyat', 'secenekler', 'urun_gorsel', 'gorsel_aciklama_tr',
                 'gorsel_aciklama_en', 'gorsel_sus', 'aktif');
}

function aktar_gorsel_alanlari($satir) {
    return array('gorsel' => (string)$satir['gorsel'], 'gorsel_alt_tr' => (string)$satir['gorsel_alt_tr'],
                 'gorsel_alt_en' => (string)$satir['gorsel_alt_en'], 'gorsel_susleme' => (int)$satir['gorsel_susleme']);
}

// Bütün menü, içe aktarılabilecek yapıda.
function menu_disa_veri() {
    $sonuc = array();
    foreach (menu_verisi(false) as $k) {
        $kat = array('ad_tr' => $k['ad_tr'], 'ad_en' => (string)$k['ad_en'], 'aciklama_tr' => (string)$k['aciklama_tr'], 'aciklama_en' => (string)$k['aciklama_en'],
                     'hedef' => $k['hedef'], 'servis' => (int)$k['servis'], 'alkollu' => (int)$k['alkollu'], 'saat_bas' => (string)$k['saat_bas'], 'saat_bit' => (string)$k['saat_bit'],
                     'aktif' => (int)$k['aktif']) + aktar_gorsel_alanlari($k) + array('urunler' => array());
        foreach ($k['urunler'] as $u) {
            $urun = array('ad_tr' => $u['ad_tr'], 'ad_en' => (string)$u['ad_en'], 'aciklama_tr' => (string)$u['aciklama_tr'], 'aciklama_en' => (string)$u['aciklama_en'],
                          'miktar' => (string)$u['miktar'], 'alerjenler' => (string)$u['alerjenler'], 'aktif' => (int)$u['aktif']) + aktar_gorsel_alanlari($u)
                    + array('porsiyonlar' => array(), 'gruplar' => array());
            foreach (array_keys(urun_isaretleri()) as $i) $urun[$i] = (int)$u[$i];
            foreach ($u['porsiyonlar'] as $p) $urun['porsiyonlar'][] = array('ad_tr' => $p['ad_tr'], 'ad_en' => (string)$p['ad_en'], 'fiyat' => (float)$p['fiyat']);
            foreach ($u['gruplar'] as $g) {
                $grup = array('ad_tr' => $g['ad_tr'], 'ad_en' => (string)$g['ad_en'], 'tur' => $g['tur'], 'en_az' => (int)$g['en_az'], 'en_cok' => (int)$g['en_cok'], 'secenekler' => array());
                foreach ($g['secenekler'] as $s) $grup['secenekler'][] = array('ad_tr' => $s['ad_tr'], 'ad_en' => (string)$s['ad_en'], 'ek_fiyat' => (float)$s['ek_fiyat']);
                $urun['gruplar'][] = $grup;
            }
            $kat['urunler'][] = $urun;
        }
        $sonuc[] = $kat;
    }
    return $sonuc;
}

function sayi_metni($f) {
    $f = round((float)$f, 2);
    return $f == (int)$f ? (string)(int)$f : number_format($f, 2, '.', '');
}

function gruplari_csv_yaz($gruplar) {
    $parcalar = array();
    foreach ($gruplar as $g) {
        $sec = array();
        foreach ($g['secenekler'] as $s) $sec[] = str_replace(array('|', ',', '=', ':', '{', '}'), ' ', $s['ad_tr']) . '=' . sayi_metni($s['ek_fiyat']);
        $parcalar[] = str_replace(array('|', ',', ':', '{', '}'), ' ', $g['ad_tr']) . ' {' . $g['tur'] . ';' . (int)$g['en_az'] . ';' . (int)$g['en_cok'] . '}: ' . implode(', ', $sec);
    }
    return implode(' | ', $parcalar);
}

function gruplari_csv_oku($metin) {
    $metin = trim((string)$metin);
    if ($metin === '') return array();
    $gruplar = array();
    if (strpos($metin, ':') === false) {
        $g = array('ad_tr' => 'Ekstralar', 'ad_en' => 'Extras', 'tur' => 'ekle', 'en_az' => 0, 'en_cok' => 0, 'secenekler' => array());
        foreach (explode(';', $metin) as $parca) {
            $parca = trim($parca);
            if ($parca === '') continue;
            $p = explode('=', $parca, 2);
            $g['secenekler'][] = array('ad_tr' => trim($p[0]), 'ad_en' => '', 'ek_fiyat' => isset($p[1]) ? tutar_oku($p[1]) : 0);
        }
        return $g['secenekler'] ? array($g) : array();
    }
    foreach (explode('|', $metin) as $gp) {
        $gp = trim($gp);
        if ($gp === '' || strpos($gp, ':') === false) continue;
        list($bas, $liste) = explode(':', $gp, 2);
        $tur = 'ekle'; $az = 0; $cok = 0;
        if (preg_match('/\{\s*(sec|ekle|cikar)\s*;\s*(\d{1,2})\s*;\s*(\d{1,2})\s*\}/u', $bas, $m)) { $tur = $m[1]; $az = (int)$m[2]; $cok = (int)$m[3]; }
        $ad = trim(preg_replace('/\{.*\}/u', '', $bas));
        $g = array('ad_tr' => $ad !== '' ? $ad : 'Seçenekler', 'ad_en' => '', 'tur' => $tur, 'en_az' => $az, 'en_cok' => $cok, 'secenekler' => array());
        foreach (explode(',', $liste) as $parca) {
            $parca = trim($parca);
            if ($parca === '') continue;
            $p = explode('=', $parca, 2);
            $g['secenekler'][] = array('ad_tr' => trim($p[0]), 'ad_en' => '', 'ek_fiyat' => isset($p[1]) ? tutar_oku($p[1]) : 0);
        }
        if ($g['secenekler']) $gruplar[] = $g;
    }
    return $gruplar;
}

function menu_csv_yaz() {
    $f = fopen('php://output', 'w');
    fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, menu_csv_basliklari(), ';', '"', '');
    foreach (menu_disa_veri() as $k) {
        foreach ($k['urunler'] as $u) {
            $isaret = array();
            foreach (array_keys(urun_isaretleri()) as $i) if (!empty($u[$i])) $isaret[] = $i;
            $porsiyonlar = $u['porsiyonlar'] ?: array(array('ad_tr' => '', 'ad_en' => '', 'fiyat' => ''));
            foreach ($porsiyonlar as $j => $p) {
                $ilk = $j === 0;
                $satir = array($k['ad_tr'], $k['ad_en'], $k['hedef'], $k['servis'], $k['alkollu'], $ilk ? $k['gorsel'] : '', $u['ad_tr'], $u['ad_en'], $u['aciklama_tr'], $u['aciklama_en'],
                               $u['miktar'], $u['alerjenler'], implode(',', $isaret), $p['ad_tr'], $p['ad_en'], $p['fiyat'] === '' ? '' : sayi_metni($p['fiyat']),
                               $ilk ? gruplari_csv_yaz($u['gruplar']) : '', $ilk ? $u['gorsel'] : '', $ilk ? $u['gorsel_alt_tr'] : '', $ilk ? $u['gorsel_alt_en'] : '',
                               $ilk ? $u['gorsel_susleme'] : '', $u['aktif']);
                fputcsv($f, array_map('csv_hucre_guvenli', $satir), ';', '"', '');
            }
        }
    }
    fclose($f);
}

// CSV'yi menu_disa_veri yapısına çevirir. Ayraç noktalı virgül ya da virgül olabilir.
function menu_csv_oku($yol, &$hata) {
    $icerik = file_get_contents($yol);
    if ($icerik === false) { $hata = t('Dosya okunamadı.'); return null; }
    $icerik = preg_replace('/^\xEF\xBB\xBF/', '', $icerik);
    if (!mb_check_encoding($icerik, 'UTF-8')) $icerik = mb_convert_encoding($icerik, 'UTF-8', 'Windows-1254');
    $ilk = strtok($icerik, "\n");
    $ayrac = substr_count($ilk, ';') >= substr_count($ilk, ',') ? ';' : ',';
    $f = fopen('php://temp', 'r+');
    fwrite($f, $icerik);
    rewind($f);
    $basliklar = fgetcsv($f, 0, $ayrac, '"', '');
    if (!$basliklar || !in_array('urun_tr', $basliklar, true) || !in_array('kategori_tr', $basliklar, true)) { $hata = t('CSV başlıkları tanınmadı. Önce menüyü CSV olarak dışa aktarıp o dosyayı örnek al.'); return null; }
    $basliklar = array_map('trim', $basliklar);
    $kategoriler = array();
    $satir_no = 1;
    while (($s = fgetcsv($f, 0, $ayrac, '"', '')) !== false) {
        $satir_no++;
        if ($satir_no > 5001) { $hata = t('En fazla 5000 satır içe aktarılabilir.'); return null; }
        if (count($s) === 1 && trim((string)$s[0]) === '') continue;
        $r = array();
        foreach ($basliklar as $i => $b) $r[$b] = isset($s[$i]) ? trim(csv_hucre_coz($s[$i])) : '';
        if ($r['kategori_tr'] === '' || $r['urun_tr'] === '') continue;
        $kk = mb_strtolower($r['kategori_tr']);
        if (!isset($kategoriler[$kk])) {
            $kategoriler[$kk] = array('ad_tr' => $r['kategori_tr'], 'ad_en' => $r['kategori_en'] ?? '', 'hedef' => $r['hazirlama_yeri'] ?? 'mutfak',
                                      'servis' => (int)($r['servis_sirasi'] ?? 0), 'alkollu' => (int)($r['alkollu'] ?? 0), 'gorsel' => $r['kategori_gorsel'] ?? '', 'urunler' => array());
        } elseif (($r['kategori_gorsel'] ?? '') !== '' && $kategoriler[$kk]['gorsel'] === '') $kategoriler[$kk]['gorsel'] = $r['kategori_gorsel'];
        $uk = mb_strtolower($r['urun_tr']);
        if (!isset($kategoriler[$kk]['urunler'][$uk])) {
            $u = array('ad_tr' => $r['urun_tr'], 'ad_en' => $r['urun_en'] ?? '', 'aciklama_tr' => $r['aciklama_tr'] ?? '', 'aciklama_en' => $r['aciklama_en'] ?? '',
                       'miktar' => $r['miktar'] ?? '', 'alerjenler' => $r['alerjenler'] ?? '', 'aktif' => ($r['aktif'] ?? '1') === '0' ? 0 : 1,
                       'gorsel' => $r['urun_gorsel'] ?? '', 'gorsel_alt_tr' => $r['gorsel_aciklama_tr'] ?? '', 'gorsel_alt_en' => $r['gorsel_aciklama_en'] ?? '',
                       'gorsel_susleme' => ($r['gorsel_sus'] ?? '0') === '1' ? 1 : 0,
                       'porsiyonlar' => array(), 'gruplar' => gruplari_csv_oku($r['secenekler'] ?? ''));
            $isaret = array_map('trim', explode(',', $r['isaretler'] ?? ''));
            foreach (array_keys(urun_isaretleri()) as $i) $u[$i] = in_array($i, $isaret, true) ? 1 : 0;
            $kategoriler[$kk]['urunler'][$uk] = $u;
        }
        if (($r['fiyat'] ?? '') !== '' || ($r['porsiyon_tr'] ?? '') !== '') {
            $kategoriler[$kk]['urunler'][$uk]['porsiyonlar'][] = array('ad_tr' => ($r['porsiyon_tr'] ?? '') !== '' ? $r['porsiyon_tr'] : 'Porsiyon',
                'ad_en' => $r['porsiyon_en'] ?? '', 'fiyat' => tutar_oku($r['fiyat'] ?? '0'));
        }
    }
    fclose($f);
    foreach ($kategoriler as $i => $k) $kategoriler[$i]['urunler'] = array_values($k['urunler']);
    return array_values($kategoriler);
}

/*
 * İçe aktarım: kategori adına (Türkçe) göre eşleşir, yoksa oluşturur. Aynı kategoride aynı adlı ürün varsa
 * metinleri güncellenir, porsiyon ve seçenekleri dosyadakiyle değiştirilir; yoksa eklenir. Hiçbir şey silinmez.
 * Fiyat değişiklikleri fiyat geçmişine "içe aktarım" kaynağıyla yazılır.
 * Eski biçimdeki JSON dosyaları (düz "secenekler" listesi) tek "Ekstralar" grubu olarak okunur.
 * Geçersiz bir fiyat (eksi, yazı, çok büyük) bulunursa hiçbir şey kaydedilmez, hangi ürün olduğu söylenir.
 * Döndürür: array(eklenen, güncellenen, hata metni ya da boş)
 */
function menu_ice_aktar($veri) {
    $metin = function ($d, $n) { return is_scalar($d) ? mb_substr(trim(str_replace("\0", '', (string)$d)), 0, $n) : ''; };
    // Fiyat ya sayı ya da 12,50 / 12.50 biçiminde yazı olmalıdır; değilse null döner.
    $tutar = function ($d, $ust) {
        if (is_int($d) || is_float($d)) $d = is_finite((float)$d) ? round((float)$d, 2) : null;
        elseif (is_string($d)) $d = tutar_oku($d);
        else $d = null;
        return ($d === null || $d < 0 || $d > $ust) ? null : $d;
    };
    $eklenen = 0; $guncellenen = 0;
    try {
    islem(function () use ($veri, $metin, $tutar, &$eklenen, &$guncellenen) {
        foreach ($veri as $k) {
            if (!is_array($k) || empty($k['ad_tr']) || !is_scalar($k['ad_tr']) || !isset($k['urunler']) || !is_array($k['urunler'])) continue;
            $kad = $metin($k['ad_tr'], 100);
            $hedef = in_array($k['hedef'] ?? '', array('mutfak', 'bar', 'servis'), true) ? $k['hedef'] : 'mutfak';
            $servis = isset($k['servis']) && isset(servis_siralari()[(int)$k['servis']]) ? (int)$k['servis'] : 0;
            $kgorsel = menu_gorsel_adi($k['gorsel'] ?? '', 'kategori') ?: null;
            $kat = tek_satir('SELECT id, gorsel FROM kategoriler WHERE ad_tr = ? LIMIT 1', array($kad));
            if (!$kat) {
                sorgu('INSERT INTO kategoriler (ad_tr, ad_en, aciklama_tr, aciklama_en, sira, aktif, hedef, servis, alkollu, gorsel, gorsel_alt_tr, gorsel_alt_en, gorsel_susleme) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?, ?)',
                    array($kad, $metin($k['ad_en'] ?? '', 100) ?: null, $metin($k['aciklama_tr'] ?? '', 500) ?: null, $metin($k['aciklama_en'] ?? '', 500) ?: null,
                          (int)tek_deger('SELECT COALESCE(MAX(sira), 0) + 10 FROM kategoriler'), $hedef, $servis, !empty($k['alkollu']) ? 1 : 0,
                          $kgorsel, $metin($k['gorsel_alt_tr'] ?? '', 200) ?: null, $metin($k['gorsel_alt_en'] ?? '', 200) ?: null, !empty($k['gorsel_susleme']) ? 1 : 0));
                $kid = (int)son_id();
            } else {
                $kid = (int)$kat['id'];
                if ($kgorsel && !$kat['gorsel']) sorgu('UPDATE kategoriler SET gorsel = ? WHERE id = ?', array($kgorsel, $kid));
            }
            foreach ($k['urunler'] as $i => $u) {
                if (!is_array($u) || empty($u['ad_tr']) || !is_scalar($u['ad_tr'])) continue;
                $uad = $metin($u['ad_tr'], 120);
                $alanlar = array($metin($u['ad_en'] ?? '', 120) ?: null, $metin($u['aciklama_tr'] ?? '', 1000) ?: null, $metin($u['aciklama_en'] ?? '', 1000) ?: null,
                                 $metin($u['miktar'] ?? '', 40) ?: null, alerjen_temizle(explode(',', (string)($u['alerjenler'] ?? ''))) ?: null);
                foreach (array_keys(urun_isaretleri()) as $isaret) $alanlar[] = !empty($u[$isaret]) ? 1 : 0;
                $alanlar[] = isset($u['aktif']) && !$u['aktif'] ? 0 : 1;
                $gorsel = menu_gorsel_adi($u['gorsel'] ?? '', 'urun') ?: null;
                $galt = array($metin($u['gorsel_alt_tr'] ?? '', 200) ?: null, $metin($u['gorsel_alt_en'] ?? '', 200) ?: null, !empty($u['gorsel_susleme']) ? 1 : 0);
                $uid = (int)tek_deger('SELECT id FROM urunler WHERE kategori_id = ? AND ad_tr = ? LIMIT 1', array($kid, $uad));
                if ($uid) {
                    sorgu('UPDATE urunler SET ad_en = ?, aciklama_tr = ?, aciklama_en = ?, miktar = ?, alerjenler = ?, vejetaryen = ?, vegan = ?, glutensiz = ?, aci = ?, sef_onerisi = ?, aktif = ?, ornek = 0 WHERE id = ?',
                        array_merge($alanlar, array($uid)));
                    // Görsel yalnızca dosyada geçerli bir ad varsa değişir; boş hücre mevcut görseli silmez.
                    if ($gorsel) sorgu('UPDATE urunler SET gorsel = ?, gorsel_alt_tr = ?, gorsel_alt_en = ?, gorsel_susleme = ? WHERE id = ?', array_merge(array($gorsel), $galt, array($uid)));
                    $guncellenen++;
                } else {
                    sorgu('INSERT INTO urunler (kategori_id, ad_tr, ad_en, aciklama_tr, aciklama_en, miktar, alerjenler, vejetaryen, vegan, glutensiz, aci, sef_onerisi, aktif, sira, gorsel, gorsel_alt_tr, gorsel_alt_en, gorsel_susleme) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        array_merge(array($kid, $uad), $alanlar, array(($i + 1) * 10, $gorsel), $galt));
                    $uid = (int)son_id();
                    $eklenen++;
                }
                $porsiyonlar = array();
                if (!empty($u['porsiyonlar']) && is_array($u['porsiyonlar'])) {
                    foreach (array_slice($u['porsiyonlar'], 0, 20) as $p) {
                        if (!is_array($p)) continue;
                        $fiyat = $tutar($p['fiyat'] ?? null, 9999999);
                        if ($fiyat === null) throw new InvalidArgumentException(t('%s ürününün fiyatı geçersiz. Fiyat sıfır ya da daha büyük bir sayı olmalı (örnek: 150 ya da 150,50). Dosyadan hiçbir şey alınmadı.', $uad));
                        $porsiyonlar[] = array($metin(($p['ad_tr'] ?? '') ?: 'Porsiyon', 60), $metin($p['ad_en'] ?? '', 60) ?: null, $fiyat);
                    }
                }
                $gruplar = null;
                $ham = null;
                if (isset($u['gruplar']) && is_array($u['gruplar'])) $ham = $u['gruplar'];
                elseif (isset($u['secenekler']) && is_array($u['secenekler'])) $ham = array(array('ad_tr' => 'Ekstralar', 'ad_en' => 'Extras', 'tur' => 'ekle', 'en_az' => 0, 'en_cok' => 0, 'secenekler' => $u['secenekler']));
                if ($ham !== null) {
                    $gruplar = array();
                    foreach (array_slice($ham, 0, 10) as $g) {
                        if (!is_array($g) || empty($g['secenekler']) || !is_array($g['secenekler'])) continue;
                        $tur = in_array($g['tur'] ?? '', array('sec', 'ekle', 'cikar'), true) ? $g['tur'] : 'ekle';
                        $liste = array();
                        foreach (array_slice($g['secenekler'], 0, 30) as $s) {
                            if (!is_array($s) || empty($s['ad_tr']) || !is_scalar($s['ad_tr'])) continue;
                            $ek = $tutar($s['ek_fiyat'] ?? 0, 999999);
                            if ($ek === null) throw new InvalidArgumentException(t('%s ürününde %s seçeneğinin ek fiyatı geçersiz. Dosyadan hiçbir şey alınmadı.', $uad, $metin($s['ad_tr'], 60)));
                            $liste[] = array($metin($s['ad_tr'], 60), $metin($s['ad_en'] ?? '', 60) ?: null, $ek);
                        }
                        if (!$liste) continue;
                        $az = max(0, min(count($liste), (int)($g['en_az'] ?? 0)));
                        $cok = max(0, min(count($liste), (int)($g['en_cok'] ?? 0)));
                        if ($cok > 0 && $cok < $az) $cok = $az;
                        $gruplar[] = array('ad_tr' => $metin(($g['ad_tr'] ?? '') ?: 'Seçenekler', 60), 'ad_en' => $metin($g['ad_en'] ?? '', 60) ?: null,
                                           'tur' => $tur, 'en_az' => $az, 'en_cok' => $cok, 'secenekler' => $liste);
                    }
                }
                if ($porsiyonlar || $gruplar !== null) {
                    if (!$porsiyonlar) {
                        foreach (tum_satirlar('SELECT ad_tr, ad_en, fiyat FROM porsiyonlar WHERE urun_id = ? ORDER BY sira, id', array($uid)) as $p) $porsiyonlar[] = array($p['ad_tr'], $p['ad_en'], (float)$p['fiyat']);
                    }
                    urun_fiyatlarini_yaz($uid, $uad, $porsiyonlar, $gruplar, 'aktar');
                }
            }
        }
    });
    } catch (InvalidArgumentException $ex) {
        return array(0, 0, $ex->getMessage());
    }
    return array($eklenen, $guncellenen, '');
}
