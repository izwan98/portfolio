/* izwansalim.com fun pack: theme toggle + easter eggs */
(function () {
  'use strict';

  var KEY = 'fun-theme';
  var root = document.documentElement;
  var TERMINAL_URL = (document.querySelector('meta[name="fun-terminal"]') || {}).content || '/terminal';

  /* ---------- Theme toggle ---------- */
  function setTheme(mode) {
    var dark = mode === 'dark';
    root.classList.toggle('dark', dark);
    root.dataset.theme = dark ? 'night' : 'day';
    try { localStorage.setItem(KEY, mode); } catch (e) {}
    document.querySelectorAll('[data-fun-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', String(dark));
      var label = btn.querySelector('[data-fun-toggle-label]');
      if (label) label.textContent = dark ? 'Night City' : 'Daylight';
      btn.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    });
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-fun-toggle]');
    if (btn) setTheme(root.classList.contains('dark') ? 'light' : 'dark');
  });

  // Follow the OS setting until the visitor picks a theme themselves
  var mq = window.matchMedia('(prefers-color-scheme: dark)');
  mq.addEventListener && mq.addEventListener('change', function (ev) {
    var saved = null;
    try { saved = localStorage.getItem(KEY); } catch (e) {}
    if (!saved) setTheme(ev.matches ? 'dark' : 'light');
  });

  document.addEventListener('DOMContentLoaded', function () {
    setTheme(root.classList.contains('dark') ? 'dark' : 'light');
  });

  /* ---------- Easter egg: jack in ---------- */
  var jacking = false;
  function jackIn() {
    if (jacking) return;
    jacking = true;
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var text = 'Access granted, choom.';
    var el = document.createElement('div');
    el.className = 'fun-glitch';
    el.setAttribute('role', 'status');
    el.dataset.text = text;
    el.innerHTML = text + '<span>Jacking into the terminal…</span>';
    document.body.appendChild(el);
    setTimeout(function () { window.location.href = TERMINAL_URL; }, reduce ? 600 : 1800);
  }

  // Desktop: Konami code ↑ ↑ ↓ ↓ ← → ← → B A
  var seq = ['ArrowUp', 'ArrowUp', 'ArrowDown', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'ArrowLeft', 'ArrowRight', 'b', 'a'];
  var pos = 0;
  document.addEventListener('keydown', function (e) {
    var t = e.target;
    if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)) return;
    var k = e.key.length === 1 ? e.key.toLowerCase() : e.key;
    pos = k === seq[pos] ? pos + 1 : (k === seq[0] ? 1 : 0);
    if (pos === seq.length) { pos = 0; jackIn(); }
  });

  // Mobile: tap the deploy badge 5 times quickly
  var taps = 0, tapTimer = null;
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-fun-badge]')) return;
    taps++;
    clearTimeout(tapTimer);
    tapTimer = setTimeout(function () { taps = 0; }, 1500);
    if (taps >= 5) { taps = 0; jackIn(); }
  });

  /* ---------- A note for people who open DevTools ---------- */
  if (window.console && console.log) {
    console.log(
      '%cHey, fellow dev 👋%c\nTry ↑ ↑ ↓ ↓ ← → ← → B A on the page.',
      'font:700 16px sans-serif;color:#ff2a6d',
      'font:13px monospace;color:#05d9e8'
    );
  }
})();
