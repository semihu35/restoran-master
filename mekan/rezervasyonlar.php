<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Rezervasyonlar: güne göre liste, onay, ret, geldi ve gelmedi işaretleri, telefonla gelen rezervasyonu ekleme.
 */
require_once __DIR__ . '/ortak.php';
$dosya = 'mekan/rezervasyonlar.php';
giris_zorunlu('rezervasyon');

if (panel_post_denetle($dosya)) {
    panel_izin('rezervasyon', $dosya);
    $islem = girdi('islem');
    if ($islem === 'durum') {
        $durum = girdi('durum');
        $r = tek_satir('SELECT * FROM rezervasyonlar WHERE id = ?', array(sayi_girdisi('id')));
        if (!$r) panel_hata(t('Rezervasyon bulunamadı.'), $dosya);
        if (!is_string($durum) || !isset(rezervasyon_durumlari()[$durum])) panel_hata(t('Geçersiz durum.'), $dosya);
        if (!rezervasyon_durum_degistir($r['id'], $durum)) panel_sonuc(t('Değişiklik yok.'), $dosya);
        $eposta = in_array($durum, array('onayli', 'reddedildi', 'iptal'), true) && $r['eposta'] ? ' ' . t('Misafire e-posta gönderildi.') : '';
        panel_sonuc(t('%s: %s.', $r['ad'], rezervasyon_durumlari()[$durum]) . $eposta, $dosya, '', array('yenile' => true));
    }
    if ($islem === 'masa') {
        $h = rezervasyon_masa_ata(sayi_girdisi('id'), sayi_girdisi('masa'));
        if ($h) panel_hata($h, $dosya, 'rm-' . sayi_girdisi('id'));
        panel_sonuc(t('Masa ataması kaydedildi.'), $dosya, '', array('yenile' => true));
    }
    if ($islem === 'ekle') {
        $v = array();
        foreach (array('ad', 'telefon', 'eposta', 'tarih', 'saat', 'kisi', 'alan', 'notu', 'mama_sandalyesi') as $a) $v[$a] = girdi_metin($a, 500);
        $v['tekerlekli'] = evet_mi('tekerlekli');
        $s = rezervasyon_denetle($v, true);
        if (isset($s['hata'])) panel_hata($s['hata'][1], $dosya, 'r-' . $s['hata'][0]);
        $r = rezervasyon_kaydet($s['veri'], 'panel');
        islem_kaydet('rezervasyon', t('Panelden eklendi: %s, %s %s', $r['ad'], $r['tarih'], $r['saat']));
        if (yerinde_istek_mi()) json_yaz(array('tamam' => true, 'mesaj' => t('Rezervasyon eklendi: %s, %s %s, %d kişi.', $r['ad'], gun_yaz($r['tarih']), $r['saat'], $r['kisi']), 'git' => bag($dosya . '?tarih=' . $r['tarih'])));
        kutu_bildir(t('Rezervasyon eklendi.'));
        yonlendir($dosya . '?tarih=' . $r['tarih']);
    }
    panel_hata(t('Geçersiz işlem.'), $dosya);
}

$durumlar = rezervasyon_durumlari();
$gorunum = girdi('gorunum');
$tarih = girdi('tarih');
if (!is_string($tarih) || !tarih_gecerli($tarih)) $tarih = bugun();
panel_ust(t('Rezervasyonlar'));
if (!rezervasyon_acik_mi()) echo '<p class="mesaj mesaj-uyari" role="note">' . e(t('Sitedeki rezervasyon formu kapalı. Buradan telefonla gelen rezervasyonları yine ekleyebilirsin.')) . '</p>';

$bekleyen = (int)tek_deger("SELECT COUNT(*) FROM rezervasyonlar WHERE durum = 'bekliyor' AND tarih >= ?", array(bugun()));
echo '<div class="dugmeler">';
panel_dugmesi($dosya, t('Bugün'), array(), 'dugme', $gorunum === '' && $tarih === bugun());
panel_dugmesi($dosya, t('Onay bekleyenler (%d)', $bekleyen), array('gorunum' => 'bekleyen'), 'dugme', $gorunum === 'bekleyen');
panel_dugmesi($dosya, t('Yaklaşan bütün rezervasyonlar'), array('gorunum' => 'yaklasan'), 'dugme', $gorunum === 'yaklasan');
echo '</div>';
echo '<form method="get" action="' . e(bag($dosya)) . '" class="form satir-formu"><div class="alan"><label for="r-gun">' . e(t('Gün seç')) . '</label><input type="date" id="r-gun" name="tarih" value="' . e($tarih) . '"></div><button type="submit" class="dugme">' . e(t('Göster')) . '</button></form>';

