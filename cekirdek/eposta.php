<?php
// E-posta gönderimi. SMTP sunucusu tanımlıysa doğrudan SMTP ile, değilse PHP'nin mail işleviyle gönderilir.
// Dış kütüphane gerekmez. Başlıklara satır sonu sızdırılamaz.

function baslik_temizle($metin) {
    return trim(str_replace(array("\r", "\n", "\0"), ' ', (string)$metin));
}

function kodlu_baslik($metin) {
    $metin = baslik_temizle($metin);
    return preg_match('/^[\x20-\x7e]*$/', $metin) ? $metin : '=?UTF-8?B?' . base64_encode($metin) . '?=';
}

function eposta_gonder($kime, $konu, $govde, &$hata = '') {
    $kime = baslik_temizle($kime);
    if (!filter_var($kime, FILTER_VALIDATE_EMAIL)) { $hata = t('Alıcı adresi geçersiz.'); return false; }
    $gonderen = baslik_temizle(ayar('smtp_gonderen', ayar('iletisim_eposta')));
    if (!filter_var($gonderen, FILTER_VALIDATE_EMAIL)) {
        $alan = parse_url(tam_adres(''), PHP_URL_HOST);
        $gonderen = 'noreply@' . ($alan && strpos($alan, '.') !== false ? $alan : 'localhost.localdomain');
    }
    $gonderen_ad = kodlu_baslik(ayar('smtp_gonderen_adi', ayar('site_adi', 'Restoran')));
    $konu_baslik = kodlu_baslik($konu);
    $alan_adi = substr(strrchr($gonderen, '@'), 1);
    $basliklar = array(
        'Date: ' . date('r'),
        'From: ' . $gonderen_ad . ' <' . $gonderen . '>',
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $alan_adi . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'X-Mailer: Restoran Master'
    );
    $yanit_adresi = baslik_temizle(ayar('smtp_yanit', ayar('iletisim_eposta')));
    if (filter_var($yanit_adresi, FILTER_VALIDATE_EMAIL)) $basliklar[] = 'Reply-To: ' . $yanit_adresi;
    $kodlu_govde = rtrim(chunk_split(base64_encode(str_replace("\r\n", "\n", (string)$govde))));

    if (ayar_var_mi('smtp_sunucu')) {
        return smtp_gonder($gonderen, $kime, $konu_baslik, $basliklar, $kodlu_govde, $hata);
    }
    if (!function_exists('mail')) { $hata = t('Sunucuda e-posta gönderme işlevi kapalı. SMTP ayarlarını doldur.'); return false; }
    $tamam = @mail($kime, $konu_baslik, $kodlu_govde, implode("\r\n", $basliklar));
    if (!$tamam) $hata = t('Sunucu e-postayı kabul etmedi. SMTP ayarlarını doldurmayı dene.');
    return $tamam;
}

