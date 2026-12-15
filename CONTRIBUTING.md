# Katkı rehberi / Contributing

## Türkçe

Restoran Master'a katkı vermek istediğin için teşekkürler. Bu proje erişilebilirliği temel alır; her değişiklik ekran okuyucu ve klavye kullanıcıları için de çalışmalıdır.

Hata bildirirken:

- GitHub'da yeni bir "issue" aç.
- Kullandığın sürümü (panelde Sistem ve yedek sayfasında yazar), PHP ve veri tabanı sürümünü yaz.
- Hatayı adım adım nasıl oluşturduğunu, ne beklediğini ve ne olduğunu anlat.
- Yapılandırma dosyasını, şifreleri, yedekleri ya da misafir bilgilerini asla paylaşma.
- Güvenlik açığı bulduysan herkese açık issue yerine proje sahibine özel olarak bildir.

Kod gönderirken:

- PHP 8.1 ile uyumlu yaz; dış kütüphane ekleme. Proje paylaşımlı hostingde ek kurulum olmadan çalışmalıdır.
- Veri tabanı sorgularında her zaman hazır sorgu (prepared statement) kullan. Kullanıcıdan gelen her metni ekrana basarken e() ile kaçır.
- Durum değiştiren her form POST olmalı ve csrf_alan() içermelidir; sunucu tarafında yetki denetimi (giris_zorunlu, panel_izin) atlanmamalıdır.
- Arayüz metinlerini t('Türkçe metin') ile yaz ve İngilizce karşılığını dil/en.php dosyasına ekle.
- Satır içi betik (script) ve style="" özniteliği kullanma; içerik güvenliği politikası bunları engeller. Betikler varliklar klasöründeki dosyalara yazılır.
- Erişilebilirlik kuralları: veri için tablo kullanma, liste kullan; her alanın görünür etiketi olsun; uyarılar onay kutusuyla ya da canlı bölgeyle duyurulsun; odak kaybolmasın; sayfa yenilemeden gezinmeden sonra da etkileşimleri dene.
- Veri tabanı değişikliği gerekiyorsa cekirdek/surum.php içindeki gocler() listesine yeni bir adım ekle ve VT_SURUMU sayısını bir artır. Göç adımları birden fazla çalışsa da bozulmayacak biçimde yazılmalıdır.
- Her değişikliği CHANGELOG.md dosyasına, Türkçe ve İngilizce olarak ekle.

## English

Thank you for wanting to contribute to Restoran Master. This project is built around accessibility; every change must also work for screen reader and keyboard users.

When reporting a bug:

- Open a new issue on GitHub.
- Write the version you use (shown on the System and backups page in the panel), and your PHP and database versions.
- Describe step by step how to reproduce the bug, what you expected and what happened.
- Never share the configuration file, passwords, backups or guest data.
- If you found a security vulnerability, report it privately to the project owner instead of in a public issue.

When sending code:

- Write code compatible with PHP 8.1; do not add external libraries. The project must work on shared hosting without extra installation.
- Always use prepared statements for database queries. Escape every user-supplied text with e() when printing it.
- Every form that changes state must be POST and include csrf_alan(); server-side permission checks (giris_zorunlu, panel_izin) must not be skipped.
- Write interface texts with t('Turkish text') and add the English translation to dil/en.php.
- Do not use inline scripts or style="" attributes; the content security policy blocks them. Scripts go into files in the varliklar folder.
- Accessibility rules: do not use tables for data, use lists; every field must have a visible label; alerts must be announced with a dialog box or a live region; focus must not get lost; test interactions after navigating without a page reload too.
- If a database change is needed, add a new step to the gocler() list in cekirdek/surum.php and increase VT_SURUMU by one. Migration steps must be written so that running them more than once does not break anything.
- Add every change to CHANGELOG.md, in Turkish and English.
