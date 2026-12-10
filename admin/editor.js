/*
 * Editor de bloques del artículo.
 * Guarda la lista de bloques como JSON en el campo oculto "contenido";
 * el servidor la convierte en el mismo HTML que usa el blog (admin/includes/render.php).
 */
(function () {
  "use strict";

  var CSRF = (document.querySelector('input[name="csrf"]') || {}).value || "";

  function esc(s) {
    return String(s == null ? "" : s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  }

  /* ── Subida de imágenes ─────────────────────────────────────────────── */
  function subirImagen(file) {
    var fd = new FormData();
    fd.append("imagen", file);
    fd.append("csrf", CSRF);
    return fetch("/admin/subir-imagen.php", { method: "POST", body: fd, credentials: "same-origin" })
      .then(function (r) {
        return r.json()
          .catch(function () { return { error: "Respuesta inesperada del servidor (" + r.status + ")." }; })
          .then(function (d) {
            if (!r.ok || d.error) throw new Error(d.error || "No se pudo subir la imagen.");
            return d;
          });
      });
  }

  function miniatura(img, src) {
    if (!img) return;
    if (src) { img.src = src; img.hidden = false; } else { img.removeAttribute("src"); img.hidden = true; }
  }

  // Subidores sueltos (portada, imagen para redes): <input type="file" data-subir-a="idCampoUrl" data-miniatura="idImg" data-estado="idMsg">
  document.querySelectorAll("[data-subir-a]").forEach(function (file) {
    var destino = document.getElementById(file.dataset.subirA);
    var img = document.getElementById(file.dataset.miniatura);
    var estado = document.getElementById(file.dataset.estado);
    if (destino) destino.addEventListener("input", function () { miniatura(img, destino.value.trim()); });
    file.addEventListener("change", function () {
      if (!file.files[0]) return;
      if (estado) estado.textContent = "Subiendo imagen…";
      subirImagen(file.files[0]).then(function (d) {
        destino.value = d.url;
        miniatura(img, d.url);
        if (estado) estado.textContent = "Imagen subida.";
      }).catch(function (e) {
        if (estado) estado.textContent = e.message;
      }).then(function () { file.value = ""; });
    });
  });

  /* ── Editor de bloques ──────────────────────────────────────────────── */
  var root = document.getElementById("editor-bloques");
  if (!root) return;

  var campo = document.getElementById(root.dataset.campo);
  if (!campo || campo.tagName !== "TEXTAREA" || !campo.form) {
    // Sin el campo del formulario los bloques no se enviarían: mejor avisar que perder el trabajo
    root.insertAdjacentHTML("afterbegin", '<p class="a-error" role="alert">Error del editor: no se encuentra el campo donde se guarda el contenido. No edites hasta recargar la página.</p>');
    return;
  }
  var form = campo.form;
  var lista = root.querySelector("[data-ed-lista]");
  var barra = root.querySelector("[data-ed-barra]");
  var barraCasa = root.querySelector("[data-ed-barra-casa]");
  var cancelar = barra.querySelector("[data-ed-cancelar]");
  var vacio = root.querySelector("[data-ed-vacio]");
  var aviso = root.querySelector("[data-ed-aviso]");

  var FORMATO = "Formato: **negrita**, *cursiva*, [texto del enlace](https://…). Atajos: Ctrl+B y Ctrl+I.";

  var TIPOS = {
    entradilla: {
      nombre: "Entradilla",
      campos: [{ k: "texto", tipo: "textarea", label: "Texto de la entradilla", filas: 4, formato: true,
        ayuda: "Párrafo de apertura en letra más grande. Úsalo al principio del artículo." }]
    },
    parrafo: {
      nombre: "Párrafo",
      campos: [{ k: "texto", tipo: "textarea", label: "Texto", filas: 6, formato: true,
        ayuda: "Deja una línea en blanco para empezar otro párrafo." }]
    },
    h2: {
      nombre: "Título de sección (H2)",
      campos: [{ k: "texto", tipo: "text", label: "Título", ayuda: "Abre una nueva sección del artículo, con línea separadora." }]
    },
    h3: {
      nombre: "Subtítulo (H3)",
      campos: [{ k: "texto", tipo: "text", label: "Subtítulo" }]
    },
    lista: {
      nombre: "Lista",
      campos: [
        { k: "estilo", tipo: "select", label: "Tipo de lista", opciones: [["ul", "Con viñetas"], ["ol", "Numerada"]] },
        { k: "items", tipo: "textarea", label: "Elementos (uno por línea)", filas: 5, formato: true }
      ]
    },
    imagen: {
      nombre: "Imagen",
      campos: [
        { k: "src", tipo: "imagen", label: "Imagen" },
        { k: "alt", tipo: "text", label: "Texto alternativo",
          ayuda: "Describe lo que la imagen aporta al artículo, como se lo contarías a alguien que no la ve." },
        { k: "decorativa", tipo: "checkbox", label: "Es decorativa: no aporta información (se omite el texto alternativo)" },
        { k: "pie", tipo: "text", label: "Pie de foto (opcional)", formato: true }
      ]
    },
    cita: {
      nombre: "Cita",
      campos: [
        { k: "texto", tipo: "textarea", label: "Texto de la cita", filas: 3, formato: true },
        { k: "autor", tipo: "text", label: "Autor o fuente (opcional)" }
      ]
    },
    cta: {
      nombre: "Llamada a la acción",
      campos: [
        { k: "titulo", tipo: "text", label: "Título" },
        { k: "texto", tipo: "textarea", label: "Texto", filas: 3, formato: true },
        { k: "boton", tipo: "text", label: "Texto del botón" },
        { k: "url", tipo: "text", label: "Enlace del botón", ayuda: "Ruta interna (/test-puntos-ciegos) o dirección https://" }
      ],
      def: {
        titulo: "¿Por dónde empiezo a revisar mi web?",
        texto: "Un buen primer paso es comprobar los puntos ciegos más habituales: navegación con teclado, textos alternativos, formularios, contraste, documentos PDF y declaración de accesibilidad. Con el test de los 10 puntos ciegos digitales obtendrás en pocos minutos una orientación para saber qué revisar primero.",
        boton: "Hacer el test de los 10 puntos ciegos",
        url: "/test-puntos-ciegos"
      }
    },
    html: {
      nombre: "HTML libre",
      campos: [{ k: "html", tipo: "textarea", label: "Código HTML", filas: 8, codigo: true,
        ayuda: "Para tablas, vídeos incrustados u otros casos especiales. Se publica tal cual." }]
    }
  };

  var uid = 0;
  var bloques;
  try { bloques = JSON.parse(campo.value || "[]"); } catch (e) { bloques = []; }
  if (!Array.isArray(bloques)) bloques = [];
  bloques = bloques.filter(function (b) { return b && TIPOS[b.tipo]; });
  bloques.forEach(function (b) {
    b._id = ++uid;
    if (b.tipo === "lista" && Array.isArray(b.items)) b.items = b.items.join("\n");
  });

  var insertarEn = null; // posición donde se insertará el próximo bloque (null = al final)

  function guardar() {
    campo.value = JSON.stringify(bloques.map(function (b) {
      var c = {};
      Object.keys(b).forEach(function (k) { if (k !== "_id") c[k] = b[k]; });
      return c;
    }));
  }

  function anunciar(t) {
    aviso.textContent = "";
    window.setTimeout(function () { aviso.textContent = t; }, 60);
  }

  function indice(id) {
    for (var i = 0; i < bloques.length; i++) if (bloques[i]._id === id) return i;
    return -1;
  }

  function campoHTML(b, c) {
    var id = "b" + b._id + "-" + c.k;
    var v = b[c.k] == null ? "" : b[c.k];
    var ayuda = c.ayuda || "";
    if (c.formato) ayuda = (ayuda ? ayuda + " " : "") + FORMATO;
    var desc = ayuda ? ' aria-describedby="' + id + '-ayuda"' : "";
    var h;

    if (c.tipo === "checkbox") {
      return '<div class="ed-check"><input type="checkbox" id="' + id + '" data-k="' + c.k + '"' + (v ? " checked" : "") + '>' +
        '<label for="' + id + '">' + esc(c.label) + "</label></div>";
    }

    h = '<div class="a-field">';
    if (c.tipo === "imagen") {
      h += '<span class="a-label" id="' + id + '-grupo">' + esc(c.label) + "</span>" +
        '<div class="ed-imagen">' +
        '<img class="ed-miniatura" alt="" data-miniatura' + (v ? ' src="' + esc(v) + '"' : " hidden") + ">" +
        '<div class="ed-imagen__controles">' +
        '<div class="ed-subir"><input type="file" id="' + id + '-file" accept="image/jpeg,image/png,image/webp,image/gif,image/avif" data-subir class="sr-only">' +
        '<label for="' + id + '-file" class="a-btn a-btn--ghost a-btn--sm">' + (v ? "Cambiar imagen…" : "Subir imagen…") + "</label></div>" +
        '<label for="' + id + '" class="ed-sublabel">O pega la dirección de la imagen</label>' +
        '<input class="a-input" type="text" id="' + id + '" data-k="' + c.k + '" value="' + esc(v) + '" placeholder="/assets/… o https://…">' +
        '<p class="a-hint" data-estado-subida role="status"></p>' +
        "</div></div></div>";
      return h;
    }

    h += '<label for="' + id + '">' + esc(c.label) + "</label>";
    if (c.formato) {
      h += '<div class="ed-formato" role="group" aria-label="Formato de ' + esc(c.label.toLowerCase()) + '">' +
        '<button type="button" class="ed-fmt" data-fmt="b" data-para="' + id + '" aria-label="Negrita" title="Negrita (Ctrl+B)"><strong aria-hidden="true">N</strong></button>' +
        '<button type="button" class="ed-fmt" data-fmt="i" data-para="' + id + '" aria-label="Cursiva" title="Cursiva (Ctrl+I)"><em aria-hidden="true">C</em></button>' +
        '<button type="button" class="ed-fmt" data-fmt="a" data-para="' + id + '">Enlace</button></div>';
    }
    if (c.tipo === "textarea") {
      h += '<textarea class="a-textarea' + (c.codigo ? " a-textarea--lg ed-codigo" : "") + '" id="' + id + '" data-k="' + c.k + '" rows="' + (c.filas || 4) + '"' + desc + ">" + esc(v) + "</textarea>";
    } else if (c.tipo === "select") {
      h += '<select class="a-select" id="' + id + '" data-k="' + c.k + '">' + c.opciones.map(function (o) {
        return '<option value="' + o[0] + '"' + (v === o[0] ? " selected" : "") + ">" + esc(o[1]) + "</option>";
      }).join("") + "</select>";
    } else {
      h += '<input class="a-input' + (b.tipo === "h2" || b.tipo === "h3" ? " ed-titulo ed-titulo--" + b.tipo : "") + '" type="text" id="' + id + '" data-k="' + c.k + '" value="' + esc(v) + '"' + desc + ">";
    }
    if (ayuda) h += '<p class="a-hint" id="' + id + '-ayuda">' + esc(ayuda) + "</p>";
    return h + "</div>";
  }

  function boton(acc, texto, n, extra, deshabilitado) {
    return '<button type="button" class="a-btn a-btn--ghost a-btn--sm' + (extra || "") + '" data-acc="' + acc + '"' + (deshabilitado ? " disabled" : "") + ">" +
      texto + '<span class="sr-only"> bloque ' + n + "</span></button>";
  }

  function bloqueHTML(b, i) {
    var t = TIPOS[b.tipo];
    var n = i + 1;
    var h = '<li class="ed-bloque ed-bloque--' + b.tipo + '" data-id="' + b._id + '" tabindex="-1">' +
      '<fieldset><legend class="ed-bloque__leyenda"><span class="ed-bloque__num" aria-hidden="true">' + n + "</span>" +
      '<span class="sr-only">Bloque ' + n + ": </span>" + esc(t.nombre) + "</legend>";
    t.campos.forEach(function (c) { h += campoHTML(b, c); });
    h += '<div class="ed-bloque__acciones">' +
      boton("subir", "↑ Subir", n, "", i === 0) +
      boton("bajar", "↓ Bajar", n, "", i === bloques.length - 1) +
      boton("insertar", "+ Insertar debajo", n) +
      boton("eliminar", "Eliminar", n, " ed-eliminar") +
      "</div></fieldset></li>";
    return h;
  }

  function render(foco) {
    lista.innerHTML = bloques.map(bloqueHTML).join("");
    vacio.hidden = bloques.length > 0;
    if (insertarEn === null) {
      barraCasa.appendChild(barra);
      cancelar.hidden = true;
    } else {
      var li = document.createElement("li");
      li.className = "ed-barra-li";
      li.appendChild(barra);
      lista.insertBefore(li, lista.children[insertarEn] || null);
      cancelar.hidden = false;
    }
    guardar();
    if (foco) foco();
  }

  function liDe(id) { return lista.querySelector('[data-id="' + id + '"]'); }

  function enfocarAccion(id, acc) {
    var li = liDe(id);
    if (!li) return;
    var btn = li.querySelector('[data-acc="' + acc + '"]');
    if (btn && btn.disabled) btn = li.querySelector('[data-acc="' + (acc === "subir" ? "bajar" : "subir") + '"]');
    (btn && !btn.disabled ? btn : li).focus();
  }

  function tieneContenido(b) {
    return Object.keys(b).some(function (k) {
      return ["_id", "tipo", "estilo", "decorativa", "ancho", "alto"].indexOf(k) === -1 && String(b[k] || "").trim() !== "";
    });
  }

  // Cambios en los campos
  function alCambiar(e) {
    var input = e.target.closest("[data-k]");
    if (!input) return;
    var li = input.closest("[data-id]");
    var b = bloques[indice(+li.dataset.id)];
    b[input.dataset.k] = input.type === "checkbox" ? input.checked : input.value;
    if (input.dataset.k === "src") miniatura(li.querySelector("[data-miniatura]"), input.value.trim());
    guardar();
  }
  lista.addEventListener("input", alCambiar);
  lista.addEventListener("change", alCambiar);

  // Subida de imágenes en bloques
  lista.addEventListener("change", function (e) {
    var file = e.target.closest("[data-subir]");
    if (!file || !file.files[0]) return;
    var li = file.closest("[data-id]");
    var id = +li.dataset.id;
    var estado = li.querySelector("[data-estado-subida]");
    estado.textContent = "Subiendo imagen…";
    subirImagen(file.files[0]).then(function (d) {
      var b = bloques[indice(id)];
      if (!b) return;
      b.src = d.url; b.ancho = d.ancho; b.alto = d.alto;
      marcarSucio();
      render(function () {
        var nuevo = liDe(id);
        nuevo.querySelector("[data-estado-subida]").textContent = "Imagen subida. Ahora escribe el texto alternativo.";
        var alt = nuevo.querySelector('[data-k="alt"]');
        if (alt) alt.focus();
      });
    }).catch(function (err) {
      estado.textContent = err.message;
      file.value = "";
    });
  });

  // Botones de formato
  function envolver(ta, tipo) {
    var ini = ta.selectionStart, fin = ta.selectionEnd;
    var sel = ta.value.slice(ini, fin);
    var antes, despues;
    if (tipo === "b") { antes = "**"; despues = "**"; sel = sel || "texto en negrita"; }
    else if (tipo === "i") { antes = "*"; despues = "*"; sel = sel || "texto en cursiva"; }
    else {
      var url = window.prompt("Dirección del enlace (https://… o una ruta interna como /sobre-mi)", "https://");
      if (!url || !url.trim() || url.trim() === "https://") { ta.focus(); return; }
      antes = "["; despues = "](" + url.trim() + ")"; sel = sel || "texto del enlace";
    }
    ta.focus();
    ta.setRangeText(antes + sel + despues, ini, fin, "end");
    ta.setSelectionRange(ini + antes.length, ini + antes.length + sel.length);
    ta.dispatchEvent(new Event("input", { bubbles: true }));
  }

  lista.addEventListener("keydown", function (e) {
    if (!(e.ctrlKey || e.metaKey) || !e.target.matches("[data-k]")) return;
    var hayFormato = document.querySelector('[data-fmt][data-para="' + e.target.id + '"]');
    if (!hayFormato) return;
    var k = e.key.toLowerCase();
    if (k === "b" || k === "i") { e.preventDefault(); envolver(e.target, k); }
  });

  root.addEventListener("click", function (e) {
    var fmt = e.target.closest("[data-fmt]");
    if (fmt) {
      envolver(document.getElementById(fmt.dataset.para), fmt.dataset.fmt);
      return;
    }

    var nuevo = e.target.closest("[data-nuevo]");
    if (nuevo) {
      var tipo = nuevo.dataset.nuevo;
      var b = { tipo: tipo, _id: ++uid };
      if (tipo === "lista") b.estilo = "ul";
      if (TIPOS[tipo].def) Object.keys(TIPOS[tipo].def).forEach(function (k) { b[k] = TIPOS[tipo].def[k]; });
      var pos = insertarEn === null ? bloques.length : insertarEn;
      bloques.splice(pos, 0, b);
      insertarEn = null;
      render(function () {
        var li = liDe(b._id);
        var primero = li.querySelector("[data-k]:not([type=checkbox]), [data-subir]");
        (primero || li).focus();
      });
      anunciar("Bloque " + (pos + 1) + " añadido: " + TIPOS[tipo].nombre + ".");
      return;
    }

    if (e.target.closest("[data-ed-cancelar]")) {
      var antes = insertarEn;
      insertarEn = null;
      render(function () {
        var b = bloques[antes - 1];
        if (b) enfocarAccion(b._id, "insertar");
      });
      return;
    }

    var accBtn = e.target.closest("[data-acc]");
    if (!accBtn) return;
    var li = accBtn.closest("[data-id]");
    var id = +li.dataset.id;
    var i = indice(id);
    var acc = accBtn.dataset.acc;
    var nombre = TIPOS[bloques[i].tipo].nombre;

    if (acc === "subir" && i > 0) {
      bloques.splice(i - 1, 0, bloques.splice(i, 1)[0]);
      insertarEn = null;
      render(function () { enfocarAccion(id, "subir"); });
      anunciar(nombre + " movido a la posición " + i + ".");
    } else if (acc === "bajar" && i < bloques.length - 1) {
      bloques.splice(i + 1, 0, bloques.splice(i, 1)[0]);
      insertarEn = null;
      render(function () { enfocarAccion(id, "bajar"); });
      anunciar(nombre + " movido a la posición " + (i + 2) + ".");
    } else if (acc === "insertar") {
      insertarEn = i + 1;
      render(function () { barra.querySelector("[data-nuevo]").focus(); });
      anunciar("Elige qué bloque insertar debajo del bloque " + (i + 1) + ".");
    } else if (acc === "eliminar") {
      if (tieneContenido(bloques[i]) && !window.confirm("¿Eliminar el bloque " + (i + 1) + " (" + nombre + ")?")) return;
      bloques.splice(i, 1);
      insertarEn = null;
      render(function () {
        var sig = bloques[i] || bloques[i - 1];
        if (sig) liDe(sig._id).focus(); else barra.querySelector("[data-nuevo]").focus();
      });
      anunciar("Bloque eliminado: " + nombre + ".");
    }
  });

  render();

  /* ── Guardado y aviso de cambios sin guardar ────────────────────────── */
  var estado = form.querySelector("[data-estado-cambios]");
  var inicial = campo.value;
  var sucio = false;

  function marcarSucio() {
    if (sucio) return;
    sucio = true;
    if (estado) estado.textContent = "Hay cambios sin guardar.";
  }
  form.addEventListener("input", marcarSucio);
  form.addEventListener("change", function (e) { if (!e.target.matches("[type=file]")) marcarSucio(); });
  // Los botones del editor (añadir, mover, eliminar) cambian el contenido sin disparar "input"
  root.addEventListener("click", function () {
    window.setTimeout(function () { if (campo.value !== inicial) marcarSucio(); }, 0);
  });

  form.addEventListener("submit", function (e) {
    guardar(); // vuelca los bloques justo antes de enviar
    var esVistaPrevia = e.submitter && e.submitter.hasAttribute("data-vista-previa");
    if (!esVistaPrevia) sucio = false; // al guardar se sale de la página sin aviso
  });

  window.addEventListener("beforeunload", function (e) {
    if (!sucio) return;
    e.preventDefault();
    e.returnValue = "";
  });
})();
