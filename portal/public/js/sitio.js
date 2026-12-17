/* El sitio funciona sin este archivo: aquí solo hay comodidades. */
(() => {
  document.documentElement.classList.add('js');
  const $ = s => document.querySelector(s);

  // Filtros de zona y de la lista
  document.addEventListener('change', ev => {
    if (ev.target.matches('[data-ir]')) location.href = ev.target.value;
    else if (ev.target.matches('[data-auto] select')) enviar(ev.target.form);
  });
  document.addEventListener('submit', ev => {
    if (ev.target.matches('[data-auto]')) { ev.preventDefault(); enviar(ev.target); }
  });
  function enviar(form) {
    const p = new URLSearchParams([...new FormData(form)].filter(([, v]) => v));
    location.href = location.pathname + (p.size ? '?' + p : '') + '#lista';
    if (!p.size && !location.search) location.reload();
  }
  // Al volver atrás, el navegador puede conservar la opción elegida y no la de la página.
  addEventListener('pageshow', () => document.querySelectorAll('[data-ir]').forEach(s => {
    s.value = (s.querySelector('option[selected]') || s.options[0]).value;
  }));

  // Calculadora
  const gal = $('#gal');
  if (gal) gal.addEventListener('input', () => {
    $('#aho').textContent = 'S/ ' + (gal.dataset.rango * Math.max(0, +gal.value || 0)).toFixed(2);
  });

  // "Ver más" conserva el lugar de la lista
  const mas = $('[data-mas]');
  if (mas) mas.addEventListener('click', async ev => {
    ev.preventDefault();
    const n = document.querySelectorAll('#lista ol li').length;
    mas.textContent = 'Cargando…';
    try {
      const r = await fetch(mas.href);
      if (!r.ok) throw 0;
      const d = new DOMParser().parseFromString(await r.text(), 'text/html');
      const li = [...d.querySelectorAll('#lista ol li')].slice(n);
      $('#lista ol').append(...li);
      const sig = d.querySelector('[data-mas]');
      if (sig) { mas.href = sig.getAttribute('href'); mas.textContent = sig.textContent; } else mas.remove();
      li[0]?.querySelector('a')?.focus({ preventScroll: true });
    } catch { location.href = mas.href; }
  });

  // Buscador
  const q = $('#q'), sug = $('#sug');
  if (q && sug) {
    const vista = $('[name=vista]')?.value || 'precios';
    let turno = 0, espera;
    const nodo = (t, txt) => Object.assign(document.createElement(t), { textContent: txt });
    const cerrar = () => { sug.hidden = true; };
    const buscar = async () => {
      const t = q.value.trim(), yo = ++turno;
      if (!t) return cerrar();
      try {
        const r = await fetch('/buscar?' + new URLSearchParams({ q: t, vista }), { headers: { Accept: 'application/json' } });
        if (!r.ok) throw 0;
        const l = await r.json();
        if (yo !== turno) return;
        sug.replaceChildren(...l.map(x => {
          const a = nodo('a', x.nombre);
          a.href = x.url;
          a.append(nodo('small', x.detalle));
          return a;
        }));
        if (!l.length) sug.append(nodo('p', 'Ninguna zona ni grifo coincide. Revisa la ortografía o elige el departamento.'));
        sug.scrollTop = 0;
        sug.hidden = false;
      } catch { cerrar(); }
    };
    q.addEventListener('input', () => { clearTimeout(espera); espera = setTimeout(buscar, 180); });
    q.form.addEventListener('keydown', ev => {
      const enlaces = [...sug.querySelectorAll('a')], i = enlaces.indexOf(document.activeElement);
      if (ev.key === 'Escape') { cerrar(); q.focus(); }
      if (sug.hidden || !enlaces.length) return;
      if (ev.key === 'ArrowDown') { ev.preventDefault(); enlaces[Math.min(i + 1, enlaces.length - 1)].focus(); }
      if (ev.key === 'ArrowUp') { ev.preventDefault(); (enlaces[i - 1] || q).focus(); }
    });
    document.addEventListener('click', ev => { if (!q.form.contains(ev.target)) cerrar(); });
  }

  // Detalle de los gráficos
  document.querySelectorAll('.gr svg[data-puntos]').forEach(sv => {
    const P = JSON.parse(sv.dataset.puntos), pie = +sv.dataset.pie, W = sv.viewBox.baseVal.width;
    const ns = t => document.createElementNS('http://www.w3.org/2000/svg', t);
    const g = ns('g'), l = ns('line'), c = ns('circle');
    const poner = (n, o) => Object.entries(o).forEach(([k, v]) => n.setAttribute(k, v));
    poner(l, { y1: 14, y2: pie, stroke: 'var(--ink)' });
    poner(c, { r: 5, fill: 'var(--acc)', stroke: 'var(--bg)', 'stroke-width': 2 });
    g.append(l, c);
    g.setAttribute('visibility', 'hidden');
    sv.append(g);
    const tip = document.createElement('div');
    tip.className = 'tip';
    tip.hidden = true;
    sv.parentNode.append(tip);
    let k = P.length - 1;
    const mover = i => {
      k = Math.max(0, Math.min(P.length - 1, i));
      const p = P[k];
      poner(l, { x1: p.x, x2: p.x });
      poner(c, { cx: p.x, cy: p.y });
      g.setAttribute('visibility', 'visible');
      const b = document.createElement('b');
      b.textContent = p.m;
      tip.replaceChildren(p.f, document.createElement('br'), b);
      if (p.b) tip.append(document.createElement('br'), 'Rango central: ' + p.b);
      if (p.r) tip.append(document.createElement('br'), 'Mediana del distrito: ' + p.r);
      tip.hidden = false;
      const e = sv.clientWidth / W, w = tip.offsetWidth;
      tip.style.left = Math.max(0, Math.min(sv.clientWidth - w, p.x * e + (p.x > W / 2 ? -w - 14 : 14))) + 'px';
    };
    const fin = () => { g.setAttribute('visibility', 'hidden'); tip.hidden = true; };
    sv.addEventListener('pointermove', ev => {
      const m = sv.getBoundingClientRect(), x = (ev.clientX - m.left) / m.width * W;
      let j = 0;
      P.forEach((p, i) => { if (Math.abs(p.x - x) < Math.abs(P[j].x - x)) j = i; });
      mover(j);
    });
    sv.addEventListener('pointerleave', fin);
    sv.addEventListener('focus', () => sv.matches(':focus-visible') && mover(k));
    sv.addEventListener('blur', fin);
    sv.addEventListener('keydown', ev => {
      const d = { ArrowLeft: -1, ArrowRight: 1 }[ev.key];
      if (d) { ev.preventDefault(); mover(k + d); }
    });
  });
})();
