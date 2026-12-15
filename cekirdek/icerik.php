<?php
// Sayfa içeriğini biçimlendirir. Üç biçim vardır:
// duz: düz metin. Boş satır paragraf, "## " ara başlık, "- " liste maddesi.
// markdown: Markdown. Kod blokları (üç ters tırnak), başlıklar, listeler, kalın, eğik, bağlantı, alıntı. Araya HTML de yazılabilir.
// html: doğrudan HTML.
// Hangi biçim seçilirse seçilsin sonuç HTML temizleyiciden geçer.
// Kısa kodlar tek başına bir satırda yazılır: [iletisim-formu], [iletisim-bilgi], [calisma-saatleri], [rezervasyon-dugmesi]

function icerik_bicimleri() {
    return array('duz' => t('Düz metin'), 'markdown' => t('Markdown'), 'html' => t('HTML'));
}

function kisa_kodlar() {
    return array('[iletisim-formu]', '[iletisim-bilgi]', '[calisma-saatleri]', '[rezervasyon-dugmesi]');
}

// İçeriği kısa kodlardan böler, her parçayı biçimine göre basar.
function icerik_bas($metin, $bicim = 'duz') {
    echo '<div class="icerik">';
    $satirlar = preg_split('/\r\n|\n|\r/', (string)$metin);
    $parca = array();
    $kodda = false;
    foreach ($satirlar as $satir) {
        if (preg_match('/^\s*(```|~~~)/', $satir)) $kodda = !$kodda;
        $temiz = trim($satir);
        if (!$kodda && in_array($temiz, kisa_kodlar(), true)) {
            echo icerik_html(implode("\n", $parca), $bicim);
            $parca = array();
            kisa_kod_bas($temiz);
            continue;
        }
        $parca[] = $satir;
    }
    echo icerik_html(implode("\n", $parca), $bicim);
    echo '</div>';
}

function kisa_kod_bas($kod) {
    if ($kod === '[iletisim-formu]') iletisim_formu_bas();
    elseif ($kod === '[iletisim-bilgi]') iletisim_bilgi_bas();
    elseif ($kod === '[calisma-saatleri]') calisma_saatleri_bas();
    elseif ($kod === '[rezervasyon-dugmesi]' && rezervasyon_acik_mi()) {
        echo '<p>'; gezinme_dugmesi('rezervasyon', t('Rezervasyon yap'), 'dugme birincil'); echo '</p>';
    }
}

function icerik_html($metin, $bicim) {
    if (trim($metin) === '') return '';
    if ($bicim === 'html') return html_temizle($metin);
    if ($bicim === 'markdown') return html_temizle(markdown_cevir($metin));
    return html_temizle(duz_metin_cevir($metin));
}

function duz_metin_cevir($metin) {
    $cikti = '';
    $paragraf = array();
    $liste = array();
    $kapat = function () use (&$paragraf, &$liste, &$cikti) {
        if ($paragraf) { $cikti .= '<p>' . e(implode(' ', $paragraf)) . '</p>'; $paragraf = array(); }
        if ($liste) {
            $cikti .= '<ul>';
            foreach ($liste as $m) $cikti .= '<li>' . e($m) . '</li>';
            $cikti .= '</ul>';
            $liste = array();
        }
    };
    foreach (preg_split('/\r\n|\n|\r/', $metin) as $ham) {
        $satir = trim($ham);
        if ($satir === '') { $kapat(); continue; }
        if (strpos($satir, '## ') === 0) { $kapat(); $cikti .= '<h2>' . e(trim(substr($satir, 3))) . '</h2>'; continue; }
        if (strpos($satir, '- ') === 0) {
            if ($paragraf) { $p = $paragraf; $paragraf = array(); $cikti .= '<p>' . e(implode(' ', $p)) . '</p>'; }
            $liste[] = trim(substr($satir, 2));
            continue;
        }
        if ($liste) $kapat();
        $paragraf[] = $satir;
    }
    $kapat();
    return $cikti;
}

