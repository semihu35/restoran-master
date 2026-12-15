<?php
// HTML temizleyici. Sayfa içeriğinde yalnızca güvenli etiket ve öznitelikler kalır.
// Betik, stil, çerçeve, form, olay öznitelikleri (onclick gibi) ve javascript: adresleri silinir.

function html_izinli_etiketler() {
    return array(
        'p' => array(), 'br' => array(), 'hr' => array(),
        'h2' => array(), 'h3' => array(), 'h4' => array(), 'h5' => array(), 'h6' => array(),
        'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array(), 'u' => array(), 's' => array(),
        'mark' => array(), 'small' => array(), 'sub' => array(), 'sup' => array(), 'del' => array(), 'ins' => array(),
        'blockquote' => array('cite'), 'q' => array('cite'), 'cite' => array(), 'abbr' => array(), 'kbd' => array(), 'samp' => array(), 'var' => array(),
        'ul' => array(), 'ol' => array('start', 'reversed', 'type'), 'li' => array('value'),
        'dl' => array(), 'dt' => array(), 'dd' => array(),
        'a' => array('href', 'target', 'rel', 'hreflang'),
        'img' => array('src', 'alt', 'width', 'height', 'loading'),
        'pre' => array(), 'code' => array(),
        'span' => array(), 'div' => array(), 'section' => array(), 'article' => array(), 'aside' => array(),
        'figure' => array(), 'figcaption' => array(), 'time' => array('datetime'), 'address' => array(),
        'details' => array('open'), 'summary' => array(),
        'table' => array(), 'caption' => array(), 'thead' => array(), 'tbody' => array(), 'tfoot' => array(),
        'tr' => array(), 'th' => array('scope', 'colspan', 'rowspan'), 'td' => array('colspan', 'rowspan')
    );
}

// İçeriğiyle birlikte silinen etiketler.
function html_yasak_etiketler() {
    return array('script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'form', 'input',
                 'button', 'textarea', 'select', 'option', 'svg', 'math', 'template', 'noscript', 'link', 'meta',
                 'base', 'audio', 'video', 'source', 'track', 'canvas', 'dialog', 'portal', 'xml', 'title', 'head');
}

// Herkese açık öznitelikler. id ve class tutulur; id başına "k-" eklenir ki sayfanın kendi kimlikleriyle çakışmasın.
function html_ortak_oznitelikler() {
    return array('title', 'lang', 'dir', 'class', 'id', 'aria-label', 'aria-describedby', 'aria-hidden', 'role');
}

function guvenli_adres_mi($adres, $resim = false) {
    $adres = preg_replace('/[\x00-\x20\x7f]+/', '', (string)$adres);
    if ($adres === '') return false;
    if (strpos($adres, '//') === 0 || strpos($adres, '\\') !== false) return false;
    if ($adres[0] === '#' || $adres[0] === '/' || $adres[0] === '?' || $adres[0] === '.') return true;
    if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $adres, $m)) {
        $sema = strtolower($m[1]);
        $izinli = $resim ? array('http', 'https') : array('http', 'https', 'mailto', 'tel');
        return in_array($sema, $izinli, true);
    }
    // Şemasız göreli adres (sayfa/etkinlikler gibi). İki nokta üst üste içermez.
    return true;
}

function html_temizle($html) {
    $html = (string)$html;
    if (trim($html) === '') return '';
    if (!class_exists('DOMDocument')) return e(strip_tags($html));

    $dom = new DOMDocument('1.0', 'UTF-8');
    $onceki = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8"?><html><body><div id="temiz-kok">' . $html . '</div></body></html>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($onceki);

    $kok = $dom->getElementById('temiz-kok');
    if (!$kok) return '';
    html_dugum_temizle($kok, $dom);

    $cikti = '';
    foreach (iterator_to_array($kok->childNodes) as $cocuk) $cikti .= $dom->saveHTML($cocuk);
    return $cikti;
}

function html_dugum_temizle(DOMNode $dugum, DOMDocument $dom) {
    $izinli = html_izinli_etiketler();
    $yasak = html_yasak_etiketler();
    $ortak = html_ortak_oznitelikler();

    foreach (iterator_to_array($dugum->childNodes) as $cocuk) {
        if ($cocuk instanceof DOMComment || $cocuk instanceof DOMProcessingInstruction || $cocuk instanceof DOMCdataSection) {
            $dugum->removeChild($cocuk);
            continue;
        }
        if (!($cocuk instanceof DOMElement)) continue;
        $ad = strtolower($cocuk->nodeName);

        if (in_array($ad, $yasak, true)) {
            $dugum->removeChild($cocuk);
            continue;
        }
        // Sayfada tek birinci seviye başlık olur; içerikteki h1 ikinci seviyeye iner.
        if ($ad === 'h1') {
            $yeni = $dom->createElement('h2');
            while ($cocuk->firstChild) $yeni->appendChild($cocuk->firstChild);
            $dugum->replaceChild($yeni, $cocuk);
            $cocuk = $yeni;
            $ad = 'h2';
        }
        if (!isset($izinli[$ad])) {
            // Bilinmeyen etiket açılır, içindeki metin korunur.
            html_dugum_temizle($cocuk, $dom);
            while ($cocuk->firstChild) $dugum->insertBefore($cocuk->firstChild, $cocuk);
            $dugum->removeChild($cocuk);
            continue;
        }

        foreach (iterator_to_array($cocuk->attributes) as $oz) {
            $oad = strtolower($oz->nodeName);
            $deger = $oz->nodeValue;
            $tut = in_array($oad, $izinli[$ad], true) || in_array($oad, $ortak, true);
            if ($tut && ($oad === 'href' || $oad === 'cite') && !guvenli_adres_mi($deger)) $tut = false;
            if ($tut && $oad === 'src' && !guvenli_adres_mi($deger, true)) $tut = false;
            if ($tut && $oad === 'id' && !preg_match('/^[A-Za-z][A-Za-z0-9_\-]{0,60}$/', $deger)) $tut = false;
            if ($tut && $oad === 'role' && !in_array($deger, array('note', 'presentation', 'list', 'listitem', 'region'), true)) $tut = false;
            if ($tut && $oad === 'target' && $deger !== '_blank') $tut = false;
            if (!$tut) { $cocuk->removeAttribute($oz->nodeName); continue; }
            if ($oad === 'id' && strpos($deger, 'k-') !== 0) $cocuk->setAttribute('id', 'k-' . $deger);
        }

        if ($ad === 'a') {
            // Aynı sayfadaki çapa adresleri de "k-" ile eşleşsin.
            $href = $cocuk->getAttribute('href');
            if ($href !== '' && $href[0] === '#' && strlen($href) > 1 && strpos($href, '#k-') !== 0) $cocuk->setAttribute('href', '#k-' . substr($href, 1));
            if ($cocuk->getAttribute('target') === '_blank') {
                $cocuk->setAttribute('rel', 'noopener noreferrer');
                $not = $dom->createElement('span');
                $not->setAttribute('class', 'gorunmez');
                $not->appendChild($dom->createTextNode(' (' . t('yeni pencerede açılır') . ')'));
                $cocuk->appendChild($not);
            } elseif (preg_match('#^https?://#i', $href)) {
                $cocuk->setAttribute('rel', 'noopener');
            }
        }
        if ($ad === 'img') {
            if (!$cocuk->hasAttribute('src')) { $dugum->removeChild($cocuk); continue; }
            if (!$cocuk->hasAttribute('alt')) $cocuk->setAttribute('alt', '');
            $cocuk->setAttribute('loading', 'lazy');
        }
        html_dugum_temizle($cocuk, $dom);
    }
}
