{{-- Accesibilidad: enlace "Saltar al contenido" (debe ser lo primero del body), panel de opciones y selector de idioma. --}}
<a class="a11y-saltar" href="#contenido-principal">Saltar al contenido</a>
<script>window.RM_IDIOMA_BASE = "{{ asset('js') }}/";</script>
@verbatim
<script>
/* ============================================================
   ROOMMATCH · Panel de accesibilidad (misma lógica en Laravel y Spring Boot)
   - Guarda las opciones en localStorage (clave roommatch_a11y) de cada app.
   - Si la página va dentro de un iframe (Mi agenda), no muestra el panel:
     recibe las opciones de la página que la contiene por postMessage.
   ============================================================ */
(function () {
  'use strict';
  var CLAVE = 'roommatch_a11y';
  var ESCALAS = [0.9, 1, 1.15, 1.3, 1.5];
  var POR_DEFECTO = { escala: 1, contraste: false, enlaces: false, movimiento: false, espaciado: false };
  var CLASES = { enlaces: 'a11y-enlaces', movimiento: 'a11y-sin-movimiento', espaciado: 'a11y-espaciado' };
  /* contraste: false (normal) | 'claro' | 'oscuro'. Antes era true/false: true se lee como 'claro'. */
  function normalizar(p) {
    if (p.contraste === true) p.contraste = 'claro';
    if (p.contraste !== 'claro' && p.contraste !== 'oscuro') p.contraste = false;
    return p;
  }
  var embebido = false;
  try { embebido = window.self !== window.top; } catch (e) { embebido = true; }

  function leer() {
    try { return normalizar(Object.assign({}, POR_DEFECTO, JSON.parse(localStorage.getItem(CLAVE) || '{}'))); }
    catch (e) { return Object.assign({}, POR_DEFECTO); }
  }
  function guardar(p) { try { localStorage.setItem(CLAVE, JSON.stringify(p)); } catch (e) { /* sin almacenamiento */ } }

  function aplicar(p) {
    var h = document.documentElement;
    h.style.setProperty('--escala-texto', String(p.escala));
    Object.keys(CLASES).forEach(function (k) { h.classList.toggle(CLASES[k], !!p[k]); });
    p = normalizar(Object.assign({}, p));
    h.classList.toggle('a11y-contraste', !!p.contraste);
    h.classList.toggle('a11y-contraste-oscuro', p.contraste === 'oscuro');
    if (p.movimiento) {   // los videos con autoplay se pausan; la persona puede darles play si quiere
      var vs = document.querySelectorAll('video');
      for (var i = 0; i < vs.length; i++) { try { vs[i].pause(); } catch (e) { /* ignorar */ } }
    }
  }

  /* ----- Opción activa de los menús laterales: la anuncia el lector de pantalla ----- */
  function marcarActivos() {
    var items = document.querySelectorAll('.prf-nav-item, .menu-item');
    for (var i = 0; i < items.length; i++) {
      var el = items[i];
      var activo = el.classList.contains('active') || el.classList.contains('activo');
      if (activo) el.setAttribute('aria-current', el.tagName === 'A' ? 'page' : 'true');
      else el.removeAttribute('aria-current');
    }
  }
  function vigilarActivos() {
    marcarActivos();
    if (window.MutationObserver && document.body) {
      new MutationObserver(marcarActivos).observe(document.body, { subtree: true, attributes: true, attributeFilter: ['class'] });
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', vigilarActivos);
  else vigilarActivos();

  /* ----- Ventanas emergentes: foco dentro, Tab que no se escapa y Esc para cerrar ----- */
  function gestionarVentanas() {
    var ov = document.getElementById('admModalOverlay');
    if (ov) {
      var previo = null;
      var enfocables = function () {
        return Array.prototype.slice.call(ov.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]):not([type=hidden]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])'))
          .filter(function (e) { return e.offsetParent !== null; });
      };
      new MutationObserver(function () {
        var m = document.getElementById('admModal');
        if (ov.hidden) { if (previo && previo.focus) previo.focus(); previo = null; return; }
        previo = document.activeElement;
        if (m) m.setAttribute('tabindex', '-1');
        setTimeout(function () { var f = enfocables(); (f[0] || m).focus(); }, 30);
      }).observe(ov, { attributes: true, attributeFilter: ['hidden'] });
      ov.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { e.preventDefault(); ov.dispatchEvent(new MouseEvent('click', { bubbles: true })); return; }
        if (e.key !== 'Tab') return;
        var f = enfocables(); if (!f.length) return;
        var a = document.activeElement, m = document.getElementById('admModal');
        if (e.shiftKey && (a === f[0] || a === m)) { e.preventDefault(); f[f.length - 1].focus(); }
        else if (!e.shiftKey && a === f[f.length - 1]) { e.preventDefault(); f[0].focus(); }
      });
    }
    /* Avisos de sesión (cambiar de rol, inactividad): al aparecer, el foco entra al aviso */
    new MutationObserver(function (lista) {
      lista.forEach(function (r) {
        Array.prototype.forEach.call(r.addedNodes, function (n) {
          if (n.nodeType === 1 && n.classList.contains('rm-overlay')) {
            n.setAttribute('role', 'dialog'); n.setAttribute('aria-modal', 'true');
            var b = n.querySelector('button,input,select,a[href]'); if (b) setTimeout(function () { b.focus(); }, 30);
          }
        });
      });
    }).observe(document.body, { childList: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', gestionarVentanas);
  else gestionarVentanas();

  /* ----- Comunicación con iframes (Mi agenda) ----- */
  function difundir(p) {
    var marcos = document.querySelectorAll('iframe');
    for (var i = 0; i < marcos.length; i++) {
      try { marcos[i].contentWindow.postMessage({ tipo: 'roommatch-a11y', prefs: p }, '*'); } catch (e) { /* marco no listo */ }
    }
  }

  if (embebido) {
    window.addEventListener('message', function (e) {
      if (e.source !== window.parent || !e.data || e.data.tipo !== 'roommatch-a11y') return;
      aplicar(normalizar(Object.assign({}, POR_DEFECTO, e.data.prefs || {})));
    });
    try { window.parent.postMessage({ tipo: 'roommatch-a11y-pedir' }, '*'); } catch (e) { /* sin padre */ }
    return;
  }

  window.addEventListener('message', function (e) {
    if (e.data && e.data.tipo === 'roommatch-a11y-pedir' && e.source) {
      try { e.source.postMessage({ tipo: 'roommatch-a11y', prefs: leer() }, '*'); } catch (err) { /* ignorar */ }
    }
  });

  /* ----- Panel ----- */
  var prefs = leer();

  function contenedorFlotante() {
    var c = document.getElementById('rmFlotantes');
    if (!c) { c = document.createElement('div'); c.id = 'rmFlotantes'; document.body.appendChild(c); }
    return c;
  }

  function construir() {
    if (document.getElementById('a11yWidget')) return;
    var w = document.createElement('div');
    w.className = 'a11y-widget';
    w.id = 'a11yWidget';
    w.innerHTML =
      '<button type="button" class="a11y-btn" id="a11yBtn" aria-expanded="false" aria-controls="a11yPanel">' +
        '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="4.5" r="1.8"/><path d="M5 8.5l7 1.5 7-1.5M12 10v4.5M12 14.5l-3 6M12 14.5l3 6"/></svg>' +
        '<span class="a11y-btn-texto">Accesibilidad</span>' +
      '</button>' +
      '<div class="a11y-panel" id="a11yPanel" role="dialog" aria-labelledby="a11yTitulo" hidden>' +
        '<h2 id="a11yTitulo">Opciones de accesibilidad</h2>' +
        '<p class="a11y-seccion" id="a11ySecVer">Ver mejor</p>' +
        '<div class="a11y-fila" role="group" aria-labelledby="a11yTamTitulo">' +
          '<span class="a11y-fila-titulo" id="a11yTamTitulo">Tamaño de letra</span>' +
          '<span class="a11y-tam">' +
            '<button type="button" class="a11y-mini" id="a11yMenos" aria-label="Reducir tamaño de letra">A−</button>' +
            '<output id="a11yValor" aria-live="polite"></output>' +
            '<button type="button" class="a11y-mini" id="a11yMas" aria-label="Aumentar tamaño de letra">A+</button>' +
          '</span>' +
        '</div>' +
        '<div class="a11y-opcion" role="radiogroup" aria-labelledby="a11yContrasteTitulo" aria-describedby="a11yContrasteAyuda">' +
          '<span class="a11y-fila-titulo" id="a11yContrasteTitulo" style="display:block;margin-bottom:6px">Alto contraste</span>' +
          '<div class="a11y-segmento">' +
            '<button type="button" class="a11y-seg-op" role="radio" aria-checked="true" data-contraste="">Normal</button>' +
            '<button type="button" class="a11y-seg-op" role="radio" aria-checked="false" data-contraste="claro">Claro</button>' +
            '<button type="button" class="a11y-seg-op" role="radio" aria-checked="false" data-contraste="oscuro">Oscuro</button>' +
          '</div>' +
          '<span class="a11y-ayuda" id="a11yContrasteAyuda">Texto más marcado y bordes definidos, sin colores de fondo. Sirve si ves con dificultad, tienes sensibilidad a la luz o estás bajo el sol.</span>' +
        '</div>' +
        interruptor('enlaces', 'Subrayar enlaces', 'Subraya todos los enlaces. Sirve si no distingues bien los colores.') +
        interruptor('espaciado', 'Más espacio en el texto', 'Más aire entre letras, palabras y líneas. Facilita la lectura, por ejemplo con dislexia.') +
        '<p class="a11y-seccion" id="a11ySecNav">Navegar con comodidad</p>' +
        interruptor('movimiento', 'Reducir movimiento', 'Quita animaciones y efectos de zoom. Sirve si te mareas, tienes migraña o te distraes con facilidad.') +
        '<div class="a11y-pie">' +
          '<button type="button" class="a11y-accion" id="a11yReset">Restablecer</button>' +
          '<button type="button" class="a11y-accion" id="a11yCerrar">Cerrar</button>' +
        '</div>' +
      '</div>';
    contenedorFlotante().appendChild(w);

    var btn = document.getElementById('a11yBtn');
    var panel = document.getElementById('a11yPanel');
    var valor = document.getElementById('a11yValor');
    var menos = document.getElementById('a11yMenos');
    var mas = document.getElementById('a11yMas');

    function pintar() {
      var i = ESCALAS.indexOf(prefs.escala); if (i < 0) { i = 1; prefs.escala = 1; }
      valor.textContent = Math.round(prefs.escala * 100) + ' %';
      menos.disabled = i === 0; mas.disabled = i === ESCALAS.length - 1;
      Object.keys(CLASES).forEach(function (k) {
        var s = panel.querySelector('[data-a11y="' + k + '"]');
        s.setAttribute('aria-checked', prefs[k] ? 'true' : 'false');
        s.querySelector('.a11y-estado').textContent = prefs[k] ? 'Activado' : 'Desactivado';
      });
      var ops = panel.querySelectorAll('.a11y-seg-op');
      for (var n = 0; n < ops.length; n++) {
        var on = (ops[n].getAttribute('data-contraste') || false) === prefs.contraste;
        ops[n].setAttribute('aria-checked', on ? 'true' : 'false');
        ops[n].tabIndex = on ? 0 : -1;
      }
    }
    function cambiar() { aplicar(prefs); guardar(prefs); pintar(); difundir(prefs); }
    function abrir() { panel.hidden = false; btn.setAttribute('aria-expanded', 'true'); (panel.querySelector('button:not(:disabled)') || panel).focus(); }
    function cerrar(devolverFoco) { panel.hidden = true; btn.setAttribute('aria-expanded', 'false'); if (devolverFoco) btn.focus(); }

    btn.addEventListener('click', function () { if (panel.hidden) abrir(); else cerrar(true); });
    document.getElementById('a11yCerrar').addEventListener('click', function () { cerrar(true); });
    document.getElementById('a11yReset').addEventListener('click', function () { prefs = Object.assign({}, POR_DEFECTO); cambiar(); });
    menos.addEventListener('click', function () { var i = ESCALAS.indexOf(prefs.escala); if (i > 0) { prefs.escala = ESCALAS[i - 1]; cambiar(); } });
    mas.addEventListener('click', function () { var i = ESCALAS.indexOf(prefs.escala); if (i < ESCALAS.length - 1) { prefs.escala = ESCALAS[i + 1]; cambiar(); } });
    Object.keys(CLASES).forEach(function (k) {
      panel.querySelector('[data-a11y="' + k + '"]').addEventListener('click', function () { prefs[k] = !prefs[k]; cambiar(); });
    });
    var segOps = Array.prototype.slice.call(panel.querySelectorAll('.a11y-seg-op'));
    segOps.forEach(function (b, idx) {
      b.addEventListener('click', function () { prefs.contraste = b.getAttribute('data-contraste') || false; cambiar(); });
      b.addEventListener('keydown', function (e) {
        var d = e.key === 'ArrowRight' || e.key === 'ArrowDown' ? 1 : e.key === 'ArrowLeft' || e.key === 'ArrowUp' ? -1 : 0;
        if (!d) return;
        e.preventDefault();
        var s = segOps[(idx + d + segOps.length) % segOps.length];
        prefs.contraste = s.getAttribute('data-contraste') || false; cambiar(); s.focus();
      });
    });
    w.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { e.stopPropagation(); cerrar(true); } });
    document.addEventListener('click', function (e) { if (!panel.hidden && !w.contains(e.target)) cerrar(false); });
    document.addEventListener('load', function (e) { if (e.target && e.target.tagName === 'IFRAME') difundir(prefs); }, true);

    aplicar(prefs); pintar(); difundir(prefs);
  }

  function interruptor(clave, texto, ayuda) {
    return '<div class="a11y-opcion">' +
           '<button type="button" class="a11y-interruptor" role="switch" aria-checked="false" aria-describedby="a11yAyuda-' + clave + '" data-a11y="' + clave + '">' +
           '<span>' + texto + '</span><span class="a11y-estado">Desactivado</span></button>' +
           '<span class="a11y-ayuda" id="a11yAyuda-' + clave + '">' + ayuda + '</span></div>';
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', construir);
  else construir();
})();
</script>
<script>
/* ============================================================
   ROOMMATCH · Cambio de idioma español / inglés (misma lógica en Laravel y Spring Boot)
   - Selector con banderas (España = español, Estados Unidos = inglés).
   - Las páginas se escriben en español. Al elegir inglés se carga el diccionario
     (idioma-en.js) y se traducen los textos, los placeholder, title, aria-label y alt,
     incluso los que aparecen después (ventanas, listas, avisos).
   - Lo que escriben los usuarios (títulos, descripciones, mensajes) no está en el diccionario,
     así que no se toca.
   - Si la página va dentro de un iframe (Mi agenda), recibe el idioma de la página que la contiene.
   ============================================================ */
