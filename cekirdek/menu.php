<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Menü: kategoriler, ürünler, porsiyonlar, seçenekler, alerjenler, saat aralıkları ve günlük stok.
 */

// Avrupa Birliği'nin bildirilmesini istediği 14 alerjen.
function alerjen_listesi() {
    return array(
        'gluten' => t('Gluten'), 'kabuklu' => t('Kabuklu deniz ürünleri'), 'yumurta' => t('Yumurta'),
        'balik' => t('Balık'), 'yer_fistigi' => t('Yer fıstığı'), 'soya' => t('Soya'), 'sut' => t('Süt ve süt ürünleri'),
        'kuruyemis' => t('Sert kabuklu yemişler'), 'kereviz' => t('Kereviz'), 'hardal' => t('Hardal'), 'susam' => t('Susam'),
        'sulfit' => t('Sülfit'), 'acibakla' => t('Acı bakla (lupin)'), 'yumusakca' => t('Yumuşakçalar')
    );
}

function urun_isaretleri() {
    return array('vejetaryen' => t('Vejetaryen'), 'vegan' => t('Vegan'), 'glutensiz' => t('Glutensiz'),
                 'aci' => t('Acı'), 'sef_onerisi' => t('Şefin önerisi'));
}

function alerjen_coz($metin) {
    $liste = alerjen_listesi();
    $sonuc = array();
    foreach (explode(',', (string)$metin) as $a) {
        $a = trim($a);
        if (isset($liste[$a])) $sonuc[$a] = $liste[$a];
    }
    return $sonuc;
}

function alerjen_temizle($dizi) {
    $liste = alerjen_listesi();
    $sonuc = array();
    foreach ((array)$dizi as $a) if (is_string($a) && isset($liste[$a])) $sonuc[] = $a;
    return implode(',', array_unique($sonuc));
}

// Kategori şu an servis ediliyor mu (örneğin kahvaltı 08:00-12:00)?
function kategori_saatte_mi($kat) {
    if (empty($kat['saat_bas']) || empty($kat['saat_bit'])) return true;
    return saat_araliginda(yerel_zaman()->format('H:i'), $kat['saat_bas'], $kat['saat_bit']);
}

// Günlük stok: stok_gunluk sıfırsa sınırsızdır. Gün değişince kalan kendiliğinden yenilenir.
function urun_kalan($urun) {
    if (!modul_acik('stok_takibi') || (int)$urun['stok_gunluk'] <= 0) return null;
    if ($urun['stok_tarih'] !== bugun()) return (int)$urun['stok_gunluk'];
    return max(0, (int)$urun['stok_kalan']);
}

function urun_bugun_yok_mu($urun) {
    if (!empty($urun['bugun_yok']) && $urun['bugun_yok'] === bugun()) return true;
    $kalan = urun_kalan($urun);
    return $kalan !== null && $kalan <= 0;
}

// Sipariş verilirken stok düşer. İşlem içinde, satır kilitli çağrılmalıdır.
function stok_dus($urun_id, $adet) {
    if (!modul_acik('stok_takibi')) return true;
    $u = tek_satir('SELECT stok_gunluk, stok_kalan, stok_tarih FROM urunler WHERE id = ? FOR UPDATE', array($urun_id));
    if (!$u || (int)$u['stok_gunluk'] <= 0) return true;
    $kalan = $u['stok_tarih'] === bugun() ? (int)$u['stok_kalan'] : (int)$u['stok_gunluk'];
    if ($kalan < $adet) return false;
    sorgu('UPDATE urunler SET stok_kalan = ?, stok_tarih = ? WHERE id = ?', array($kalan - $adet, bugun(), $urun_id));
    return true;
}

function stok_iade($urun_id, $adet) {
    if (!modul_acik('stok_takibi')) return;
    $u = tek_satir('SELECT stok_gunluk, stok_kalan, stok_tarih FROM urunler WHERE id = ?', array($urun_id));
    if (!$u || (int)$u['stok_gunluk'] <= 0 || $u['stok_tarih'] !== bugun()) return;
    sorgu('UPDATE urunler SET stok_kalan = LEAST(stok_gunluk, stok_kalan + ?) WHERE id = ?', array((int)$adet, $urun_id));
}