// Küçük, bağımsız Markdown çevirici. Dış kütüphane gerekmez.
function markdown_cevir($metin) {
    $satirlar = preg_split('/\r\n|\n|\r/', $metin);
    $cikti = '';
    $i = 0;
    $n = count($satirlar);
    $paragraf = array();
    $paragrafi_kapat = function () use (&$paragraf, &$cikti) {
        if ($paragraf) { $cikti .= '<p>' . md_satir_ici(implode("\n", $paragraf)) . '</p>' . "\n"; $paragraf = array(); }
    };

    while ($i < $n) {
        $satir = $satirlar[$i];
        $temiz = trim($satir);

        // Kod bloğu
        if (preg_match('/^\s*(```|~~~)\s*([A-Za-z0-9_+\-]*)\s*$/', $satir, $m)) {
            $paragrafi_kapat();
            $cit = $m[1];
            $dil = $m[2];
            $kod = array();
            $i++;
            while ($i < $n && !preg_match('/^\s*' . preg_quote($cit, '/') . '\s*$/', $satirlar[$i])) { $kod[] = $satirlar[$i]; $i++; }
            $i++;
            $sinif = $dil !== '' ? ' class="language-' . e(strtolower($dil)) . '"' : '';
            $etiket = $dil !== '' ? ' aria-label="' . e(t('Kod örneği') . ': ' . $dil) . '"' : ' aria-label="' . e(t('Kod örneği')) . '"';
            $cikti .= '<pre' . $etiket . ' role="region"><code' . $sinif . '>' . e(implode("\n", $kod)) . '</code></pre>' . "\n";
            continue;
        }
        if ($temiz === '') { $paragrafi_kapat(); $i++; continue; }

        // Başlık. Tek diyez de ikinci seviye olur, sayfanın birinci başlığı sayfa adıdır.
        if (preg_match('/^(#{1,6})\s+(.+?)\s*#*\s*$/', $temiz, $m)) {
            $paragrafi_kapat();
            $seviye = max(2, strlen($m[1]));
            $cikti .= '<h' . $seviye . '>' . md_satir_ici($m[2]) . '</h' . $seviye . '>' . "\n";
            $i++;
            continue;
        }
        // Yatay çizgi
        if (preg_match('/^(\*\s*){3,}$|^(-\s*){3,}$|^(_\s*){3,}$/', $temiz)) {
            $paragrafi_kapat();
            $cikti .= "<hr>\n";
            $i++;
            continue;
        }
        // Alıntı
        if (strpos($temiz, '>') === 0 && !preg_match('/^>\s*$/', $temiz) || $temiz === '>') {
            if (preg_match('/^<[a-z\/!]/i', $temiz)) { /* HTML, alıntı değil */ } else {
                $paragrafi_kapat();
                $alinti = array();
                while ($i < $n && strpos(ltrim($satirlar[$i]), '>') === 0) { $alinti[] = preg_replace('/^\s*>\s?/', '', $satirlar[$i]); $i++; }
                $cikti .= '<blockquote>' . markdown_cevir(implode("\n", $alinti)) . "</blockquote>\n";
                continue;
            }
        }
        // Liste
        if (preg_match('/^([-*+]|\d{1,3}[.)])\s+/', $temiz, $m)) {
            $paragrafi_kapat();
            $sirali = ctype_digit(substr($m[1], 0, 1));
            $maddeler = array();
            while ($i < $n) {
                $t = trim($satirlar[$i]);
                if ($sirali && preg_match('/^\d{1,3}[.)]\s+(.*)$/', $t, $mm)) $maddeler[] = $mm[1];
                elseif (!$sirali && preg_match('/^[-*+]\s+(.*)$/', $t, $mm)) $maddeler[] = $mm[1];
                elseif ($t !== '' && $maddeler && preg_match('/^\s{2,}/', $satirlar[$i])) $maddeler[count($maddeler) - 1] .= ' ' . $t;
                else break;
                $i++;
            }
            $et = $sirali ? 'ol' : 'ul';
            $cikti .= '<' . $et . '>';
            foreach ($maddeler as $md) $cikti .= '<li>' . md_satir_ici($md) . '</li>';
            $cikti .= '</' . $et . ">\n";
            continue;
        }
        // Satır başında HTML bloğu: boş satıra kadar olduğu gibi alınır (sonra temizlenir).
        if (preg_match('/^<(\/?)([a-z][a-z0-9]*)\b/i', $temiz)) {
            $paragrafi_kapat();
            $blok = array();
            while ($i < $n && trim($satirlar[$i]) !== '') { $blok[] = $satirlar[$i]; $i++; }
            $cikti .= implode("\n", $blok) . "\n";
            continue;
        }
        $paragraf[] = $temiz;
        $i++;
    }
    $paragrafi_kapat();
    return $cikti;
}

