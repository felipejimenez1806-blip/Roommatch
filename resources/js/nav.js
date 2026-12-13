// ============================================================
// ROOMMATCH – Comportamiento del navbar y de la sesión
// ------------------------------------------------------------
// El HTML del navbar (botones de sesión, avatar, campana) lo pinta
// el servidor en partials/nav.blade.php con @auth/@guest. Aquí
// solo queda lo que necesita JavaScript: los modales de rol, el
// badge de notificaciones, el menú móvil, el aviso de inactividad
// y el logout.
//
// La sesión la maneja core/auth.js: aquí no se arma ningún header
// de autenticación.
// ============================================================

import { API_BASE, appUrl } from "./core/config.js";
import {
  haySesion,
  obtenerUsuario,
  obtenerRolActivo,
  guardarSesion,
  cabecerasAutenticadas,
  cambiarRol,
  agregarRolCliente,
  renovarSesion,
  cerrarSesion as cerrarSesionApi,
} from "./core/auth.js";
import { esc } from "./core/html.js";

(function () {
  function primerNombre(nombreCompleto) {
    return (nombreCompleto || "Usuario").trim().split(/\s+/)[0];
  }

  function inicialAvatar(nombreCompleto) {
    return (nombreCompleto || "U").trim().charAt(0).toUpperCase();
  }

  function inyectarEstilosSesion() {
    if (document.getElementById("rmSesionEstilos")) return;
    const style = document.createElement("style");
    style.id = "rmSesionEstilos";
    style.textContent = `
      .rm-overlay { position: fixed; inset: 0; background: rgba(20,20,20,.5); display:flex; align-items:center; justify-content:center; z-index:1000; padding:20px; font-family: 'Inter', sans-serif; }
      .rm-logout-box { background:#fff; border-radius:16px; padding:32px 40px; display:flex; flex-direction:column; align-items:center; gap:14px; }
      .rm-logout-spinner { width:30px; height:30px; border:3px solid #ececec; border-top-color:#14789d; border-radius:50%; animation: rm-spin .7s linear infinite; }
      @keyframes rm-spin { to { transform: rotate(360deg); } }
      .rm-logout-text { font-size:calc(14px * var(--escala-texto, 1)); color:#555; font-weight:600; }
      .rm-inactividad-modal { background:#fff; border-radius:16px; padding:28px; max-width:360px; width:100%; text-align:center; }
      .rm-inactividad-title { font-size:calc(17px * var(--escala-texto, 1)); font-weight:800; color:#1c1c1c; margin:0 0 6px; }
      .rm-inactividad-text { font-size:calc(13.5px * var(--escala-texto, 1)); color:#666; margin:0 0 20px; line-height:1.5; }
      .rm-inactividad-btn { font-family:inherit; font-size:calc(13.5px * var(--escala-texto, 1)); font-weight:700; padding:10px 24px; border-radius:24px; border:none; background:#14789d; color:#fff; cursor:pointer; }
      .rm-inactividad-btn:hover { background:#0f6f96; }
      .rm-rol-modal { background:#fff; border-radius:16px; padding:28px; max-width:360px; width:100%; }
      .rm-rol-title { font-size:calc(17px * var(--escala-texto, 1)); font-weight:800; color:#1c1c1c; margin:0 0 6px; }
      .rm-rol-text { font-size:calc(13.5px * var(--escala-texto, 1)); color:#666; margin:0 0 18px; line-height:1.5; }
      .rm-rol-opciones { display:flex; flex-direction:column; gap:8px; margin-bottom:14px; }
      .rm-rol-btn { font-family:inherit; font-size:calc(13.5px * var(--escala-texto, 1)); font-weight:700; padding:11px 16px; border-radius:12px; border:1.5px solid #ececec; background:#fff; color:#333; cursor:pointer; text-align:left; }
      .rm-rol-btn:hover { border-color:#14789d; color:#14789d; }
      .rm-rol-btn.is-active { border-color:#14789d; background:#eaf6fc; color:#14789d; cursor:default; }
      .rm-rol-password { width:100%; box-sizing:border-box; font-family:inherit; font-size:calc(13.5px * var(--escala-texto, 1)); padding:10px 12px; border:1.5px solid #ececec; border-radius:10px; margin-bottom:8px; }
      .rm-rol-error { font-size:calc(12.5px * var(--escala-texto, 1)); color:#c0261c; margin:0 0 10px; min-height:15px; }
      .rm-rol-cerrar { font-family:inherit; font-size:calc(13px * var(--escala-texto, 1)); font-weight:700; padding:9px 16px; border-radius:20px; border:1.5px solid #ececec; background:#fff; color:#555; cursor:pointer; width:100%; }
      .rm-rol-cerrar:hover { background:#f2f2f2; }
      .rm-rol-buttons { display:flex; gap:8px; }
      .rm-rol-buttons .rm-rol-cerrar { width:auto; flex:1; }
      .rm-rol-buttons .rm-inactividad-btn { flex:1; padding:9px 16px; }
    `;
    document.head.appendChild(style);
  }

  function mostrarOverlayCerrandoSesion() {
    inyectarEstilosSesion();
    const overlay = document.createElement("div");
    overlay.className = "rm-overlay";
    overlay.innerHTML = `
      <div class="rm-logout-box">
        <div class="rm-logout-spinner"></div>
        <p class="rm-logout-text">Cerrando sesión...</p>
      </div>`;
    document.body.appendChild(overlay);
  }

  async function cerrarSesion() {
    limpiarTimersInactividad();
    mostrarOverlayCerrandoSesion();

    // cerrarSesionApi avisa al servidor y borra la sesión local (si falla la
    // llamada igual limpia: el usuario quiere salir de todas formas). La
    // pausa deliberada evita que "Cerrando sesión..." se sienta instantáneo/
    // brusco, incluso si la llamada fue muy rápida.
    await Promise.all([
      cerrarSesionApi(),
      new Promise((resolve) => setTimeout(resolve, 900)),
    ]);

    window.location.href = appUrl("/");
  }

  // ============================================================
  // CAMBIAR DE ROL
  // ------------------------------------------------------------
  // Solo aparece cuando el usuario tiene más de un rol asignado
  // (usuario.roles.length > 1). Pide contraseña únicamente cuando el
  // destino es 'admin' o 'moderador' (mismo criterio que el backend, ver
  // CambiarRolRequest). Al terminar, el servidor ya cambió el rol
  // activo de la sesión; se navega a /dashboard y el middleware
  // (zona.cliente / zona.admin) deja al usuario en la zona correcta.
  // ============================================================
  const ETIQUETAS_ROL = { cliente: "Cliente", moderador: "Moderador", admin: "Administrador" };
  const ZONA_POR_ROL = { admin: "/admin", moderador: "/moderador", cliente: "/dashboard" };

  function abrirModalCambiarRol(usuario, rolActivo) {
    inyectarEstilosSesion();
    const roles = usuario.roles || [];

    const overlay = document.createElement("div");
    overlay.className = "rm-overlay";
    overlay.innerHTML = `
      <div class="rm-rol-modal">
        <p class="rm-rol-title">Cambiar de rol</p>
        <p class="rm-rol-text">Ingresaste como ${esc(ETIQUETAS_ROL[rolActivo] || rolActivo)}. Elige con qué rol quieres continuar.</p>
        <div class="rm-rol-opciones">
          ${roles.map((r) => `
            <button type="button" class="rm-rol-btn${esc(r === rolActivo ? " is-active" : "")}" data-rol="${esc(r)}" ${esc(r === rolActivo ? "disabled" : "")}>
              ${esc(ETIQUETAS_ROL[r] || r)}${esc(r === rolActivo ? " (actual)" : "")}
            </button>`).join("")}
        </div>
        <div id="rmRolPasswordWrap" hidden>
          <input aria-label="Tu contraseña actual" type="password" class="rm-rol-password" id="rmRolPassword" placeholder="Tu contraseña actual" autocomplete="off"/>
        </div>
        <p class="rm-rol-error" id="rmRolError"></p>
        <button type="button" class="rm-rol-cerrar" id="rmRolCerrar">Cancelar</button>
      </div>`;
    document.body.appendChild(overlay);

    const cerrar = () => overlay.remove();
    overlay.addEventListener("click", (e) => { if (e.target === overlay) cerrar(); });
    overlay.querySelector("#rmRolCerrar").addEventListener("click", cerrar);

    const passwordWrap = overlay.querySelector("#rmRolPasswordWrap");
    const passwordInput = overlay.querySelector("#rmRolPassword");
    const errorEl = overlay.querySelector("#rmRolError");

    let rolElegido = null;

    overlay.querySelectorAll("[data-rol]").forEach((btn) => {
      btn.addEventListener("click", async () => {
        rolElegido = btn.dataset.rol;
        errorEl.textContent = "";

        // Pasar a admin o moderador exige contraseña; si el input todavía
        // no está visible, se muestra y se espera a que el usuario la
        // escriba en vez de mandar la petición de una vez.
        if ((rolElegido === "admin" || rolElegido === "moderador") && passwordWrap.hidden) {
          passwordWrap.hidden = false;
          passwordInput.focus();
          return;
        }

        await confirmarCambioRol(rolElegido, passwordInput.value);
      });
    });

    async function confirmarCambioRol(rol, password) {
      const { ok, datos } = await cambiarRol(rol, password);

      if (!ok) {
        errorEl.textContent = datos.mensaje || "No se pudo cambiar de rol.";
        return;
      }

      guardarSesion(datos);
      cerrar();
      window.location.href = appUrl(ZONA_POR_ROL[datos.rolActivo] || "/dashboard");
    }

    // Si ya se mostró el campo de contraseña, Enter también confirma.
    passwordInput.addEventListener("keydown", (e) => {
      if (e.key === "Enter" && rolElegido) {
        e.preventDefault();
        confirmarCambioRol(rolElegido, passwordInput.value);
      }
    });
  }

  // ============================================================
  // "USAR TAMBIÉN COMO CLIENTE"
  // ------------------------------------------------------------
  // Solo aparece cuando el usuario tiene 'admin' pero NO 'cliente'
  // (típicamente una cuenta creada desde "Crear administrador", que
  // nace solo con el rol admin). Agregarse el rol cliente no es una
  // elevación de privilegios, así que no pide contraseña — a
  // diferencia de "Cambiar de rol" hacia admin. Tras agregarlo,
  // encadena automáticamente un cambio de rol hacia 'cliente' (ese sí
  // ya lo permite el backend sin contraseña) para dejarlo navegando
  // como cliente de una vez, sin un segundo clic.
  // ============================================================
  function abrirModalUsarComoCliente() {
    inyectarEstilosSesion();

    const overlay = document.createElement("div");
    overlay.className = "rm-overlay";
    overlay.innerHTML = `
      <div class="rm-rol-modal">
        <p class="rm-rol-title">Usar también como cliente</p>
        <p class="rm-rol-text">Tu cuenta es de administrador. Puedes agregarle también el rol de cliente para usar Roommatch como cualquier usuario — no perderás tu acceso de administrador.</p>
        <p class="rm-rol-error" id="rmClienteError"></p>
        <div class="rm-rol-buttons">
          <button type="button" class="rm-rol-cerrar" id="rmClienteCancelar">Cancelar</button>
          <button type="button" class="rm-inactividad-btn" id="rmClienteConfirmar">Sí, agregar</button>
        </div>
      </div>`;
    document.body.appendChild(overlay);

    const cerrar = () => overlay.remove();
    overlay.addEventListener("click", (e) => { if (e.target === overlay) cerrar(); });
    overlay.querySelector("#rmClienteCancelar").addEventListener("click", cerrar);

    const errorEl = overlay.querySelector("#rmClienteError");
    const confirmarBtn = overlay.querySelector("#rmClienteConfirmar");

    confirmarBtn.addEventListener("click", async () => {
      confirmarBtn.disabled = true;
      errorEl.textContent = "";

      try {
        const { ok: rolAgregado, datos: datosRol } = await agregarRolCliente();

        if (!rolAgregado) {
          errorEl.textContent = datosRol.mensaje || "No se pudo agregar el rol de cliente.";
          confirmarBtn.disabled = false;
          return;
        }

        // Ya tiene el rol cliente asignado; ahora se cambia el rol
        // activo de la sesión a cliente para dejarlo navegando como
        // cliente de inmediato.
        const { ok: cambioOk, datos: datosCambio } = await cambiarRol("cliente");

        if (!cambioOk) {
          // El rol ya quedó agregado en BD aunque esto falle; el usuario
          // puede entrar como cliente después con "Cambiar de rol".
          errorEl.textContent = datosCambio.mensaje || "Se agregó el rol, pero no se pudo cambiar automáticamente. Usa \"Cambiar de rol\".";
          confirmarBtn.disabled = false;
          return;
        }

        guardarSesion(datosCambio);
        cerrar();
        window.location.href = appUrl("/dashboard");
      } catch (e) {
        errorEl.textContent = "No se pudo conectar con el servidor. Intenta de nuevo.";
        confirmarBtn.disabled = false;
      }
    });
  }

  // ============================================================
  // NAVBAR: el HTML lo pinta Blade; aquí solo se conecta y se refresca
  // ------------------------------------------------------------
  // conectarNavbar(): engancha los botones de rol que Blade dejó en
  // #navActions y pide el contador de notificaciones.
  // renderNavbar(): perfil.js lo llama tras editar nombre/foto; actualiza
  // el nombre y el avatar con el usuario en memoria (sin repintar todo).
  // ============================================================
  function conectarNavbar() {
    const usuario = obtenerUsuario();
    if (!usuario) return;

    const cambiarRolBtn = document.getElementById("navCambiarRolBtn");
    if (cambiarRolBtn) {
      cambiarRolBtn.addEventListener("click", () => {
        abrirModalCambiarRol(usuario, obtenerRolActivo());
      });
    }

    const usarClienteBtn = document.getElementById("navUsarClienteBtn");
    if (usarClienteBtn) {
      usarClienteBtn.addEventListener("click", abrirModalUsarComoCliente);
    }

    if (document.getElementById("navBell")) actualizarBadgeNotificaciones();
  }

  function renderNavbar() {
    const usuario = obtenerUsuario();
    if (!usuario) return;

    const nombreEl = document.getElementById("userName");
    if (nombreEl) nombreEl.textContent = primerNombre(usuario.nombre);

    const avatarEl = document.getElementById("userAvatar");
    if (avatarEl) {
      if (usuario.fotoPerfil) {
        const img = document.createElement("img");
        img.src = usuario.fotoPerfil;
        img.alt = primerNombre(usuario.nombre);
        avatarEl.replaceChildren(img);
      } else {
        avatarEl.textContent = inicialAvatar(usuario.nombre);
      }
    }
  }

  async function actualizarBadgeNotificaciones() {
    const badge = document.getElementById("navBellBadge");
    if (!badge) return;
    if (!haySesion()) return;
    try {
      const respuesta = await fetch(`${API_BASE}/notificaciones`, {
        headers: cabecerasAutenticadas(false),
      });
      if (!respuesta.ok) return;
      const datos = await respuesta.json();
      const noLeidas = (datos.notificaciones || []).filter((n) => !n.leida).length;
      badge.hidden = noLeidas === 0;
      badge.textContent = noLeidas > 9 ? "9+" : noLeidas;
    } catch (e) {
      // Silencioso: el badge simplemente no se actualiza si falla la red.
    }
  }

  // ============================================================
  // LINK "POPULAR" — apunta a #popularesSection, pero esa sección
  // solo existe en index/dashboard. Si estamos en Habitaciones o
  // Roomies (donde no existe), el clic no hacía nada porque el
  // navegador buscaba el ancla EN LA PÁGINA ACTUAL. Se reescribe el
  // href para que primero navegue a la página correcta y luego
  // baje al ancla (el navegador hace scroll automático al fragmento
  // en la carga si el id existe ahí).
  // ============================================================
  function ajustarLinkPopular() {
    const link = document.getElementById("navPopularLink");
    if (!link) return;

    // Si la página actual ya tiene la sección, se deja el ancla tal
    // cual (comportamiento ya funcional en index/dashboard).
    if (document.getElementById("popularesSection")) return;

    const destino = haySesion() ? "/dashboard" : "/";
    link.setAttribute("href", `${appUrl(destino)}#popularesSection`);
  }

  // ============================================================
  // MENÚ MÓVIL (hamburguesa) — sin cambios respecto al original
  // ============================================================
  function inicializarMenuMovil() {
    const nav = document.querySelector("nav");
    if (!nav || nav.querySelector(".nav-burger")) return;

    const burger = document.createElement("button");
    burger.type = "button";
    burger.className = "nav-burger";
    burger.setAttribute("aria-label", "Abrir menú de navegación");
    burger.setAttribute("aria-expanded", "false");
    burger.innerHTML = "<span></span><span></span><span></span>";
    nav.appendChild(burger);

    const cerrarMenu = () => {
      nav.classList.remove("nav-open");
      burger.setAttribute("aria-expanded", "false");
    };

    burger.addEventListener("click", () => {
      const abierto = nav.classList.toggle("nav-open");
      burger.setAttribute("aria-expanded", abierto ? "true" : "false");
    });

    nav.addEventListener("click", (e) => {
      if (e.target.closest("a") && nav.classList.contains("nav-open")) cerrarMenu();
    });

    const mqEscritorio = window.matchMedia("(min-width: 861px)");
    mqEscritorio.addEventListener("change", (e) => { if (e.matches) cerrarMenu(); });
  }

  // ============================================================
  // AUTO-LOGOUT POR INACTIVIDAD (15 min, con aviso 1 min antes)
  // ------------------------------------------------------------
  // Vive en nav.js porque se carga en TODAS las páginas autenticadas
  // (dashboard, perfil, mis-publicaciones, admin, etc.), así que
  // aplica igual sin importar el rol del usuario. Como el sitio es
  // multi-página (no una SPA), el timer se reinicia en cada carga de
  // página — y cada navegación interna ya cuenta como "actividad".
  // ============================================================
  const INACTIVIDAD_LIMITE_MS = 15 * 60 * 1000;
  const INACTIVIDAD_AVISO_MS = 60 * 1000; // mostrar el aviso 1 min antes del límite
  const EVENTOS_ACTIVIDAD = ["mousedown", "mousemove", "keydown", "scroll", "touchstart"];

  // La sesión del servidor caduca por inactividad de PETICIONES, no de
  // mouse/teclado. Mientras el usuario esté activo en la página (p. ej.
  // rellenando un formulario largo) se hace un ping periódico para que el
  // servidor no la venza antes que el timer de aquí. Ver SESSION_LIFETIME.
  const RENOVAR_SESION_CADA_MS = 4 * 60 * 1000;
  let ultimaRenovacion = Date.now();

  function renovarSesionSiHaceFalta() {
    if (Date.now() - ultimaRenovacion < RENOVAR_SESION_CADA_MS) return;
    ultimaRenovacion = Date.now();
    renovarSesion();
  }

  let inactividadTimer = null;
  let avisoTimer = null;
  let avisoOverlay = null;

  function limpiarTimersInactividad() {
    clearTimeout(inactividadTimer);
    clearTimeout(avisoTimer);
  }

  function cerrarAvisoInactividad() {
    if (avisoOverlay) {
      avisoOverlay.remove();
      avisoOverlay = null;
    }
  }

  function mostrarAvisoInactividad() {
    if (avisoOverlay) return; // ya se está mostrando
    inyectarEstilosSesion();
    avisoOverlay = document.createElement("div");
    avisoOverlay.className = "rm-overlay";
    avisoOverlay.innerHTML = `
      <div class="rm-inactividad-modal">
        <p class="rm-inactividad-title">¿Sigues ahí?</p>
        <p class="rm-inactividad-text">Tu sesión está por cerrarse por inactividad en 1 minuto.</p>
        <button type="button" class="rm-inactividad-btn" id="rmSeguirActivoBtn">Seguir conectado</button>
      </div>`;
    document.body.appendChild(avisoOverlay);
    document.getElementById("rmSeguirActivoBtn").addEventListener("click", () => {
      cerrarAvisoInactividad();
      reiniciarTimerInactividad();
      ultimaRenovacion = Date.now();
      renovarSesion();
    });

    // El límite final sigue corriendo en paralelo al aviso: si no hay
    // respuesta, se cierra sesión igual al cumplirse el tiempo total.
    inactividadTimer = setTimeout(() => {
      cerrarAvisoInactividad();
      cerrarSesion();
    }, INACTIVIDAD_AVISO_MS);
  }

  function reiniciarTimerInactividad() {
    if (!haySesion()) return; // sin sesión activa no hay nada que cerrar
    limpiarTimersInactividad();
    avisoTimer = setTimeout(mostrarAvisoInactividad, INACTIVIDAD_LIMITE_MS - INACTIVIDAD_AVISO_MS);
  }

  function inicializarDetectorInactividad() {
    if (!haySesion()) return; // páginas públicas (index sin sesión, login, signup) no necesitan esto

    EVENTOS_ACTIVIDAD.forEach((evento) => {
      document.addEventListener(evento, () => {
        // Mientras el aviso está visible, cualquier movimiento del mouse
        // NO lo descarta solo — el usuario debe confirmar con el botón,
        // para no reiniciar el timer sin querer con el cursor de paso.
        if (avisoOverlay) return;
        reiniciarTimerInactividad();
        renovarSesionSiHaceFalta();
      }, { passive: true });
    });

    reiniciarTimerInactividad();
  }

  inicializarMenuMovil();
  ajustarLinkPopular();
  conectarNavbar();
  inicializarDetectorInactividad();

  // abrirModalCambiarRol: los paneles /admin y /moderador no tienen navbar de
  // cliente, así que reutilizan este modal desde su propio sidebar.
  window.RoommatchNav = {
    renderNavbar,
    cerrarSesion,
    actualizarBadgeNotificaciones,
    abrirModalUsarComoCliente,
    abrirModalCambiarRol: () => abrirModalCambiarRol(obtenerUsuario(), obtenerRolActivo()),
  };
})();
