/* Biscuit's lost pet flyer maker (added 2026-12-16).
   Opened from the Pet Papers card. Everything happens on the visitor's own phone:
   the photo is read and drawn here, and nothing is uploaded or sent anywhere.
   window.BiscuitFlyer.open({ pet: {...}, onSave: function (extra) { return true/false } }) */
(function () {
  'use strict';
  if (window.BiscuitFlyer) return;

  var W = 1275, H = 1650; // US Letter at 150 dots per inch
  var RED = '#B3261E', INK = '#1A1712', CREAM = '#FFF9EE', TAN = '#F5ECDC', BROWN = '#8A4A20', GREEN = '#3C5A46';
  var SLAB = "'Alfa Slab One', Rockwell, 'Roboto Slab', Georgia, serif";
  var SANS = "Barlow, 'Helvetica Neue', Arial, sans-serif";
  var PHONE_RE = /(\+?1[\s.\-]?)?\(?\d{3}\)?[\s.\-]?\d{3}[\s.\-]?\d{4}/;

  var st = null; // the open flyer's state
  var fontsReady = null;

  function loadFonts() {
    if (fontsReady) return fontsReady;
    var p = Promise.resolve();
    try {
      if (document.fonts && document.fonts.load) {
        p = Promise.all([
          document.fonts.load("400 100px 'Alfa Slab One'"),
          document.fonts.load('700 40px Barlow'),
          document.fonts.load('400 40px Barlow')
        ]).catch(function () {});
      }
    } catch (e) {}
    var timeout = new Promise(function (r) { setTimeout(r, 2500); });
    fontsReady = Promise.race([p, timeout]);
    return fontsReady;
  }

  function el(tag, attrs, kids) {
    var n = document.createElement(tag);
    if (attrs) for (var k in attrs) {
      if (k === 'style') n.style.cssText = attrs[k];
      else if (k === 'text') n.textContent = attrs[k];
      else if (k.indexOf('on') === 0) n.addEventListener(k.slice(2), attrs[k]);
      else n.setAttribute(k, attrs[k]);
    }
    (kids || []).forEach(function (c) { if (c) n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return n;
  }

  function findPhone(s) { var m = String(s || '').match(PHONE_RE); return m ? m[0].trim() : ''; }

  function clean(s) { return String(s || '').replace(/\s+/g, ' ').trim(); }

  /* ---------- drawing ---------- */

  function wrap(ctx, text, maxW) {
    var words = clean(text).split(' '), lines = [], line = '';
    words.forEach(function (w) {
      if (!w) return;
      var test = line ? line + ' ' + w : w;
      if (ctx.measureText(test).width <= maxW || !line) {
        // a single word wider than the line gets broken by letters
        if (!line && ctx.measureText(w).width > maxW) {
          var part = '';
          for (var i = 0; i < w.length; i++) {
            if (ctx.measureText(part + w[i]).width > maxW && part) { lines.push(part); part = ''; }
            part += w[i];
          }
          line = part;
        } else line = test;
      } else { lines.push(line); line = w; }
    });
    if (line) lines.push(line);
    return lines;
  }

  function clampLines(ctx, lines, max, maxW) {
    if (lines.length <= max) return lines;
    var out = lines.slice(0, max), last = out[max - 1];
    while (last.length && ctx.measureText(last + '…').width > maxW) last = last.slice(0, -1);
    out[max - 1] = last.replace(/\s+$/, '') + '…';
    return out;
  }

  // Largest font size (from big down to small) at which text fits in maxW on one line.
  function fitSize(ctx, text, font, big, small, maxW) {
    for (var s = big; s > small; s -= 4) { ctx.font = font.replace('#', s); if (ctx.measureText(text).width <= maxW) return s; }
    return small;
  }
  // shorten text that still does not fit at the smallest size
  function fitText(ctx, text, maxW) {
    if (ctx.measureText(text).width <= maxW) return text;
    while (text.length > 1 && ctx.measureText(text + '\u2026').width > maxW) text = text.slice(0, -1);
    return text.replace(/\s+$/, '') + '\u2026';
  }

  function coverDraw(ctx, img, x, y, w, h) {
    var iw = img.naturalWidth || img.width, ih = img.naturalHeight || img.height;
    var r = Math.max(w / iw, h / ih), sw = w / r, sh = h / r;
    var sx = (iw - sw) / 2, sy = Math.max(0, (ih - sh) * 0.35); // keep faces: lean toward the top
    ctx.drawImage(img, sx, sy, sw, sh, x, y, w, h);
  }

  function containDraw(ctx, img, x, y, w, h) {
    var iw = img.naturalWidth || img.width, ih = img.naturalHeight || img.height;
    var r = Math.min(w / iw, h / ih), dw = iw * r, dh = ih * r;
    ctx.drawImage(img, x + (w - dw) / 2, y + (h - dh) / 2, dw, dh);
  }

  function draw(canvas, d) {
    var ctx = canvas.getContext('2d');
    canvas.width = W; canvas.height = H;
    ctx.fillStyle = '#FFFFFF'; ctx.fillRect(0, 0, W, H);
    var M = 70, inner = W - 2 * M;

    // Red top band: LOST DOG
    var head = ('LOST ' + (d.kind || 'PET')).toUpperCase();
    ctx.fillStyle = RED; ctx.fillRect(0, 0, W, 250);
    ctx.fillStyle = '#FFFFFF'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    var hs = fitSize(ctx, head, '400 #px ' + SLAB, 190, 90, inner);
    ctx.font = '400 ' + hs + 'px ' + SLAB;
    ctx.fillText(head, W / 2, 132);

    // Dark bottom band: phone numbers
    var bandH = 300, bandY = H - bandH;
    ctx.fillStyle = INK; ctx.fillRect(0, bandY, W, bandH);

    // Middle area between the bands
    var top = 280, bottom = bandY - 26;
    var hasPhoto = !!d.img;
    var name = clean(d.name).toUpperCase();
    var rows = [];
    if (clean(d.looks)) rows.push(['Looks like:', d.looks]);
    if (clean(d.markings)) rows.push(['Markings:', d.markings]);
    if (clean(d.seen)) rows.push(['Last seen:', d.seen]);
    var note = clean(d.note);

    // Try sizes from roomy to tight until the text fits under the photo.
    var layout = null;
    for (var s = 1; s >= 0.55; s -= 0.05) {
      var nameSize = Math.round(110 * s), bodySize = Math.round(46 * s), lineH = Math.round(bodySize * 1.28);
      var photoH = hasPhoto ? Math.round(Math.min(660, 760 * s)) : 0;
      ctx.font = '400 ' + nameSize + 'px ' + SLAB;
      var nameLines = name ? clampLines(ctx, wrap(ctx, name, inner), 2, inner) : [];
      var bodyLines = [];
      rows.forEach(function (r) {
        ctx.font = '700 ' + bodySize + 'px ' + SANS;
        var lw = ctx.measureText(r[0] + ' ').width;
        ctx.font = '400 ' + bodySize + 'px ' + SANS;
        // first line shares room with the label; at most 3 lines per item
        var words = clean(r[1]).split(' '), lines = [], line = '', room = inner - lw;
        words.forEach(function (w) {
          var test = line ? line + ' ' + w : w;
          if (ctx.measureText(test).width <= room || !line) line = test;
          else { lines.push(line); line = w; room = inner; }
        });
        if (line) lines.push(line);
        // a very long word can still overflow: trim it
        lines = lines.map(function (t, i) { var mw = i ? inner : inner - lw; while (t.length > 1 && ctx.measureText(t).width > mw) t = t.slice(0, -1); return t; });
        if (lines.length > 3) { lines = lines.slice(0, 3); var l3 = lines[2]; while (l3.length && ctx.measureText(l3 + '\u2026').width > inner) l3 = l3.slice(0, -1); lines[2] = l3.replace(/\s+$/, '') + '\u2026'; }
        lines.forEach(function (t, i) { bodyLines.push({ label: i ? '' : r[0], text: t, lw: i ? 0 : lw }); });
      });
      ctx.font = 'italic 600 ' + bodySize + 'px ' + SANS;
      var noteLines = note ? clampLines(ctx, wrap(ctx, note, inner), 3, inner) : [];
      var need = photoH + (hasPhoto ? 30 : 0) + nameLines.length * Math.round(nameSize * 1.05) + 14 + bodyLines.length * lineH + (noteLines.length ? 22 + noteLines.length * lineH : 0);
      layout = { nameSize: nameSize, bodySize: bodySize, lineH: lineH, photoH: photoH, nameLines: nameLines, bodyLines: bodyLines, noteLines: noteLines, need: need };
      if (need <= bottom - top) break;
    }

    var y = top;
    if (hasPhoto) {
      // a soft frame behind the photo
      ctx.fillStyle = TAN; ctx.fillRect(M, y, inner, layout.photoH);
      var iw = d.img.naturalWidth || d.img.width, ih = d.img.naturalHeight || d.img.height;
      // tall photos: show the whole pet; wide photos: fill the frame
      if (ih / iw > layout.photoH / inner * 1.15) containDraw(ctx, d.img, M, y, inner, layout.photoH);
      else coverDraw(ctx, d.img, M, y, inner, layout.photoH);
      ctx.strokeStyle = INK; ctx.lineWidth = 4; ctx.strokeRect(M, y, inner, layout.photoH);
      y += layout.photoH + 30;
    } else if (!name && !rows.length) {
      ctx.fillStyle = '#7A6E5B'; ctx.font = '400 44px ' + SANS; ctx.textAlign = 'center';
      ctx.fillText('Add a photo and your pet’s details', W / 2, (top + bottom) / 2);
    }

    // Leftover room: center the text block in it
    var spare = Math.max(0, (bottom - top) - layout.need);
    y += hasPhoto ? Math.min(spare / 2, 60) : Math.round(spare / 3);

    ctx.textAlign = 'center'; ctx.textBaseline = 'top'; ctx.fillStyle = INK;
    ctx.font = '400 ' + layout.nameSize + 'px ' + SLAB;
    layout.nameLines.forEach(function (t) { ctx.fillText(t, W / 2, y); y += Math.round(layout.nameSize * 1.05); });
    y += 14;

    ctx.textAlign = 'left';
    layout.bodyLines.forEach(function (b) {
      var x = M;
      if (b.label) { ctx.font = '700 ' + layout.bodySize + 'px ' + SANS; ctx.fillStyle = BROWN; ctx.fillText(b.label, x, y); x += b.lw; }
      ctx.font = '400 ' + layout.bodySize + 'px ' + SANS; ctx.fillStyle = INK;
      ctx.fillText(b.text, x, y);
      y += layout.lineH;
    });
    if (layout.noteLines.length) {
      y += 22;
      ctx.textAlign = 'center'; ctx.fillStyle = GREEN;
      ctx.font = 'italic 600 ' + layout.bodySize + 'px ' + SANS;
      layout.noteLines.forEach(function (t) { ctx.fillText(t, W / 2, y); y += layout.lineH; });
    }

    // Phone band text
    ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    var p1 = clean(d.phone), p2 = clean(d.phone2);
    ctx.fillStyle = '#E8C77E'; ctx.font = '700 40px ' + SANS;
    ctx.fillText(p1 || p2 ? 'IF YOU SEE ME, CALL OR TEXT' : 'IF YOU SEE ME, CALL', W / 2, bandY + 50);
    ctx.fillStyle = '#FFFFFF';
    if (p1) {
      var ps = fitSize(ctx, p1, '700 #px ' + SANS, 124, 56, inner);
      ctx.font = '700 ' + ps + 'px ' + SANS; ctx.fillText(fitText(ctx, p1, inner), W / 2, bandY + (p2 ? 128 : 148));
    } else {
      ctx.font = '400 50px ' + SANS; ctx.fillStyle = '#C9BFAE'; ctx.fillText('(add your phone number)', W / 2, bandY + 140);
    }
    if (p2) {
      var p2t = (p1 ? 'or ' : '') + p2;
      var p2s = fitSize(ctx, p2t, '600 #px ' + SANS, 64, 34, inner);
      ctx.fillStyle = '#FFFFFF'; ctx.font = '600 ' + p2s + 'px ' + SANS; ctx.fillText(fitText(ctx, p2t, inner), W / 2, bandY + 214);
    }
    ctx.fillStyle = '#9C917E'; ctx.font = '400 26px ' + SANS;
    ctx.fillText('Free lost pet flyer from biscuitthecampingbulldog.com', W / 2, H - 28);
  }

  /* ---------- photo ---------- */

  function readPhoto(file, cb) {
    if (!file) return cb(null);
    var url = (window.URL || window.webkitURL).createObjectURL(file);
    var img = new Image();
    img.onload = function () {
      try {
        // Shrink to 1000px on the long side, so it fits on the flyer and can be kept on the phone.
        var iw = img.naturalWidth, ih = img.naturalHeight, r = Math.min(1, 1000 / Math.max(iw, ih));
        var c = document.createElement('canvas');
        c.width = Math.max(1, Math.round(iw * r)); c.height = Math.max(1, Math.round(ih * r));
        c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
        var data = c.toDataURL('image/jpeg', 0.82);
        (window.URL || window.webkitURL).revokeObjectURL(url);
        cb(data);
      } catch (e) { cb(null, 'That photo couldn’t be used. Try another one.'); }
    };
    img.onerror = function () {
      (window.URL || window.webkitURL).revokeObjectURL(url);
      cb(null, 'That photo type won’t open here. Try a different photo, or take a screenshot of it and use that.');
    };
    img.src = url;
  }

  function loadImg(src, cb) {
    if (!src) return cb(null);
    var img = new Image();
    img.onload = function () { cb(img); };
    img.onerror = function () { cb(null); };
    img.src = src;
  }

  /* ---------- the panel ---------- */

  var CSS = [
    '#bf-wrap{position:fixed;inset:0;z-index:2147483000;background:rgba(26,23,18,.72);overflow-y:auto;-webkit-overflow-scrolling:touch;padding:14px 10px 40px;box-sizing:border-box}',
    '#bf-box{max-width:980px;margin:0 auto;background:#FFF9EE;border:1px solid rgba(26,23,18,.3);color:#1A1712;font:400 16px/1.45 Barlow,sans-serif}',
    '#bf-box *{box-sizing:border-box}',
    '#bf-box .bf-head{background:#B3261E;color:#fff;padding:14px 16px;display:flex;align-items:center;justify-content:space-between;gap:10px}',
    "#bf-box .bf-title{font:400 22px/1.1 'Alfa Slab One',Georgia,serif}",
    '#bf-box .bf-x{background:transparent;border:1px solid rgba(255,255,255,.6);color:#fff;font:600 15px/1 Barlow,sans-serif;padding:11px 14px;cursor:pointer;min-height:44px}',
    '#bf-box .bf-body{display:grid;grid-template-columns:1fr;gap:18px;padding:16px}',
    '@media (min-width:780px){#bf-box .bf-body{grid-template-columns:1fr 1fr}}',
    '#bf-box label{display:block;font:600 11.5px/1.3 Barlow,sans-serif;letter-spacing:.11em;text-transform:uppercase;color:#8A4A20;margin-top:14px}',
    '#bf-box input[type=text],#bf-box input[type=tel],#bf-box textarea{width:100%;margin-top:6px;font:400 16px/1.3 Barlow,sans-serif;color:#1A1712;background:#fff;border:1px solid rgba(26,23,18,.28);padding:11px 12px;border-radius:0}',
    '#bf-box textarea{min-height:64px;resize:vertical}',
    '#bf-box input:focus,#bf-box textarea:focus,#bf-box button:focus-visible{outline:2px solid #8A4A20;outline-offset:1px}',
    '#bf-box .bf-kinds{display:flex;gap:8px;margin-top:6px;flex-wrap:wrap}',
    '#bf-box .bf-kind{flex:1;min-width:70px;border:1px solid rgba(26,23,18,.3);background:transparent;color:#1A1712;font:600 15px/1 Barlow,sans-serif;padding:13px 8px;cursor:pointer;min-height:46px}',
    '#bf-box .bf-kind[aria-pressed=true]{background:#1A1712;color:#EFE0C4;border-color:#1A1712}',
    '#bf-box .bf-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:none;background:#3C5A46;color:#F1EDE1;font:600 15.5px/1.1 Barlow,sans-serif;padding:14px 14px;cursor:pointer;min-height:48px;text-align:center}',
    '#bf-box .bf-btn.alt{background:transparent;color:#1A1712;border:1px solid rgba(26,23,18,.3)}',
    '#bf-box .bf-btn.red{background:#B3261E;color:#fff}',
    '#bf-box .bf-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px}',
    '#bf-box .bf-actions .wide{grid-column:1/-1}',
    '#bf-box .bf-photo{display:flex;gap:12px;align-items:center;margin-top:6px;flex-wrap:wrap}',
    '#bf-box .bf-thumb{width:84px;height:84px;object-fit:cover;border:1px solid rgba(26,23,18,.3);background:#F5ECDC}',
    '#bf-box .bf-note{font:400 14.5px/1.45 Barlow,sans-serif;color:#4A4234;margin-top:8px}',
    '#bf-box .bf-msg{font:600 14.5px/1.45 Barlow,sans-serif;color:#3C5A46;margin-top:8px;min-height:1px}',
    '#bf-box .bf-msg.err{color:#A8352A}',
    '#bf-box .bf-prev img{display:block;width:100%;height:auto;border:1px solid rgba(26,23,18,.3);background:#fff;box-shadow:0 2px 10px rgba(26,23,18,.15)}',
    '#bf-box .bf-tips{background:#EFE3CE;border:1px solid rgba(26,23,18,.2);padding:14px 16px;margin-top:14px}',
    '#bf-box .bf-tips ul{margin:6px 0 0;padding-left:20px}',
    '#bf-box .bf-check{display:flex;gap:10px;align-items:flex-start;margin-top:14px;font:400 15px/1.4 Barlow,sans-serif;text-transform:none;letter-spacing:0;color:#1A1712}',
    '#bf-box .bf-check input{width:22px;height:22px;margin:0;flex:none}',
    'html.bf-open body{overflow:hidden}',
    '#bf-print{display:none}',
    '@media print{html.bf-printing body>*:not(#bf-print){display:none!important}html.bf-printing #bf-print{display:block!important}#bf-print img{display:block;width:100%;max-width:7.9in;height:auto;margin:0 auto}@page{size:letter;margin:.3in}}'
  ].join('\n');

  function ensureCss() {
    if (document.getElementById('bf-css')) return;
    var s = document.createElement('style'); s.id = 'bf-css'; s.textContent = CSS; document.head.appendChild(s);
  }

  function field(id, label, value, hint, type, area) {
    var input = area
      ? el('textarea', { id: id, placeholder: hint || '', rows: '2' })
      : el('input', { id: id, type: type || 'text', placeholder: hint || '', autocomplete: type === 'tel' ? 'tel' : 'off' });
    input.value = value || '';
    input.addEventListener('input', schedule);
    return el('div', null, [el('label', { 'for': id, text: label }), input]);
  }

  function val(id) { var n = document.getElementById(id); return n ? n.value : ''; }

  function msg(text, isErr) {
    var m = document.getElementById('bf-msg'); if (!m) return;
    m.textContent = text || ''; m.className = 'bf-msg' + (isErr ? ' err' : '');
  }

  function data() {
    return { kind: st.kind, img: st.img, name: val('bf-name'), looks: val('bf-looks'), markings: val('bf-marks'), seen: val('bf-seen'), phone: val('bf-phone'), phone2: val('bf-phone2'), note: val('bf-note') };
  }

  var timer = null;
  function schedule() { clearTimeout(timer); timer = setTimeout(render, 250); }

  function render() {
    if (!st) return;
    loadFonts().then(function () {
      if (!st) return;
      try {
        draw(st.canvas, data());
        st.url = st.canvas.toDataURL('image/jpeg', 0.9);
        var pv = document.getElementById('bf-prev-img');
        if (pv) { pv.src = st.url; pv.alt = 'Your lost ' + (st.kind || 'pet').toLowerCase() + ' flyer' + (clean(val('bf-name')) ? ' for ' + clean(val('bf-name')) : ''); }
      } catch (e) { msg('Something went wrong drawing the flyer. Try again.', true); }
    });
  }

  function fileName() {
    var n = clean(val('bf-name')).replace(/[^A-Za-z0-9]+/g, '-').replace(/^-|-$/g, '').toLowerCase();
    return 'lost-' + (st.kind || 'pet').toLowerCase() + (n ? '-' + n : '') + '-flyer.jpg';
  }

  function toBlob(cb) {
    if (st.canvas.toBlob) return st.canvas.toBlob(function (b) { cb(b); }, 'image/jpeg', 0.9);
    try {
      var bin = atob(st.url.split(',')[1]), arr = new Uint8Array(bin.length);
      for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
      cb(new Blob([arr], { type: 'image/jpeg' }));
    } catch (e) { cb(null); }
  }

  function postText() {
    var d = data(), lines = ['LOST ' + (d.kind || 'PET').toUpperCase() + (clean(d.name) ? ': ' + clean(d.name) : '')];
    if (clean(d.looks)) lines.push('Looks like: ' + clean(d.looks));
    if (clean(d.markings)) lines.push('Markings: ' + clean(d.markings));
    if (clean(d.seen)) lines.push('Last seen: ' + clean(d.seen));
    if (clean(d.note)) lines.push(clean(d.note));
    var ph = [clean(d.phone), clean(d.phone2)].filter(Boolean);
    if (ph.length) lines.push('Please call or text ' + ph.join(' or '));
    lines.push('Please share!');
    return lines.join('\n');
  }

  function track(what) { try { if (window.gtag) window.gtag('event', 'lost_flyer_' + what); } catch (e) {} }

  function share() {
    keep();
    render();
    loadFonts().then(function () {
      toBlob(function (blob) {
        if (!blob) return save();
        var file = null;
        try { file = new File([blob], fileName(), { type: 'image/jpeg' }); } catch (e) {}
        if (file && navigator.canShare && navigator.share && navigator.canShare({ files: [file] })) {
          navigator.share({ files: [file], title: 'Lost ' + (st.kind || 'pet').toLowerCase(), text: postText() })
            .then(function () { msg('Shared.'); track('share'); })
            .catch(function (e) { if (!e || e.name !== 'AbortError') save(); });
        } else {
          msg('This browser can’t share pictures, so I saved it instead. Post it from your photos or downloads.');
          save(true);
        }
      });
    });
  }

  function save(quiet) {
    toBlob(function (blob) {
      try {
        var a = document.createElement('a');
        a.href = blob ? (window.URL || window.webkitURL).createObjectURL(blob) : st.url;
        a.download = fileName();
        document.body.appendChild(a); a.click();
        setTimeout(function () { try { document.body.removeChild(a); if (blob) (window.URL || window.webkitURL).revokeObjectURL(a.href); } catch (e) {} }, 4000);
        if (!quiet) msg('Saved. If nothing downloaded, press and hold the flyer picture and choose Save image.');
        track('save');
      } catch (e) { msg('Press and hold the flyer picture and choose Save image.', true); }
    });
  }

  function printIt() {
    keep();
    render();
    loadFonts().then(function () {
      var box = document.getElementById('bf-print');
      if (!box) { box = el('div', { id: 'bf-print' }); document.body.appendChild(box); }
      box.innerHTML = '';
      var img = el('img', { alt: 'Lost pet flyer' });
      box.appendChild(img);
      var fired = false;
      var go = function () {
        if (fired) return; fired = true;
        document.documentElement.classList.add('bf-printing');
        track('print');
        setTimeout(function () { try { window.print(); } catch (e) { msg('Printing isn’t available here. Save the picture and print it from your photos.', true); } }, 60);
      };
      img.onload = go; img.onerror = go;
      img.src = st.url || st.canvas.toDataURL('image/jpeg', 0.9);
      if (img.complete) go();
      setTimeout(go, 1500);
    });
  }

  function copyText() {
    var t = postText();
    var done = function () { msg('Post text copied. Paste it with the flyer picture in the local lost-pet Facebook groups.'); track('copy'); };
    var fallback = function () {
      try {
        var ta = el('textarea', { style: 'position:fixed;top:0;left:0;opacity:0' }); ta.value = t;
        document.body.appendChild(ta); ta.focus(); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); done();
      } catch (e) { msg('Copying isn’t available here.', true); }
    };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(t).then(done, fallback);
    else fallback();
  }

  function keep() {
    if (!st || !st.onSave) return;
    var box = document.getElementById('bf-keep');
    if (box && !box.checked) return;
    var ok = st.onSave({ photo: st.photoData || '', markings: val('bf-marks') });
    if (ok === false) msg('This phone’s storage for the website is full, so the photo wasn’t kept for next time. Your flyer still works.', true);
  }

  function close() {
    if (!st) return;
    keep();
    var w = document.getElementById('bf-wrap'); if (w) w.parentNode.removeChild(w);
    document.documentElement.classList.remove('bf-open');
    document.removeEventListener('keydown', onKey);
    var back = st.returnFocus; st = null;
    try { if (back && back.focus) back.focus(); } catch (e) {}
  }

  function onKey(e) { if (e.key === 'Escape') close(); }

  function setKind(k) {
    st.kind = k;
    Array.prototype.forEach.call(document.querySelectorAll('#bf-box .bf-kind'), function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-k') === k ? 'true' : 'false'); });
    render();
  }

  function setPhoto(dataUrl) {
    st.photoData = dataUrl || '';
    var th = document.getElementById('bf-thumb'), rm = document.getElementById('bf-rm'), add = document.getElementById('bf-add-label');
    if (th) { th.style.display = dataUrl ? 'block' : 'none'; if (dataUrl) th.src = dataUrl; }
    if (rm) rm.style.display = dataUrl ? 'inline-flex' : 'none';
    if (add) add.textContent = dataUrl ? 'Change photo' : 'Add a photo';
    loadImg(dataUrl, function (img) { if (st) { st.img = img; render(); } });
  }

  function guessKind(about) {
    var a = String(about || '').toLowerCase();
    if (/\b(cat|kitten|kitty|feline)\b/.test(a)) return 'Cat';
    if (/\b(dog|puppy|pup|bulldog|retriever|terrier|shepherd|poodle|doodle|hound|spaniel|collie|lab|labrador|beagle|boxer|husky|corgi|dachshund|chihuahua|pit|mix)\b/.test(a)) return 'Dog';
    return 'Dog';
  }

  function open(opts) {
    opts = opts || {};
    if (st) close();
    ensureCss(); loadFonts();
    var pet = opts.pet || {};
    st = { kind: pet.kind || guessKind(pet.about), img: null, photoData: '', onSave: opts.onSave, canvas: document.createElement('canvas'), url: '', returnFocus: document.activeElement };

    var fileIn = el('input', { type: 'file', accept: 'image/*', id: 'bf-file', style: 'position:absolute;width:1px;height:1px;opacity:0;overflow:hidden' });
    fileIn.addEventListener('change', function () {
      var f = fileIn.files && fileIn.files[0];
      if (!f) return;
      msg('Adding the photo…');
      readPhoto(f, function (d, err) {
        fileIn.value = '';
        if (!st) return;
        if (err || !d) return msg(err || 'That photo couldn’t be used.', true);
        msg(''); setPhoto(d);
      });
    });

    var kinds = el('div', { 'class': 'bf-kinds', role: 'group', 'aria-label': 'What kind of pet' },
      ['Dog', 'Cat', 'Pet'].map(function (k) { return el('button', { type: 'button', 'class': 'bf-kind', 'data-k': k, 'aria-pressed': k === st.kind ? 'true' : 'false', onclick: function () { setKind(k); }, text: k }); }));

    var phone1 = findPhone(pet.owner), phone2 = findPhone(pet.backup);
    if (phone2 === phone1) phone2 = '';

    var form = el('div', null, [
      el('p', { style: 'margin:0', text: 'Fill in what you want on the flyer. It’s made right here on your phone. Nothing is uploaded or sent anywhere, and no email is needed.' }),
      el('label', { text: 'Lost' }), kinds,
      el('label', { 'for': 'bf-file', text: 'Photo' }),
      el('div', { 'class': 'bf-photo' }, [
        el('img', { id: 'bf-thumb', 'class': 'bf-thumb', alt: 'Your pet’s photo', style: 'display:none' }),
        el('label', { 'for': 'bf-file', 'class': 'bf-btn', style: 'margin:0;letter-spacing:0;text-transform:none;color:#F1EDE1;font:600 15.5px/1.1 Barlow,sans-serif' }, [el('span', { id: 'bf-add-label', text: 'Add a photo' })]),
        el('button', { type: 'button', id: 'bf-rm', 'class': 'bf-btn alt', style: 'display:none', onclick: function () { setPhoto(''); }, text: 'Remove photo' }),
        fileIn
      ]),
      el('div', { 'class': 'bf-note', text: 'Pick a clear, recent photo of the whole face. A side or full-body photo helps too.' }),
      field('bf-name', 'Pet’s name', pet.name, 'Biscuit'),
      field('bf-looks', 'What they look like', pet.about, 'English Bulldog, brown and white, 50 lb', 'text', true),
      field('bf-marks', 'Markings and collar', pet.markings, 'White blaze on face, pink camo collar', 'text', true),
      field('bf-seen', 'Last seen (where and when)', '', 'Site 42, Pine Ridge Campground, Dec 16 around 3 PM', 'text', true),
      field('bf-phone', 'Your phone number', phone1, '555-123-4567', 'tel'),
      field('bf-phone2', 'Second phone (optional)', phone2, 'Someone else who can answer', 'tel'),
      field('bf-note', 'A short note (optional)', pet.flyerNote || 'Please don’t chase. Call us, even for a sighting.', 'Shy, may hide. Please call, don’t chase.', 'text', true),
      opts.onSave ? el('label', { 'class': 'bf-check' }, [el('input', { type: 'checkbox', id: 'bf-keep', checked: 'checked' }), el('span', { text: 'Keep the photo and markings on this phone with my pet’s card, so a flyer is ready in seconds next time.' })]) : null
    ]);

    var prev = el('div', { 'class': 'bf-prev' }, [
      el('div', { style: 'font:600 11.5px/1.3 Barlow,sans-serif;letter-spacing:.11em;text-transform:uppercase;color:#8A4A20;margin-bottom:8px', text: 'Your flyer' }),
      el('img', { id: 'bf-prev-img', alt: 'Your lost pet flyer' }),
      el('div', { 'class': 'bf-actions' }, [
        el('button', { type: 'button', 'class': 'bf-btn red wide', onclick: share, text: 'Share the flyer' }),
        el('button', { type: 'button', 'class': 'bf-btn', onclick: printIt, text: 'Print it' }),
        el('button', { type: 'button', 'class': 'bf-btn', onclick: function () { save(); }, text: 'Save picture' }),
        el('button', { type: 'button', 'class': 'bf-btn alt wide', onclick: copyText, text: 'Copy text for a Facebook post' })
      ]),
      el('div', { id: 'bf-msg', 'class': 'bf-msg', role: 'status', 'aria-live': 'polite' }),
      el('div', { 'class': 'bf-tips' }, [
        el('strong', { text: 'Where to put it' }),
        el('ul', null, [
          el('li', { text: 'The campground office, camp store, laundry and bathhouses' }),
          el('li', { text: 'Call the company your pet’s microchip is registered with and report your pet lost' }),
          el('li', { text: 'The local animal shelter, animal control and nearby vets' }),
          el('li', { text: 'Local lost-pet and community Facebook groups for the town you’re in' }),
          el('li', { text: 'Gas stations and stores near where your pet was last seen' })
        ])
      ])
    ]);

    var box = el('div', { id: 'bf-box', role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'bf-title' }, [
      el('div', { 'class': 'bf-head' }, [
        el('span', { 'class': 'bf-title', id: 'bf-title', text: 'Lost pet flyer' }),
        el('button', { type: 'button', 'class': 'bf-x', onclick: close, 'aria-label': 'Close the flyer maker', text: 'Close ×' })
      ]),
      el('div', { 'class': 'bf-body' }, [form, prev])
    ]);
    var wrap = el('div', { id: 'bf-wrap' }, [box]);
    wrap.addEventListener('click', function (e) { if (e.target === wrap) close(); });
    document.body.appendChild(wrap);
    document.documentElement.classList.add('bf-open');
    document.addEventListener('keydown', onKey);

    if (pet.photo) setPhoto(pet.photo); else render();
    box.setAttribute('tabindex', '-1');
    try { box.focus({ preventScroll: true }); } catch (e) {}
    track('open');
  }

  try { window.addEventListener('afterprint', function () { document.documentElement.classList.remove('bf-printing'); }); } catch (e) {}

  window.BiscuitFlyer = { open: open, close: close, _draw: draw };
})();
