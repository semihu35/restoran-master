<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Rezervasyonlar: uygun saatler, kapasite, onay, e-postalar ve bir gün önceden hatırlatma.
 */

function rezervasyon_durumlari() {
    return array('bekliyor' => t('Onay bekliyor'), 'onayli' => t('Onaylandı'), 'reddedildi' => t('Reddedildi'),
                 'iptal' => t('İptal edildi'), 'geldi' => t('Geldi'), 'gelmedi' => t('Gelmedi'));
}

// Ziyaretçinin seçebileceği alanlar (ayarlardan açılıp kapanır).
function rezervasyon_alanlari() {
    $sonuc = array();
    foreach (masa_alanlari() as $k => $ad) {
        if ($k === 'diger') continue;
        if (ayar_acik('rez_alan_' . $k, in_array($k, array('ic', 'teras'), true) ? '1' : '0')) $sonuc[$k] = $ad;
    }
    return $sonuc;
}

function rezervasyon_acik_mi() {
    return modul_acik('rez_acik');
}

function rez_ayar_sayi($ad, $varsayilan, $en_az, $en_cok) {
    $d = (int)ayar($ad, (string)$varsayilan);
    return max($en_az, min($en_cok, $d ?: $varsayilan));
}

function rez_kapasite() { return rez_ayar_sayi('rez_kapasite', 40, 1, 5000); }
function rez_aralik() { return rez_ayar_sayi('rez_aralik', 30, 15, 120); }
function rez_sure() { return rez_ayar_sayi('rez_sure', 120, 30, 480); }
function rez_en_cok_gun() { return rez_ayar_sayi('rez_en_cok_gun', 60, 1, 365); }
function rez_son_dakika() { return rez_ayar_sayi('rez_son_dakika', 60, 0, 600); }
function rez_en_cok_kisi() { return rez_ayar_sayi('rez_en_cok_kisi', 12, 1, 500); }
function rez_on_sure() { return rez_ayar_sayi('rez_on_sure', 60, 0, 2880); }

function dakika_yap($saat) {
    list($s, $d) = array_map('intval', explode(':', $saat));
    return $s * 60 + $d;
}

function saat_yap($dakika) {
    return sprintf('%02d:%02d', intdiv($dakika, 60) % 24, $dakika % 60);
}

// O gün o saatte masada olan kişi sayısı (çakışan rezervasyonlar).
function rezervasyon_doluluk($tarih, $saat, $haric_id = 0) {
    $bas = dakika_yap($saat);
    $sure = rez_sure();
    $toplam = 0;
    foreach (tum_satirlar("SELECT id, saat, kisi FROM rezervasyonlar WHERE tarih = ? AND durum IN ('bekliyor', 'onayli', 'geldi')", array($tarih)) as $r) {
        if ((int)$r['id'] === (int)$haric_id) continue;
        $r_bas = dakika_yap($r['saat']);
        if ($r_bas < $bas + $sure && $bas < $r_bas + $sure) $toplam += (int)$r['kisi'];
    }
    return $toplam;
}

// Seçilen gün ve kişi sayısı için boş saatler.
function rezervasyon_saatleri($tarih, $kisi) {
    if (!tarih_gecerli($tarih) || $kisi < 1) return array();
    $bugun = bugun();
    if ($tarih < $bugun) return array();
    $son = (new DateTime($bugun))->modify('+' . rez_en_cok_gun() . ' days')->format('Y-m-d');
    if ($tarih > $son) return array();
    $gun = gunun_saatleri($tarih);
    if (empty($gun['acik'])) return array();
    $ac = dakika_yap($gun['ac']);
    $kapa = dakika_yap($gun['kapa']);
    if ($kapa <= $ac) $kapa += 1440;
    // En erken rezervasyon saati ayarlandıysa (örneğin kahvaltıya rezervasyon alınmıyorsa) ondan önce saat verilmez.
    $ilk_saat = ayar('rez_ilk_saat', '');
    if (saat_gecerli($ilk_saat)) {
        $ilk_dk = dakika_yap($ilk_saat);
        if ($ilk_dk < $ac) $ilk_dk += 1440;
        if ($ilk_dk > $ac && $ilk_dk < $kapa) $ac = $ilk_dk;
    }
    $bitis = min($kapa - rez_son_dakika(), 1439);
    $en_erken = -1;
    if ($tarih === $bugun) {
        $simdi = yerel_zaman();
        $en_erken = (int)$simdi->format('G') * 60 + (int)$simdi->format('i') + rez_on_sure();
    }
    $aralik = rez_aralik();
    $ilk = (int)(ceil($ac / $aralik) * $aralik);
    $kapasite = rez_kapasite();
    $sonuc = array();
    for ($d = $ilk; $d <= $bitis; $d += $aralik) {
        if ($d < $en_erken) continue;
        $saat = saat_yap($d);
        if (rezervasyon_doluluk($tarih, $saat) + $kisi <= $kapasite) $sonuc[] = $saat;
    }
    return $sonuc;
}

