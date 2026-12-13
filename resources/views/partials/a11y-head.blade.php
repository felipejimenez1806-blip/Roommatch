{{-- Accesibilidad (estilos y opciones guardadas). Va justo antes de </head> en todos los layouts y páginas. --}}
@verbatim
<style id="a11y-estilos">
/* ============================================================
   ROOMMATCH · Accesibilidad (misma hoja en Laravel y Spring Boot)
   Qué hace:
   - Enlace "Saltar al contenido" y clase para texto solo de lector.
   - Foco de teclado siempre visible.
   - Panel flotante de accesibilidad (tamaño de letra, alto contraste,
     subrayar enlaces, reducir movimiento, más espacio en el texto).
   - Respeta la preferencia "reducir movimiento" del sistema.
   El tamaño de letra funciona porque cada font-size de las hojas de
   estilo se escribe como calc(Npx * var(--escala-texto, 1)).
   ============================================================ */
:root { --escala-texto: 1; }

.a11y-solo-lector {
  position: absolute !important; width: 1px; height: 1px; padding: 0; margin: -1px;
  overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0;
}

.a11y-saltar {
  position: fixed; top: 8px; left: 8px; z-index: 100001;
  background: #0b3d91; color: #fff; padding: 12px 18px; border-radius: 8px;
  font-family: 'Inter', Arial, sans-serif; font-weight: 600;
  font-size: calc(14px * var(--escala-texto, 1)); text-decoration: none;
  transform: translateY(-300%);
}
.a11y-saltar:focus { transform: none; outline: 3px solid #fff; box-shadow: 0 0 0 6px #0b3d91; }

/* Zona de contenido principal (Laravel). Se comporta como los hijos
   directos del body, que es una columna flex. */
.rm-principal { display: flex; flex-direction: column; flex: 1 0 auto; min-width: 0; }
.rm-principal > * { flex-shrink: 0; }
#contenido-principal:focus { outline: none; }

/* Foco de teclado visible en todo el sitio */
*:focus-visible { outline: 3px solid var(--hc-foco, #0b3d91) !important; outline-offset: 2px !important; }

/* ---------- Panel flotante ---------- */
/* Contenedor de los botones flotantes (accesibilidad e idioma), abajo a la izquierda */
#rmFlotantes { position: fixed; left: 16px; bottom: 16px; z-index: 99999; display: flex; align-items: flex-end; gap: 8px; }
.a11y-widget { position: relative; font-family: 'Inter', Arial, sans-serif; }
.a11y-btn {
  display: inline-flex; align-items: center; gap: 8px; min-height: 44px; min-width: 44px;
  padding: 10px 14px; border: 2px solid #fff; border-radius: 28px; cursor: pointer;
  background: #0b3d91; color: #fff; font-family: inherit; font-weight: 700;
  font-size: calc(13px * var(--escala-texto, 1)); box-shadow: 0 4px 14px rgba(0, 0, 0, .3);
}
.a11y-btn:hover { background: #082c69; }
.a11y-btn svg { width: 22px; height: 22px; flex: none; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
.a11y-panel {
  position: absolute; left: 0; bottom: 56px; width: min(340px, calc(100vw - 32px));
  max-height: calc(100vh - 100px); overflow-y: auto; box-sizing: border-box;
  background: #fff; color: #1c1c1c; border: 2px solid #0b3d91; border-radius: 14px;
  padding: 16px; box-shadow: 0 10px 30px rgba(0, 0, 0, .3);
}
.a11y-panel[hidden] { display: none; }
.a11y-panel h2 { margin: 0 0 12px; font-size: calc(16px * var(--escala-texto, 1)); font-weight: 800; color: #1c1c1c; }
.a11y-fila { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
.a11y-fila-titulo { font-size: calc(14px * var(--escala-texto, 1)); font-weight: 600; color: #1c1c1c; }
.a11y-tam { display: flex; align-items: center; gap: 8px; }
.a11y-tam output { min-width: 52px; text-align: center; font-size: calc(14px * var(--escala-texto, 1)); font-weight: 700; color: #1c1c1c; }
.a11y-mini, .a11y-accion {
  min-height: 44px; min-width: 44px; padding: 8px 12px; border-radius: 10px; cursor: pointer;
  border: 2px solid #0b3d91; background: #fff; color: #0b3d91; font-family: inherit; font-weight: 700;
  font-size: calc(14px * var(--escala-texto, 1));
}
.a11y-mini:hover, .a11y-accion:hover { background: #e8eefb; }
.a11y-mini:disabled { opacity: .45; cursor: not-allowed; }
.a11y-interruptor {
  display: flex; align-items: center; justify-content: space-between; gap: 10px; width: 100%;
  min-height: 44px; margin-bottom: 8px; padding: 8px 12px; border-radius: 10px; cursor: pointer; text-align: left;
  border: 2px solid #c7cdd6; background: #fff; color: #1c1c1c; font-family: inherit; font-weight: 600;
  font-size: calc(14px * var(--escala-texto, 1));
}
.a11y-interruptor .a11y-estado { font-weight: 800; color: #3d4450; }
.a11y-interruptor[aria-checked="true"] { border-color: #0b3d91; background: #e8eefb; }
.a11y-interruptor[aria-checked="true"] .a11y-estado { color: #0b3d91; }
.a11y-pie { display: flex; gap: 8px; margin-top: 12px; }
.a11y-pie .a11y-accion { flex: 1; }

/* Secciones, textos de ayuda y selector de contraste del panel */
.a11y-seccion { margin: 16px 0 8px; padding-top: 12px; border-top: 1px solid #d5dae2; font-size: calc(12px * var(--escala-texto, 1)); font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #3d4450; }
.a11y-seccion:first-of-type { margin-top: 4px; padding-top: 0; border-top: 0; }
.a11y-opcion { margin-bottom: 10px; }
.a11y-opcion .a11y-interruptor { margin-bottom: 4px; }
.a11y-ayuda { display: block; margin: 0 2px; font-size: calc(12.5px * var(--escala-texto, 1)); line-height: 1.4; font-weight: 400; color: #3d4450; }
.a11y-segmento { display: flex; gap: 6px; margin-bottom: 4px; }
.a11y-seg-op {
  flex: 1; min-height: 44px; padding: 8px 6px; border-radius: 10px; cursor: pointer; text-align: center;
  border: 2px solid #c7cdd6; background: #fff; color: #1c1c1c; font-family: inherit; font-weight: 700;
  font-size: calc(13px * var(--escala-texto, 1));
}
.a11y-seg-op:hover { background: #f0f3f9; }
.a11y-seg-op[aria-checked="true"] { background: #0b3d91; border-color: #0b3d91; color: #fff; }
@media (max-width: 600px) { .a11y-btn-texto { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0,0,0,0); } .a11y-btn { padding: 10px; border-radius: 50%; } }

/* ---------- Opciones elegidas en el panel ---------- */
html.a11y-enlaces a { text-decoration: underline !important; text-underline-offset: 3px; }
html.a11y-espaciado body, html.a11y-espaciado body * { line-height: 1.7 !important; letter-spacing: .04em !important; word-spacing: .12em !important; }
html.a11y-sin-movimiento *, html.a11y-sin-movimiento *::before, html.a11y-sin-movimiento *::after {
  animation-duration: .001ms !important; animation-iteration-count: 1 !important;
  transition-duration: .001ms !important; scroll-behavior: auto !important;
}
/* Sin movimiento: también se quitan los "saltos" y el zoom al pasar el mouse sobre las tarjetas */
html.a11y-sin-movimiento :where(.lugar-card, .recom-card, .room-card, .about-value-card, .about-team-card):hover { transform: none !important; }
@media (prefers-reduced-motion: reduce) {
  :where(.lugar-card, .recom-card, .room-card, .about-value-card, .about-team-card):hover { transform: none !important; }
}
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { animation-duration: .001ms !important; animation-iteration-count: 1 !important; transition-duration: .001ms !important; scroll-behavior: auto !important; }
}

/* Alto contraste: dos variantes (claro y oscuro) que usan los mismos colores de apoyo.
   - Claro: fondo blanco, texto negro, bordes negros, enlaces azul oscuro subrayados.
   - Oscuro: fondo negro, texto blanco, bordes blancos, enlaces amarillos subrayados (el que suelen preferir
     quienes tienen sensibilidad a la luz).
   Lo importante (botones sólidos, opción activa, etiquetas sobre fotos) se ve con el color de acento,
   no solo en negro, para que la página conserve su jerarquía y no sea una pared de cajas blancas. */
html.a11y-contraste {
  --hc-fondo: #fff; --hc-texto: #000; --hc-enlace: #00306e; --hc-borde: #000;
  --hc-acento: #0b3d91; --hc-acento-texto: #fff; --hc-foco: #0b3d91; --hc-suave: #333;
  color-scheme: light;
}
html.a11y-contraste-oscuro {
  --hc-fondo: #000; --hc-texto: #fff; --hc-enlace: #ffe14d; --hc-borde: #fff;
  --hc-acento: #ffe14d; --hc-acento-texto: #000; --hc-foco: #ffe14d; --hc-suave: #d9d9d9;
  color-scheme: dark;
}
html.a11y-contraste body { background: var(--hc-fondo) !important; color: var(--hc-texto) !important; }
html.a11y-contraste body :where(*:not(svg, svg *, img, video, canvas, iframe)) {
  background-color: var(--hc-fondo) !important; background-image: none !important; color: var(--hc-texto) !important;
  border-color: var(--hc-borde) !important; box-shadow: none !important; text-shadow: none !important;
  backdrop-filter: none !important; -webkit-backdrop-filter: none !important;
}
html.a11y-contraste svg { color: var(--hc-texto) !important; }
html.a11y-contraste-oscuro img { background-color: #fff !important; }   /* logos oscuros con fondo transparente siguen viéndose */
html.a11y-contraste a, html.a11y-contraste a * { color: var(--hc-enlace) !important; text-decoration: underline !important; }
html.a11y-contraste :where(button, input, select, textarea, [role="button"], [class*="btn"]) { border: 2px solid var(--hc-borde) !important; }
html.a11y-contraste ::placeholder { color: var(--hc-suave) !important; opacity: 1; }
html.a11y-contraste *:focus-visible { outline: 3px solid var(--hc-foco) !important; outline-offset: 2px !important; }

/* Estados activos y botones sólidos (solo botones, enlaces, pestañas y ítems; un panel con la clase "active" no se pinta): color de acento (azul oscuro en claro, amarillo en oscuro) */
html.a11y-contraste :is([aria-pressed="true"], [aria-checked="true"], [aria-current], [aria-selected="true"],
  .btn-solid, .btn-primary, .search-btn,
  :is(button, a, li, label, [role="tab"], [role="button"]):is(.active, .activo, .is-active, .is-selected)),
html.a11y-contraste :is([aria-pressed="true"], [aria-checked="true"], [aria-current], [aria-selected="true"],
  .btn-solid, .btn-primary, .search-btn,
  :is(button, a, li, label, [role="tab"], [role="button"]):is(.active, .activo, .is-active, .is-selected)) * {
  background-color: var(--hc-acento) !important; color: var(--hc-acento-texto) !important; text-decoration: none !important;
}

/* Tarjetas: sin sombras ni fondos de color se pierden, así que llevan borde */
html.a11y-contraste :is([class$="-card"], [class*="-card "], .card) { border: 2px solid var(--hc-borde) !important; }

/* Texto que va encima de una foto: etiqueta sólida con borde, para que siempre se lea */
html.a11y-contraste :is(.hero-text, .lugar-label, .recom-badge) {
  background-color: var(--hc-acento) !important; color: var(--hc-acento-texto) !important;
  border: 2px solid var(--hc-borde) !important; border-radius: 12px !important; padding: 8px 18px !important;
}
html.a11y-contraste .lugar-label, html.a11y-contraste .recom-badge { padding: 4px 12px !important; }
html.a11y-contraste :is(.hero-text, .lugar-label, .recom-badge) * {
  background-color: transparent !important; color: var(--hc-acento-texto) !important; opacity: 1 !important; text-decoration: none !important;
}

/* ---------- Selector de idioma: un botón abajo a la derecha, con una lista de idiomas ---------- */
#rmFlotantesDer { position: fixed; right: 16px; bottom: 16px; z-index: 99999; display: flex; align-items: flex-end; gap: 8px; }
.idioma-widget { position: relative; font-family: 'Inter', Arial, sans-serif; }
.idioma-btn {
  display: inline-flex; align-items: center; gap: 8px; min-height: 46px; min-width: 44px; padding: 10px 14px; border: 2px solid #fff; border-radius: 28px;
  cursor: pointer; background: #0b3d91; color: #fff; font-family: inherit; font-weight: 700; font-size: calc(13px * var(--escala-texto, 1)); box-shadow: 0 4px 14px rgba(0, 0, 0, .3);
}
.idioma-btn:hover { background: #082c69; }
.idioma-bandera { width: 22px; height: 15px; flex: none; border-radius: 2px; box-shadow: 0 0 0 1px rgba(0, 0, 0, .25); }
.idioma-btn-bandera { display: inline-flex; }
.idioma-flecha, .idioma-check { width: 16px; height: 16px; flex: none; fill: none; stroke: currentColor; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
.idioma-btn[aria-expanded="true"] .idioma-flecha { transform: rotate(180deg); }
.idioma-menu {
  position: absolute; right: 0; bottom: 56px; min-width: 200px; margin: 0; padding: 6px; list-style: none; box-sizing: border-box;
  background: #fff; border: 2px solid #0b3d91; border-radius: 14px; box-shadow: 0 10px 30px rgba(0, 0, 0, .3); max-height: calc(100vh - 100px); overflow-y: auto;
}
.idioma-menu[hidden] { display: none; }
.idioma-op {
  display: flex; align-items: center; gap: 10px; width: 100%; min-height: 44px; padding: 8px 12px; border: 2px solid transparent; border-radius: 10px;
  background: #fff; color: #1c1c1c; cursor: pointer; text-align: left; font-family: inherit; font-weight: 600; font-size: calc(14px * var(--escala-texto, 1));
}
.idioma-op:hover { background: #f0f3f9; }
.idioma-op .idioma-nombre { flex: 1; }
.idioma-op .idioma-check { visibility: hidden; color: #0b3d91; }
.idioma-op[aria-checked="true"] { background: #e8eefb; border-color: #0b3d91; }
.idioma-op[aria-checked="true"] .idioma-check { visibility: visible; }
@media (max-width: 600px) { .idioma-btn-texto { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0,0,0,0); } .idioma-btn { padding: 10px; } .idioma-flecha { display: none; } }
</style>
<script>
/* Aplica las opciones guardadas antes de pintar la página, para que no "parpadee". */
(function () {
  try {
    var h = document.documentElement, p = {};
    var embebido = false; try { embebido = window.self !== window.top; } catch (e) { embebido = true; }
    if (!embebido) { p = JSON.parse(localStorage.getItem('roommatch_a11y') || '{}'); }
    try { var idi = !embebido && localStorage.getItem('roommatch_idioma'); if (idi && /^[a-z]{2,3}$/.test(idi)) { h.lang = idi; } } catch (e) { /* sin almacenamiento */ }
    if (p.escala) { h.style.setProperty('--escala-texto', String(p.escala)); }
    var c = p.contraste === true ? 'claro' : p.contraste;
    if (c === 'claro' || c === 'oscuro') { h.classList.add('a11y-contraste'); if (c === 'oscuro') h.classList.add('a11y-contraste-oscuro'); }
    if (p.enlaces) { h.classList.add('a11y-enlaces'); }
    if (p.movimiento) { h.classList.add('a11y-sin-movimiento'); }
    if (p.espaciado) { h.classList.add('a11y-espaciado'); }
  } catch (e) { /* sin almacenamiento: la página se ve normal */ }
})();
</script>
@endverbatim