if ($gorunum === 'bekleyen') {
    $baslik = t('Onay bekleyen rezervasyonlar');
    $liste = tum_satirlar("SELECT * FROM rezervasyonlar WHERE durum = 'bekliyor' AND tarih >= ? ORDER BY tarih, saat", array(bugun()));
} elseif ($gorunum === 'yaklasan') {
    $baslik = t('Yaklaşan rezervasyonlar');
    $liste = tum_satirlar("SELECT * FROM rezervasyonlar WHERE tarih >= ? AND durum IN ('bekliyor', 'onayli') ORDER BY tarih, saat LIMIT 300", array(bugun()));
} else {
    $baslik = gun_yaz($tarih);
    $liste = tum_satirlar('SELECT * FROM rezervasyonlar WHERE tarih = ? ORDER BY saat, id', array($tarih));
}
$kisi = 0;
foreach ($liste as $r) if (in_array($r['durum'], array('bekliyor', 'onayli', 'geldi'), true)) $kisi += (int)$r['kisi'];
echo '<section aria-labelledby="rez-liste"><h2 id="rez-liste">' . e($baslik) . '</h2>';
echo '<p>' . e(t('%d rezervasyon, beklenen %d kişi.', count($liste), $kisi)) . '</p>';
if ($liste) {
    echo '<ul class="kart-listesi">';
    $onceki = '';
    foreach ($liste as $r) {
        $ozet = ($gorunum !== '' ? gun_yaz($r['tarih']) . ', ' : '') . $r['saat'] . ', ' . $r['ad'] . ', ' . t('%d kişi', $r['kisi']);
        echo '<li><h3>' . e($ozet) . '</h3><p>' . e($durumlar[$r['durum']] ?? $r['durum']) . ($r['kaynak'] === 'panel' ? ', ' . e(t('panelden eklendi')) : '') . '</p>';
        echo '<p class="on-satir">' . nl2br(e(rezervasyon_ozeti($r)), false) . ($r['eposta'] ? '<br>' . e(t('E-posta')) . ': ' . e($r['eposta']) : '') . '</p>';
        $masa_adi = $r['masa_id'] ? tek_deger('SELECT ad FROM masalar WHERE id = ?', array($r['masa_id'])) : null;
        echo '<p>' . e($masa_adi ? t('Ayrılan masa: %s', $masa_adi) : t('Henüz masa ayrılmadı.')) . '</p>';
        if (in_array($r['durum'], array('bekliyor', 'onayli'), true)) {
            $oneriler = rezervasyon_masa_onerileri($r);
            $oneri_id = array();
            foreach ($oneriler as $m) $oneri_id[(int)$m['id']] = true;
            $sec = '<div class="alan"><label for="rm-' . (int)$r['id'] . '">' . e(t('Masa ayır: %s', $r['ad'])) . '</label><select id="rm-' . (int)$r['id'] . '" name="masa">'
                . '<option value="0">' . e(t('Masa ayırma')) . '</option>';
            if ($oneriler) {
                $sec .= '<optgroup label="' . e(t('Uygun masalar, önerilen önce')) . '">';
                foreach ($oneriler as $i => $m) $sec .= '<option value="' . (int)$m['id'] . '"' . sec((int)$r['masa_id'], (int)$m['id']) . '>' . e($m['ad'] . ', ' . t('%d kişilik', $m['kapasite']) . ($i === 0 ? ', ' . t('önerilen') : '')) . '</option>';
                $sec .= '</optgroup>';
            }
            $digerleri = array_filter(tum_satirlar('SELECT * FROM masalar WHERE aktif = 1 ORDER BY sira, ad'), function ($m) use ($oneri_id) { return !isset($oneri_id[(int)$m['id']]); });
            if ($digerleri) {
                $sec .= '<optgroup label="' . e(t('Diğer masalar (küçük ya da bu saatte dolu)')) . '">';
                foreach ($digerleri as $m) $sec .= '<option value="' . (int)$m['id'] . '"' . sec((int)$r['masa_id'], (int)$m['id']) . '>' . e($m['ad'] . ', ' . t('%d kişilik', $m['kapasite'])) . '</option>';
                $sec .= '</optgroup>';
            }
            $sec .= '</select></div>';
            echo '<form method="post" action="' . e(bag($dosya)) . '" class="satir-formu" data-yerinde="evet">' . csrf_alan()
                . '<input type="hidden" name="islem" value="masa"><input type="hidden" name="id" value="' . (int)$r['id'] . '">' . $sec
                . '<button type="submit" class="dugme kucuk">' . e(t('Masayı kaydet')) . '</button></form>';
        }
        $gecmis = rezervasyon_gecmisi($r['id']);
        if ($gecmis) {
            echo '<details><summary>' . e(t('Geçmiş: %s', $r['ad'])) . '</summary><ul>';
            foreach ($gecmis as $g) echo '<li>' . e(tarih_yaz($g['tarih']) . ', ' . (string)$g['aciklama'] . ($g['ad_soyad'] ? ', ' . $g['ad_soyad'] : '')) . '</li>';
            echo '</ul></details>';
        }
        echo '<div class="dugmeler">';
        $secenek = array();
        if ($r['durum'] === 'bekliyor') $secenek = array('onayli' => t('Onayla'), 'reddedildi' => t('Reddet'));
        elseif ($r['durum'] === 'onayli') $secenek = array('geldi' => t('Geldi'), 'gelmedi' => t('Gelmedi'), 'iptal' => t('İptal et'));
        elseif (in_array($r['durum'], array('geldi', 'gelmedi'), true)) $secenek = array('onayli' => t('Durumu geri al'));
        foreach ($secenek as $d => $ad) {
            $onay = in_array($d, array('reddedildi', 'iptal'), true) ? t('%s rezervasyonu: %s. Emin misin? Misafirin e-postası varsa bilgi gider.', $r['ad'], $ad) : '';
            panel_islem($dosya, 'durum', $ad . ': ' . $r['ad'], array('id' => $r['id'], 'durum' => $d), $d === 'onayli' ? 'dugme birincil kucuk' : 'dugme kucuk', $onay);
        }
        echo '</div></li>';
    }
    echo '</ul>';
} else {
    echo '<p>' . e(t('Rezervasyon yok.')) . '</p>';
}
echo '</section>';