// Menünün tamamı. $herkes true ise yalnızca ziyaretçinin görmesi gerekenler gelir.
function menu_verisi($herkes = true) {
    $kosul = $herkes ? ' WHERE aktif = 1' : '';
    $kategoriler = tum_satirlar('SELECT * FROM kategoriler' . $kosul . ' ORDER BY sira, id');
    $urunler = tum_satirlar('SELECT * FROM urunler' . $kosul . ' ORDER BY sira, id');
    $porsiyonlar = tum_satirlar('SELECT * FROM porsiyonlar ORDER BY sira, id');
    $secenekler = tum_satirlar('SELECT * FROM secenekler ORDER BY sira, id');
    $gruplar = tum_satirlar('SELECT * FROM secenek_gruplari ORDER BY sira, id');
    $p = array(); $s = array(); $g = array(); $u = array();
    foreach ($porsiyonlar as $x) $p[$x['urun_id']][] = $x;
    foreach ($secenekler as $x) $s[$x['urun_id']][] = $x;
    foreach ($gruplar as $x) $g[$x['urun_id']][] = $x;
    foreach ($urunler as $x) {
        $x['porsiyonlar'] = isset($p[$x['id']]) ? $p[$x['id']] : array();
        $x['secenekler'] = isset($s[$x['id']]) ? $s[$x['id']] : array();
        $x['gruplar'] = secenekleri_grupla(isset($g[$x['id']]) ? $g[$x['id']] : array(), $x['secenekler']);
        if ($herkes && !$x['porsiyonlar']) continue;
        $u[$x['kategori_id']][] = $x;
    }
    foreach ($kategoriler as $i => $k) {
        $kategoriler[$i]['urunler'] = isset($u[$k['id']]) ? $u[$k['id']] : array();
        if ($herkes && !$kategoriler[$i]['urunler']) unset($kategoriler[$i]);
    }
    return array_values($kategoriler);
}