// Satır içi: `kod`, **kalın**, *eğik*, ~~üstü çizili~~, [bağlantı](adres), ![resim](adres)
function md_satir_ici($metin) {
    $saklanan = array();
    $sakla = function ($html) use (&$saklanan) {
        $saklanan[] = $html;
        return "\x02" . (count($saklanan) - 1) . "\x03";
    };
    $metin = str_replace(array("\x02", "\x03"), '', $metin);
    $metin = preg_replace_callback('/`([^`]+)`/', function ($m) use ($sakla) { return $sakla('<code>' . e($m[1]) . '</code>'); }, $metin);
    $metin = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)(?:\s+"[^"]*")?\)/', function ($m) use ($sakla) {
        return $sakla('<img src="' . e($m[2]) . '" alt="' . e($m[1]) . '">');
    }, $metin);
    $metin = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)(?:\s+"[^"]*")?\)/', function ($m) use ($sakla) {
        return $sakla('<a href="' . e($m[2]) . '">') . $m[1] . $sakla('</a>');
    }, $metin);
    $metin = preg_replace_callback('/<(https?:\/\/[^\s>]+)>/', function ($m) use ($sakla) { return $sakla('<a href="' . e($m[1]) . '">' . e($m[1]) . '</a>'); }, $metin);
    $metin = preg_replace('/\*\*(.+?)\*\*|__(.+?)__/s', '<strong>$1$2</strong>', $metin);
    $metin = preg_replace('/(?<![\*\w])\*(?!\s)(.+?)(?<!\s)\*(?!\*)/s', '<em>$1</em>', $metin);
    $metin = preg_replace('/~~(.+?)~~/s', '<del>$1</del>', $metin);
    $metin = preg_replace('/ {2,}\n/', "<br>\n", $metin);
    return preg_replace_callback('/\x02(\d+)\x03/', function ($m) use ($saklanan) { return $saklanan[(int)$m[1]]; }, $metin);
}

// Sayfa açıklaması: metnin ilk cümleleri, 155 karakterde kelime sonundan kesilir.
function sayfa_aciklamasi($metin = '') {
    $metin = preg_replace('/```.*?```/s', ' ', (string)$metin);
    $metin = trim(preg_replace('/\s+/u', ' ', strip_tags($metin)));
    $metin = preg_replace('/[#*_>`\[\]]+/u', '', $metin);
    $metin = trim(preg_replace('/\s+/u', ' ', $metin));
    if (mb_strlen($metin) < 20) return ayar_dil('site_aciklamasi');
    if (mb_strlen($metin) <= 155) return $metin;
    $kisa = mb_substr($metin, 0, 155);
    $son = mb_strrpos($kisa, ' ');
    return ($son ? mb_substr($kisa, 0, $son) : $kisa) . '...';
}

// WhatsApp numarasını wa.me biçimine çevirir. Türkiye numarası 0 ile ya da 10 hane yazılmışsa 90 eklenir.
function whatsapp_numarasi($no) {
    $wa = preg_replace('/[^0-9]/', '', (string)$no);
    if (strlen($wa) < 10 || strlen($wa) > 15) return '';
    if ($wa[0] === '0') $wa = '9' . $wa;
    elseif (strlen($wa) === 10) $wa = '90' . $wa;
    return $wa;
}

