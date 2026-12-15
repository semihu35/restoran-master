<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Zamanlanmış işler: zamanı gelen toplu zamlar, biten iş günlerinin gün sonu raporları, rezervasyon
 * hatırlatmaları ve eski kayıtların temizliği. Sunucuda cron kuruluysa cron.php çalıştırır; kurulu değilse
 * site ve panel ziyaretleri en çok beş dakikada bir çalıştırır. Aynı anda iki istek gelse bile
 * zaman damgası koşullu güncellendiği için yalnızca biri çalışır.
 */
function zamanli_isler($zorla = false) {
    if (guncelleme_gerekli_mi()) return array();
    if (!$zorla) {
        $son = (int)ayar('zamanli_son', '0');
        if (time() - $son < 300) return array();
        $alindi = sorgu("UPDATE ayarlar SET deger = ? WHERE anahtar = 'zamanli_son' AND deger = ?", array((string)time(), (string)$son))->rowCount();
        if (!$alindi) {
            if ($son !== 0) return array();
            sorgu("INSERT IGNORE INTO ayarlar (anahtar, deger) VALUES ('zamanli_son', ?)", array((string)time()));
        }
    }
    $sonuc = array('zam' => 0, 'gun_sonu' => 0, 'hatirlatma' => 0);
    try {
        $sonuc['zam'] = bekleyen_toplu_zamlari_uygula();
        $sonuc['gun_sonu'] = gun_sonu_otomatik();
        $sonuc['hatirlatma'] = hatirlatmalari_gonder($zorla);
    } catch (Throwable $ex) {
        hata_yaz('Zamanlanmis is: ' . $ex->getMessage());
    }
    return $sonuc;
}
