<?php
/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Panel ana sayfası: günün özeti ve dikkat isteyen işler.
 */
require __DIR__ . '/ortak.php';
$k = giris_zorunlu('panel');
$bugun = bugun();
list($bas, $bit) = gun_utc_araligi($bugun);
$acik_masa = (int)tek_deger("SELECT COUNT(*) FROM adisyonlar WHERE durum = 'acik'");
$cagri = (int)tek_deger("SELECT COUNT(*) FROM cagrilar WHERE durum = 'bekliyor'");
$onay = (int)tek_deger("SELECT COUNT(*) FROM siparisler s JOIN adisyonlar a ON a.id = s.adisyon_id WHERE s.durum = 'onay' AND a.durum = 'acik'");
$ciro = (float)tek_deger('SELECT COALESCE(SUM(tutar), 0) FROM adisyon_odemeleri WHERE iptal = 0 AND tarih >= ? AND tarih < ?', array($bas, $bit));
$rez = (int)tek_deger("SELECT COUNT(*) FROM rezervasyonlar WHERE tarih = ? AND durum IN ('bekliyor', 'onaylandi')", array($bugun));
$rez_bekleyen = (int)tek_deger("SELECT COUNT(*) FROM rezervasyonlar WHERE durum = 'bekliyor' AND tarih >= ?", array($bugun));
$mesaj = (int)tek_deger('SELECT COUNT(*) FROM mesajlar WHERE okundu = 0');
$yorum = (int)tek_deger('SELECT COUNT(*) FROM yorumlar WHERE onayli = 0');
$ornek = (int)tek_deger('SELECT COUNT(*) FROM urunler WHERE ornek = 1');
$yeni = yeni_surum_bilgisi();

panel_ust(t('Ana sayfa'));
?>
<p><?php echo e(t('Hoş geldin, %s.', $k['ad_soyad'])); ?></p>
<?php if ($yeni): ?>
<div class="mesaj mesaj-bilgi" role="note"><p><?php echo e(t('Yeni sürüm çıktı: %s. Kullandığın sürüm: %s. Güncelleme adımları README.tr.md dosyasında anlatılıyor.', $yeni, KOD_SURUMU)); ?></p>
<p><a href="https://github.com/<?php echo e(GITHUB_DEPO); ?>/releases" target="_blank" rel="noopener noreferrer"><?php echo e(t('Sürüm notlarını GitHub\'da aç')); ?><span class="gorunmez"> <?php echo e(t('(yeni pencerede açılır)')); ?></span></a></p></div>
<?php endif; ?>
<?php if (yetki_var('ayar') && !smtp_ayarli_mi()): ?>
<div class="mesaj mesaj-uyari" role="note"><p><?php echo e(t('SMTP ayarlanmadı. E-postalar sunucunun kendi e-posta işleviyle gönderilmeye çalışılır; birçok sunucuda bu e-postalar ulaşmaz ya da gereksiz klasörüne düşer.')); ?></p>
<?php panel_dugmesi('mekan/ayarlar.php', t('E-posta ayarlarına git'), array('sekme' => 'eposta')); ?></div>
<?php endif; ?>
<?php if ($ornek): ?>
<div class="mesaj mesaj-uyari" role="note"><p><?php echo e(t('Menüde örnek fiyatlı %d ürün var. Kurulumda gelen fiyatlar yalnızca örnektir; kendi fiyatlarını girip kaydettiğinde bu uyarı kalkar.', $ornek)); ?></p>
<?php panel_dugmesi('mekan/menu.php', t('Menüye git'), array('ornek' => '1')); ?></div>
<?php endif; ?>
<section class="kutu" aria-labelledby="ozet-baslik">
  <h2 id="ozet-baslik"><?php echo e(t('Bugünün özeti')); ?></h2>
  <ul class="ozet-listesi">
    <?php if (!siparis_acik_mi()): ?><li><?php echo e(t('Kullanım biçimi: sadece QR menü (sipariş ayarlardan kapalı)')); ?></li><?php endif; ?>
    <?php if (siparis_acik_mi()): ?><li><?php echo e(t('Açık masa: %d', $acik_masa)); ?></li><?php endif; ?>
    <?php if (yetki_modulu_acik_mi('garson')): ?><li><?php echo e(t('Bekleyen çağrı: %d', $cagri)); ?></li><?php endif; ?>
    <?php if (modul_acik('qr_siparis')): ?><li><?php echo e(t('Onay bekleyen QR siparişi: %d', $onay)); ?></li><?php endif; ?>
    <?php if (siparis_acik_mi()): ?><li><?php echo e(t('Bugün alınan ödeme: %s', fiyat_yaz($ciro))); ?></li><?php endif; ?>
    <?php if (modul_acik('rez_acik')): ?><li><?php echo e(t('Bugünkü rezervasyon: %d. Onay bekleyen: %d', $rez, $rez_bekleyen)); ?></li><?php endif; ?>
    <?php if (modul_acik('iletisim_acik')): ?><li><?php echo e(t('Okunmamış mesaj: %d', $mesaj)); ?></li><?php endif; ?>
    <?php if (modul_acik('yorumlar_acik')): ?><li><?php echo e(t('Onay bekleyen değerlendirme: %d', $yorum)); ?></li><?php endif; ?>
  </ul>
</section>
<section class="kutu" aria-labelledby="hizli-baslik">
  <h2 id="hizli-baslik"><?php echo e(t('Hızlı geçiş')); ?></h2>
  <div class="dugmeler">
    <?php if (yetki_var('garson')) panel_dugmesi('mekan/garson.php', t('Garson ekranı'));
          if (yetki_var('siparis')) panel_dugmesi('mekan/masalar.php', t('Masalar ve adisyonlar'));
          if (yetki_var('mutfak')) panel_dugmesi('mekan/mutfak.php', t('Mutfak ekranı'));
          if (yetki_var('rezervasyon')) panel_dugmesi('mekan/rezervasyonlar.php', t('Rezervasyonlar'));
          if (yetki_var('rapor')) panel_dugmesi('mekan/raporlar.php', t('Raporlar')); ?>
  </div>
</section>
<?php panel_alt();