$alanlar = rezervasyon_alanlari() ?: masa_alanlari();
?>
<section aria-labelledby="rez-ekle"><h2 id="rez-ekle"><?php echo e(t('Telefonla gelen rezervasyonu ekle')); ?></h2>
<p><?php echo e(t('Panelden eklenen rezervasyon doğrudan onaylanır. Doluluk denetlenmez, kararı sen verirsin.')); ?></p>
<form method="post" action="<?php echo e(bag($dosya)); ?>" class="form" data-yerinde="evet">
  <?php echo csrf_alan(); ?><input type="hidden" name="islem" value="ekle">
  <div class="alan"><label for="r-ad"><?php echo e(t('Ad soyad')); ?></label><input id="r-ad" name="ad" maxlength="80" required></div>
  <div class="alan"><label for="r-telefon"><?php echo e(t('Telefon')); ?></label><input id="r-telefon" name="telefon" type="tel" maxlength="30" required></div>
  <div class="alan"><label for="r-eposta"><?php echo e(t('E-posta, isteğe bağlı (yazılırsa onay e-postası gider)')); ?></label><input id="r-eposta" name="eposta" type="email" maxlength="120"></div>
  <div class="alan"><label for="r-tarih"><?php echo e(t('Tarih')); ?></label><input id="r-tarih" name="tarih" type="date" required value="<?php echo e($tarih); ?>"></div>
  <div class="alan"><label for="r-saat"><?php echo e(t('Saat')); ?></label><input id="r-saat" name="saat" type="time" required></div>
  <div class="alan alan-kisa"><label for="r-kisi"><?php echo e(t('Kişi sayısı')); ?></label><input id="r-kisi" name="kisi" type="number" min="1" max="<?php echo rez_en_cok_kisi(); ?>" value="2" required></div>
  <div class="alan"><label for="r-alan"><?php echo e(t('Alan, isteğe bağlı')); ?></label><select id="r-alan" name="alan"><option value=""><?php echo e(t('Fark etmez')); ?></option>
    <?php foreach ($alanlar as $k => $ad) echo '<option value="' . e($k) . '">' . e($ad) . '</option>'; ?></select></div>
  <div class="alan alan-kisa"><label for="r-mama_sandalyesi"><?php echo e(t('Mama sandalyesi')); ?></label><input id="r-mama_sandalyesi" name="mama_sandalyesi" type="number" min="0" max="10" value="0"></div>
  <div class="alan onay"><input type="checkbox" id="r-tekerlekli" name="tekerlekli" value="1"><label for="r-tekerlekli"><?php echo e(t('Tekerlekli sandalye ile gelinecek')); ?></label></div>
  <div class="alan"><label for="r-notu"><?php echo e(t('Not, isteğe bağlı')); ?></label><textarea id="r-notu" name="notu" maxlength="500" rows="2"></textarea></div>
  <button type="submit" class="dugme birincil"><?php echo e(t('Rezervasyonu ekle')); ?></button>
</form></section>
<?php
panel_alt();