function rezervasyon_kodla_bul($kod) {
    if (!is_string($kod) || !preg_match('/^[a-f0-9]{32}$/', $kod)) return null;
    return tek_satir('SELECT * FROM rezervasyonlar WHERE kod = ?', array($kod));
}

// Girdiyi denetler; hata varsa [alan, metin], yoksa temiz veriyi döndürür.
function rezervasyon_denetle($v, $panel = false) {
    $v['ad'] = trim(mb_substr((string)$v['ad'], 0, 80));
    $v['telefon'] = trim(mb_substr((string)$v['telefon'], 0, 30));
    $v['eposta'] = trim(mb_substr((string)$v['eposta'], 0, 120));
    $v['notu'] = trim(mb_substr((string)$v['notu'], 0, 500));
    $v['kisi'] = (int)$v['kisi'];
    $v['mama_sandalyesi'] = max(0, min(10, (int)$v['mama_sandalyesi']));
    $v['tekerlekli'] = $v['tekerlekli'] ? 1 : 0;
    if (!tarih_gecerli((string)$v['tarih'])) return array('hata' => array('tarih', t('Geçerli bir tarih seç.')));
    if ($v['kisi'] < 1 || $v['kisi'] > rez_en_cok_kisi()) return array('hata' => array('kisi', t('Kişi sayısı 1 ile %d arasında olmalı. Daha kalabalık gruplar için bizi arayın.', rez_en_cok_kisi())));
    if (!saat_gecerli((string)$v['saat'])) return array('hata' => array('saat', t('Bir saat seç.')));
    if (!$panel) {
        $g = gunun_saatleri($v['tarih']);
        if (empty($g['acik'])) return array('hata' => array('tarih', t('Seçtiğin gün kapalıyız. Başka bir gün seç.')));
        if (!in_array($v['saat'], rezervasyon_saatleri($v['tarih'], $v['kisi']), true)) return array('hata' => array('saat', t('Bu saat dolu ya da uygun değil. Başka bir saat seç.')));
    }
    $alanlar = rezervasyon_alanlari();
    if ($v['alan'] !== '' && !isset($alanlar[$v['alan']]) && !isset(masa_alanlari()[$v['alan']])) $v['alan'] = '';
    if (mb_strlen($v['ad']) < 2) return array('hata' => array('ad', t('Adını ve soyadını yaz.')));
    if (!preg_match('/^[0-9 +()\-]{7,30}$/', $v['telefon'])) return array('hata' => array('telefon', t('Geçerli bir telefon numarası yaz.')));
    if ($v['eposta'] !== '' && !filter_var($v['eposta'], FILTER_VALIDATE_EMAIL)) return array('hata' => array('eposta', t('E-posta adresi geçersiz.')));
    if (!$panel && ayar_acik('rez_eposta_zorunlu', '0') && $v['eposta'] === '') return array('hata' => array('eposta', t('E-posta adresini yaz. Onay ve iptal bağlantısı oraya gelecek.')));
    return array('veri' => $v);
}

