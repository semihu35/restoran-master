/*
 * Restoran Master
 * Tasarım ve kodlama: Semih Uzunoğlu
 *
 * Erişilebilirlik tercihlerini sayfa çizilmeden önce uygular; böylece sayfa önce açık renkte
 * görünüp sonra koyuya dönmez. Tercihler yalnızca bu cihazda (tarayıcı belleğinde) tutulur.
 */
(function () {
  'use strict';
  var kok = document.documentElement;
  var tercih = {};
  try { tercih = JSON.parse(localStorage.getItem('rm-erisim') || '{}') || {}; } catch (e) { tercih = {}; }
  var secenekler = ['karsitlik', 'koyu', 'sade', 'satir', 'odak', 'hareketsiz'];
  for (var i = 0; i < secenekler.length; i++) {
    if (tercih[secenekler[i]]) kok.classList.add('rm-' + secenekler[i]);
  }
  var olcek = parseFloat(tercih.olcek);
  if (!isNaN(olcek) && olcek >= 0.8 && olcek <= 2) kok.style.setProperty('--yazi-olcek', String(olcek));
  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) kok.classList.add('rm-hareketsiz-sistem');
})();
