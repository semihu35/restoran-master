<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * ÖRNEK yapılandırma dosyası. Normalde buna dokunmana gerek yok: kurulum sihirbazı gerçek dosyayı
 * (yapilandirma/ayarlar.php) kendisi yazar. Sihirbaz dosyayı yazamazsa bu dosyayı ayarlar.php adıyla
 * kopyalayıp kendi bilgilerinle doldurabilirsin. Gerçek ayarlar.php dosyasını kimseyle paylaşma ve GitHub'a yükleme.
 *
 * EXAMPLE configuration file. You normally do not need it: the installation wizard writes the real file
 * (yapilandirma/ayarlar.php) itself. If the wizard cannot write it, copy this file as ayarlar.php and fill in
 * your own details. Never share the real ayarlar.php or upload it to GitHub.
 */
return array(
    'sunucu' => 'localhost',          // Veri tabanı sunucusu / database host
    'port' => 3306,                   // Veri tabanı portu / database port
    'veritabani' => 'veritabani_adi', // Veri tabanı adı / database name
    'kullanici' => 'kullanici_adi',   // Veri tabanı kullanıcısı / database user
    'sifre' => '',                    // Veri tabanı şifresi / database password
    // En az 64 karakterlik rastgele bir metin. SMTP parolası bununla şifrelenir; değiştirirsen SMTP parolasını yeniden gir.
    // A random text of at least 64 characters. The SMTP password is encrypted with it; if you change it, re-enter the SMTP password.
    'gizli_anahtar' => 'BURAYA_EN_AZ_64_KARAKTERLIK_RASTGELE_BIR_METIN_YAZ',
);
