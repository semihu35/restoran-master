<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Masalar: hangi masa açık, hesabı ne kadar, ne zamandır açık. Masa açma ve masa tanımları (yönetici).
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/masalar.php';
giris_zorunlu('siparis');

if (panel_post_denetle($dosya)) {
    $islem = girdi('islem');
    if ($islem === 'ac') {
        panel_izin('masa_yonet', $dosya);
        $masa = masa_getir(sayi_girdisi('masa'));
        if (!$masa || !$masa['aktif']) panel_hata(t('Masa bulunamadı.'), $dosya);
        if (acik_adisyon($masa['id'])) panel_hata(t('%s zaten açık.', $masa['ad']), $dosya);
        $kisi = sayi_girdisi('kisi', 0, 99);
        adisyon_ac($masa['id'], $kisi ?: null);
        islem_kaydet('masa_ac', $masa['ad']);
        if (yerinde_istek_mi()) json_yaz(array('tamam' => true, 'mesaj' => t('%s açıldı.', $masa['ad']), 'git' => bag('mekan/masa.php?masa=' . (int)$masa['id'])));
        kutu_bildir(t('%s açıldı.', $masa['ad']));
        yonlendir('mekan/masa.php?masa=' . (int)$masa['id']);
    }
    // Masa tanımları yalnızca yöneticide.
    panel_izin('ayar', $dosya);
    if ($islem === 'masa_kaydet') {
        $id = sayi_girdisi('id');
        $ad = trim(girdi_metin('ad', 40));
        $alan = girdi('alan');
        if (!isset(masa_alanlari()[$alan])) $alan = 'ic';
        $kapasite = sayi_girdisi('kapasite', 1, 99);
        $sira = sayi_girdisi('sira', 0, 99999);
        $aktif = evet_mi('aktif') ? 1 : 0;
        if ($ad === '') panel_hata(t('Masanın adını yaz.'), $dosya, 'masa-ad-' . $id);
        if ($id) {
            if (!$aktif && acik_adisyon($id)) panel_hata(t('Açık hesabı olan masa kullanım dışı bırakılamaz.'), $dosya);
            sorgu('UPDATE masalar SET ad = ?, alan = ?, kapasite = ?, sira = ?, aktif = ? WHERE id = ?', array($ad, $alan, $kapasite, $sira, $aktif, $id));
        } else {
            sorgu('INSERT INTO masalar (ad, alan, kapasite, kod, sira, aktif) VALUES (?, ?, ?, ?, ?, 1)', array($ad, $alan, $kapasite, yeni_masa_kodu(), $sira));
        }
        islem_kaydet('ayar', t('Masa kaydedildi: %s', $ad));
        panel_sonuc(t('%s kaydedildi.', $ad), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'masa_sil') {
        $m = masa_getir(sayi_girdisi('id'));
        if (!$m) panel_hata(t('Masa bulunamadı.'), $dosya);
        if ((int)tek_deger('SELECT COUNT(*) FROM adisyonlar WHERE masa_id = ?', array($m['id']))) {
            sorgu('UPDATE masalar SET aktif = 0 WHERE id = ?', array($m['id']));
            panel_sonuc(t('%s geçmiş hesaplarda kullanıldığı için silinmedi, kullanım dışı bırakıldı.', $m['ad']), $dosya, '', array('yenile' => true));
        }
        sorgu('DELETE FROM masalar WHERE id = ?', array($m['id']));
        islem_kaydet('ayar', t('Masa silindi: %s', $m['ad']));
        panel_sonuc(t('%s silindi.', $m['ad']), $dosya, '', array('yenile' => true));
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

$masalar = tum_satirlar('SELECT * FROM masalar ORDER BY sira, ad');
$acik = array();
foreach (tum_satirlar("SELECT * FROM adisyonlar WHERE durum = 'acik'") as $a) $acik[(int)$a['masa_id']] = $a;
$cagri = array();
foreach (tum_satirlar("SELECT masa_id, COUNT(*) AS n FROM cagrilar WHERE durum = 'bekliyor' GROUP BY masa_id") as $c) $cagri[(int)$c['masa_id']] = (int)$c['n'];
$onay = array();
foreach (tum_satirlar("SELECT masa_id, COUNT(*) AS n FROM siparisler WHERE durum = 'onay' GROUP BY masa_id") as $c) $onay[(int)$c['masa_id']] = (int)$c['n'];
$alanlar = masa_alanlari();

panel_ust(t('Masalar ve adisyonlar'));
echo '<p>' . e(t('%d masadan %d tanesi açık.', count(array_filter($masalar, function ($m) { return $m['aktif']; })), count($acik))) . '</p>';
$gruplar = array();
foreach ($masalar as $m) if ($m['aktif']) $gruplar[$m['alan']][] = $m;
foreach ($gruplar as $alan => $liste) {
    echo '<section aria-labelledby="alan-' . e($alan) . '"><h2 id="alan-' . e($alan) . '">' . e(isset($alanlar[$alan]) ? $alanlar[$alan] : $alan) . '</h2><ul class="masa-listesi">';
    foreach ($liste as $m) {
        $a = isset($acik[$m['id']]) ? $acik[$m['id']] : null;
        echo '<li class="masa ' . ($a ? 'masa-acik' : 'masa-bos') . '"><span class="masa-adi">' . e($m['ad']) . '</span>: ';
        if ($a) {
            $h = adisyon_hesap($a['id']);
            $parca = array(t('açık'), t('hesap %s', fiyat_yaz($h['toplam'])));
            if ($h['odenen'] > 0) $parca[] = t('kalan %s', fiyat_yaz($h['kalan']));
            $parca[] = gecen_sure($a['acilis']);
            if (!empty($cagri[$m['id']])) $parca[] = t('%d çağrı bekliyor', $cagri[$m['id']]);
            if (!empty($onay[$m['id']])) $parca[] = t('%d QR siparişi onay bekliyor', $onay[$m['id']]);
            echo e(implode(', ', $parca)) . ' ';
            panel_dugmesi('mekan/masa.php', t('Adisyon'), array('masa' => $m['id']), 'dugme kucuk birincil');
        } else {
            echo e(t('boş, %d kişilik', $m['kapasite'])) . ' ';
            if (yetki_var('masa_yonet')) panel_islem($dosya, 'ac', t('Masayı aç'), array('masa' => $m['id']), 'dugme kucuk', '', false);
            panel_dugmesi('mekan/masa.php', t('Ayrıntı'), array('masa' => $m['id']), 'dugme kucuk');
        }
        echo '</li>';
    }
    echo '</ul></section>';
}
if (!$gruplar) echo '<p>' . e(t('Henüz masa yok.')) . '</p>';

if (yetki_var('ayar')) {
    echo '<section aria-labelledby="masa-tanim"><h2 id="masa-tanim">' . e(t('Masaları düzenle')) . '</h2>';
    echo '<p class="ipucu">' . e(t('Masa adı QR kodlarında ve ekranlarda görünür. Geçmiş hesabı olan masa silinmez, kullanım dışı bırakılır.')) . '</p>';
    $masa_formu = function ($m) use ($dosya, $alanlar) {
        $id = $m ? (int)$m['id'] : 0;
        $on = 'm' . $id . '-';
        echo '<form method="post" action="' . e(bag($dosya)) . '" class="form kutu" data-yerinde="evet">' . csrf_alan()
            . '<input type="hidden" name="islem" value="masa_kaydet"><input type="hidden" name="id" value="' . $id . '">';
        echo '<fieldset><legend>' . e($m ? $m['ad'] : t('Yeni masa ekle')) . '</legend>';
        echo '<div class="alan"><label for="masa-ad-' . $id . '">' . e(t('Masa adı')) . '</label><input id="masa-ad-' . $id . '" name="ad" maxlength="40" required value="' . e($m ? $m['ad'] : '') . '"></div>';
        echo '<div class="alan"><label for="' . $on . 'alan">' . e(t('Alan')) . '</label><select id="' . $on . 'alan" name="alan">';
        foreach ($alanlar as $k => $ad) echo '<option value="' . e($k) . '"' . sec($m ? $m['alan'] : 'ic', $k) . '>' . e($ad) . '</option>';
        echo '</select></div>';
        echo '<div class="alan alan-kisa"><label for="' . $on . 'kapasite">' . e(t('Kaç kişilik')) . '</label><input id="' . $on . 'kapasite" name="kapasite" type="number" min="1" max="99" value="' . ($m ? (int)$m['kapasite'] : 4) . '"></div>';
        echo '<div class="alan alan-kisa"><label for="' . $on . 'sira">' . e(t('Sıra')) . '</label><input id="' . $on . 'sira" name="sira" type="number" min="0" max="99999" value="' . ($m ? (int)$m['sira'] : 0) . '"></div>';
        if ($m) echo '<div class="alan onay"><input type="checkbox" id="' . $on . 'aktif" name="aktif" value="1"' . isaret($m['aktif']) . '><label for="' . $on . 'aktif">' . e(t('Kullanımda')) . '</label></div>';
        else echo '<input type="hidden" name="aktif" value="1">';
        echo '</fieldset><button type="submit" class="dugme birincil">' . e($m ? t('Kaydet') : t('Masayı ekle')) . '</button></form>';
        if ($m) panel_islem($dosya, 'masa_sil', t('%s masasını sil', $m['ad']), array('id' => $id), 'dugme tehlike', t('%s silinsin mi?', $m['ad']));
    };
    $masa_formu(null);
    foreach ($masalar as $m) {
        echo '<details class="kutu"><summary>' . e($m['ad'] . ($m['aktif'] ? '' : ', ' . t('kullanım dışı'))) . '</summary>';
        $masa_formu($m);
        echo '</details>';
    }
    echo '</section>';
}
panel_alt();