// İletişim bilgileri. Ayarlarda boş bırakılan alan sitede hiç görünmez.
function iletisim_bilgi_bas($baslik_duzeyi = 2) {
    $sosyal = sosyal_hesaplar();
    $eposta = ayar('iletisim_eposta');
    $telefon = ayar('iletisim_telefon');
    $whatsapp = whatsapp_numarasi(ayar('iletisim_whatsapp'));
    $adres = ayar_dil('iletisim_adres');
    $harita = ayar('harita_adresi');
    if ($harita !== '' && !preg_match('#^https://#i', $harita)) $harita = '';
    if (!$eposta && !$telefon && !$whatsapp && !$adres && !$sosyal) return;
    $h = (int)$baslik_duzeyi;

    echo '<section class="kutu" aria-labelledby="iletisim-bilgi-baslik">';
    echo '<h' . $h . ' id="iletisim-bilgi-baslik">' . e(t('İletişim bilgileri')) . '</h' . $h . '>';
    if ($adres || $telefon || $eposta) {
        echo '<ul>';
        if ($adres) echo '<li>' . e(t('Adres')) . ': ' . e($adres) . '</li>';
        if ($telefon) echo '<li>' . e(t('Telefon')) . ': ' . e($telefon) . '</li>';
        if ($eposta) echo '<li>' . e(t('E-posta')) . ': ' . e($eposta) . '</li>';
        echo '</ul>';
    }
    $yeni = '<span class="gorunmez"> (' . e(t('yeni pencerede açılır')) . ')</span>';
    if ($eposta || $telefon || $whatsapp || $adres) {
        echo '<div class="dugmeler" role="group" aria-label="' . e(t('İletişim düğmeleri')) . '">';
        if ($telefon) echo '<a class="dugme" href="tel:' . e(preg_replace('/[^0-9+]/', '', $telefon)) . '">' . e(t('Ara')) . '</a>';
        if ($whatsapp) echo '<a class="dugme" href="https://wa.me/' . e($whatsapp) . '" rel="noopener" target="_blank">' . e(t('WhatsApp\'tan yaz')) . $yeni . '</a>';
        if ($eposta) echo '<a class="dugme" href="mailto:' . e($eposta) . '">' . e(t('E-posta gönder')) . '</a>';
        if ($harita) echo '<a class="dugme" href="' . e($harita) . '" rel="noopener" target="_blank">' . e(t('Haritada göster')) . $yeni . '</a>';
        elseif ($adres) echo '<a class="dugme" href="https://www.google.com/maps/search/?api=1&amp;query=' . e(rawurlencode($adres)) . '" rel="noopener" target="_blank">' . e(t('Yol tarifi al')) . $yeni . '</a>';
        echo '</div>';
    }
    if ($sosyal) {
        echo '<h' . ($h + 1) . '>' . e(t('Sosyal medya')) . '</h' . ($h + 1) . '><ul>';
        foreach ($sosyal as $s) echo '<li><a href="' . e($s['adres']) . '" rel="noopener" target="_blank">' . e(t('%s sayfamız', $s['ad'])) . $yeni . '</a></li>';
        echo '</ul>';
    }
    echo '</section>';
}

function iletisim_formu_bas() {
    if (!modul_acik('iletisim_acik')) {
        echo '<p>' . e(t('İletişim formu şu anda kapalı.')) . '</p>';
        return;
    }
    ?>
<section class="kutu" aria-labelledby="iletisim-form-baslik">
  <h2 id="iletisim-form-baslik"><?php echo e(t('İletişim formu')); ?></h2>
  <form method="post" action="<?php echo e(yol_bagi('iletisim')); ?>" class="form">
    <?php echo csrf_alan(); echo tuzak_alani(); ?>
    <div class="alan">
      <label for="il-ad"><?php echo e(t('Adın ve soyadın')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
      <input id="il-ad" name="ad" type="text" required autocomplete="name" maxlength="80">
    </div>
    <div class="alan">
      <label for="il-eposta"><?php echo e(t('E-posta adresin')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
      <input id="il-eposta" name="eposta" type="email" required autocomplete="email" maxlength="120">
    </div>
    <div class="alan">
      <label for="il-konu"><?php echo e(t('Konu')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
      <input id="il-konu" name="konu" type="text" required maxlength="120">
    </div>
    <div class="alan">
      <label for="il-mesaj"><?php echo e(t('Mesajın')); ?> (<?php echo e(t('zorunlu')); ?>)</label>
      <textarea id="il-mesaj" name="mesaj" rows="6" required maxlength="2000"></textarea>
    </div>
    <button type="submit" class="dugme birincil"><?php echo e(t('Mesajı gönder')); ?></button>
  </form>
</section>
<?php
}

function calisma_saatleri_bas() {
    $gunler = gun_adlari();
    $bugun = (int)yerel_zaman()->format('N');
    echo '<section class="kutu" aria-labelledby="saatler-baslik"><h2 id="saatler-baslik">' . e(t('Çalışma saatleri')) . '</h2><ul class="saat-listesi">';
    foreach (calisma_saatleri() as $g => $s) {
        $metin = $gunler[$g] . ($g === $bugun ? ' (' . t('bugün') . ')' : '') . ': ' . ($s['acik'] ? $s['ac'] . ' - ' . $s['kapa'] : t('kapalı'));
        echo '<li>' . e($metin) . '</li>';
    }
    echo '</ul>';
    $yakin = tum_satirlar('SELECT * FROM kapali_gunler WHERE tarih >= ? ORDER BY tarih LIMIT 10', array(bugun()));
    if ($yakin) {
        echo '<h3>' . e(t('Kapalı olduğumuz özel günler')) . '</h3><ul>';
        foreach ($yakin as $k) echo '<li>' . e(gun_yaz($k['tarih']) . (cift($k, 'aciklama') !== '' ? ', ' . cift($k, 'aciklama') : '')) . '</li>';
        echo '</ul>';
    }
    echo '</section>';
}
