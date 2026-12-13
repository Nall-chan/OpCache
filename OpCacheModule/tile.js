/* OpCache – Instanz-Kachel (HTML-SDK).
   Größenstufen: mini (1×1) Trefferquote als Ring und belegter Speicher, compact (3×2) Speicherring und Kennzahlen,
   wide/full (ab 7×4, maximiert) Gruppen Speicher, Cache und Status mit allen Werten.
   Daten: data.values (wie die Statusvariablen, Speicher in MB), data.details (Interned Strings, JIT, Warnungen), data.now,
   data.colors (Ident => Farbe aus der Darstellung der Statusvariable, nur wenn sie eine liefert). */
(function () {
  'use strict';
  // Workaround Kachel-Visu: Beim Maximieren setzt die Visu die Adresse des vorhandenen iframes neu (anderes margintop).
  // Das erzeugt einen Eintrag im Browserverlauf; „Zurück“ lädt dann nur den alten iframe-Inhalt statt den Dialog zu
  // schließen. Ist dieser Inhalt per Zurück geladen und passt nicht mehr zur Adresse des iframes, gleich weiter zurück.
  try {
    const nav = performance.getEntriesByType('navigation')[0];
    const frame = window.frameElement;
    if (nav && nav.type === 'back_forward' && frame && frame.src && new URL(frame.src, location.href).search !== location.search) {
      history.back();
      return;
    }
  } catch (e) { /* ohne Zugriff auf das iframe: nichts tun */ }

  const cfg = window.OPC_CONFIG || { data: {}, texts: {} };
  const app = document.getElementById('app');
  let data = cfg.data || {};
  let size = 'compact';
  let ready = false;

  // Übersetzung über translate() der Visu (locale.json des Moduls), ohne Visu die Texte der Instanz
  const T = key => {
    if (typeof window.translate === 'function') {
      try {
        const text = window.translate(key);
        if (typeof text === 'string' && text !== '') return text;
      } catch (e) { /* ohne Visu */ }
    }
    return (cfg.texts || {})[key] || key;
  };
  const esc = s => String(s === null || s === undefined ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const isNum = v => typeof v === 'number' && isFinite(v);

  // Zahlen im Format der Sprache des Browsers
  const lang = navigator.language || 'de-DE';
  const num = (v, digits) => isNum(v) ? new Intl.NumberFormat(lang, { minimumFractionDigits: digits || 0, maximumFractionDigits: digits || 0 }).format(v) : '–';
  const mb = v => !isNum(v) ? '–' : (v >= 1024 ? num(v / 1024, 2) + ' GB' : num(v, v < 10 ? 2 : 1) + ' MB');
  const pct = (v, digits) => isNum(v) ? num(v, digits === undefined ? 1 : digits) + ' %' : '–';
  const duration = sec => {
    if (!isNum(sec) || sec < 0) return '–';
    const d = Math.floor(sec / 86400), h = Math.floor(sec % 86400 / 3600), m = Math.floor(sec % 3600 / 60);
    return d > 0 ? d + 'd ' + h + 'h' : h > 0 ? h + 'h ' + m + 'm' : m + 'm';
  };
  const dateTime = ts => isNum(ts) && ts > 0 ? new Date(ts * 1000).toLocaleString(lang, { dateStyle: 'short', timeStyle: 'short' }) : T('never');

  // Farbe aus der Darstellung einer Statusvariable (RGB als Zahl). Sie geht vor den Zustandsfarben der Kachel.
  const varColor = ident => {
    const c = (data.colors || {})[ident];
    return Number.isInteger(c) && c >= 0 && c <= 0xFFFFFF ? c : null;
  };
  const css = c => '#' + c.toString(16).padStart(6, '0');
  // Schrift auf einer Fläche in der Farbe c: hell -> --on-light, dunkel -> --on-dark
  const textOn = c => (0.299 * (c >> 16 & 255) + 0.587 * (c >> 8 & 255) + 0.114 * (c & 255)) > 150 ? 'var(--on-light)' : 'var(--on-dark)';
  // Kennzeichen: Rolle (.error, .warning, .info, .neutral), Farbe der Darstellung von ident geht vor
  const badge = (text, role, ident) => {
    const c = ident ? varColor(ident) : null;
    return '<span class="badge ' + role + '"' + (c === null ? '' : ' style="background:' + css(c) + ';color:' + textOn(c) + '"') + '>' + esc(T(text)) + '</span>';
  };

  // Ring aus Segmenten [{value: Prozent, cls: Farbklasse, ident: Statusvariable für die Farbe}], Wert und Bezeichnung in der Mitte
  function ring(segments, value, label) {
    let offset = 0;
    const arcs = segments.filter(s => isNum(s.value) && s.value > 0).map(s => {
      const v = Math.min(100 - offset, s.value);
      const c = s.ident ? varColor(s.ident) : null;
      const arc = '<circle class="' + s.cls + '"' + (c === null ? '' : ' style="stroke:' + css(c) + '"') + ' cx="50" cy="50" r="42" pathLength="100" stroke-dasharray="' + v.toFixed(2) + ' ' + (100 - v).toFixed(2) +
        '" stroke-dashoffset="' + (-offset).toFixed(2) + '"></circle>';
      offset += v;
      return arc;
    }).join('');
    return '<div class="ringbox"><div class="ring"><svg viewBox="0 0 100 100"><circle class="track" cx="50" cy="50" r="42"></circle>' + arcs +
      '</svg><div class="center"><span class="value">' + esc(value) + '</span>' + (label ? '<span class="label">' + esc(label) + '</span>' : '') + '</div></div></div>';
  }
  // Zeile Bezeichnung/Wert, optional mit Farbpunkt (Legende) oder Balken (Prozent); ident: Statusvariable für die Farbe
  function kv(label, value, opt) {
    opt = opt || {};
    const c = opt.ident ? varColor(opt.ident) : null;
    const fill = c === null ? '' : 'background:' + css(c);
    const sw = opt.sw ? '<span class="sw ' + opt.sw + '"' + (fill ? ' style="' + fill + '"' : '') + '></span>' : '';
    const bar = isNum(opt.bar) ? '<span class="bar"><i' + (opt.warn ? ' class="warning"' : '') + ' style="width:' + Math.max(0, Math.min(100, opt.bar)).toFixed(1) + '%;' + fill + '"></i></span>' : '';
    return '<div class="kv' + (bar || opt.long ? ' stack' : '') + (opt.long ? ' long' : '') + '">' + sw + '<span class="k">' + esc(label) + '</span><span class="v">' + esc(value) + '</span>' + bar + '</div>';
  }
  const group = (title, body) => '<div class="group col"><div class="ghead">' + esc(title) + '</div>' + body + '</div>';

  // Kennzeichen für Warnungen
  function badges(v, det) {
    const list = [];
    if (det.cache_full) list.push(badge('Cache full', 'error', 'cache_full'));
    if (det.restart_pending) list.push(badge('Restart pending', 'warning', 'restart_pending'));
    if (det.restart_in_progress) list.push(badge('Restart in progress', 'info'));
    if (!isNum(v.total_memory)) list.push(badge('Total memory unknown', 'neutral'));
    return list.length ? '<div class="head">' + list.join('') + '</div>' : '';
  }

  function memoryRing(v) {
    return ring([
      { value: v.used_memory_percentage - v.current_wasted_percentage, cls: 'c-used', ident: 'used_memory_percentage' },
      { value: v.current_wasted_percentage, cls: 'c-wasted', ident: 'current_wasted_percentage' }
    ], pct(v.used_memory_percentage, 0), T('Memory'));
  }
  const keysPct = v => isNum(v.num_cached_keys) && v.max_cached_keys > 0 ? 100 * v.num_cached_keys / v.max_cached_keys : null;

  function render(d) {
    if (!d.loaded) return '<div class="empty">' + esc(T('OPcache is not loaded.')) + '</div>';
    if (!d.available) return '<div class="empty">' + esc(T('OPcache status is not available.')) + '</div>';
    const v = d.values || {};
    const det = d.details || {};
    const uptime = isNum(d.now) && isNum(v.start_time) ? d.now - v.start_time : null;

    if (size === 'mini') {
      // Zu klein für eine Beschriftung im Ring: Trefferquote im Ring, darunter der belegte Speicher
      return ring([{ value: v.opcache_hit_rate, cls: 'c-hit', ident: 'opcache_hit_rate' }], pct(v.opcache_hit_rate, 0), '') +
        '<div class="foot">' + esc(T('Memory')) + ' ' + esc(pct(v.used_memory_percentage, 0)) + '</div>';
    }

    if (size === 'compact') {
      return badges(v, det) + '<div class="cols"><div class="col chart">' + memoryRing(v) + '</div><div class="col rows">' +
        kv(T('Hit rate'), pct(v.opcache_hit_rate)) +
        kv(T('Keys'), num(v.num_cached_keys), { bar: keysPct(v), warn: keysPct(v) >= 90, ident: 'keys_usage_percentage' }) +
        kv(T('Scripts'), num(v.num_cached_scripts)) +
        kv(T('Uptime'), duration(uptime)) +
        '</div></div>';
    }

    // wide und full: Gruppen Speicher, Cache und Status
    const memory = memoryRing(v) + '<div class="rows">' +
      kv(T('Used'), mb(v.used_memory), { sw: 'c-used', ident: 'used_memory_percentage' }) +
      kv(T('Wasted'), mb(v.wasted_memory) + (size === 'full' ? ' (' + pct(v.current_wasted_percentage) + ')' : ''), { sw: 'c-wasted', ident: 'current_wasted_percentage' }) +
      kv(T('Free'), mb(v.free_memory), { sw: 'c-free' }) +
      kv(T('Total'), mb(v.total_memory)) +
      '</div>';
    const cache = ring([{ value: v.opcache_hit_rate, cls: 'c-hit', ident: 'opcache_hit_rate' }], pct(v.opcache_hit_rate, 0), T('Hit rate')) + '<div class="rows">' +
      kv(T('Hits'), num(v.hits)) +
      kv(T('Misses'), num(v.misses)) +
      kv(T('Scripts'), num(v.num_cached_scripts)) +
      kv(T('Keys'), num(v.num_cached_keys) + ' / ' + num(v.max_cached_keys), { bar: keysPct(v), warn: keysPct(v) >= 90, ident: 'keys_usage_percentage' }) +
      '</div>';
    let status = kv(T('Uptime'), duration(uptime)) +
      kv(T('Last reset'), dateTime(v.last_restart_time)) +
      kv(T('Resets'), num(v.manual_restarts) + ' ' + T('manual') + ', ' + num(det.oom_restarts) + ' ' + T('out of memory') + ', ' + num(det.hash_restarts) + ' ' + T('hash'), { long: true });
    if (det.interned) {
      const i = det.interned;
      status += kv(T('Interned strings'), mb(i.used_memory) + ' / ' + mb(i.buffer_size) + ' · ' + num(i.number_of_strings) + ' ' + T('strings'),
        { long: true, bar: i.buffer_size > 0 ? 100 * i.used_memory / i.buffer_size : null, warn: i.buffer_size > 0 && i.free_memory / i.buffer_size < 0.05, ident: 'interned_strings_usage_percentage' });
    }
    if (det.jit) {
      const j = det.jit;
      status += j.enabled && j.buffer_size > 0
        ? kv(T('JIT') + ' (' + T(j.on ? 'active' : 'inactive') + ')', mb(j.buffer_used) + ' / ' + mb(j.buffer_size), { bar: 100 * j.buffer_used / j.buffer_size })
        : kv(T('JIT'), T('off'));
    }
    return badges(v, det) + '<div class="cols">' + group(T('Memory'), memory) + group(T('Cache'), cache) +
      group(T('Status'), '<div class="rows">' + status + '</div>') + '</div>';
  }

  function draw() {
    app.className = 'app size-' + size;
    let html;
    try {
      html = render(data);
    } catch (e) {
      html = '<div class="empty">' + esc(e.message) + '</div>';
    }
    app.innerHTML = html;
  }

  // Überschrift der Kachel: Die Visu übergibt margintop (mit Titel > 15) und legt den Titel über die Kachel
  try {
    const top = Number(new URLSearchParams(location.search).get('margintop'));
    if (top > 15) {
      document.documentElement.style.setProperty('--title-space', (top - 15) + 'px');
      document.documentElement.style.setProperty('--corner', '0px');
    }
  } catch (e) { /* ohne Angabe: kein Titel */ }

  // Größenstufe nach der Größe der Kachel; neu gezeichnet wird nur beim Wechsel der Stufe
  const stage = (w, h) => (w < 250 || h < 160) ? 'mini' : (w >= 880 && h >= 520) ? 'full' : (w >= 560 && h >= 300) ? 'wide' : 'compact';
  new ResizeObserver(() => {
    const s = stage(window.innerWidth, window.innerHeight);
    if (s !== size) {
      size = s;
      if (ready) draw();
    }
  }).observe(document.documentElement);

  // Nachrichten der Instanz (UpdateVisualizationValue): state = neue Daten
  window.handleMessage = raw => {
    let msg;
    try { msg = typeof raw === 'string' ? JSON.parse(raw) : raw; } catch (e) { return; }
    if (!msg || msg.type !== 'state') return;
    data = msg.data || {};
    if (ready) draw(); else firstDraw();
  };
  // Erstes Zeichnen: In der Visu erst nach der Antwort auf TileReload (translateHTML wirkt nur beim ersten Laden),
  // ohne Visu (z.B. Vorschau) bzw. ohne Antwort nach 2 s aus den eingebetteten Daten.
  function firstDraw() {
    if (ready) return;
    ready = true;
    size = stage(window.innerWidth, window.innerHeight);
    draw();
  }
  setTimeout(() => {
    if (typeof window.requestAction !== 'function') {
      firstDraw();
      return;
    }
    try { requestAction('TileReload', true); } catch (e) { /* außerhalb von Symcon */ }
    setTimeout(firstDraw, 2000);
  }, 0);
})();
