/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Yazdırma sayfaları (mutfak fişi, hesap fişi, gün sonu raporu, QR kartları).
 * data-yazdir boşsa sayfa açılınca yazdırma penceresi kendiliğinden açılır; "elle" ise yalnızca düğmeyle.
 * Gün sonu raporunu PDF olarak kaydetmek için yazdırma penceresinde hedef olarak "PDF olarak kaydet" seçilir.
 */
(function () {
  'use strict';
  var dugmeler = Array.prototype.slice.call(document.querySelectorAll('[data-yazdir]'));
  dugmeler.forEach(function (d) {
    d.addEventListener('click', function () { window.print(); });
  });
  var kendiliginden = dugmeler.some(function (d) { return d.getAttribute('data-yazdir') !== 'elle'; });
  if (kendiliginden) {
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
  }
  if (dugmeler[0]) { try { dugmeler[0].focus(); } catch (e) {} }
})();
