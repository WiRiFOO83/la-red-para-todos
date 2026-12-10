/*
 * Banner de cookies (CookieConsent v3, /assets/vendor/cookieconsent) conectado con el
 * modo de consentimiento de Google. El estado inicial ("denied", o "granted" si ya se aceptó)
 * se fija en el <head>, antes de cargar Google Tag Manager; aquí solo se actualiza
 * cuando la persona acepta, rechaza o cambia su elección.
 *
 * Para abrir la configuración desde cualquier enlace o botón: data-cc="show-preferencesModal"
 */
(function () {
  "use strict";
  if (!window.CookieConsent) return;

  function actualizarGoogle() {
    if (typeof window.gtag !== "function") return;
    var analitica = CookieConsent.acceptedCategory("analytics");
    window.gtag("consent", "update", {
      analytics_storage: analitica ? "granted" : "denied"
    });
    // Evento para usar como activador en GTM si alguna etiqueta lo necesita
    (window.dataLayer = window.dataLayer || []).push({ event: "consentimiento_actualizado", analitica: analitica });
  }

  CookieConsent.run({
    cookie: {
      name: "cc_cookie",
      expiresAfterDays: 365
    },

    guiOptions: {
      consentModal: {
        layout: "box",
        position: "bottom right",
        equalWeightButtons: true, // «Aceptar» y «Rechazar» con el mismo peso (guía de la AEPD)
        flipButtons: false
      },
      preferencesModal: {
        layout: "box",
        equalWeightButtons: true,
        flipButtons: false
      }
    },

    categories: {
      necessary: {
        enabled: true,
        readOnly: true
      },
      analytics: {
        // Si se rechaza o se retira el consentimiento, se borran las cookies de Google Analytics
        autoClear: {
          cookies: [{ name: /^_ga/ }, { name: "_gid" }, { name: /^_gat/ }]
        }
      }
    },

    onFirstConsent: actualizarGoogle,
    onConsent: actualizarGoogle,
    onChange: actualizarGoogle,

    language: {
      default: "es",
      translations: {
        es: {
          consentModal: {
            title: "Cookies en La red para todos",
            description:
              "Usamos una cookie necesaria para recordar tu elección y, solo si lo aceptas, cookies de Google Analytics para saber cuántas personas nos visitan y qué contenidos son más útiles. No usamos cookies de publicidad.",
            acceptAllBtn: "Aceptar analítica",
            acceptNecessaryBtn: "Rechazar",
            showPreferencesBtn: "Configurar",
            footer: '<a href="/politica-de-cookies">Política de cookies</a>'
          },
          preferencesModal: {
            title: "Configuración de cookies",
            acceptAllBtn: "Aceptar todas",
            acceptNecessaryBtn: "Rechazar todas",
            savePreferencesBtn: "Guardar mi elección",
            closeIconLabel: "Cerrar la configuración de cookies",
            serviceCounterLabel: "Servicio|Servicios",
            sections: [
              {
                description:
                  "Elige qué cookies permites. Puedes cambiar tu elección en cualquier momento desde «Configurar cookies», al pie de cada página."
              },
              {
                title: "Necesarias",
                description:
                  "Imprescindibles para que la web funcione y para recordar tu elección sobre las cookies. No se pueden desactivar.",
                linkedCategory: "necessary",
                cookieTable: {
                  caption: "Cookies necesarias",
                  headers: { name: "Cookie", domain: "Titular", desc: "Para qué sirve", exp: "Duración" },
                  body: [
                    { name: "cc_cookie", domain: "La red para todos", desc: "Guarda tu elección sobre las cookies.", exp: "1 año" }
                  ]
                }
              },
              {
                title: "Analítica",
                description:
                  "Google Analytics nos dice cuántas personas visitan la web, desde dónde llegan y qué páginas leen, de forma agregada. Nos ayuda a decidir qué contenidos preparar.",
                linkedCategory: "analytics",
                cookieTable: {
                  caption: "Cookies de analítica",
                  headers: { name: "Cookie", domain: "Titular", desc: "Para qué sirve", exp: "Duración" },
                  body: [
                    { name: "_ga", domain: "Google", desc: "Distingue visitantes de forma anónima.", exp: "2 años" },
                    { name: "_ga_*", domain: "Google", desc: "Mantiene el estado de la sesión de visita.", exp: "2 años" }
                  ]
                }
              },
              {
                title: "Más información",
                description: 'Consulta nuestra <a href="/politica-de-cookies">política de cookies</a>.'
              }
            ]
          }
        }
      }
    }
  });
})();