(function () {
  'use strict';
  /* ============================================================
     PARA AGREGAR UN IDIOMA:
       1) Suma una línea en IDIOMAS (código, nombre escrito en ese idioma y su bandera).
       2) Crea el diccionario idioma-<codigo>.js con el mismo formato que idioma-en.js.
     El primer idioma de la lista (es) es el idioma en que están escritas las páginas.
     ============================================================ */
  var IDIOMAS = [
    { codigo: 'es', nombre: 'Español', bandera: banderaEs },
    { codigo: 'en', nombre: 'English', bandera: banderaEn }
  ];
  var BASE = IDIOMAS[0].codigo;
  var CLAVE = 'roommatch_idioma';
  var embebido = false;
  try { embebido = window.self !== window.top; } catch (e) { embebido = true; }
  var idioma = BASE;
  var dic = null;                 // diccionario del idioma activo: { t: {...}, p: [{r, e}...] }
  var dicPreparados = {};         // idioma -> diccionario ya preparado
  var tradOrig = new WeakMap();   // nodo de texto -> { orig, tr }
  var attrOrig = new WeakMap();   // elemento -> { atributo: { orig, tr } }
  var observador = null;
  var ATTRS = ['placeholder', 'title', 'aria-label', 'alt'];
  var SALTAR = { SCRIPT: 1, STYLE: 1, NOSCRIPT: 1, TEXTAREA: 1, CODE: 1, PRE: 1 };
  function porCodigo(c) { for (var i = 0; i < IDIOMAS.length; i++) if (IDIOMAS[i].codigo === c) return IDIOMAS[i]; return null; }

  /* ---------- Fechas y palabras sueltas (la fecha sale de toLocaleDateString('es-CO') o de Java) ---------- */
  var MESES = { enero: 'January', febrero: 'February', marzo: 'March', abril: 'April', mayo: 'May', junio: 'June', julio: 'July', agosto: 'August', septiembre: 'September', octubre: 'October', noviembre: 'November', diciembre: 'December' };
  var MESES_C = { ene: 'Jan', feb: 'Feb', mar: 'Mar', abr: 'Apr', may: 'May', jun: 'Jun', jul: 'Jul', ago: 'Aug', sep: 'Sep', sept: 'Sep', oct: 'Oct', nov: 'Nov', dic: 'Dec' };
  var DIAS = { lunes: 'Monday', martes: 'Tuesday', 'miércoles': 'Wednesday', miercoles: 'Wednesday', jueves: 'Thursday', viernes: 'Friday', 'sábado': 'Saturday', sabado: 'Saturday', domingo: 'Sunday' };
  var DIAS_C = { lun: 'Mon', mar: 'Tue', 'mié': 'Wed', mie: 'Wed', jue: 'Thu', vie: 'Fri', 'sáb': 'Sat', sab: 'Sat', dom: 'Sun' };
  function mayus(s) { return s.charAt(0).toUpperCase() + s.slice(1); }
  function fecha(k) {
    var m, rx = /^(?:(lunes|martes|mi[eé]rcoles|jueves|viernes|s[aá]bado|domingo),?\s+)?(\d{1,2}) de (enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)(?: de (\d{4}))?(.*)$/i;
    if ((m = rx.exec(k))) {
      return (m[1] ? DIAS[m[1].toLowerCase()] + ', ' : '') + MESES[m[3].toLowerCase()] + ' ' + m[2] + (m[4] ? ', ' + m[4] : '') + m[5];
    }
    if ((m = /^(\d{1,2}) de (ene|feb|mar|abr|may|jun|jul|ago|sept?|oct|nov|dic)\.?$/i.exec(k))) return MESES_C[m[2].toLowerCase()] + ' ' + m[1];
    if ((m = /^(enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)( de | )(\d{4})$/i.exec(k))) return MESES[m[1].toLowerCase()] + ' ' + m[3];
    if ((m = /^(enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)$/i.exec(k))) return mayus(MESES[m[1].toLowerCase()]);
    if ((m = /^(lunes|martes|mi[eé]rcoles|jueves|viernes|s[aá]bado|domingo)$/i.exec(k))) return mayus(DIAS[m[1].toLowerCase()]);
    if ((m = /^(DOM|LUN|MAR|MI[ÉE]|JUE|VIE|S[ÁA]B)$/.exec(k))) return DIAS_C[m[1].toLowerCase()].toUpperCase();
    return null;
  }

  /* ---------- Búsqueda de la traducción de un texto ---------- */
  function norm(s) { return s.replace(/\s+/g, ' ').trim(); }
  function buscar(k, nivel) {
    if (!dic || !k) return null;
    if (Object.prototype.hasOwnProperty.call(dic.t, k)) return dic.t[k];
    var f = idioma === 'en' ? fecha(k) : null; if (f) return f;
    /* Palabras que llegan en minúscula desde la base de datos ("cliente", "moderador"): se busca con mayúscula inicial */
    if (/^[a-záéíóúñ]/.test(k)) {
      var cap = k.charAt(0).toUpperCase() + k.slice(1);
      if (Object.prototype.hasOwnProperty.call(dic.t, cap)) { var v = dic.t[cap]; return v.charAt(0).toLowerCase() + v.slice(1); }
    }
    if ((nivel || 0) > 2) return null;
    for (var i = 0; i < dic.p.length; i++) {
      var p = dic.p[i], m = p.r.exec(k);
      if (m) {
        return p.e.replace(/\{(\d)\}/g, function (_, n) {
          var g = m[Number(n) + 1] || '';
          var t = buscar(norm(g), (nivel || 0) + 1);
          return t === null ? g : t;
        });
      }
    }
    /* Textos con un símbolo o número al inicio o al final: "★ 4.5", "(tú)" ya están en el diccionario;
       aquí solo se intenta quitar un punto final repetido */
    return null;
  }
  /* Símbolos o signos sueltos al inicio o al final del texto: "+ Crear usuario", ". Tu cuenta tiene...", "Guardar ✓" */
  var LEAD = /^(?:[\s\p{S}]|[.,:;·|\/+\-–—•])+/u, TRAIL = /(?:[\s\p{S}]|[,;:·|\/•])+$/u;
  function traducir(s) {
    var k = norm(s); if (!k) return null;
    var r = buscar(k);
    if (r === null) {
      var m = LEAD.exec(k), pre = m ? m[0] : '', cuerpo = k.slice(pre.length);
      var m2 = TRAIL.exec(cuerpo), suf = m2 ? m2[0] : '';
      if (suf) cuerpo = cuerpo.slice(0, cuerpo.length - suf.length);
      if (cuerpo && (pre || suf)) { var rr = buscar(cuerpo); if (rr !== null) r = pre + rr + suf; }
    }
    if (r === null) {            // el texto trae puntos suspensivos o punto final que el diccionario no tiene
      var m3 = /^(.*?)(\.{3}|…|\.)$/.exec(k);
      if (m3 && m3[1]) { var r3 = buscar(m3[1]); if (r3 !== null) r = r3 + m3[2]; }
    }
    if (r === null || r === k) return null;
    var ini = /^\s*/.exec(s)[0], fin = /\s*$/.exec(s)[0];
    return ini + r + fin;
  }

  /* ---------- Recorrido del documento ---------- */
  function excluido(el) { return !el || (el.closest && el.closest('.idioma-sel, [translate="no"], .notranslate')); }
  function tNodo(n) {
    var p = n.parentNode; if (!p || SALTAR[p.nodeName] || excluido(p)) return;
    var info = tradOrig.get(n);
    if (idioma === BASE) return;
    if (info && n.nodeValue === info.tr) return;
    var en = traducir(n.nodeValue);
    if (en !== null) { tradOrig.set(n, { orig: n.nodeValue, tr: en }); n.nodeValue = en; }
  }
  function tAttrs(el) {
    if (excluido(el)) return;
    var lista = ATTRS.slice();
    if (el.tagName === 'INPUT' && /^(submit|button|reset)$/i.test(el.type)) lista.push('value');
    var reg = attrOrig.get(el) || {}, cambio = false;
    lista.forEach(function (a) {
      if (!el.hasAttribute(a)) return;
      var v = el.getAttribute(a), r = reg[a];
      if (r && v === r.tr) return;
      var en = traducir(v);
      if (en !== null) { reg[a] = { orig: v, tr: en }; el.setAttribute(a, en); cambio = true; }
    });
    if (cambio) attrOrig.set(el, reg);
  }
  function tArbol(raiz) {
    if (!raiz) return;
    if (raiz.nodeType === 3) { tNodo(raiz); return; }
    if (raiz.nodeType !== 1) return;
    if (excluido(raiz)) return;
    if (SALTAR[raiz.nodeName]) { if (raiz.nodeName === 'TEXTAREA') tAttrs(raiz); return; }   // del textarea solo el texto de ejemplo, nunca lo que la persona escribe
    tAttrs(raiz);
    var w = document.createTreeWalker(raiz, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, null), n;
    while ((n = w.nextNode())) {
      if (n.nodeType === 3) tNodo(n);
      else if (!SALTAR[n.nodeName] || n.nodeName === 'TEXTAREA') tAttrs(n);
    }
  }
  function tTodo() { tArbol(document.body); var t = document.querySelector('head > title'); if (t && t.firstChild) tNodo(t.firstChild); }
  function restaurar() {
    var w = document.createTreeWalker(document.documentElement, NodeFilter.SHOW_ELEMENT | NodeFilter.SHOW_TEXT, null), n;
    while ((n = w.nextNode())) {
      if (n.nodeType === 3) { var i = tradOrig.get(n); if (i && n.nodeValue === i.tr) n.nodeValue = i.orig; }
      else { var r = attrOrig.get(n); if (r) Object.keys(r).forEach(function (a) { if (n.getAttribute(a) === r[a].tr) n.setAttribute(a, r[a].orig); }); }
    }
  }
  function vigilar() {
    if (observador || !window.MutationObserver) return;
    observador = new MutationObserver(function (lista) {
      if (idioma === BASE) return;
      lista.forEach(function (r) {
        if (r.type === 'childList') Array.prototype.forEach.call(r.addedNodes, tArbol);
        else if (r.type === 'characterData') tNodo(r.target);
        else if (r.type === 'attributes') tAttrs(r.target);
      });
    });
    observador.observe(document.documentElement, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS.concat(['value']) });
  }

  /* ---------- Diccionario (un archivo por idioma: idioma-<codigo>.js) ---------- */
  function cargarDic(codigo, cb) {
    if (dicPreparados[codigo]) { dic = dicPreparados[codigo]; cb(); return; }
    function listo() {
      var d = window.RM_DIC && window.RM_DIC[codigo];
      if (d) {
        dicPreparados[codigo] = { t: d.t || {}, p: (d.p || []).map(function (x) { return { r: new RegExp(x[0]), e: x[1] }; }) };
        dic = dicPreparados[codigo];
      } else { dic = null; }
      cb();
    }
    if (window.RM_DIC && window.RM_DIC[codigo]) { listo(); return; }
    var s = document.createElement('script');
    s.src = (window.RM_IDIOMA_BASE || '/js/') + 'idioma-' + codigo + '.js';
    s.onload = listo; s.onerror = function () { dic = null; cb(); };
    document.head.appendChild(s);
  }

  /* ---------- Aplicar y difundir ---------- */
  function aplicar(nuevo) {
    var def = porCodigo(nuevo) || porCodigo(BASE);
    restaurar();                         // vuelve al idioma base antes de traducir a otro
    dic = null;                          // mientras llega el diccionario nuevo no se traduce con el anterior
    idioma = def.codigo;
    document.documentElement.lang = idioma;
    if (idioma === BASE) { dic = null; pintar(); return; }
    cargarDic(idioma, function () { vigilar(); tTodo(); pintar(); });
  }
  function difundir() {
    var marcos = document.querySelectorAll('iframe');
    for (var i = 0; i < marcos.length; i++) {
      try { marcos[i].contentWindow.postMessage({ tipo: 'roommatch-idioma', idioma: idioma }, '*'); } catch (e) { /* marco no listo */ }
    }
  }
  function leer() { try { var c = localStorage.getItem(CLAVE); return porCodigo(c) ? c : BASE; } catch (e) { return BASE; } }
  function elegir(i) {
    if (i === idioma) return;
    try { localStorage.setItem(CLAVE, i); } catch (e) { /* sin almacenamiento */ }
    aplicar(i); difundir();
  }

  /* ---------- Selector: un botón con el idioma actual y una lista con todos ---------- */
  function banderaEs() {
    return '<svg class="idioma-bandera" viewBox="0 0 24 16" aria-hidden="true" focusable="false"><rect width="24" height="16" fill="#c60b1e"/><rect y="4" width="24" height="8" fill="#ffc400"/></svg>';
  }
  function banderaEn() {
    var s = '<svg class="idioma-bandera" viewBox="0 0 24 16" aria-hidden="true" focusable="false"><rect width="24" height="16" fill="#fff"/>';
    for (var i = 0; i < 13; i += 2) s += '<rect y="' + (i * 16 / 13).toFixed(3) + '" width="24" height="' + (16 / 13).toFixed(3) + '" fill="#b22234"/>';
    s += '<rect width="10" height="8.62" fill="#3c3b6e"/>';
    for (var f = 0; f < 5; f++) for (var c = 0; c < 6; c++) s += '<circle cx="' + (1 + c * 1.6) + '" cy="' + (1 + f * 1.6) + '" r=".42" fill="#fff"/>';
    return s + '</svg>';
  }
  var CHEVRON = '<svg class="idioma-flecha" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 15l6-6 6 6"/></svg>';
  var CHECK = '<svg class="idioma-check" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
  function contenedorDerecho() {
    var c = document.getElementById('rmFlotantesDer');
    if (!c) { c = document.createElement('div'); c.id = 'rmFlotantesDer'; document.body.appendChild(c); }
    return c;
  }
  function pintar() {
    var btn = document.getElementById('idiomaBtn'); if (!btn) return;
    var d = porCodigo(idioma) || porCodigo(BASE);
    btn.querySelector('.idioma-btn-bandera').innerHTML = d.bandera();
    btn.querySelector('.idioma-btn-texto').textContent = d.codigo.toUpperCase();
    btn.setAttribute('aria-label', 'Idioma / Language: ' + d.nombre);
    var ops = document.querySelectorAll('#idiomaMenu .idioma-op');
    for (var i = 0; i < ops.length; i++) ops[i].setAttribute('aria-checked', ops[i].getAttribute('data-idioma') === idioma ? 'true' : 'false');
  }
  function construir() {
    if (document.getElementById('idiomaSel')) return;
    var w = document.createElement('div');
    w.className = 'idioma-widget'; w.id = 'idiomaSel'; w.setAttribute('translate', 'no');
    var items = IDIOMAS.map(function (d) {
      return '<li role="none"><button type="button" class="idioma-op" role="menuitemradio" aria-checked="false" data-idioma="' + d.codigo + '" lang="' + d.codigo + '">' +
             d.bandera() + '<span class="idioma-nombre">' + d.nombre + '</span>' + CHECK + '</button></li>';
    }).join('');
    w.innerHTML =
      '<button type="button" class="idioma-btn" id="idiomaBtn" aria-haspopup="menu" aria-expanded="false" aria-controls="idiomaMenu">' +
        '<span class="idioma-btn-bandera"></span><span class="idioma-btn-texto"></span>' + CHEVRON +
      '</button>' +
      '<ul class="idioma-menu" id="idiomaMenu" role="menu" aria-label="Idioma / Language" hidden>' + items + '</ul>';
    contenedorDerecho().appendChild(w);

    var btn = document.getElementById('idiomaBtn'), menu = document.getElementById('idiomaMenu');
    function opciones() { return Array.prototype.slice.call(menu.querySelectorAll('.idioma-op')); }
    function abrir(foco) {
      menu.hidden = false; btn.setAttribute('aria-expanded', 'true');
      var ops = opciones(), act = menu.querySelector('[aria-checked="true"]') || ops[0];
      if (foco === 'ultimo') ops[ops.length - 1].focus(); else act.focus();
    }
    function cerrar(devolver) { menu.hidden = true; btn.setAttribute('aria-expanded', 'false'); if (devolver) btn.focus(); }
    btn.addEventListener('click', function () { if (menu.hidden) abrir(); else cerrar(true); });
    btn.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowUp' || e.key === 'ArrowDown') { e.preventDefault(); abrir(e.key === 'ArrowUp' ? 'ultimo' : 'primero'); }
    });
    menu.addEventListener('click', function (e) {
      var b = e.target.closest ? e.target.closest('.idioma-op') : null;
      if (b) { elegir(b.getAttribute('data-idioma')); cerrar(true); }
    });
    menu.addEventListener('keydown', function (e) {
      var ops = opciones(), i = ops.indexOf(document.activeElement);
      if (e.key === 'ArrowDown') { e.preventDefault(); ops[(i + 1) % ops.length].focus(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); ops[(i - 1 + ops.length) % ops.length].focus(); }
      else if (e.key === 'Home') { e.preventDefault(); ops[0].focus(); }
      else if (e.key === 'End') { e.preventDefault(); ops[ops.length - 1].focus(); }
      else if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); cerrar(true); }
      else if (e.key === 'Tab') { cerrar(false); }
    });
    document.addEventListener('click', function (e) { if (!menu.hidden && !w.contains(e.target)) cerrar(false); });
    pintar();
  }

  /* ---------- Arranque ---------- */
  function iniciar() {
    if (embebido) {
      window.addEventListener('message', function (e) {
        if (e.source === window.parent && e.data && e.data.tipo === 'roommatch-idioma') aplicar(e.data.idioma);
      });
      try { window.parent.postMessage({ tipo: 'roommatch-idioma-pedir' }, '*'); } catch (e) { /* sin padre */ }
      return;
    }
    window.addEventListener('message', function (e) {
      if (e.data && e.data.tipo === 'roommatch-idioma-pedir' && e.source) {
        try { e.source.postMessage({ tipo: 'roommatch-idioma', idioma: idioma }, '*'); } catch (err) { /* ignorar */ }
      }
    });
    construir();
    aplicar(leer());
    difundir();
    document.addEventListener('load', function (e) { if (e.target && e.target.tagName === 'IFRAME') difundir(); }, true);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar);
  else iniciar();
})();
</script>
@endverbatim
