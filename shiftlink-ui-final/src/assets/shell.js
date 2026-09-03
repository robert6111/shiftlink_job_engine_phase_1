/* ShiftLink TZ — shared icon set + layout partials for the UI mockups */
(function () {
  var P = {
    link: '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
    pin: '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
    cal: '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    check: '<path d="m20 6-11 11-5-5"/>',
    checkc: '<circle cx="12" cy="12" r="9"/><path d="m8.5 12 2.5 2.5 4.5-5"/>',
    x: '<path d="M18 6 6 18M6 6l12 12"/>',
    xc: '<circle cx="12" cy="12" r="9"/><path d="M15 9l-6 6M9 9l6 6"/>',
    alert: '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/>',
    bell: '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
    user: '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    users: '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    briefcase: '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
    building: '<path d="M3 21h18M5 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16M15 21V9h4a2 2 0 0 1 2 2v10"/><path d="M9 7h2M9 11h2M9 15h2"/>',
    grid: '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    home: '<path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><path d="M9 21v-7h6v7"/>',
    file: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/>',
    filetext: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
    shield: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>',
    shieldcheck: '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
    star: '<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.9L12 17.8 5.8 21l1.2-6.9-5-4.9 6.9-1Z"/>',
    msg: '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.5 8.5 0 0 1-3.8-.9L3 21l2-4.9A8.4 8.4 0 0 1 12 3.1a8.4 8.4 0 0 1 9 8.4Z"/>',
    money: '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>',
    wallet: '<path d="M20 12V8a2 2 0 0 0-2-2H5a2 2 0 0 1 0-4h13v4"/><path d="M3 6v12a2 2 0 0 0 2 2h15a2 2 0 0 0 2-2v-4"/><path d="M17 12a2 2 0 0 0 0 4h5v-4Z"/>',
    chart: '<path d="M3 3v18h18"/><path d="M7 15V9M12 17V6M17 13v-4"/>',
    settings: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-2.7 1.1V21a2 2 0 1 1-4 0v-.1A1.6 1.6 0 0 0 7 19.4a1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0-1.1-2.7H1a2 2 0 1 1 0-4h.1A1.6 1.6 0 0 0 2.6 7a1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3H7a1.6 1.6 0 0 0 1-1.5V1a2 2 0 1 1 4 0v.1a1.6 1.6 0 0 0 2.7 1.1 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8V7a1.6 1.6 0 0 0 1.5 1H23a2 2 0 1 1 0 4h-.1a1.6 1.6 0 0 0-1.5 1Z"/>',
    gear: '<circle cx="12" cy="12" r="3.2"/><path d="M12 2.5v3M12 18.5v3M21.5 12h-3M5.5 12h-3M18.7 5.3l-2.1 2.1M7.4 16.6l-2.1 2.1M18.7 18.7l-2.1-2.1M7.4 7.4 5.3 5.3"/>',
    logout: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
    chevron: '<polyline points="9 18 15 12 9 6"/>',
    chevdown: '<polyline points="6 9 12 15 18 9"/>',
    chevleft: '<polyline points="15 18 9 12 15 6"/>',
    arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    filter: '<path d="M22 3H2l8 9.5V19l4 2v-8.5Z"/>',
    download: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/>',
    upload: '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5M12 3v12"/>',
    eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
    lock: '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
    phone: '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2 4.2 2 2 0 0 1 4 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.1a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/>',
    mail: '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 6 10-6"/>',
    truck: '<path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7V8Z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
    cart: '<circle cx="9" cy="20" r="1.6"/><circle cx="18" cy="20" r="1.6"/><path d="M1 1h4l2.7 12.4a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L23 6H6"/>',
    cup: '<path d="M17 8h1a4 4 0 0 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 1v3M10 1v3M14 1v3"/>',
    spark: '<path d="M12 2v6M12 16v6M2 12h6M16 12h6M5 5l4 4M15 15l4 4M19 5l-4 4M9 15l-4 4"/>',
    ticket: '<path d="M3 8a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4Z"/><path d="M13 6v12"/>',
    broom: '<path d="m13 11 8-8M11 13 3 21"/><path d="M14.5 6.5 17 9M9 10l5 5-3.5 3.5a3 3 0 0 1-4.2 0l-1.3-1.3a3 3 0 0 1 0-4.2Z"/>',
    box: '<path d="m21 8-9-5-9 5 9 5Z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
    sun: '<circle cx="12" cy="12" r="4.5"/><path d="M12 1v3M12 20v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M1 12h3M20 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
    grad: '<path d="M22 9 12 4 2 9l10 5Z"/><path d="M6 11.5V17c0 1.5 3 3 6 3s6-1.5 6-3v-5.5"/>',
    desk: '<rect x="2" y="3" width="20" height="13" rx="2"/><path d="M8 21h8M12 16v5"/>',
    scale: '<path d="M12 3v18M7 21h10"/><path d="m3 8 4-4 4 4M3 8c0 2 1.8 3.5 4 3.5S11 10 11 8"/><path d="m13 8 4-4 4 4M13 8c0 2 1.8 3.5 4 3.5S21 10 21 8"/>',
    flag: '<path d="M4 22V3M4 3h11l-1.5 4L15 11H4"/>',
    play: '<circle cx="12" cy="12" r="9"/><path d="m10 8.5 6 3.5-6 3.5Z"/>',
    pause: '<circle cx="12" cy="12" r="9"/><path d="M10 9v6M14 9v6"/>',
    refresh: '<path d="M21 12a9 9 0 1 1-2.6-6.4"/><path d="M21 3v5h-5"/>',
    list: '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    layers: '<path d="m12 2 9 5-9 5-9-5Z"/><path d="m3 12 9 5 9-5M3 17l9 5 9-5"/>',
    target: '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.4"/>',
    activity: '<path d="M22 12h-4l-3 8-6-16-3 8H2"/>',
    history: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3.5 2"/>',
    trend: '<path d="m3 17 6-6 4 4 8-8"/><path d="M17 7h4v4"/>',
    server: '<rect x="2" y="3" width="20" height="7" rx="2"/><rect x="2" y="14" width="20" height="7" rx="2"/><path d="M6 6.5h.01M6 17.5h.01"/>',
    db: '<ellipse cx="12" cy="5.5" rx="8" ry="3"/><path d="M4 5.5v13c0 1.7 3.6 3 8 3s8-1.3 8-3v-13"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
    pen: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
    trash: '<path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>',
    ban: '<circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/>',
    thumb: '<path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.3a2 2 0 0 0 2-1.7l1.4-9A2 2 0 0 0 19.7 9Z"/><path d="M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/>',
    route: '<circle cx="6" cy="19" r="3"/><circle cx="18" cy="5" r="3"/><path d="M9 19h6a4 4 0 0 0 0-8H9a4 4 0 0 1 0-8h6"/>',
    zap: '<path d="M13 2 3 14h8l-1 8 10-12h-8Z"/>',
    globe: '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.8 3.8 9S14.5 18.4 12 21c-2.5-2.6-3.8-5.8-3.8-9S9.5 5.6 12 3Z"/>',
    wifi: '<path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0M12 19.5h.01M1.5 9a15 15 0 0 1 21 0"/>',
    battery: '<rect x="2" y="7" width="17" height="10" rx="2.5"/><path d="M22 11v2"/><rect x="4" y="9" width="12" height="6" rx="1" fill="currentColor" stroke="none"/>',
    signal: '<path d="M3 18v-3M8.5 18v-7M14 18v-11M19.5 18V4"/>',
    sliders: '<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>',
    clip: '<path d="M21.4 11.1 12.3 20a5 5 0 0 1-7-7l9-9a3.3 3.3 0 1 1 4.7 4.7l-9 9a1.7 1.7 0 0 1-2.4-2.4l8.3-8.3"/>',
    send: '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4Z"/>',
    dots: '<circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/>',
    inbox: '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5h13l3.5 7v6a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-6Z"/>',
    book: '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>',
    life: '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="m5 5 4 4M15 15l4 4M19 5l-4 4M9 15l-4 4"/>',
    key: '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.5 12.5 8-8M17 6l2.5 2.5M14.5 8.5 17 11"/>',
    logs: '<path d="M4 4h16v16H4z"/><path d="M8 9h8M8 13h8M8 17h4"/>',
    print: '<path d="M6 9V2h12v7"/><rect x="2" y="9" width="20" height="8" rx="2"/><path d="M6 14h12v8H6z"/>',
    tag: '<path d="M20.6 13.4 12 22l-9-9V3h10l7.6 7.6a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.3"/>',
    heart: '<path d="M20.8 5.6a5 5 0 0 0-7.1 0L12 7.3l-1.7-1.7a5 5 0 1 0-7.1 7.1l8.8 8.8 8.8-8.8a5 5 0 0 0 0-7.1Z"/>',
    bookmark: '<path d="M19 21 12 16 5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2Z"/>',
    google: '<path d="M21.6 12.2c0-.7-.1-1.4-.2-2H12v3.9h5.4a4.6 4.6 0 0 1-2 3v2.5h3.2c1.9-1.7 3-4.3 3-7.4Z"/><path d="M12 22c2.7 0 5-.9 6.6-2.4l-3.2-2.5c-.9.6-2 1-3.4 1-2.6 0-4.8-1.7-5.6-4.1H3.1v2.6A10 10 0 0 0 12 22Z"/><path d="M6.4 14c-.2-.6-.3-1.3-.3-2s.1-1.4.3-2V7.4H3.1a10 10 0 0 0 0 9.2Z"/><path d="M12 6c1.5 0 2.8.5 3.8 1.5l2.8-2.8A10 10 0 0 0 3.1 7.4L6.4 10c.8-2.4 3-4 5.6-4Z"/>'
  };

  function svg(n, cls) {
    var d = P[n];
    if (!d) { d = P.info; }
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"' +
      (cls ? ' class="' + cls + '"' : '') + '>' + d + '</svg>';
  }
  window.ic = svg;

  /* ---- render <i data-ic="name"> placeholders ---- */
  function paint(root) {
    (root || document).querySelectorAll('i[data-ic]').forEach(function (el) {
      var w = el.getAttribute('data-w');
      var tpl = document.createElement('div');
      tpl.innerHTML = svg(el.getAttribute('data-ic'));
      var node = tpl.firstElementChild;
      if (w) { node.style.width = w + 'px'; node.style.height = w + 'px'; }
      if (el.className) { node.setAttribute('class', el.className); }
      el.replaceWith(node);
    });
  }

  /* ---- stars ---- */
  window.stars = function (v, size) {
    var out = '<span class="stars"' + (size ? ' style="font-size:' + size + '"' : '') + '>';
    for (var i = 1; i <= 5; i++) {
      out += '<svg viewBox="0 0 24 24" class="' + (i <= Math.round(v) ? '' : 'off') + '"' +
        (size ? ' style="width:' + size + ';height:' + size + '"' : '') + '>' + P.star + '</svg>';
    }
    return out + '</span>';
  };

  /* ---- score ring ---- */
  window.ring = function (pct, size, stroke) {
    size = size || 54; stroke = stroke || 5;
    var r = (size - stroke) / 2, c = 2 * Math.PI * r;
    return '<div class="score-ring" style="width:' + size + 'px;height:' + size + 'px">' +
      '<svg viewBox="0 0 ' + size + ' ' + size + '" style="width:' + size + 'px;height:' + size + 'px">' +
      '<circle cx="' + size / 2 + '" cy="' + size / 2 + '" r="' + r + '" fill="none" stroke="#E4EAF1" stroke-width="' + stroke + '"/>' +
      '<circle cx="' + size / 2 + '" cy="' + size / 2 + '" r="' + r + '" fill="none" stroke="#0C807B" stroke-width="' + stroke +
      '" stroke-linecap="round" stroke-dasharray="' + (c * pct / 100).toFixed(1) + ' ' + c.toFixed(1) +
      '" transform="rotate(-90 ' + size / 2 + ' ' + size / 2 + ')"/></svg>' +
      '<div class="v">' + pct + '%</div></div>';
  };

  /* ---- public site header ---- */
  var NAVITEMS = [
    ['Find Work', 'find-work'], ['Hire Workers', 'hire-workers'], ['How It Works', 'how-it-works'],
    ['Industries', 'industries'], ['Pricing', 'pricing'], ['Help', 'help']
  ];
  window.publicNav = function (active, dark) {
    var links = NAVITEMS.map(function (n) {
      return '<a href="#" class="' + (n[1] === active ? 'on' : '') + '">' + n[0] + '</a>';
    }).join('');
    return '<header class="nav' + (dark ? ' on-dark' : '') + '"><div class="wrap">' +
      '<a class="logo" href="#"><span class="mk">' + svg('link') + '</span>' +
      '<span class="tx">ShiftLink<em> TZ</em></span></a>' +
      '<nav class="nav-links">' + links + '</nav>' +
      '<div class="nav-act">' +
      '<a class="btn btn-ghost" href="#">Log In</a>' +
      '<a class="btn ' + (dark ? 'btn-primary' : 'btn-navy') + '" href="#">Get Started</a>' +
      '</div></div></header>';
  };

  /* ---- public site footer ---- */
  window.publicFoot = function () {
    return '<footer class="foot"><div class="wrap"><div class="foot-grid">' +
      '<div><a class="logo" href="#"><span class="mk">' + svg('link') + '</span>' +
      '<span class="tx" style="color:#fff">ShiftLink<em style="color:#7FD3CE"> TZ</em></span></a>' +
      '<p class="about">A Tanzanian temporary workforce platform connecting verified workers with employers who need short-term, part-time, casual, shift-based and seasonal staff.</p>' +
      '<div class="f g8 mt16"><span class="badge b-neutral" style="background:rgba(255,255,255,.07);border-color:rgba(255,255,255,.14);color:rgba(255,255,255,.75)">English</span>' +
      '<span class="badge b-neutral" style="background:rgba(255,255,255,.07);border-color:rgba(255,255,255,.14);color:rgba(255,255,255,.75)">Kiswahili</span></div></div>' +
      '<div><h5>Workers</h5><ul><li><a href="#">Find Work</a></li><li><a href="#">Create Worker Profile</a></li><li><a href="#">Verification</a></li><li><a href="#">Availability</a></li><li><a href="#">Worker App</a></li></ul></div>' +
      '<div><h5>Employers</h5><ul><li><a href="#">Hire Workers</a></li><li><a href="#">Post a Staffing Request</a></li><li><a href="#">Employer Portal</a></li><li><a href="#">Pricing</a></li><li><a href="#">Talent Pool</a></li></ul></div>' +
      '<div><h5>Platform</h5><ul><li><a href="#">How It Works</a></li><li><a href="#">Industries</a></li><li><a href="#">Trust &amp; Verification</a></li><li><a href="#">Attendance &amp; Ratings</a></li><li><a href="#">Help Centre</a></li></ul></div>' +
      '<div><h5>Company</h5><ul><li><a href="#">About ShiftLink TZ</a></li><li><a href="#">Contact Support</a></li><li><a href="#">Terms of Use</a></li><li><a href="#">Privacy Policy</a></li><li><a href="#">Complaints</a></li></ul></div>' +
      '</div><div class="foot-bot"><div>&copy; 2026 ShiftLink TZ. Flexible work only &mdash; no permanent job listings.</div>' +
      '<div class="rgt"><span>Dar es Salaam, Tanzania</span><span>support@shiftlinktz.co.tz</span><span>+255 22 000 0000</span></div>' +
      '</div></div></footer>';
  };

  /* ---- employer sidebar ---- */
  var EMP = [
    ['grp', 'Operations'],
    ['Dashboard', 'grid', 'dashboard'],
    ['Staffing Requests', 'briefcase', 'requests'],
    ['Candidate Matches', 'target', 'matches'],
    ['Applications', 'inbox', 'applications', '18'],
    ['Bookings &amp; Shifts', 'cal', 'bookings'],
    ['Attendance Approval', 'clock', 'attendance', '3'],
    ['grp', 'Workforce'],
    ['Talent Pool', 'users', 'talent'],
    ['Messages', 'msg', 'messages', '4'],
    ['Ratings', 'star', 'ratings'],
    ['grp', 'Business'],
    ['Reports &amp; Insights', 'chart', 'reports'],
    ['Cost &amp; Invoices', 'wallet', 'costs'],
    ['grp', 'Account'],
    ['Company', 'building', 'company'],
    ['Branches', 'pin', 'branches'],
    ['Team &amp; Permissions', 'shield', 'team'],
    ['Notifications', 'bell', 'notifications', '6']
  ];
  var ADM = [
    ['grp', 'Operations'],
    ['Platform Overview', 'grid', 'overview'],
    ['Worker Verifications', 'shieldcheck', 'verifications', '82'],
    ['Employer Approvals', 'building', 'employers', '14'],
    ['Request Moderation', 'flag', 'moderation', '23'],
    ['Complaints', 'scale', 'complaints', '9'],
    ['grp', 'Matching'],
    ['Matching Rules', 'sliders', 'rules'],
    ['Matching History', 'history', 'history'],
    ['grp', 'Platform'],
    ['User Management', 'users', 'users'],
    ['Reports &amp; Analytics', 'chart', 'reports'],
    ['Notification Events', 'bell', 'events'],
    ['Audit Logs', 'logs', 'audit'],
    ['grp', 'System'],
    ['System Status', 'activity', 'status'],
    ['Admin Users', 'key', 'adminusers'],
    ['Settings', 'gear', 'settings']
  ];

  function navList(items, active) {
    return items.map(function (it) {
      if (it[0] === 'grp') return '<div class="grp">' + it[1] + '</div>';
      var on = it[2] === active;
      return '<a href="#" class="' + (on ? 'on' : '') + '">' + svg(it[1]) + '<span>' + it[0] + '</span>' +
        (it[3] ? '<span class="pill' + (on ? '' : ' q') + '">' + it[3] + '</span>' : '') + '</a>';
    }).join('');
  }

  window.empSide = function (active) {
    return '<aside class="side">' +
      '<div class="side-top"><a class="logo" href="#"><span class="mk">' + svg('link') + '</span>' +
      '<span class="tx">ShiftLink<em> TZ</em></span></a></div>' +
      '<div class="side-scope"><div class="lbl">Employer Portal</div>' +
      '<div class="val">' + svg('building') + 'ZanFast Logistics Ltd</div></div>' +
      '<nav class="side-nav">' + navList(EMP, active) + '</nav>' +
      '<div class="side-foot"><div class="side-user"><span class="av av-sm av-3">AJ</span>' +
      '<span><span class="nm">Amina Juma</span><span class="rl">Company Admin</span></span>' +
      '<span style="margin-left:auto;color:rgba(255,255,255,.45);display:flex">' + svg('logout') + '</span></div></div></aside>';
  };

  window.admSide = function (active) {
    return '<aside class="side">' +
      '<div class="side-top"><a class="logo" href="#"><span class="mk">' + svg('link') + '</span>' +
      '<span class="tx">ShiftLink<em> TZ</em></span></a></div>' +
      '<div class="side-scope"><div class="lbl">Admin Portal</div>' +
      '<div class="val">' + svg('shield') + 'Platform Operations</div></div>' +
      '<nav class="side-nav">' + navList(ADM, active) + '</nav>' +
      '<div class="side-foot"><div class="side-user"><span class="av av-sm av-1">JM</span>' +
      '<span><span class="nm">Joseph Mtei</span><span class="rl">System Administrator</span></span>' +
      '<span style="margin-left:auto;color:rgba(255,255,255,.45);display:flex">' + svg('logout') + '</span></div></div></aside>';
  };

  /* ---- portal topbar ---- */
  window.topbar = function (crumbs, opts) {
    opts = opts || {};
    var c = crumbs.map(function (x, i) {
      return (i ? svg('chevron') : '') + '<span' + (i === crumbs.length - 1 ? ' class="cur"' : '') + '>' + x + '</span>';
    }).join('');
    return '<div class="topbar"><div class="crumb">' + c + '</div><div class="sp"></div>' +
      '<div class="topsearch input-icon">' + svg('search') +
      '<div class="input ph">' + (opts.search || 'Search') + '</div></div>' +
      '<div class="top-icons">' +
      '<span class="btn-icon bell">' + svg('bell') + '<span class="n">' + (opts.alerts || 6) + '</span></span>' +
      '<span class="btn-icon">' + svg('life') + '</span>' +
      '</div></div>';
  };

  /* ---- worker PWA status bar + bottom nav ---- */
  window.statusbar = function (dark) {
    return '<div class="statusbar' + (dark ? ' dark' : '') + '"><span>09:41</span>' +
      '<span class="sbr">' + svg('signal') + svg('wifi') + svg('battery') + '</span></div>';
  };
  var WNAV = [['Home', 'home', 'home'], ['Shifts', 'briefcase', 'shifts'], ['Apps', 'inbox', 'apps'],
  ['Schedule', 'cal', 'schedule'], ['Account', 'user', 'account']];
  window.workerNav = function (active) {
    return '<nav class="w-nav">' + WNAV.map(function (n) {
      return '<a href="#" class="' + (n[2] === active ? 'on' : '') + '">' + svg(n[1]) + '<span>' + n[0] + '</span></a>';
    }).join('') + '</nav>';
  };

  /* ---- mount ---- */
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-part]').forEach(function (el) {
      var p = el.getAttribute('data-part'), a = el.getAttribute('data-active') || '';
      var html = '';
      if (p === 'public-nav') html = publicNav(a, el.hasAttribute('data-dark'));
      else if (p === 'public-foot') html = publicFoot();
      else if (p === 'emp-side') html = empSide(a);
      else if (p === 'adm-side') html = admSide(a);
      else if (p === 'worker-nav') html = workerNav(a);
      else if (p === 'statusbar') html = statusbar(el.hasAttribute('data-dark'));
      else if (p === 'topbar') html = topbar(JSON.parse(el.getAttribute('data-crumbs')), {
        search: el.getAttribute('data-search'), alerts: el.getAttribute('data-alerts')
      });
      el.outerHTML = html;
    });
    paint(document);
    document.documentElement.setAttribute('data-ready', '1');
  });
})();