function urun_getir($id) {
    $u = tek_satir('SELECT u.*, k.aktif AS kategori_aktif, k.saat_bas, k.saat_bit, k.hedef, k.alkollu, k.servis
                    FROM urunler u JOIN kategoriler k ON k.id = u.kategori_id WHERE u.id = ?', array((int)$id));
    if (!$u) return null;
    $u['porsiyonlar'] = tum_satirlar('SELECT * FROM porsiyonlar WHERE urun_id = ? ORDER BY sira, id', array($u['id']));
    $u['secenekler'] = tum_satirlar('SELECT * FROM secenekler WHERE urun_id = ? ORDER BY sira, id', array($u['id']));
    $u['gruplar'] = secenekleri_grupla(tum_satirlar('SELECT * FROM secenek_gruplari WHERE urun_id = ? ORDER BY sira, id', array($u['id'])), $u['secenekler']);
    return $u;
}

/* ---------- Seçenek grupları ---------- */

// ekle: ekstra peynir gibi, fiyat ekleyebilir. sec: pişirme derecesi gibi bir ya da birkaç seçim.
// cikar: soğan, turşu gibi çıkarılacak malzeme; fiyatı yoktur, mutfağa "Çıkar: soğan" diye gider.
function secenek_grup_turleri() {
    return array('sec' => t('Seçim (pişirme derecesi, sos gibi)'), 'ekle' => t('Ekstra (ek peynir gibi)'), 'cikar' => t('Çıkarılacak malzeme (soğansız gibi)'));
}

// Grupsuz eski seçenekler "Ekstralar" adlı kuralsız bir gruba toplanır.
function secenekleri_grupla($gruplar, $secenekler) {
    $sonuc = array();
    foreach ($gruplar as $g) { $g['secenekler'] = array(); $sonuc[(int)$g['id']] = $g; }
    foreach ($secenekler as $s) {
        $gid = (int)$s['grup_id'];
        if (!isset($sonuc[$gid])) {
            $gid = 0;
            if (!isset($sonuc[0])) $sonuc[0] = array('id' => 0, 'ad_tr' => 'Ekstralar', 'ad_en' => 'Extras', 'tur' => 'ekle', 'en_az' => 0, 'en_cok' => 0, 'sira' => 99999, 'secenekler' => array());
        }
        $sonuc[$gid]['secenekler'][] = $s;
    }
    // Seçeneği olmayan grup gösterilmez; boş zorunlu grup siparişi kilitlemesin.
    $sonuc = array_filter($sonuc, function ($g) { return $g['secenekler']; });
    usort($sonuc, function ($a, $b) { return $a['sira'] <=> $b['sira'] ?: $a['id'] <=> $b['id']; });
    return $sonuc;
}

// Grubun kuralını insan diliyle anlatır: "Zorunlu, 1 seçim", "En fazla 2 seçim".
function grup_kural_metni($g) {
    $az = (int)$g['en_az']; $cok = (int)$g['en_cok'];
    if ($az > 0 && $az === $cok) return $az === 1 ? t('Zorunlu, bir tane seç') : t('Zorunlu, %d tane seç', $az);
    $p = array();
    if ($az > 0) $p[] = t('zorunlu, en az %d', $az);
    if ($cok > 0) $p[] = t('en fazla %d', $cok);
    return $p ? ucfirst(implode(', ', $p)) : '';
}

// Tek seçimli zorunlu grup radyo düğmesiyle, diğerleri onay kutusuyla gösterilir.
function grup_tek_secim_mi($g) {
    return (int)$g['en_az'] === 1 && (int)$g['en_cok'] === 1 && $g['tur'] !== 'cikar';
}

/*
 * Misafirin ya da garsonun seçtiği seçenek kimliklerini ürünün grup kurallarına göre denetler.
 * Başarıda array('metin' => 'Pişirme: Az pişmiş; Çıkar: Soğan', 'ek' => ek fiyat), hatada hata metni döner.
 * Kurallar her zaman sunucuda denetlenir; tarayıcıdaki "required" yalnızca kolaylıktır.
 */
function secenek_secimini_coz($u, $secim) {
    $istenen = array();
    foreach ((array)$secim as $sid) if (is_scalar($sid) && ctype_digit((string)$sid)) $istenen[(int)$sid] = true;
    $parcalar = array(); $ek = 0.0; $bulunan = 0;
    foreach ($u['gruplar'] as $g) {
        $secilen = array();
        foreach ($g['secenekler'] as $s) {
            if (!isset($istenen[(int)$s['id']])) continue;
            $secilen[] = $s['ad_tr'];
            $bulunan++;
            if ($g['tur'] !== 'cikar') $ek += (float)$s['ek_fiyat'];
        }
        $n = count($secilen);
        $gad = cift($g, 'ad');
        if ((int)$g['en_az'] > 0 && $n < (int)$g['en_az']) return (int)$g['en_az'] === 1 ? t('%s: %s için bir seçim yap.', cift($u, 'ad'), $gad) : t('%s: %s için en az %d seçim yap.', cift($u, 'ad'), $gad, (int)$g['en_az']);
        if ((int)$g['en_cok'] > 0 && $n > (int)$g['en_cok']) return t('%s: %s için en fazla %d seçim yapabilirsin.', cift($u, 'ad'), $gad, (int)$g['en_cok']);
        if ($n) $parcalar[] = ($g['tur'] === 'cikar' ? 'Çıkar' : $g['ad_tr']) . ': ' . implode(', ', $secilen);
    }
    if ($bulunan !== count($istenen)) return t('%s için seçilen seçeneklerden biri artık yok. Sayfayı yenileyip yeniden seç.', cift($u, 'ad'));
    return array('metin' => mb_substr(implode('; ', $parcalar), 0, 500), 'ek' => round($ek, 2));
}

/* ---------- Fiyatlar, fiyat geçmişi ve servis sırası ---------- */

// Kategori servis sırası. 0: sırası yok, sipariş hemen hazırlanır (içecekler gibi).
function servis_siralari() {
    return array(0 => t('Sırası yok, hemen hazırlanır'), 1 => t('Başlangıç ve meze'), 2 => t('Ara sıcak'), 3 => t('Ana yemek'), 4 => t('Tatlı'));
}

function servis_sirasi_acik_mi() {
    return modul_acik('servis_sirasi');
}

/*
 * Ürünün porsiyonlarını ve seçenek gruplarını yeniden yazar. Fiyatı değişen, eklenen ya da silinen her porsiyon ve
 * ücretli seçenek fiyat geçmişine düşer; bir şey değiştiyse ürünün fiyat değişim tarihi güncellenir.
 * $porsiyonlar: [[ad_tr, ad_en, fiyat]], $gruplar: [['ad_tr','ad_en','tur','en_az','en_cok','secenekler' => [[ad_tr, ad_en, ek_fiyat]]]]
 * $gruplar null ise seçeneklere dokunulmaz. İşlem (transaction) içinde çağrılmalıdır.
 */
function urun_fiyatlarini_yaz($urun_id, $urun_adi, $porsiyonlar, $gruplar, $kaynak = 'elle') {
    $eski = array();
    foreach (tum_satirlar('SELECT ad_tr, fiyat FROM porsiyonlar WHERE urun_id = ?', array($urun_id)) as $p) $eski['p:' . mb_strtolower($p['ad_tr'])] = array($p['ad_tr'], (float)$p['fiyat']);
    $yeni = array();
    foreach ($porsiyonlar as $p) $yeni['p:' . mb_strtolower($p[0])] = array($p[0], (float)$p[2]);
    sorgu('DELETE FROM porsiyonlar WHERE urun_id = ?', array($urun_id));
    foreach ($porsiyonlar as $j => $p) sorgu('INSERT INTO porsiyonlar (urun_id, ad_tr, ad_en, fiyat, sira) VALUES (?, ?, ?, ?, ?)', array($urun_id, $p[0], $p[1], $p[2], $j));
    if ($gruplar !== null) {
        foreach (tum_satirlar('SELECT ad_tr, ek_fiyat FROM secenekler WHERE urun_id = ? AND ek_fiyat > 0', array($urun_id)) as $s) $eski['s:' . mb_strtolower($s['ad_tr'])] = array($s['ad_tr'], (float)$s['ek_fiyat']);
        sorgu('DELETE FROM secenekler WHERE urun_id = ?', array($urun_id));
        sorgu('DELETE FROM secenek_gruplari WHERE urun_id = ?', array($urun_id));
        foreach ($gruplar as $gi => $g) {
            sorgu('INSERT INTO secenek_gruplari (urun_id, ad_tr, ad_en, tur, en_az, en_cok, sira) VALUES (?, ?, ?, ?, ?, ?, ?)',
                array($urun_id, $g['ad_tr'], $g['ad_en'], $g['tur'], $g['en_az'], $g['en_cok'], $gi));
            $gid = (int)son_id();
            foreach ($g['secenekler'] as $j => $s) {
                $fiyat = $g['tur'] === 'cikar' ? 0 : $s[2];
                sorgu('INSERT INTO secenekler (urun_id, ad_tr, ad_en, ek_fiyat, grup_id, sira) VALUES (?, ?, ?, ?, ?, ?)', array($urun_id, $s[0], $s[1], $fiyat, $gid, $j));
                if ($fiyat > 0) $yeni['s:' . mb_strtolower($s[0])] = array($s[0], (float)$fiyat);
            }
        }
    } else {
        foreach (tum_satirlar('SELECT ad_tr, ek_fiyat FROM secenekler WHERE urun_id = ? AND ek_fiyat > 0', array($urun_id)) as $s) {
            $eski['s:' . mb_strtolower($s['ad_tr'])] = $yeni['s:' . mb_strtolower($s['ad_tr'])] = array($s['ad_tr'], (float)$s['ek_fiyat']);
        }
    }
    $k = oturum_kullanici();
    $degisti = false;
    foreach (array_unique(array_merge(array_keys($eski), array_keys($yeni))) as $anahtar) {
        $e = isset($eski[$anahtar]) ? $eski[$anahtar][1] : null;
        $y = isset($yeni[$anahtar]) ? $yeni[$anahtar][1] : null;
        if ($e !== null && $y !== null && abs($e - $y) < 0.005) continue;
        $ad = isset($yeni[$anahtar]) ? $yeni[$anahtar][0] : $eski[$anahtar][0];
        if (substr($anahtar, 0, 2) === 's:') $ad = t('Seçenek: %s', $ad);
        sorgu('INSERT INTO fiyat_gecmisi (urun_id, urun_adi, kalem_adi, eski_fiyat, yeni_fiyat, kaynak, tarih, personel_id) VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), ?)',
            array($urun_id, mb_substr($urun_adi, 0, 160), mb_substr($ad, 0, 80), $e, $y, $kaynak, $k ? $k['id'] : null));
        $degisti = true;
    }
    if ($degisti) sorgu('UPDATE urunler SET fiyat_tarihi = UTC_TIMESTAMP() WHERE id = ?', array($urun_id));
    return $degisti;
}

// Ürünün son fiyat değişikliği, menüde "Fiyat güncelleme: 14 Aralık 2026" diye gösterilir.
function fiyat_tarihi_metni($u) {
    if (empty($u['fiyat_tarihi'])) return '';
    return t('Fiyat güncelleme tarihi: %s', gun_yaz(yerel_zaman($u['fiyat_tarihi'])->format('Y-m-d')));
}

// Ürün şu an sipariş edilebilir mi? Edilemiyorsa nedenini döndürür.
function urun_siparis_engeli($u) {
    if (!$u || !$u['aktif'] || !$u['kategori_aktif']) return t('Bu ürün menüde yok.');
    if (urun_bugun_yok_mu($u)) return t('%s bugün yok.', cift($u, 'ad'));
    if (!kategori_saatte_mi($u)) return t('%s şu saatlerde servis edilir: %s - %s.', cift($u, 'ad'), $u['saat_bas'], $u['saat_bit']);
    return '';
}

// Ürün kartının ekran okuyucu için kısa özeti: "Vegan, acı. Alerjen: Gluten, Susam."
function urun_ozellik_metni($u) {
    $parca = array();
    foreach (urun_isaretleri() as $k => $ad) if (!empty($u[$k])) $parca[] = $ad;
    return implode(', ', $parca);
}

function kategori_saat_metni($k) {
    if (empty($k['saat_bas']) || empty($k['saat_bit'])) return '';
    return t('Servis saatleri: %s - %s', $k['saat_bas'], $k['saat_bit']);
}

/* ---------- Toplu zam ---------- */

function zam_yuvarla($fiyat, $yuvarlama) {
    $fiyat = max(0, $fiyat);
    if (in_array((int)$yuvarlama, array(1, 5, 10), true)) return (float)(round($fiyat / $yuvarlama) * $yuvarlama);
    return round($fiyat, 2);
}

/*
 * Toplu zammın etkileyeceği fiyatları hesaplar (önizleme ve uygulama aynı hesabı kullanır).
 * $kategori_id 0 ise bütün menü. $tur: yuzde ya da tutar; değer eksi olursa indirim olur.
 * Dönen satırlar: tablo (porsiyonlar ya da secenekler), id, urun_id, urun_adi, kalem_adi, eski, yeni.
 */
function toplu_zam_hesapla($kategori_id, $tur, $deger, $yuvarlama, $secenekler) {
    $kosul = $kategori_id ? ' AND u.kategori_id = ' . (int)$kategori_id : '';
    $hesap = function ($eski) use ($tur, $deger, $yuvarlama) {
        $yeni = $tur === 'yuzde' ? $eski * (1 + $deger / 100) : $eski + $deger;
        return zam_yuvarla($yeni, $yuvarlama);
    };
    $sonuc = array();
    foreach (tum_satirlar("SELECT p.id, p.ad_tr, p.fiyat, u.id AS urun_id, u.ad_tr AS urun_adi FROM porsiyonlar p JOIN urunler u ON u.id = p.urun_id
                           WHERE p.fiyat > 0 $kosul ORDER BY u.kategori_id, u.sira, u.id, p.sira") as $p) {
        $yeni = $hesap((float)$p['fiyat']);
        if (abs($yeni - (float)$p['fiyat']) < 0.005) continue;
        $sonuc[] = array('tablo' => 'porsiyonlar', 'id' => (int)$p['id'], 'urun_id' => (int)$p['urun_id'], 'urun_adi' => $p['urun_adi'], 'kalem_adi' => $p['ad_tr'], 'eski' => (float)$p['fiyat'], 'yeni' => $yeni);
    }
    if ($secenekler) {
        foreach (tum_satirlar("SELECT s.id, s.ad_tr, s.ek_fiyat, u.id AS urun_id, u.ad_tr AS urun_adi FROM secenekler s JOIN urunler u ON u.id = s.urun_id
                               WHERE s.ek_fiyat > 0 $kosul ORDER BY u.kategori_id, u.sira, u.id, s.sira") as $s) {
            $yeni = $hesap((float)$s['ek_fiyat']);
            if (abs($yeni - (float)$s['ek_fiyat']) < 0.005) continue;
            $sonuc[] = array('tablo' => 'secenekler', 'id' => (int)$s['id'], 'urun_id' => (int)$s['urun_id'], 'urun_adi' => $s['urun_adi'], 'kalem_adi' => t('Seçenek: %s', $s['ad_tr']), 'eski' => (float)$s['ek_fiyat'], 'yeni' => $yeni);
        }
    }
    return $sonuc;
}

// Kayıtlı bir toplu zammı uygular. Aynı zam iki kez uygulanamaz: satır kilitlenir ve durumu denetlenir.
function toplu_zam_uygula($zam_id) {
    $adet = 0;
    islem(function () use ($zam_id, &$adet) {
        $z = tek_satir("SELECT * FROM toplu_zamlar WHERE id = ? FOR UPDATE", array((int)$zam_id));
        if (!$z || $z['durum'] !== 'bekliyor') return;
        $degisen_urun = array();
        foreach (toplu_zam_hesapla((int)$z['kategori_id'], $z['tur'], (float)$z['deger'], (int)$z['yuvarlama'], (int)$z['secenekler']) as $d) {
            if ($d['tablo'] === 'porsiyonlar') sorgu('UPDATE porsiyonlar SET fiyat = ? WHERE id = ?', array($d['yeni'], $d['id']));
            else sorgu('UPDATE secenekler SET ek_fiyat = ? WHERE id = ?', array($d['yeni'], $d['id']));
            sorgu("INSERT INTO fiyat_gecmisi (urun_id, urun_adi, kalem_adi, eski_fiyat, yeni_fiyat, kaynak, tarih, personel_id) VALUES (?, ?, ?, ?, ?, 'toplu', UTC_TIMESTAMP(), ?)",
                array($d['urun_id'], mb_substr($d['urun_adi'], 0, 160), mb_substr($d['kalem_adi'], 0, 80), $d['eski'], $d['yeni'], $z['olusturan_id']));
            $degisen_urun[$d['urun_id']] = true;
            $adet++;
        }
        foreach (array_keys($degisen_urun) as $uid) sorgu('UPDATE urunler SET fiyat_tarihi = UTC_TIMESTAMP() WHERE id = ?', array($uid));
        sorgu("UPDATE toplu_zamlar SET durum = 'uygulandi', etkilenen = ?, uygulanma = UTC_TIMESTAMP() WHERE id = ?", array($adet, $z['id']));
    });
    if ($adet) {
        canli_damga_yenile();
        islem_kaydet('toplu_zam', t('Toplu zam uygulandı: %d fiyat değişti', $adet));
    }
    return $adet;
}

function bekleyen_toplu_zamlari_uygula() {
    $n = 0;
    foreach (tum_satirlar("SELECT id FROM toplu_zamlar WHERE durum = 'bekliyor' AND uygulama <= UTC_TIMESTAMP() ORDER BY uygulama, id LIMIT 20") as $z) {
        $n += toplu_zam_uygula($z['id']);
    }
    return $n;
}

function toplu_zam_metni($z, $kategoriler = null) {
    $kapsam = t('bütün menü');
    if ($z['kategori_id']) {
        $ad = tek_deger('SELECT ad_tr FROM kategoriler WHERE id = ?', array((int)$z['kategori_id']));
        $kapsam = $ad !== null && $ad !== false ? t('%s kategorisi', $ad) : t('silinmiş kategori');
    }
    $deger = (float)$z['deger'];
    $miktar = $z['tur'] === 'yuzde' ? t('yüzde %s', rtrim(rtrim(number_format(abs($deger), 2, ',', ''), '0'), ',')) : fiyat_yaz(abs($deger));
    $yon = $deger < 0 ? t('indirim') : t('zam');
    $metin = t('%s için %s %s', $kapsam, $miktar, $yon);
    if ((int)$z['yuvarlama']) $metin .= ', ' . t('%d liraya yuvarlanır', (int)$z['yuvarlama']);
    if ((int)$z['secenekler']) $metin .= ', ' . t('ücretli seçenekler dahil');
    return $metin;
}