function smtp_gonder($gonderen, $kime, $konu, $basliklar, $govde, &$hata) {
    $sunucu = baslik_temizle(ayar('smtp_sunucu'));
    $port = (int)ayar('smtp_port', '587');
    $guvenlik = ayar('smtp_guvenlik', 'tls');
    if (!preg_match('/^[a-z0-9.\-]+$/i', $sunucu) || $port < 1 || $port > 65535) { $hata = t('SMTP sunucu adı geçersiz.'); return false; }

    $baglam = stream_context_create(array('ssl' => array('verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $sunucu)));
    $adres = ($guvenlik === 'ssl' ? 'ssl://' : 'tcp://') . $sunucu . ':' . $port;
    $s = @stream_socket_client($adres, $no, $metin, 12, STREAM_CLIENT_CONNECT, $baglam);
    if (!$s) { $hata = t('SMTP sunucusuna bağlanılamadı.') . ' ' . $metin; return false; }
    stream_set_timeout($s, 12);

    $oku = function () use ($s) {
        $yanit = '';
        while (($satir = fgets($s, 1024)) !== false) {
            $yanit .= $satir;
            if (strlen($satir) < 4 || $satir[3] === ' ') break;
        }
        return $yanit;
    };
    $komut = function ($metin, $beklenen) use ($s, $oku, &$hata) {
        if ($metin !== null) fwrite($s, $metin . "\r\n");
        $yanit = $oku();
        if (!in_array((int)substr($yanit, 0, 3), (array)$beklenen, true)) {
            $hata = t('SMTP sunucusu reddetti:') . ' ' . trim($yanit);
            return false;
        }
        return $yanit;
    };
    $ehlo = 'EHLO ' . (preg_replace('/[^a-z0-9.\-]/i', '', (string)parse_url(tam_adres(''), PHP_URL_HOST)) ?: 'localhost');

    $tamam = $komut(null, 220) && $komut($ehlo, 250);
    if ($tamam && $guvenlik === 'tls') {
        $tamam = $komut('STARTTLS', 220)
            && @stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)
            && $komut($ehlo, 250);
        if (!$tamam && !$hata) $hata = t('Güvenli bağlantı (TLS) kurulamadı.');
    }
    $kullanici = ayar('smtp_kullanici');
    if ($tamam && $kullanici !== '') {
        $tamam = $komut('AUTH LOGIN', 334) && $komut(base64_encode($kullanici), 334)
            && $komut(base64_encode(smtp_sifresi()), 235);
        if (!$tamam) $hata = t('SMTP kullanıcı adı ya da şifre kabul edilmedi.');
    }
    $tamam = $tamam && $komut('MAIL FROM:<' . $gonderen . '>', 250)
        && $komut('RCPT TO:<' . $kime . '>', array(250, 251))
        && $komut('DATA', 354);
    if ($tamam) {
        $ileti = implode("\r\n", array_merge($basliklar, array('To: <' . $kime . '>', 'Subject: ' . $konu))) . "\r\n\r\n"
            . str_replace("\n", "\r\n", $govde);
        $ileti = preg_replace('/^\./m', '..', $ileti);
        $tamam = $komut($ileti . "\r\n.", 250);
    }
    @fwrite($s, "QUIT\r\n");
    @fclose($s);
    return (bool)$tamam;
}

// SMTP şifresi veri tabanında düz tutulmaz; yapılandırma dosyasındaki anahtarla şifrelenir.
function gizli_anahtar() {
    static $anahtar = null;
    if ($anahtar !== null) return $anahtar;
    $y = require yapilandirma_dosyasi();
    $anahtar = hash('sha256', isset($y['gizli_anahtar']) ? $y['gizli_anahtar'] : ($y['sifre'] . $y['veritabani']), true);
    return $anahtar;
}

function gizle($metin) {
    if ($metin === '') return '';
    $iv = random_bytes(12);
    $etiket = '';
    $sifreli = openssl_encrypt($metin, 'aes-256-gcm', gizli_anahtar(), OPENSSL_RAW_DATA, $iv, $etiket);
    return 'g1:' . base64_encode($iv . $etiket . $sifreli);
}

function goster($kayit) {
    if (strpos((string)$kayit, 'g1:') !== 0) return (string)$kayit;
    $ham = base64_decode(substr($kayit, 3), true);
    if ($ham === false || strlen($ham) < 29) return '';
    $cozulen = openssl_decrypt(substr($ham, 28), 'aes-256-gcm', gizli_anahtar(), OPENSSL_RAW_DATA, substr($ham, 0, 12), substr($ham, 12, 16));
    return $cozulen === false ? '' : $cozulen;
}

function smtp_sifresi() {
    return goster(ayar('smtp_sifre'));
}

// Restorana gelen bildirimler (yeni rezervasyon, mesaj) için adres.
function smtp_ayarli_mi() {
    return ayar_var_mi('smtp_sunucu');
}

function bildirim_adresi() {
    $a = ayar('bildirim_eposta', ayar('iletisim_eposta'));
    return filter_var($a, FILTER_VALIDATE_EMAIL) ? $a : '';
}