function rezervasyon_kaydet($v, $kaynak = 'site') {
    $durum = $kaynak === 'panel' || !ayar_acik('rez_elle_onay', '1') ? 'onayli' : 'bekliyor';
    $kod = bin2hex(random_bytes(16));
    sorgu('INSERT INTO rezervasyonlar (kod, ad, telefon, eposta, tarih, saat, kisi, alan, notu, mama_sandalyesi, tekerlekli, durum, dil, olusturma, ip, kaynak)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP(), ?, ?)',
        array($kod, $v['ad'], $v['telefon'], $v['eposta'] !== '' ? $v['eposta'] : null, $v['tarih'], $v['saat'], $v['kisi'],
              $v['alan'] !== '' ? $v['alan'] : null, $v['notu'] !== '' ? $v['notu'] : null, $v['mama_sandalyesi'], $v['tekerlekli'],
              $durum, aktif_dil(), $kaynak === 'panel' ? null : ip_adresi(), $kaynak));
    $r = tek_satir('SELECT * FROM rezervasyonlar WHERE id = ?', array(son_id()));
    rezervasyon_gecmis_yaz($r['id'], 'olusturuldu', $kaynak === 'panel' ? t('Panelden eklendi, onaylı') : t('Siteden geldi, %s', rezervasyon_durumlari()[$durum]));
    rezervasyon_epostasi($r, $durum === 'onayli' ? 'onay' : 'alindi');
    if ($kaynak !== 'panel') {
        $adres = bildirim_adresi();
        if ($adres) {
            $hata = '';
            $eski = aktif_dil(); aktif_dil(ayar('panel_dili', 'tr'));
            eposta_gonder($adres, t('Yeni rezervasyon: %s, %s %s, %d kişi', $r['ad'], gun_yaz($r['tarih']), $r['saat'], $r['kisi']),
                rezervasyon_ozeti($r) . "\n\n" . t('Panelde görmek için:') . ' ' . tam_adres('mekan/rezervasyonlar.php'), $hata);
            aktif_dil($eski);
        }
    }
    return $r;
}

function rezervasyon_ozeti($r) {
    $alanlar = masa_alanlari();
    $satir = array(
        t('Ad') . ': ' . $r['ad'],
        t('Tarih') . ': ' . gun_yaz($r['tarih']),
        t('Saat') . ': ' . $r['saat'],
        t('Kişi sayısı') . ': ' . $r['kisi'],
        t('Telefon') . ': ' . $r['telefon']
    );
    if ($r['alan'] && isset($alanlar[$r['alan']])) $satir[] = t('Alan') . ': ' . $alanlar[$r['alan']];
    if ((int)$r['mama_sandalyesi'] > 0) $satir[] = t('Mama sandalyesi') . ': ' . $r['mama_sandalyesi'];
    if ((int)$r['tekerlekli']) $satir[] = t('Tekerlekli sandalye ile gelinecek');
    if ($r['notu']) $satir[] = t('Not') . ': ' . $r['notu'];
    return implode("\n", $satir);
}

// Misafire giden e-postalar, misafirin seçtiği dilde.
function rezervasyon_epostasi($r, $tur) {
    if (empty($r['eposta'])) return false;
    $eski = aktif_dil();
    aktif_dil($r['dil']);
    $site = ayar('site_adi', 'Restoran');
    $iptal = tam_rota('rezervasyon-iptal', array('k' => $r['kod']));
    switch ($tur) {
        case 'alindi':
            $konu = t('%s: rezervasyon isteğin alındı', $site);
            $giris = t('Merhaba %s, rezervasyon isteğini aldık. Onaylandığında sana tekrar e-posta göndereceğiz.', $r['ad']);
            break;
        case 'onay':
            $konu = t('%s: rezervasyonun onaylandı', $site);
            $giris = t('Merhaba %s, rezervasyonun onaylandı. Seni bekliyoruz.', $r['ad']);
            break;
        case 'red':
            $konu = t('%s: rezervasyonun hakkında', $site);
            $giris = t('Merhaba %s, üzgünüz, istediğin saat için yer ayıramadık. Başka bir saat için bizi arayabilir ya da yeniden rezervasyon yapabilirsin.', $r['ad']);
            break;
        case 'iptal':
            $konu = t('%s: rezervasyonun iptal edildi', $site);
            $giris = t('Merhaba %s, rezervasyonun iptal edildi.', $r['ad']);
            break;
        default:
            $konu = t('%s: yarın görüşmek üzere', $site);
            $giris = t('Merhaba %s, yarınki rezervasyonunu hatırlatmak istedik.', $r['ad']);
    }
    $govde = $giris . "\n\n" . rezervasyon_ozeti($r);
    if (in_array($tur, array('alindi', 'onay', 'hatirlatma'), true)) {
        $son = (int)ayar('rez_iptal_son_saat', '2');
        $govde .= "\n\n" . ($son > 0 ? t('Gelemeyeceksen lütfen rezervasyon saatinden en geç %d saat önce bu bağlantıdan iptal et:', $son) : t('Gelemeyeceksen lütfen bu bağlantıdan iptal et:')) . "\n" . $iptal;
    }
    $tel = ayar('iletisim_telefon');
    $govde .= "\n\n" . $site . ($tel !== '' ? "\n" . t('Telefon') . ': ' . $tel : '') . "\n" . tam_adres('');
    $hata = '';
    $tamam = eposta_gonder($r['eposta'], $konu, $govde, $hata);
    aktif_dil($eski);
    return $tamam;
}

