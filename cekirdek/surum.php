<?php
// Sürüm ve veri tabanı göçleri.
// Yeni bir sürümde tablo değişikliği gerekirse VT_SURUMU bir artırılır ve göçler dizisine
// o numarayla bir işlev eklenir. Panelde "Veri tabanını güncelle" düğmesi göçleri sırayla çalıştırır.

const KOD_SURUMU = '1.0.0';
const VT_SURUMU = 1;

// GitHub deposu: "kullanici-adi/depo-adi" biçiminde. Boşsa ayar açık olsa bile yeni sürüm denetimi yapılmaz.
// Çatallayıp (fork) kendi deponda yayınlıyorsan burayı kendi deponla değiştir.
const GITHUB_DEPO = 'semihu35/restoran-master';

function vt_surumu() {
    return (int)ayar('vt_surumu', '1');
}

function guncelleme_gerekli_mi() {
    return vt_surumu() < VT_SURUMU;
}

function gocler() {
    return array(
        // Örnek: 2 => function () { sorgu('ALTER TABLE urunler ADD COLUMN kalori INT NULL'); },
    );
}

// Eksik tablolar her güncellemede kurulur (CREATE TABLE IF NOT EXISTS), sonra numaralı göçler çalışır.
function gocleri_calistir(&$yapilanlar = array()) {
    sema_kur(pdo());
    $mevcut = vt_surumu();
    foreach (gocler() as $no => $islev) {
        if ($no > $mevcut && $no <= VT_SURUMU) {
            $islev();
            ayar_kaydet('vt_surumu', (string)$no);
            $yapilanlar[] = $no;
            $mevcut = $no;
        }
    }
    ayar_kaydet('vt_surumu', (string)VT_SURUMU);
    ayar_kaydet('kod_surumu', KOD_SURUMU);
    return true;
}

// Yeni sürüm denetimi: varsayılan olarak kapalıdır, Ayarlar > Sistem sekmesinden açılır. Kapalıyken dışarıya hiç istek gitmez.
// Açıksa GitHub'daki son sürüm (release) günde en fazla bir kez sorulur. Hiçbir şey indirilmez; yalnızca panelde
// bilgi satırı gösterilir. Hata olursa sessiz kalır.
function yeni_surum_bilgisi() {
    if (GITHUB_DEPO === '' || !preg_match('#^[A-Za-z0-9_.\-]+/[A-Za-z0-9_.\-]+$#', GITHUB_DEPO)) return null;
    if (!ayar_acik('surum_denetimi', '0')) return null;
    $son = (int)ayar('surum_denetim_zamani', '0');
    if (time() - $son > 86400) {
        ayar_kaydet('surum_denetim_zamani', (string)time());
        $bulunan = github_son_surum();
        if ($bulunan !== null) ayar_kaydet('surum_son_bilinen', $bulunan);
    }
    $bilinen = ayar('surum_son_bilinen');
    if ($bilinen !== '' && version_compare($bilinen, KOD_SURUMU, '>')) return $bilinen;
    return null;
}

function github_son_surum() {
    $adres = 'https://api.github.com/repos/' . GITHUB_DEPO . '/releases/latest';
    // Adres sabittir; kullanıcı girdisi içermez. Yanıt 3 saniyede gelmezse beklenmez, panel yavaşlamaz.
    if (function_exists('curl_init')) {
        $c = curl_init($adres);
        curl_setopt_array($c, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 3, CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => array('User-Agent: Restoran-Master', 'Accept: application/vnd.github+json')));
        $yanit = curl_exec($c);
        $kod = (int)curl_getinfo($c, CURLINFO_HTTP_CODE);
        curl_close($c);
        if ($yanit === false || $kod !== 200) return null;
        return github_surum_coz($yanit);
    }
    if (!ini_get('allow_url_fopen')) return null;
    $baglam = stream_context_create(array(
        'http' => array('method' => 'GET', 'timeout' => 3, 'ignore_errors' => true,
                        'header' => "User-Agent: Restoran-Master\r\nAccept: application/vnd.github+json\r\n"),
        'ssl' => array('verify_peer' => true, 'verify_peer_name' => true)
    ));
    $yanit = @file_get_contents($adres, false, $baglam);
    if ($yanit === false) return null;
    return github_surum_coz($yanit);
}

function github_surum_coz($yanit) {
    $veri = json_decode($yanit, true);
    if (!is_array($veri) || empty($veri['tag_name'])) return null;
    $surum = ltrim((string)$veri['tag_name'], 'vV');
    return preg_match('/^\d+\.\d+(\.\d+)?$/', $surum) ? $surum : null;
}
