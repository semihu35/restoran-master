/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Ortak betik (ziyaretçi sitesi ve yönetim paneli):
 * - Sayfa yenilemeden gezinme: her zaman açık. "Sayfa yükleniyor" duyurulur, sayfa gelince başlığı okunur,
 *   odak ana başlığa gider, tarayıcının geri ve ileri düğmeleri çalışır. Betik kapalıysa her şey normal sayfa olarak çalışır.
 * - # ile başlayan bağlantılar (İçindekiler, kategori atlamaları) yönlendiriciye hiç girmez; tarayıcı kendisi atlar.
 * - Olaylar belgeye bir kez bağlanır (olay delegasyonu); sayfa değişince yeniden bağlamaya gerek kalmaz.
 *   Sayfaya özel zamanlayıcılar sayfa değişmeden önce durdurulur.
 * - Formlar: zorunlu alan denetimi onay kutusuyla, data-onay ile onay sorusu, data-yerinde ile sayfa yenilemeden gönderim.
 * - Erişilebilirlik araçları, duyuru penceresi, menüdeki ürünleri toplu açma, seçenek sınırları, Siparişlerim yoklaması.
 */
(function () {
  'use strict';

  var kok = document.documentElement;
  var govde = document.body;
  var taban = (govde.getAttribute('data-taban') || '/').replace(/\/?$/, '/');

  // ---- Dil ----
  var sozluk = {
    tr: {
      eksik: 'Lütfen şu alanları doldur: %s.',
      birAlan: 'bir alan',
      gecersizEposta: 'Geçerli bir e-posta adresi yaz: %s.',
      kisa: '%s en az %d karakter olmalı.',
      aralik: '%s için %d ile %d arasında bir sayı yaz.',
      gonderiliyor: 'Gönderiliyor, lütfen bekle.',
      baglantiYok: 'Bağlantı kurulamadı. İnternet bağlantını denetleyip yeniden dene.',
      beklenmedik: 'İşlem tamamlanamadı. Sayfa yenileniyor.',
      enCok: 'Bu bölümde en fazla %d seçim yapabilirsin.',
      acildi: 'Açıldı', kapandi: 'Kapandı',
      tumuAcildi: 'Tüm ürünler genişletildi.', tumuKapandi: 'Tüm ürünler daraltıldı.',
      yaziBoyutu: 'Yazı boyutu yüzde %d.', sifirlandi: 'Erişilebilirlik ayarları sıfırlandı.',
      acik: 'açık', kapali: 'kapalı',
      siparis: 'Sipariş %s: %s.'
    },
    en: {
      eksik: 'Please fill in these fields: %s.',
      birAlan: 'a field',
      gecersizEposta: 'Please enter a valid email address: %s.',
      kisa: '%s must be at least %d characters long.',
      aralik: 'Please enter a number between %2$d and %3$d for %1$s.',
      gonderiliyor: 'Sending, please wait.',
      baglantiYok: 'Could not connect. Check your internet connection and try again.',
      beklenmedik: 'The action could not be completed. Reloading the page.',
      enCok: 'You can choose at most %d options in this section.',
      acildi: 'Expanded', kapandi: 'Collapsed',
      tumuAcildi: 'All items expanded.', tumuKapandi: 'All items collapsed.',
      yaziBoyutu: 'Text size %d percent.', sifirlandi: 'Accessibility settings reset.',
      acik: 'on', kapali: 'off',
      siparis: 'Order %s: %s.'
    }
  };
  function metin(anahtar) {
    var dil = (kok.getAttribute('lang') || 'tr').slice(0, 2);
    var tablo = sozluk[dil] || sozluk.tr;
    var sablon = tablo[anahtar] || sozluk.tr[anahtar] || anahtar;
    var degerler = Array.prototype.slice.call(arguments, 1);
    var sira = 0;
    return sablon.replace(/%(?:(\d)\$)?([sd])/g, function (t, no) {
      var d = no ? degerler[parseInt(no, 10) - 1] : degerler[sira++];
      return d === undefined ? '' : String(d);
    });
  }

  // ---- Yardımcılar ----
  function hepsi(secici, kapsam) { return Array.prototype.slice.call((kapsam || document).querySelectorAll(secici)); }
  function hatirla(anahtar, deger) { try { localStorage.setItem(anahtar, deger); } catch (e) {} }
  function hatirlanan(anahtar) { try { return localStorage.getItem(anahtar); } catch (e) { return null; } }

  var duyuruZamani = null;
  function duyur(yazi, acil) {
    var alan = document.getElementById(acil ? 'duyurucu-acil' : 'duyurucu');
    if (!alan || !yazi) return;
    alan.textContent = '';
    clearTimeout(duyuruZamani);
    duyuruZamani = setTimeout(function () { alan.textContent = yazi; }, 60);
  }

  function odakla(el) {
    if (!el) return;
    if (!el.hasAttribute('tabindex') && !/^(A|BUTTON|INPUT|SELECT|TEXTAREA|SUMMARY)$/.test(el.tagName)) el.setAttribute('tabindex', '-1');
    try { el.focus({ preventScroll: false }); } catch (e) { el.focus(); }
  }

  function alanOdakla(id) {
    if (!id) return false;
    var el = document.getElementById(id) || document.querySelector('[name="' + id.replace(/"/g, '') + '"]');
    if (!el) return false;
    // Alan kapalı bir sekmede ya da daraltılmış bir bölümdeyse önce açılır.
    var bolum = el.closest('[role="tabpanel"][hidden]');
    if (bolum) {
      var sekme = document.getElementById(bolum.getAttribute('aria-labelledby'));
      if (sekme) sekme.click();
    }
    var ayrinti = el.closest('details:not([open])');
    while (ayrinti) { ayrinti.open = true; ayrinti = ayrinti.parentElement ? ayrinti.parentElement.closest('details:not([open])') : null; }
    if (/^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName) && el.type !== 'hidden') el.setAttribute('aria-invalid', 'true');
    odakla(el);
    return true;
  }

  // Sayfaya özel temizlik işleri (zamanlayıcılar, dinleyiciler). Sayfa değişmeden önce çalışır.
  var temizlikler = [];
  function temizle(fn) { temizlikler.push(fn); }
  function temizlikYap() {
    var liste = temizlikler; temizlikler = [];
    liste.forEach(function (fn) { try { fn(); } catch (e) {} });
  }

  // Sayfa hazırlayıcıları: ilk açılışta ve her sayfa değişiminde çalışır. panel.js de buraya ekler.
  var hazirlayicilar = [];
  function hazirlayici(fn) { hazirlayicilar.push(fn); }
  function sayfaHazirla(kapsam) {
    hazirlayicilar.forEach(function (fn) { try { fn(kapsam || document); } catch (e) { if (window.console) console.error(e); } });
  }

  window.RM = { metin: metin, duyur: duyur, temizle: temizle, hazirlayici: hazirlayici, odakla: odakla,
                alanOdakla: alanOdakla, hepsi: hepsi, hatirla: hatirla, hatirlanan: hatirlanan, taban: taban };

  // ---- Yönlendirici: sayfa yenilemeden gezinme ----
  var sayfaKabi = function () { return document.getElementById('sayfa'); };
  var yuklemeNo = 0;

  function adresCoz(adres) {
    try { return new URL(adres, location.href); } catch (e) { return null; }
  }

  // Yönlendiricinin açabileceği adresler: sitenin index.php'si ve panel sayfaları. Dosyalar, indirmeler, çıktılar hariç.
  function yonlendirilebilir(url) {
    if (!url || url.origin !== location.origin) return false;
    var yol = url.pathname;
    if (yol.indexOf(taban) !== 0) return false;
    var ic = yol.slice(taban.length);
    var panelde = govde.classList.contains('panel');
    var panelAdresi = /^mekan\/[a-z0-9\-]+\.php$/.test(ic) || ic === 'mekan/';
    var siteAdresi = ic === '' || ic === 'index.php';
    if (!panelAdresi && !siteAdresi) return false;
    if (panelde !== panelAdresi) return false;
    if (/^mekan\/(cikis|yazdir|manifest|guncelle)\.php$/.test(ic)) return false;
    var p = url.searchParams;
    if (p.has('disa') || p.has('indir') || p.has('cikti') || p.has('csv')) return false;
    if (siteAdresi && (p.get('yol') === 'dil' || p.get('yol') === 'site-haritasi.xml' || p.get('yol') === 'robots.txt')) return false;
    return true;
  }

  function yukle(adres, secenek) {
    secenek = secenek || {};
    var url = adresCoz(adres);
    if (!yonlendirilebilir(url)) { location.assign(adres); return Promise.resolve(false); }
    var kap = sayfaKabi();
    var no = ++yuklemeNo;
    if (!secenek.sessiz) duyur(kap ? kap.getAttribute('data-yukleniyor') : '');
    var ana = document.getElementById('icerik');
    if (ana) ana.setAttribute('aria-busy', 'true');
    return fetch(url.href, { credentials: 'same-origin', headers: { 'X-Istek': 'sayfa' }, cache: 'no-store' })
      .then(function (yanit) {
        var tur = yanit.headers.get('Content-Type') || '';
        if (tur.indexOf('text/html') === -1) { location.assign(url.href); return null; }
        return yanit.text().then(function (html) { return { html: html, adres: yanit.url || url.href, kod: yanit.status }; });
      })
      .then(function (sonuc) {
        if (!sonuc || no !== yuklemeNo) return false;
        var belge = new DOMParser().parseFromString(sonuc.html, 'text/html');
        var yeni = belge.getElementById('sayfa');
        var son = adresCoz(sonuc.adres);
        var yeniGovde = belge.body;
        // Farklı bir çerçeve (kurulum, giriş sonrası başka bölüm, dil değişimi) gelirse tam sayfa açılır.
        if (!yeni || !kap || !yeniGovde || (yeniGovde.getAttribute('data-betik') || '') !== (govde.getAttribute('data-betik') || '') ||
            (belge.documentElement.getAttribute('lang') || '') !== (kok.getAttribute('lang') || '') || !son || !yonlendirilebilir(son)) {
          location.assign(sonuc.adres);
          return false;
        }
        temizlikYap();
        document.title = belge.title;
        kap.innerHTML = yeni.innerHTML;
        ['data-yukleniyor', 'data-yuklendi', 'data-hata', 'data-csrf'].forEach(function (a) { if (yeni.hasAttribute(a)) kap.setAttribute(a, yeni.getAttribute(a)); });
        var yol = son.pathname + son.search + (url.hash || '');
        if (secenek.gecmis === 'ekle' || secenek.gecmis === 'degistir') gecmiseYaz(secenek.gecmis, { rm: true }, yol);
        sayfaHazirla(kap);
        var ana2 = document.getElementById('icerik');
        if (ana2) ana2.removeAttribute('aria-busy');
        if (secenek.odak) secenek.odak();
        else {
          var hedef = url.hash ? document.getElementById(decodeURIComponent(url.hash.slice(1))) : null;
          if (hedef) { odakla(hedef); hedef.scrollIntoView(); }
          else {
            window.scrollTo(0, 0);
            odakla(kap.querySelector('h1') || ana2);
          }
          if (!secenek.sessiz) duyur((kap.getAttribute('data-yuklendi') || '') + ': ' + document.title);
        }
        return true;
      })
      .catch(function () {
        if (no !== yuklemeNo) return false;
        var ana3 = document.getElementById('icerik');
        if (ana3) ana3.removeAttribute('aria-busy');
        var k = sayfaKabi();
        window.alert(k && k.getAttribute('data-hata') ? k.getAttribute('data-hata') : metin('baglantiYok'));
        return false;
      });
  }

  // Odağın yerini hatırlar: sayfa yerinde yenilenince aynı düğmeye ya da alana döner.
  function odakImzasi() {
    var el = document.activeElement;
    if (!el || el === govde) return null;
    if (el.id) return { id: el.id };
    var form = el.form || el.closest('form');
    var imza = { etiket: el.tagName, yazi: (el.textContent || el.value || '').trim().slice(0, 80) };
    if (form) {
      imza.form = (form.getAttribute('action') || '') + '|' + hepsi('input[type="hidden"]:not([name="csrf"])', form).map(function (g) { return g.name + '=' + g.value; }).join('&');
    }
    var bolum = el.closest('[data-anahtar],[id]');
    if (bolum) imza.bolum = bolum.getAttribute('data-anahtar') ? '[data-anahtar="' + bolum.getAttribute('data-anahtar') + '"]' : '#' + bolum.id;
    return imza;
  }
  function odakGeriYukle(imza) {
    if (!imza) return false;
    if (imza.id) { var el = document.getElementById(imza.id); if (el) { odakla(el); return true; } }
    if (imza.form) {
      var formlar = hepsi('form').filter(function (f) {
        return (f.getAttribute('action') || '') + '|' + hepsi('input[type="hidden"]:not([name="csrf"])', f).map(function (g) { return g.name + '=' + g.value; }).join('&') === imza.form;
      });
      for (var i = 0; i < formlar.length; i++) {
        var aday = hepsi(imza.etiket.toLowerCase(), formlar[i]).filter(function (x) { return (x.textContent || x.value || '').trim().slice(0, 80) === imza.yazi; })[0];
        if (aday) { odakla(aday); return true; }
      }
    }
    if (imza.bolum) {
      try { var b = document.querySelector(imza.bolum); if (b) { odakla(b.querySelector('summary, h2, h3, button') || b); return true; } } catch (e) {}
    }
    return false;
  }

  // Bulunduğun sayfayı yerinde yeniler; odak mümkünse aynı yerde kalır.
  function yenile(sonra) {
    var imza = odakImzasi();
    var acikAyrintilar = hepsi('details[open][id], details[open][data-anahtar]').map(function (d) { return d.id ? '#' + d.id : '[data-anahtar="' + d.getAttribute('data-anahtar') + '"]'; });
    var acikSekme = document.querySelector('[role="tab"][aria-selected="true"]');
    var sekmeId = acikSekme ? acikSekme.id : '';
    var kaydirma = window.scrollY;
    return yukle(location.href, {
      sessiz: true,
      odak: function () {
        acikAyrintilar.forEach(function (s) { try { var d = document.querySelector(s); if (d) d.open = true; } catch (e) {} });
        if (sekmeId) { var sk = document.getElementById(sekmeId); if (sk && sk.getAttribute('aria-selected') !== 'true') sk.click(); }
        window.scrollTo(0, kaydirma);
        if (!odakGeriYukle(imza)) odakla(document.querySelector('#sayfa h1'));
        if (sonra) sonra();
      }
    });
  }
  window.RM.yukle = yukle;
  window.RM.yenile = yenile;

  function git(adres) { return yukle(adres, { gecmis: 'ekle' }); }
  window.RM.git = git;

  // Bazı tarayıcılar (örneğin dosyadan açılan sayfada) geçmişe yazmayı reddeder; sayfa yine çalışmalı.
  function gecmiseYaz(tur, durum, adres) {
    try { if (tur === 'ekle') history.pushState(durum, '', adres); else history.replaceState(durum, '', adres); } catch (e) { /* yok say */ }
  }
  gecmiseYaz('degistir', { rm: true }, location.href);
  window.addEventListener('popstate', function (olay) {
    if (!olay.state || !olay.state.rm) return;
    yukle(location.href, {});
  });

  // Sayfa içi bağlantılar (menüdeki kategoriler gibi). Tarayıcının kendi atlaması bazı telefonlarda ekran okuyucunun
  // odağını taşımaz; bu yüzden hedef bulunur, kapalı bir ayrıntı içindeyse açılır, odak ve kaydırma açıkça yapılır.
  function sayfaIciGit(id, gecmis) {
    var hedef = id ? document.getElementById(id) : null;
    if (!hedef) return false;
    var kap = hedef.closest ? hedef.closest('details:not([open])') : null;
    if (kap) kap.open = true;
    if (hedef.tagName === 'SECTION') hedef = hedef.querySelector('h2, h3') || hedef;
    odakla(hedef);
    try { hedef.scrollIntoView({ block: 'start' }); } catch (e) { hedef.scrollIntoView(); }
    if (gecmis && history.replaceState) gecmiseYaz('degistir', history.state, '#' + id);
    return true;
  }
  document.addEventListener('click', function (olay) {
    if (olay.defaultPrevented || olay.button !== 0 || olay.metaKey || olay.ctrlKey || olay.shiftKey || olay.altKey) return;
    var a = olay.target.closest ? olay.target.closest('a[href^="#"]') : null;
    if (!a) return;
    var id = decodeURIComponent(a.getAttribute('href').slice(1));
    if (id && sayfaIciGit(id, true)) olay.preventDefault();
  });

  // Bağlantılar: yalnızca uygun adresler yönlendirilir. # bağlantıları, yeni pencere, indirme ve değiştirici tuşlar dokunulmaz.
  document.addEventListener('click', function (olay) {
    if (olay.defaultPrevented || olay.button !== 0 || olay.metaKey || olay.ctrlKey || olay.shiftKey || olay.altKey) return;
    var a = olay.target.closest ? olay.target.closest('a[href]') : null;
    if (!a) return;
    var href = a.getAttribute('href');
    if (!href || href.charAt(0) === '#') return;
    if (a.target && a.target !== '_self') return;
    if (a.hasAttribute('download') || a.getAttribute('data-ajax') === 'hayir') return;
    var url = adresCoz(href);
    if (!yonlendirilebilir(url)) return;
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
    olay.preventDefault();
    git(url.href);
  });

  // ---- Form doğrulama ----
  // Tarayıcının kendi baloncuğu ekran okuyucularda tutarsız okunur; eksikler onay kutusuyla söylenir, odak ilk eksiğe gider.
  function alanAdi(alan) {
    if (alan.type === 'radio' || alan.type === 'checkbox') {
      var kume = alan.closest('fieldset');
      if (alan.type === 'radio' && kume && kume.querySelector('legend')) return kume.querySelector('legend').textContent.trim();
    }
    if (alan.id) {
      var etiket = document.querySelector('label[for="' + alan.id + '"]');
      if (etiket) return etiket.textContent.trim();
    }
    if (alan.getAttribute('aria-label')) return alan.getAttribute('aria-label');
    return metin('birAlan');
  }
  function formDenetle(form) {
    var eksik = [], ilk = null, ozel = null, ozelAlan = null, gorulenRadyo = {};
    hepsi('input, select, textarea', form).concat(form.id ? hepsi('[form="' + form.id + '"]') : []).forEach(function (alan) {
      if (alan.disabled || alan.type === 'hidden' || alan.closest('.tuzak')) return;
      alan.removeAttribute('aria-invalid');
      var deger = (alan.value || '').trim();
      if (alan.required) {
        var bos;
        if (alan.type === 'radio') {
          if (gorulenRadyo[alan.name]) return;
          gorulenRadyo[alan.name] = true;
          bos = !(form.querySelector('input[type="radio"][name="' + alan.name + '"]:checked'));
        } else if (alan.type === 'checkbox') bos = !alan.checked;
        else bos = deger === '';
        if (bos) { eksik.push(alanAdi(alan)); if (!ilk) ilk = alan; return; }
      }
      if (deger === '' || ozel) return;
      if (alan.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(deger)) { ozel = metin('gecersizEposta', alanAdi(alan)); ozelAlan = alan; return; }
      var enAz = parseInt(alan.getAttribute('minlength'), 10);
      if (!isNaN(enAz) && deger.length < enAz) { ozel = metin('kisa', alanAdi(alan), enAz); ozelAlan = alan; return; }
      if (alan.type === 'number') {
        var s = Number(deger), mn = alan.getAttribute('min'), mx = alan.getAttribute('max');
        if (isNaN(s) || (mn !== null && mn !== '' && s < Number(mn)) || (mx !== null && mx !== '' && s > Number(mx))) {
          ozel = metin('aralik', alanAdi(alan), mn === null ? 0 : Number(mn), mx === null ? 999999 : Number(mx)); ozelAlan = alan;
        }
      }
    });
    if (eksik.length) {
      window.alert(metin('eksik', eksik.join(', ')));
      if (ilk.type !== 'radio' && ilk.type !== 'checkbox') ilk.setAttribute('aria-invalid', 'true');
      alanOdakla(ilk.id) || odakla(ilk);
      return false;
    }
    if (ozel) {
      window.alert(ozel);
      ozelAlan.setAttribute('aria-invalid', 'true');
      odakla(ozelAlan);
      return false;
    }
    return true;
  }

  // ---- Form gönderimi ----
  var gonderilenler = new WeakSet();

  document.addEventListener('submit', function (olay) {
    var form = olay.target;
    if (!(form instanceof HTMLFormElement) || olay.defaultPrevented) return;
    var gonderen = olay.submitter || null;
    var yontem = (form.getAttribute('method') || 'get').toLowerCase();
    if (!form.hasAttribute('novalidate') && !formDenetle(form)) { olay.preventDefault(); return; }
    var onay = form.getAttribute('data-onay');
    if (gonderen && gonderen.getAttribute('data-onay')) onay = gonderen.getAttribute('data-onay');
    if (onay && !window.confirm(onay)) { olay.preventDefault(); return; }

    if (yontem === 'get') {
      if (form.getAttribute('data-ajax') === 'hayir' || (form.target && form.target !== '_self')) return;
      var url = adresCoz(form.getAttribute('action') || location.href);
      if (!url) return;
      var veri = new FormData(form, gonderen || undefined);
      var arama = new URLSearchParams();
      veri.forEach(function (d, a) { if (typeof d === 'string') arama.append(a, d); });
      url.search = arama.toString();
      if (!yonlendirilebilir(url)) return;
      olay.preventDefault();
      git(url.href);
      return;
    }

    if (form.getAttribute('data-yerinde') !== 'evet') return;
    olay.preventDefault();
    if (gonderilenler.has(form)) return;
    yerindeGonder(form, gonderen);
  });

  function yerindeGonder(form, gonderen) {
    var veri;
    try { veri = new FormData(form, gonderen || undefined); } catch (e) { veri = new FormData(form); if (gonderen && gonderen.name) veri.append(gonderen.name, gonderen.value); }
    var dugmeler = hepsi('button[type="submit"], button:not([type])', form).concat(form.id ? hepsi('button[form="' + form.id + '"]') : []);
    gonderilenler.add(form);
    dugmeler.forEach(function (d) { d.setAttribute('aria-disabled', 'true'); });
    form.setAttribute('aria-busy', 'true');
    var sure = setTimeout(function () { duyur(metin('gonderiliyor')); }, 700);
    fetch(form.getAttribute('action') || location.href, {
      method: 'POST', body: veri, credentials: 'same-origin',
      headers: { 'X-Istek': 'yerinde', 'Accept': 'application/json' }
    }).then(function (yanit) {
      var tur = yanit.headers.get('Content-Type') || '';
      if (tur.indexOf('application/json') === -1) throw new Error('json-degil');
      return yanit.json();
    }).then(function (j) {
      bitir();
      if (!j || typeof j !== 'object') throw new Error('bos');
      if (j.sepet) hepsi('[data-sepet-adet]').forEach(function (s) { s.textContent = j.sepet; });
      if (j.tamam === false) {
        if (j.mesaj) window.alert(j.mesaj);
        if (!alanOdakla(j.alan) && gonderen) odakla(gonderen);
        return;
      }
      if (j.git) {
        if (j.mesaj) window.alert(j.mesaj);
        git(j.git);
        return;
      }
      if (j.yenile || form.getAttribute('data-yenile') === 'evet') {
        yenile(function () {
          if (j.mesaj) window.alert(j.mesaj);
          if (j.alan) alanOdakla(j.alan);
        });
        return;
      }
      // Canlı ekranlarda (mutfak, bar, garson) sonuç onay kutusuyla değil duyuruyla söylenir, ekran hemen güncellenir.
      if (j.canli && typeof window.RM.canliSor === 'function') {
        if (j.mesaj) duyur(j.mesaj);
        window.RM.canliSor();
        return;
      }
      if (j.mesaj) window.alert(j.mesaj);
      if (j.alan) alanOdakla(j.alan);
      else if (gonderen && document.contains(gonderen)) odakla(gonderen);
      if (form.classList.contains('sepet-formu')) {
        hepsi('input[type="text"]', form).forEach(function (g) { g.value = ''; });
      }
    }).catch(function (hata) {
      bitir();
      if (hata && hata.message === 'json-degil') { window.alert(metin('beklenmedik')); location.reload(); return; }
      window.alert(metin('baglantiYok'));
      if (gonderen) odakla(gonderen);
    });
    function bitir() {
      clearTimeout(sure);
      gonderilenler.delete(form);
      form.removeAttribute('aria-busy');
      dugmeler.forEach(function (d) { d.removeAttribute('aria-disabled'); });
    }
  }
  window.RM.yerindeGonder = yerindeGonder;

  // aria-disabled düğmeler tıklanamaz (disabled kullanılmaz; odak kaybolmasın diye).
  document.addEventListener('click', function (olay) {
    var d = olay.target.closest ? olay.target.closest('[aria-disabled="true"]') : null;
    if (d) { olay.preventDefault(); olay.stopPropagation(); }
  }, true);

  // Hatalı alan düzeltilince işaret kalkar.
  document.addEventListener('input', function (olay) {
    if (olay.target && olay.target.getAttribute && olay.target.getAttribute('aria-invalid') === 'true') olay.target.removeAttribute('aria-invalid');
  });

  // ---- Seçenek sınırları (en fazla N seçim) ----
  document.addEventListener('change', function (olay) {
    var kutu = olay.target;
    if (!kutu || kutu.type !== 'checkbox') return;
    var grup = kutu.closest('fieldset[data-en-cok]');
    if (!grup) return;
    var sinir = parseInt(grup.getAttribute('data-en-cok'), 10);
    if (!sinir || sinir < 1) return;
    var secili = hepsi('input[type="checkbox"]:checked', grup).length;
    if (kutu.checked && secili > sinir) {
      kutu.checked = false;
      duyur(metin('enCok', sinir), true);
    }
  });

  // ---- Menü ve erişilebilirlik düğmeleri (delegasyon) ----
  document.addEventListener('click', function (olay) {
    var hedef = olay.target.closest ? olay.target.closest('button') : null;
    if (!hedef) return;

    if (hedef.classList.contains('menu-dugmesi')) {
      var liste = document.getElementById(hedef.getAttribute('aria-controls'));
      if (!liste) return;
      var acik = hedef.getAttribute('aria-expanded') === 'true';
      hedef.setAttribute('aria-expanded', acik ? 'false' : 'true');
      liste.hidden = acik;
      if (!acik) { var ilk = liste.querySelector('button, a[href]'); if (ilk) ilk.focus(); }
      return;
    }

    if (hedef.classList.contains('erisim-dugmesi')) {
      var panel = document.getElementById(hedef.getAttribute('aria-controls'));
      if (!panel) return;
      var acikMi = hedef.getAttribute('aria-expanded') === 'true';
      hedef.setAttribute('aria-expanded', acikMi ? 'false' : 'true');
      panel.hidden = acikMi;
      if (!acikMi) { var b = panel.querySelector('h2'); if (b) odakla(b); }
      return;
    }

    var erisim = hedef.getAttribute('data-erisim');
    if (erisim) { erisimUygula(erisim, hedef); return; }

    var tumu = hedef.getAttribute('data-tumu');
    if (tumu) {
      hepsi('details.urun').forEach(function (d) { d.open = tumu === 'ac'; });
      duyur(metin(tumu === 'ac' ? 'tumuAcildi' : 'tumuKapandi'));
      return;
    }

    if (hedef.id === 'duyuru-kapat') { duyuruKapat(); }
  });

  // ---- Erişilebilirlik araçları ----
  function erisimTercihi() {
    try { return JSON.parse(hatirlanan('rm-erisim') || '{}') || {}; } catch (e) { return {}; }
  }
  function erisimDugmeleriniGuncelle() {
    var t = erisimTercihi();
    hepsi('[data-erisim]').forEach(function (d) {
      var k = d.getAttribute('data-erisim');
      if (d.hasAttribute('aria-pressed')) d.setAttribute('aria-pressed', t[k] ? 'true' : 'false');
    });
  }
  function erisimUygula(islem, dugme) {
    var t = erisimTercihi();
    if (islem === 'buyut' || islem === 'kucult') {
      var o = parseFloat(t.olcek) || 1;
      o = Math.round((islem === 'buyut' ? o + 0.1 : o - 0.1) * 10) / 10;
      o = Math.min(2, Math.max(0.8, o));
      t.olcek = o;
      kok.style.setProperty('--yazi-olcek', String(o));
      duyur(metin('yaziBoyutu', Math.round(o * 100)));
    } else if (islem === 'sifirla') {
      ['karsitlik', 'koyu', 'sade', 'satir', 'odak', 'hareketsiz'].forEach(function (k) { kok.classList.remove('rm-' + k); });
      kok.style.removeProperty('--yazi-olcek');
      t = {};
      duyur(metin('sifirlandi'));
    } else {
      t[islem] = !t[islem];
      kok.classList.toggle('rm-' + islem, !!t[islem]);
      duyur(dugme.textContent.trim() + ': ' + metin(t[islem] ? 'acik' : 'kapali'));
    }
    hatirla('rm-erisim', JSON.stringify(t));
    erisimDugmeleriniGuncelle();
  }

  // ---- Duyuru penceresi ----
  var duyuruOncekiOdak = null;
  function duyuruKapat() {
    var ortu = document.getElementById('duyuru-ortu');
    if (!ortu) return;
    ortu.hidden = true;
    hatirla('rm-duyuru', ortu.getAttribute('data-duyuru'));
    var hedef = duyuruOncekiOdak && document.contains(duyuruOncekiOdak) ? duyuruOncekiOdak : document.querySelector('#sayfa h1');
    odakla(hedef);
  }
  document.addEventListener('keydown', function (olay) {
    var ortu = document.getElementById('duyuru-ortu');
    if (!ortu || ortu.hidden) return;
    var pencere = document.getElementById('duyuru-pencere');
    if (olay.key === 'Escape') { olay.preventDefault(); duyuruKapat(); return; }
    if (olay.key !== 'Tab' || !pencere) return;
    var odaklanabilir = hepsi('button, a[href], input, textarea, select', pencere);
    if (!odaklanabilir.length) return;
    var ilk = odaklanabilir[0], son = odaklanabilir[odaklanabilir.length - 1];
    if (!pencere.contains(document.activeElement)) { olay.preventDefault(); ilk.focus(); return; }
    if (olay.shiftKey && document.activeElement === ilk) { olay.preventDefault(); son.focus(); }
    else if (!olay.shiftKey && document.activeElement === son) { olay.preventDefault(); ilk.focus(); }
  });

  // ---- Sayfa hazırlığı (her sayfada) ----
  var darEkran = window.matchMedia ? window.matchMedia('(max-width: 48rem)') : null;
  function menuyuDuzenle() {
    hepsi('.menu-dugmesi').forEach(function (d) {
      var liste = document.getElementById(d.getAttribute('aria-controls'));
      if (!liste) return;
      var dar = darEkran ? darEkran.matches : false;
      var daralt = dar;
      d.hidden = !daralt;
      if (daralt) { liste.hidden = d.getAttribute('aria-expanded') !== 'true'; }
      else { liste.hidden = false; d.setAttribute('aria-expanded', 'false'); }
    });
  }
  if (darEkran && darEkran.addEventListener) darEkran.addEventListener('change', menuyuDuzenle);

  hazirlayici(function () {
    menuyuDuzenle();
    erisimDugmeleriniGuncelle();
    hepsi('.tumu-dugmeleri').forEach(function (k) { k.hidden = false; });

    // Sunucudan gelen tek seferlik mesaj: onay kutusuyla okunur, sonra varsa ilgili alana gidilir.
    var kutu = document.getElementById('kutu-mesaji');
    if (kutu) {
      var yazi = kutu.getAttribute('data-metin');
      var alan = kutu.getAttribute('data-alan');
      kutu.parentNode.removeChild(kutu);
      if (yazi) setTimeout(function () { window.alert(yazi); alanOdakla(alan); }, 30);
    }

    // Duyuru penceresi: kapatan ziyaretçi aynı duyuruyu bu cihazda bir daha görmez.
    var ortu = document.getElementById('duyuru-ortu');
    if (ortu && hatirlanan('rm-duyuru') !== ortu.getAttribute('data-duyuru')) {
      duyuruOncekiOdak = document.activeElement;
      ortu.hidden = false;
      setTimeout(function () { var k = document.getElementById('duyuru-kapat'); if (k) k.focus(); }, 50);
    }

    // Adres #urun-12 gibi bir ürünü gösteriyorsa o ürün açılır; #kategori-3 gibi bir kategoriyi gösteriyorsa odak oraya gider.
    if (location.hash && /^#urun-\d+$/.test(location.hash)) {
      var u = document.querySelector(location.hash);
      if (u && u.tagName === 'DETAILS') u.open = true;
    } else if (location.hash && /^#kategori-\d+(-baslik)?$/.test(location.hash)) {
      sayfaIciGit(location.hash.slice(1), false);
    }
  });

  // ---- Siparişlerim: durum yoklaması ----
  hazirlayici(function () {
    var liste = document.getElementById('siparis-durumlari');
    if (!liste || liste.getAttribute('data-bitti') === 'evet') return;
    var adres = liste.getAttribute('data-adres');
    var damga = liste.getAttribute('data-damga') || '';
    var temel = 20000, bekleme = temel, zaman = null, durdu = false;

    function planla() { clearTimeout(zaman); if (!durdu && !document.hidden) zaman = setTimeout(sor, bekleme); }
    function sor() {
      fetch(adres + '?d=' + encodeURIComponent(damga), { credentials: 'same-origin', cache: 'no-store' })
        .then(function (y) {
          if (y.status === 204) return null;
          if (y.status === 403) { durdu = true; return null; }
          if (!y.ok) throw new Error('durum');
          return y.json();
        })
        .then(function (v) {
          bekleme = temel;
          if (v && v.tamam) isle(v);
          planla();
        })
        .catch(function () { bekleme = Math.min(bekleme * 2, 120000); planla(); });
    }
    function isle(v) {
      damga = v.damga || damga;
      var duyurular = [], yeniVar = false;
      (v.siparisler || []).forEach(function (s) {
        var li = liste.querySelector('[data-siparis="' + s.id + '"]');
        if (!li) { yeniVar = true; return; }
        var oz = li.querySelector('.siparis-ozeti');
        if (oz && oz.textContent !== s.ozet) { oz.textContent = s.ozet; duyurular.push(metin('siparis', '#' + s.id, s.ozet)); }
        (s.kalemler || []).forEach(function (k) {
          var kl = li.querySelector('[data-kalem="' + k.id + '"] .kalem-durumu');
          if (kl && kl.textContent !== k.durum_adi) kl.textContent = k.durum_adi;
        });
      });
      if (yeniVar) { yenile(); return; }
      if (duyurular.length) duyur(duyurular.join(' '));
      if (v.bitti) { durdu = true; liste.setAttribute('data-bitti', 'evet'); }
    }
    function gorunurluk() { if (document.hidden) clearTimeout(zaman); else { bekleme = temel; planla(); } }
    document.addEventListener('visibilitychange', gorunurluk);
    temizle(function () { durdu = true; clearTimeout(zaman); document.removeEventListener('visibilitychange', gorunurluk); });
    planla();
  });

  // İlk açılış: panel.js de yüklendikten sonra hazırlık yapılır.
  function basla() { sayfaHazirla(document); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', basla);
  else setTimeout(basla, 0);
})();