function rezervasyon_durum_degistir($id, $durum) {
    $r = tek_satir('SELECT * FROM rezervasyonlar WHERE id = ?', array((int)$id));
    if (!$r || !isset(rezervasyon_durumlari()[$durum]) || $r['durum'] === $durum) return false;
    sorgu('UPDATE rezervasyonlar SET durum = ? WHERE id = ?', array($durum, $r['id']));
    rezervasyon_gecmis_yaz($r['id'], 'durum', t('%s yerine %s', rezervasyon_durumlari()[$r['durum']] ?? $r['durum'], rezervasyon_durumlari()[$durum]));
    $r['durum'] = $durum;
    if ($durum === 'onayli') rezervasyon_epostasi($r, 'onay');
    elseif ($durum === 'reddedildi') rezervasyon_epostasi($r, 'red');
    elseif ($durum === 'iptal') rezervasyon_epostasi($r, 'iptal');
    islem_kaydet('rezervasyon', $r['ad'] . ', ' . $r['tarih'] . ' ' . $r['saat'] . ': ' . rezervasyon_durumlari()[$durum]);
    return true;
}

// Ertesi günün rezervasyonlarına hatırlatma. Ayrı bir zamanlanmış görev gerekmez:
// site ziyaret edildikçe en çok on dakikada bir, her seferinde en çok 20 e-posta gönderilir.
/*
 * Bir gün sonraki onaylı rezervasyonlara hatırlatma e-postası.
 * İki yoldan çalışır: sunucuda cron kuruluysa cron.php, kurulu değilse ziyaretçi trafiği (en fazla 10 dakikada bir).
 * Her rezervasyon önce atomik olarak işaretlenir; işaretleyen istek göndermeyi yapar. Böylece cron ile trafik
 * aynı anda çalışsa bile kimseye iki e-posta gitmez.
 */
function hatirlatmalari_gonder($zorla = false) {
    if (!ayar_acik('rez_hatirlatma', '1') || !modul_acik('rez_acik')) return 0;
    if (!$zorla) {
        $son = (int)ayar('rez_hatirlatma_zamani', '0');
        if (time() - $son < 600) return 0;
        // Zaman damgası da koşullu güncellenir; aynı anda gelen iki ziyaretten yalnızca biri çalışır.
        $alindi = sorgu("UPDATE ayarlar SET deger = ? WHERE anahtar = 'rez_hatirlatma_zamani' AND deger = ?", array((string)time(), (string)$son))->rowCount();
        if (!$alindi) {
            if ($son !== 0) return 0;
            sorgu("INSERT IGNORE INTO ayarlar (anahtar, deger) VALUES ('rez_hatirlatma_zamani', ?)", array((string)time()));
        }
    }
    $yarin = (new DateTime(bugun()))->modify('+1 day')->format('Y-m-d');
    $liste = tum_satirlar("SELECT * FROM rezervasyonlar WHERE tarih = ? AND durum = 'onayli' AND hatirlatma = 0 AND eposta IS NOT NULL AND eposta <> '' LIMIT 20", array($yarin));
    $gonderilen = 0;
    foreach ($liste as $r) {
        $isaret = sorgu('UPDATE rezervasyonlar SET hatirlatma = 1 WHERE id = ? AND hatirlatma = 0', array($r['id']))->rowCount();
        if ($isaret !== 1) continue;
        rezervasyon_epostasi($r, 'hatirlatma');
        $gonderilen++;
    }
    return $gonderilen;
}

/* ---------- Rezervasyon geçmişi ve masa atama ---------- */

function rezervasyon_gecmis_yaz($id, $olay, $aciklama = '') {
    $k = oturum_kullanici();
    sorgu('INSERT INTO rezervasyon_gecmisi (rezervasyon_id, olay, aciklama, tarih, personel_id) VALUES (?, ?, ?, UTC_TIMESTAMP(), ?)',
        array((int)$id, $olay, mb_substr((string)$aciklama, 0, 200) ?: null, $k ? $k['id'] : null));
}

