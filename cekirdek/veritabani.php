<?php
// Veri tabanı bağlantısı. Tüm sorgular hazırlanmış ifadelerle çalışır.

function yapilandirma_dosyasi() {
    return dirname(__DIR__) . '/yapilandirma/ayarlar.php';
}

function pdo() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dosya = yapilandirma_dosyasi();
    if (!file_exists($dosya)) {
        header('Location: ' . bag('kurulum/'));
        exit;
    }
    $y = require $dosya;
    $dsn = 'mysql:host=' . $y['sunucu'] . ';port=' . (int)$y['port'] . ';dbname=' . $y['veritabani'] . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, $y['kullanici'], $y['sifre'], array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ));
        $pdo->exec("SET time_zone = '+00:00'");
    } catch (PDOException $ex) {
        hata_yaz('Veri tabanı bağlantı hatası: ' . $ex->getMessage());
        http_response_code(500);
        exit('Veri tabanına bağlanılamadı. Yapılandırma dosyasındaki bilgileri kontrol et.');
    }
    return $pdo;
}

function sorgu($sql, $parametreler = array()) {
    $ifade = pdo()->prepare($sql);
    $ifade->execute(array_values($parametreler));
    return $ifade;
}

function tek_satir($sql, $parametreler = array()) {
    $satir = sorgu($sql, $parametreler)->fetch();
    return $satir ? $satir : null;
}

function tum_satirlar($sql, $parametreler = array()) {
    return sorgu($sql, $parametreler)->fetchAll();
}

function tek_deger($sql, $parametreler = array()) {
    $d = sorgu($sql, $parametreler)->fetchColumn();
    return $d === false ? null : $d;
}

function son_id() {
    return (int)pdo()->lastInsertId();
}

// Birden çok sorgunun hep birlikte yapılması ya da hiç yapılmaması gereken işlemler.
function islem($islev) {
    $p = pdo();
    $p->beginTransaction();
    try {
        $sonuc = $islev();
        $p->commit();
        return $sonuc;
    } catch (Throwable $ex) {
        $p->rollBack();
        throw $ex;
    }
}
