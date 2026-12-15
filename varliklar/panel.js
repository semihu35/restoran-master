/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Yönetim paneli betiği (site.js'ten sonra yüklenir):
 * - Ayarlardaki sekmeler: sol ve sağ ok, Home ve End tuşları; açık sekme kayıttan sonra korunur.
 * - Kullanıcı yetkileri: rol değişince kutular o rolün varsayılanına döner, kutu değişince özel seçime geçilir.
 * - Canlı ekranlar (mutfak, bar, garson): yoklama, değişen parçaları yerinde yenileme, yeni gelenleri
 *   listenin sonuna kapalı ekleme, ses ve ekran okuyucu duyurusu, gecikme uyarısı, geçen süre, ekranı açık tutma.
 */
(function () {
  'use strict';
  var RM = window.RM;
  if (!RM) return;
  var hepsi = RM.hepsi;

  // ---- Sekmeler ----
  function sekmeSec(sekme, odakla) {
    var liste = sekme.closest('[role="tablist"]');
    if (!liste) return;
    hepsi('[role="tab"]', liste).forEach(function (s) {
      var secili = s === sekme;
      s.setAttribute('aria-selected', secili ? 'true' : 'false');
      s.setAttribute('tabindex', secili ? '0' : '-1');
      var bolum = document.getElementById(s.getAttribute('aria-controls'));
      if (bolum) bolum.hidden = !secili;
    });
    var bolum = document.getElementById(sekme.getAttribute('aria-controls'));
    var form = bolum ? bolum.closest('form') : null;
    var gizli = form ? form.querySelector('[data-acik-sekme]') : null;
    if (gizli && bolum) gizli.value = bolum.getAttribute('data-sekme') || '';
    if (odakla) sekme.focus();
  }

  document.addEventListener('click', function (olay) {
    var sekme = olay.target.closest ? olay.target.closest('[role="tab"]') : null;
    if (sekme) { sekmeSec(sekme, false); }
  });
  document.addEventListener('keydown', function (olay) {
    var sekme = olay.target.closest ? olay.target.closest('[role="tab"]') : null;
    if (!sekme) return;
    var tumu = hepsi('[role="tab"]', sekme.closest('[role="tablist"]'));
    var i = tumu.indexOf(sekme), yeni = -1;
    if (olay.key === 'ArrowRight' || olay.key === 'ArrowDown') yeni = (i + 1) % tumu.length;
    else if (olay.key === 'ArrowLeft' || olay.key === 'ArrowUp') yeni = (i - 1 + tumu.length) % tumu.length;
    else if (olay.key === 'Home') yeni = 0;
    else if (olay.key === 'End') yeni = tumu.length - 1;
    if (yeni < 0) return;
    olay.preventDefault();
    sekmeSec(tumu[yeni], true);
  });

  RM.hazirlayici(function () {
    hepsi('[role="tablist"]').forEach(function (liste) {
      liste.hidden = false;
      var secili = liste.querySelector('[role="tab"][aria-selected="true"]') || liste.querySelector('[role="tab"]');
      if (secili) sekmeSec(secili, false);
    });
  });

  // ---- Kullanıcı yetkileri ----
  function yetkiKutulari(form) { return hepsi('input[type="checkbox"][name="yetki[]"]', form); }
  function rolUygula(form, varsayilanaDon) {
    var secim = form.querySelector('[data-rol-secimi]');
    var alan = form.querySelector('#yetki-alani');
    if (!secim || !alan) return;
    var rol = secim.value;
    var yonetici = rol === 'yonetici';
    // Yöneticinin bütün yetkileri vardır; kutular gösterilmez.
    alan.hidden = yonetici;
    yetkiKutulari(form).forEach(function (k) {
      var izinli = (' ' + (k.getAttribute('data-roller') || '') + ' ').indexOf(' ' + rol + ' ') !== -1;
      k.disabled = !izinli;
      k.closest('.alan').hidden = !izinli;
      if (varsayilanaDon) k.checked = izinli && (' ' + (k.getAttribute('data-varsayilan') || '') + ' ').indexOf(' ' + rol + ' ') !== -1;
      else if (!izinli) k.checked = false;
    });
    hepsi('fieldset', alan).forEach(function (f) {
      if (f === alan) return;
      f.hidden = !hepsi('.alan', f).some(function (a) { return !a.hidden; });
    });
    if (varsayilanaDon) {
      var v = form.querySelector('input[name="yetki_kipi"][value="varsayilan"]');
      if (v) v.checked = true;
    }
  }
  document.addEventListener('change', function (olay) {
    var form = olay.target.closest ? olay.target.closest('form[data-yetki-formu]') : null;
    if (!form) return;
    if (olay.target.hasAttribute('data-rol-secimi')) { rolUygula(form, true); return; }
    if (olay.target.name === 'yetki[]') {
      var o = form.querySelector('input[name="yetki_kipi"][value="ozel"]');
      if (o && !o.checked) { o.checked = true; RM.duyur(o.labels && o.labels[0] ? o.labels[0].textContent : ''); }
      return;
    }
    if (olay.target.name === 'yetki_kipi' && olay.target.value === 'varsayilan') rolUygula(form, true);
  });
  RM.hazirlayici(function () {
    hepsi('form[data-yetki-formu]').forEach(function (f) { rolUygula(f, false); });
  });

  // ---- Ses ----
  var sesBaglami = null;
  function bip(acil) {
    try {
      if (!sesBaglami) sesBaglami = new (window.AudioContext || window.webkitAudioContext)();
      if (sesBaglami.state === 'suspended') sesBaglami.resume();
      var simdi = sesBaglami.currentTime;
      var sayi = acil ? 3 : 2;
      for (var i = 0; i < sayi; i++) {
        var o = sesBaglami.createOscillator(), g = sesBaglami.createGain();
        o.type = 'sine';
        o.frequency.value = acil ? 1046 : 880;
        g.gain.setValueAtTime(0.0001, simdi + i * 0.25);
        g.gain.exponentialRampToValueAtTime(0.3, simdi + i * 0.25 + 0.02);
        g.gain.exponentialRampToValueAtTime(0.0001, simdi + i * 0.25 + 0.2);
        o.connect(g); g.connect(sesBaglami.destination);
        o.start(simdi + i * 0.25); o.stop(simdi + i * 0.25 + 0.22);
      }
    } catch (e) {}
  }

  // ---- Canlı ekranlar ----
  RM.hazirlayici(function () {
    var arac = document.querySelector('.canli-arac[data-canli]');
    if (!arac) return;
    var ekran = arac.getAttribute('data-canli');
    var adres = arac.getAttribute('data-adres');
    var temel = Math.max(5, parseInt(arac.getAttribute('data-aralik'), 10) || 10) * 1000;
    var bekleme = temel, damga = arac.getAttribute('data-damga') || '', zaman = null, durdu = false, kopuk = false;
    var sesDugmesi = arac.querySelector('[data-ses]');
    var sesAnahtari = 'rm-ses-' + ekran;
    var uyarilanlar = {};
    try { uyarilanlar = JSON.parse(sessionStorage.getItem('rm-gecikme-' + ekran) || '{}') || {}; } catch (e) {}

    if (sesDugmesi) {
      sesDugmesi.setAttribute('aria-pressed', RM.hatirlanan(sesAnahtari) === 'kapali' ? 'false' : 'true');
      sesDugmesi.addEventListener('click', function () {
        var acik = sesDugmesi.getAttribute('aria-pressed') !== 'true';
        sesDugmesi.setAttribute('aria-pressed', acik ? 'true' : 'false');
        RM.hatirla(sesAnahtari, acik ? 'acik' : 'kapali');
        RM.duyur(sesDugmesi.textContent.trim() + ': ' + RM.metin(acik ? 'acik' : 'kapali'));
        if (acik) bip(false);
      });
    }
    function sesAcik() { return !sesDugmesi || sesDugmesi.getAttribute('aria-pressed') === 'true'; }

    var hepsiniAc = arac.querySelector('[data-hepsini-ac]');
    if (hepsiniAc) {
      var acMetni = hepsiniAc.textContent;
      hepsiniAc.setAttribute('aria-pressed', 'false');
      hepsiniAc.addEventListener('click', function () {
        var ac = hepsiniAc.getAttribute('aria-pressed') !== 'true';
        hepsiniAc.setAttribute('aria-pressed', ac ? 'true' : 'false');
        hepsi('details.ekran-siparis').forEach(function (d) { d.open = ac; d.classList.remove('yeni'); });
        RM.duyur(RM.metin(ac ? 'tumuAcildi' : 'tumuKapandi'));
        hepsiniAc.textContent = acMetni;
      });
    }

    var durumSatiri = arac.querySelector('[data-durum-satiri]');
    var ilkDurum = durumSatiri ? durumSatiri.textContent : '';

    // Geçen süre: "az önce", "5 dakika önce".
    function sureleriYaz() {
      var simdi = Date.now();
      hepsi('.gecen[data-zaman]').forEach(function (s) {
        var t = Date.parse(s.getAttribute('data-zaman'));
        if (isNaN(t)) return;
        var dk = Math.floor((simdi - t) / 60000);
        var yazi = dk < 1 ? arac.getAttribute('data-simdi') : (arac.getAttribute('data-dk') || '%d').replace('%d', dk);
        if (s.textContent !== yazi) s.textContent = yazi;
      });
    }

    // Gecikme: sınırı geçen sipariş işaretlenir, bir kez sesli ve acil duyuruyla uyarılır.
    function gecikmeleriDenetle() {
      var simdi = Date.now(), yeniUyari = [];
      hepsi('details.ekran-siparis[data-gecikme-sinir]').forEach(function (d) {
        var bas = Date.parse(d.getAttribute('data-gecikme-bas'));
        var sinir = parseInt(d.getAttribute('data-gecikme-sinir'), 10);
        if (isNaN(bas) || !sinir) return;
        var gecti = simdi - bas >= sinir * 60000;
        d.classList.toggle('gecikti', gecti);
        var etiket = d.querySelector('.gecikme-etiketi');
        if (etiket) etiket.hidden = !gecti;
        var anahtar = d.getAttribute('data-anahtar');
        if (gecti && !uyarilanlar[anahtar]) {
          uyarilanlar[anahtar] = 1;
          yeniUyari.push(d.getAttribute('data-gecikme-metin'));
        }
      });
      if (yeniUyari.length) {
        try { sessionStorage.setItem('rm-gecikme-' + ekran, JSON.stringify(uyarilanlar)); } catch (e) {}
        if (sesAcik()) bip(true);
        RM.duyur(yeniUyari.join(' '), true);
      }
    }

    function parcaOlustur(html) {
      var sablon = document.createElement('template');
      sablon.innerHTML = html.trim();
      return sablon.content.firstElementChild;
    }

    function guncelle(bolumler) {
      var yeniDuyurular = [], acilDuyurular = [];
      Object.keys(bolumler).forEach(function (ad) {
        var liste = document.querySelector('.canli-liste[data-liste="' + ad + '"]');
        if (!liste) return;
        var gelen = bolumler[ad] || [];
        var gelenAnahtarlar = {};
        gelen.forEach(function (p) { gelenAnahtarlar[p.anahtar] = true; });

        // Kalkanlar: odak içlerindeyse odak bir sonraki parçaya ya da listeye geçer.
        hepsi(':scope > [data-anahtar]', liste).forEach(function (el) {
          if (gelenAnahtarlar[el.getAttribute('data-anahtar')]) return;
          if (el.contains(document.activeElement)) {
            var sonraki = el.nextElementSibling || el.previousElementSibling;
            var hedef = sonraki ? (sonraki.querySelector('summary, button') || sonraki) : (document.querySelector('[data-bos="' + ad + '"]') || document.querySelector('#sayfa h1'));
            el.parentNode.removeChild(el);
            RM.odakla(hedef);
          } else {
            el.parentNode.removeChild(el);
          }
        });

        gelen.forEach(function (p) {
          var var_olan = liste.querySelector(':scope > [data-anahtar="' + CSS.escape(p.anahtar) + '"]');
          if (var_olan) {
            if (var_olan.getAttribute('data-imza') === p.imza) return;
            // Değişen parça: açık ya da kapalı hali ve odaklanan düğme korunur.
            var yeni = parcaOlustur(p.html);
            if (!yeni) return;
            var acikti = var_olan.tagName === 'DETAILS' && var_olan.open;
            var odakli = var_olan.contains(document.activeElement) ? document.activeElement : null;
            var odakYazi = odakli ? (odakli.textContent || '').trim() : '';
            var odakSira = odakli ? hepsi('button, summary, a[href], input', var_olan).indexOf(odakli) : -1;
            if (yeni.tagName === 'DETAILS') yeni.open = acikti;
            if (var_olan.classList.contains('yeni')) yeni.classList.add('yeni');
            var_olan.parentNode.replaceChild(yeni, var_olan);
            if (odakli) {
              var adaylar = hepsi('button, summary, a[href], input', yeni);
              var aday = adaylar.filter(function (x) { return (x.textContent || '').trim() === odakYazi; })[0] || adaylar[odakSira] || yeni.querySelector('summary') || yeni;
              RM.odakla(aday);
            }
            return;
          }
          var el = parcaOlustur(p.html);
          if (!el) return;
          el.classList.add('yeni');
          liste.appendChild(el);
          if (p.duyuru) (ad === 'cagrilar' ? acilDuyurular : yeniDuyurular).push(p.duyuru);
        });

        var bos = document.querySelector('[data-bos="' + ad + '"]');
        if (bos) bos.hidden = liste.querySelector('[data-anahtar]') !== null;
      });

      sureleriYaz();
      gecikmeleriDenetle();
      if (acilDuyurular.length || yeniDuyurular.length) {
        if (sesAcik()) bip(acilDuyurular.length > 0);
        if (acilDuyurular.length) RM.duyur(acilDuyurular.concat(yeniDuyurular).join('. '), true);
        else RM.duyur(yeniDuyurular.join('. '));
      }
    }

    function planla() {
      clearTimeout(zaman);
      if (!durdu) zaman = setTimeout(sor, document.hidden ? Math.max(bekleme, 30000) : bekleme);
    }
    function baglantiDurumu(yok) {
      if (yok === kopuk) return;
      kopuk = yok;
      var yazi = arac.getAttribute(yok ? 'data-baglanti-yok' : 'data-baglanti-geldi');
      if (durumSatiri) durumSatiri.textContent = yok ? yazi : ilkDurum;
      RM.duyur(yazi, yok);
    }
    function sor() {
      clearTimeout(zaman);
      return fetch(adres + '?ekran=' + encodeURIComponent(ekran) + '&d=' + encodeURIComponent(damga), { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } })
        .then(function (y) {
          if (y.status === 204) return null;
          if (y.status === 401 || y.status === 403) { durdu = true; location.reload(); return null; }
          if (!y.ok) throw new Error('durum');
          return y.json();
        })
        .then(function (v) {
          if (durdu) return;
          baglantiDurumu(false);
          bekleme = temel;
          if (v && v.tamam) { damga = v.damga || damga; guncelle(v.bolumler || {}); }
          planla();
        })
        .catch(function () {
          if (durdu) return;
          baglantiDurumu(true);
          bekleme = Math.min(bekleme * 2, 60000);
          planla();
        });
    }
    RM.canliSor = function () { bekleme = temel; sor(); };

    // Yeni parçanın vurgusu, açılınca kalkar.
    function acilinca(olay) {
      var d = olay.target;
      if (d && d.classList && d.classList.contains('ekran-siparis') && d.open) d.classList.remove('yeni');
    }
    document.addEventListener('toggle', acilinca, true);

    // Ekran açıkken cihazın uykuya geçmesini engeller (destekleyen tarayıcılarda).
    var kilit = null;
    function uyanikTut() {
      if (!('wakeLock' in navigator) || document.hidden) return;
      navigator.wakeLock.request('screen').then(function (k) { kilit = k; }).catch(function () {});
    }
    function gorunurluk() {
      if (!document.hidden) { uyanikTut(); bekleme = temel; sor(); }
    }
    document.addEventListener('visibilitychange', gorunurluk);
    uyanikTut();

    var saat = setInterval(function () { sureleriYaz(); gecikmeleriDenetle(); }, 30000);
    sureleriYaz();
    gecikmeleriDenetle();
    planla();

    RM.temizle(function () {
      durdu = true;
      clearTimeout(zaman);
      clearInterval(saat);
      document.removeEventListener('visibilitychange', gorunurluk);
      document.removeEventListener('toggle', acilinca, true);
      if (kilit) { try { kilit.release(); } catch (e) {} kilit = null; }
      RM.canliSor = null;
    });
  });
})();
