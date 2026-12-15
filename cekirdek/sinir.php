<?php
// Aynı adresten art arda gelen isteklere süre sınırı. Giriş denemeleri ve açık formlar için.

// Anahtar veritabanına sığacak biçime getirilir. Uzun ya da bozuk karakterli anahtarlar
// (giriş formuna yazılan tuhaf kullanıcı adları gibi) özetlenir; böylece karakter ortadan bölünmez.
function sinir_anahtari($anahtar) {
    $anahtar = (string)$anahtar;
    if (strlen($anahtar) <= 120 && mb_check_encoding($anahtar, 'UTF-8')) return $anahtar;
    $on = strstr($anahtar, ':', true);
    $on = ($on !== false && strlen($on) <= 30 && preg_match('/^[a-z\-]+$/', $on)) ? $on . ':' : '';
    return $on . 'h' . hash('sha256', $anahtar);
}

function sinir_sayisi($anahtar, $saniye) {
    return (int)tek_deger('SELECT COUNT(*) FROM sinirlar WHERE anahtar = ? AND tarih > (UTC_TIMESTAMP() - INTERVAL ? SECOND)',
        array(sinir_anahtari($anahtar), (int)$saniye));
}

function sinir_asildi($anahtar, $adet, $saniye) {
    return sinir_sayisi($anahtar, $saniye) >= $adet;
}

function sinir_kaydet($anahtar) {
    sorgu('INSERT INTO sinirlar (anahtar, tarih) VALUES (?, UTC_TIMESTAMP())', array(sinir_anahtari($anahtar)));
    if (mt_rand(1, 50) === 1) sorgu('DELETE FROM sinirlar WHERE tarih < (UTC_TIMESTAMP() - INTERVAL 2 DAY)');
}

function sinir_temizle($anahtar) {
    sorgu('DELETE FROM sinirlar WHERE anahtar = ?', array(sinir_anahtari($anahtar)));
}

// Formlardaki gizli tuzak alanı. İnsanlar görmez, botlar doldurur.
function tuzak_alani() {
    return '<div class="tuzak" aria-hidden="true"><label for="web-sitesi">Web sitesi</label>'
        . '<input type="text" id="web-sitesi" name="web_sitesi" tabindex="-1" autocomplete="off"></div>';
}

function tuzak_dolu_mu() {
    return isset($_POST['web_sitesi']) && $_POST['web_sitesi'] !== '';
}
