<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Zamanlanmış işler: zamanı gelen toplu zamlar, gün sonu raporları, rezervasyon hatırlatmaları ve eski kayıtların temizliği.
 * Sunucuda cron kurabiliyorsan saatte bir (ya da 10 dakikada bir) çalıştır:
 *   php /tam/yol/cron.php
 * ya da adresle:
 *   https://siten.com/cron.php?anahtar=PANELDEKI_ANAHTAR
 * Cron kuramıyorsan dert değil: aynı iş site ziyaretleriyle kendiliğinden de yapılır.
 */
require __DIR__ . '/cekirdek/baslat.php';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

if (PHP_SAPI !== 'cli') {
    $anahtar = isset($_GET['anahtar']) && is_string($_GET['anahtar']) ? $_GET['anahtar'] : '';
    $dogru = ayar('cron_anahtari');
    if ($dogru === '' || strlen($anahtar) < 20 || !hash_equals($dogru, $anahtar)) {
        if (sinir_asildi('cron:' . ip_adresi(), 20, 3600)) { http_response_code(429); exit("429\n"); }
        sinir_kaydet('cron:' . ip_adresi());
        http_response_code(403);
        exit("403\n");
    }
}
if (guncelleme_gerekli_mi()) exit("Veritabani guncellemesi bekleniyor.\n");

$sonuc = zamanli_isler(true);
// Eski sınır kayıtları ve 30 günden eski çağrılar temizlenir.
sorgu('DELETE FROM sinirlar WHERE tarih < (UTC_TIMESTAMP() - INTERVAL 2 DAY)');
sorgu("DELETE FROM cagrilar WHERE durum = 'cozuldu' AND tarih < (UTC_TIMESTAMP() - INTERVAL 30 DAY)");
ayar_kaydet('cron_son_calisma', gmdate('Y-m-d H:i:s'));
echo 'Tamam. Toplu zam: ' . (int)($sonuc['zam'] ?? 0) . ', gun sonu raporu: ' . (int)($sonuc['gun_sonu'] ?? 0) . ', hatirlatma: ' . (int)($sonuc['hatirlatma'] ?? 0) . "\n";
