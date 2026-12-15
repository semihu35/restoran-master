<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Veri tabanı yedeği. Yedekler yapilandirma/yedekler klasöründe durur; bu klasör tarayıcıya kapalıdır
 * (Apache için .htaccess, Nginx için README.tr.md dosyasındaki kurallar). Yedek yalnızca panelden,
 * yöneticinin oturumu ve izniyle indirilir.
 */

function yedek_klasoru() {
    $klasor = dirname(__DIR__) . '/yapilandirma/yedekler';
    if (!is_dir($klasor)) {
        @mkdir($klasor, 0750, true);
        @file_put_contents($klasor . '/.htaccess', "Require all denied\nDeny from all\n");
        @file_put_contents($klasor . '/index.html', '');
    }
    return $klasor;
}

// Bu scriptin tabloları. Aynı veri tabanında başka uygulamaların tabloları varsa onlar yedeğe girmez.
function yedek_tablolari() {
    $adlar = array();
    foreach (sema_tablolari() as $sql) {
        if (preg_match('/CREATE TABLE IF NOT EXISTS ([a-z_]+)/', $sql, $m)) $adlar[] = $m[1];
    }
    return $adlar;
}

function sql_deger($pdo, $d) {
    if ($d === null) return 'NULL';
    if (is_int($d) || is_float($d)) return (string)$d;
    return $pdo->quote((string)$d);
}

// Yedeği bir dosya tanıtıcısına yazar (dosya ya da php://output).
function vt_yedegi_yaz($tutamac) {
    $pdo = pdo();
    fwrite($tutamac, "-- Restoran Master veri tabanı yedeği\n-- Sürüm: " . KOD_SURUMU . "\n-- Tarih (UTC): " . gmdate('Y-m-d H:i:s') . "\n\n");
    fwrite($tutamac, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET time_zone = '+00:00';\n\n");
    foreach (yedek_tablolari() as $tablo) {
        $var = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($tablo))->fetchColumn();
        if (!$var) continue;
        $olustur = $pdo->query('SHOW CREATE TABLE `' . $tablo . '`')->fetch(PDO::FETCH_NUM);
        fwrite($tutamac, "DROP TABLE IF EXISTS `$tablo`;\n" . $olustur[1] . ";\n\n");
        $parca = 500;
        for ($bas = 0; ; $bas += $parca) {
            $satirlar = $pdo->query('SELECT * FROM `' . $tablo . '` LIMIT ' . $parca . ' OFFSET ' . $bas)->fetchAll(PDO::FETCH_ASSOC);
            if (!$satirlar) break;
            $sutunlar = '`' . implode('`, `', array_keys($satirlar[0])) . '`';
            $degerler = array();
            foreach ($satirlar as $s) {
                $degerler[] = '(' . implode(', ', array_map(function ($d) use ($pdo) { return sql_deger($pdo, $d); }, $s)) . ')';
            }
            fwrite($tutamac, "INSERT INTO `$tablo` ($sutunlar) VALUES\n" . implode(",\n", $degerler) . ";\n");
            if (count($satirlar) < $parca) break;
        }
        fwrite($tutamac, "\n");
    }
    fwrite($tutamac, "SET FOREIGN_KEY_CHECKS = 1;\n");
}

// Sunucuda yedek dosyası oluşturur, dosya adını döndürür. En yeni 10 yedek tutulur.
function vt_yedegi_al($neden = 'elle') {
    @set_time_limit(300);
    $klasor = yedek_klasoru();
    if (!is_writable($klasor)) return false;
    $ad = 'yedek-' . gmdate('Ymd-His') . '-' . preg_replace('/[^a-z]/', '', $neden) . '-' . bin2hex(random_bytes(4)) . '.sql';
    $f = @fopen($klasor . '/' . $ad, 'wb');
    if (!$f) return false;
    try {
        vt_yedegi_yaz($f);
    } catch (Throwable $e) {
        fclose($f);
        @unlink($klasor . '/' . $ad);
        return false;
    }
    fclose($f);
    @chmod($klasor . '/' . $ad, 0640);
    $liste = yedek_listesi();
    foreach (array_slice($liste, 10) as $eski) @unlink($klasor . '/' . $eski['ad']);
    return $ad;
}

function yedek_listesi() {
    $klasor = yedek_klasoru();
    $liste = array();
    foreach ((array)@scandir($klasor) as $d) {
        if (!preg_match('/^yedek-[0-9]{8}-[0-9]{6}-[a-z]*-[0-9a-f]{8}\.sql$/', $d)) continue;
        $liste[] = array('ad' => $d, 'boyut' => (int)@filesize($klasor . '/' . $d), 'zaman' => (int)@filemtime($klasor . '/' . $d));
    }
    usort($liste, function ($a, $b) { return $b['zaman'] - $a['zaman']; });
    return $liste;
}

// Ad yalnızca listedeki biçime uyuyorsa kabul edilir; klasör dışına çıkılamaz.
function yedek_yolu($ad) {
    if (!is_string($ad) || !preg_match('/^yedek-[0-9]{8}-[0-9]{6}-[a-z]*-[0-9a-f]{8}\.sql$/', $ad)) return null;
    $yol = yedek_klasoru() . '/' . $ad;
    return is_file($yol) ? $yol : null;
}