function rezervasyon_gecmisi($id) {
    return tum_satirlar('SELECT g.*, u.ad_soyad FROM rezervasyon_gecmisi g LEFT JOIN kullanicilar u ON u.id = g.personel_id WHERE g.rezervasyon_id = ? ORDER BY g.id', array((int)$id));
}

// Misafir e-postadaki bağlantıyla en geç ne zamana kadar iptal edebilir? (0: rezervasyon saatine kadar)
function rezervasyon_iptal_suresi_gecti_mi($r) {
    $saat = (int)ayar('rez_iptal_son_saat', '2');
    $an = strtotime(yerelden_utc($r['tarih'] . ' ' . $r['saat'] . ':00') . ' UTC');
    return time() > $an - max(0, min(168, $saat)) * 3600;
}

// Aynı masaya, süresi çakışan başka bir rezervasyon var mı?
function rezervasyon_masa_cakismasi($r, $masa_id) {
    $bas = dakika_yap($r['saat']);
    $sure = rez_sure();
    foreach (tum_satirlar("SELECT * FROM rezervasyonlar WHERE tarih = ? AND masa_id = ? AND id <> ? AND durum IN ('bekliyor', 'onayli', 'geldi')",
                          array($r['tarih'], (int)$masa_id, (int)$r['id'])) as $d) {
        $d_bas = dakika_yap($d['saat']);
        if ($d_bas < $bas + $sure && $bas < $d_bas + $sure) return $d;
    }
    return null;
}

// Rezervasyona uygun masalar: kişi sayısını alan, çakışmayan masalar; istenen alan önce, küçük masa önce.
function rezervasyon_masa_onerileri($r) {
    $uygun = array();
    foreach (tum_satirlar('SELECT * FROM masalar WHERE aktif = 1 ORDER BY sira, ad') as $m) {
        if ((int)$m['kapasite'] < (int)$r['kisi']) continue;
        if (rezervasyon_masa_cakismasi($r, $m['id'])) continue;
        $uygun[] = $m;
    }
    $alan = (string)$r['alan'];
    usort($uygun, function ($a, $b) use ($alan) {
        $aa = $alan !== '' && $a['alan'] === $alan ? 0 : 1;
        $bb = $alan !== '' && $b['alan'] === $alan ? 0 : 1;
        if ($aa !== $bb) return $aa <=> $bb;
        return (int)$a['kapasite'] <=> (int)$b['kapasite'];
    });
    return $uygun;
}

function rezervasyon_masa_ata($id, $masa_id) {
    $r = tek_satir('SELECT * FROM rezervasyonlar WHERE id = ?', array((int)$id));
    if (!$r) return t('Rezervasyon bulunamadı.');
    $masa_id = (int)$masa_id;
    $eski = $r['masa_id'] ? tek_deger('SELECT ad FROM masalar WHERE id = ?', array($r['masa_id'])) : null;
    if ($masa_id) {
        $m = masa_getir($masa_id);
        if (!$m || !$m['aktif']) return t('Masa bulunamadı.');
        $cakisan = rezervasyon_masa_cakismasi($r, $masa_id);
        if ($cakisan) return t('%s bu saatlerde %s adına ayrılmış (%s, %d kişi). Başka bir masa seç.', $m['ad'], $cakisan['ad'], $cakisan['saat'], $cakisan['kisi']);
        if ((int)$m['kapasite'] < (int)$r['kisi']) {
            // Kapasiteden kalabalık gruba masa verilebilir (masalar birleştirilebilir), ama kayda düşülür.
            $not = t('%s masasına atandı (masa %d kişilik, rezervasyon %d kişi)', $m['ad'], $m['kapasite'], $r['kisi']);
        } else {
            $not = t('%s masasına atandı', $m['ad']);
        }
        if ($eski) $not .= ', ' . t('önceki masa: %s', $eski);
    } else {
        if (!$r['masa_id']) return '';
        $not = t('Masa ataması kaldırıldı (önceki masa: %s)', (string)$eski);
    }
    sorgu('UPDATE rezervasyonlar SET masa_id = ? WHERE id = ?', array($masa_id ?: null, $r['id']));
    rezervasyon_gecmis_yaz($r['id'], 'masa', $not);
    islem_kaydet('rezervasyon', $r['ad'] . ', ' . $r['tarih'] . ' ' . $r['saat'] . ': ' . $not);
    return '';
}
