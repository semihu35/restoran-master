<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 */
// Hatalar ziyaretçinin ekranına basılmaz, dosyaya yazılır.

function hata_dosyasi() {
    return dirname(__DIR__) . '/yapilandirma/hata-kaydi.php';
}

// Dosya php uzantılı tutulur ve ilk satırı çalışmayı keser.
// Sunucu korumayı yok saysa bile tarayıcıdan içeriği okunamaz.
function hata_dosyasini_hazirla() {
    $dosya = hata_dosyasi();
    if (!file_exists($dosya)) {
        @file_put_contents($dosya, "<?php exit; ?>\n");
    }
}

function hata_yaz($metin) {
    hata_dosyasini_hazirla();
    $satir = '[' . date('Y-m-d H:i:s') . '] ' . $metin . "\n";
    @file_put_contents(hata_dosyasi(), $satir, FILE_APPEND);
    // Dosya çok büyürse son yarısı korunur.
    if (@filesize(hata_dosyasi()) > 512000) {
        $icerik = @file(hata_dosyasi());
        if ($icerik) @file_put_contents(hata_dosyasi(), "<?php exit; ?>\n" . implode('', array_slice($icerik, -500)));
    }
}

function hata_yakalayicilarini_kur() {
    set_error_handler(function ($seviye, $mesaj, $dosya, $satir) {
        // @ ile susturulan uyarılar (örneğin ulaşılamayan SMTP sunucusu) zaten kullanıcıya ayrıca bildirilir.
        if (!(error_reporting() & $seviye)) return true;
        hata_yaz('PHP uyarısı: ' . $mesaj . ' (' . $dosya . ' satır ' . $satir . ')');
        return true;
    }, E_ALL & ~E_NOTICE & ~E_DEPRECATED);

    set_exception_handler(function ($istisna) {
        hata_yaz('Yakalanmamış hata: ' . $istisna->getMessage() . ' (' . $istisna->getFile() . ' satır ' . $istisna->getLine() . ')');
        http_response_code(500);
        if (!headers_sent()) header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Bir sorun oluştu</title></head><body>'
           . '<main><h1>Bir sorun oluştu</h1><p>Site şu anda isteğini karşılayamadı. Birazdan tekrar dener misin?</p>'
           . '<p lang="en">Something went wrong. Please try again in a moment.</p></main>'
           . '</body></html>';
        exit;
    });

    register_shutdown_function(function () {
        $son = error_get_last();
        if ($son && in_array($son['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR), true)) {
            hata_yaz('Ölümcül hata: ' . $son['message'] . ' (' . $son['file'] . ' satır ' . $son['line'] . ')');
        }
    });
}
