/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Kurulum sihirbazının betiği:
 * - Sunucudan hata gelirse onay kutusuyla okunur, odak hatalı alana gider.
 * - SMTP alanları yalnızca "Şimdi ayarla" seçilince görünür.
 * - Gönderirken zorunlu alanlar ve şifre tekrarı denetlenir; eksikler tek uyarıda sayılır.
 */
(function () {
  'use strict';
  var tr = (document.documentElement.getAttribute('lang') || 'tr').slice(0, 2) !== 'en';
  var M = tr ? {
    eksik: 'Lütfen şu alanları doldur: ',
    kisa: ' en az %d karakter olmalı.',
    ayni: 'Şifreler aynı değil.',
    eposta: 'Geçerli bir e-posta adresi yaz: ',
    bekle: 'Kurulum yapılıyor, lütfen bekle.'
  } : {
    eksik: 'Please fill in these fields: ',
    kisa: ' must be at least %d characters long.',
    ayni: 'The passwords do not match.',
    eposta: 'Please enter a valid email address: ',
    bekle: 'Installing, please wait.'
  };

  function etiket(alan) {
    var l = alan.id ? document.querySelector('label[for="' + alan.id + '"]') : null;
    if (alan.type === 'radio') { var f = alan.closest('fieldset'); if (f && f.querySelector('legend')) return f.querySelector('legend').textContent.trim(); }
    return l ? l.textContent.trim() : (alan.name || '');
  }
  function isaretle(alan) { alan.setAttribute('aria-invalid', 'true'); alan.focus(); }

  // Sunucu hataları
  var kutu = document.getElementById('kurulum-hatalari');
  if (kutu) {
    var yazi = kutu.textContent.replace(/\s+/g, ' ').trim();
    var alanAdi = kutu.getAttribute('data-alan');
    setTimeout(function () {
      if (yazi) window.alert(yazi);
      var alan = alanAdi ? document.getElementById(alanAdi) || document.querySelector('[name="' + alanAdi + '"]') : null;
      if (alan) {
        var smtp = document.getElementById('smtp-alanlari');
        if (smtp && smtp.contains(alan)) { var s = document.getElementById('smtp-simdi'); if (s) { s.checked = true; smtpGoster(); } }
        isaretle(alan);
      } else kutu.focus();
    }, 50);
  }

  // SMTP alanları
  function smtpGoster() {
    var alanlar = document.getElementById('smtp-alanlari');
    var simdi = document.getElementById('smtp-simdi');
    if (!alanlar || !simdi) return;
    alanlar.hidden = !simdi.checked;
    simdi.setAttribute('aria-expanded', simdi.checked ? 'true' : 'false');
  }
  Array.prototype.forEach.call(document.querySelectorAll('input[name="smtp_zaman"]'), function (r) { r.addEventListener('change', smtpGoster); });
  smtpGoster();

  document.addEventListener('input', function (o) { if (o.target.getAttribute && o.target.getAttribute('aria-invalid')) o.target.removeAttribute('aria-invalid'); });

  // Gönderim denetimi
  Array.prototype.forEach.call(document.querySelectorAll('form[method="post"]'), function (form) {
    form.setAttribute('novalidate', 'novalidate');
    var gonderiliyor = false;
    form.addEventListener('submit', function (olay) {
      if (gonderiliyor) { olay.preventDefault(); return; }
      var eksik = [], ilk = null, radyo = {};
      Array.prototype.forEach.call(form.querySelectorAll('input, select, textarea'), function (a) {
        if (a.disabled || a.type === 'hidden' || a.closest('[hidden]')) return;
        a.removeAttribute('aria-invalid');
        if (!a.required) return;
        var bos;
        if (a.type === 'radio') { if (radyo[a.name]) return; radyo[a.name] = 1; bos = !form.querySelector('input[name="' + a.name + '"]:checked'); }
        else if (a.type === 'checkbox') bos = !a.checked;
        else bos = (a.value || '').trim() === '';
        if (bos) { eksik.push(etiket(a)); if (!ilk) ilk = a; }
      });
      if (eksik.length) { olay.preventDefault(); window.alert(M.eksik + eksik.join(', ') + '.'); isaretle(ilk); return; }
      var hata = null, hataAlan = null;
      Array.prototype.forEach.call(form.querySelectorAll('input'), function (a) {
        if (hata || a.disabled || a.closest('[hidden]') || a.value === '') return;
        var enAz = parseInt(a.getAttribute('minlength'), 10);
        if (!isNaN(enAz) && a.value.length < enAz) { hata = etiket(a) + M.kisa.replace('%d', enAz); hataAlan = a; return; }
        if (a.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(a.value.trim())) { hata = M.eposta + etiket(a); hataAlan = a; }
      });
      var s1 = form.querySelector('#sifre'), s2 = form.querySelector('#sifre2');
      if (!hata && s1 && s2 && s1.value !== s2.value) { hata = M.ayni; hataAlan = s2; }
      if (hata) { olay.preventDefault(); window.alert(hata); isaretle(hataAlan); return; }
      gonderiliyor = true;
      var d = form.querySelector('button[type="submit"]');
      if (d) d.setAttribute('aria-disabled', 'true');
      var duyurucu = document.getElementById('duyurucu');
      if (duyurucu) duyurucu.textContent = M.bekle;
    });
  });
})();
