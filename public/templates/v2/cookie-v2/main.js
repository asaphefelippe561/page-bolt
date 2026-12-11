/* ==========================================================================
   Página "cookies-robusta" — comportamento
   1. Aviso de cookies: o × fecha o aviso e o visitante continua na página.
   2. "Learn more": abre/fecha o conteúdo expansível.
   3. Modal de review: abre pelo link do aviso, fecha no × ou com Esc.
   ========================================================================== */

(function () {
  "use strict";

  function init() {
    /* ---------- 1. Aviso de cookies ---------- */
    var scrim = document.getElementById("cookie-notice");
    var cookieClose = document.querySelector("[data-cookie-close]");

    if (scrim && cookieClose) {
      cookieClose.addEventListener("click", function () {
        scrim.hidden = true;
      });
    }

    /* ---------- 2. Conteúdo expansível ---------- */
    var moreBtn = document.querySelector("[data-more-toggle]");
    var more = document.getElementById("more");

    if (moreBtn && more) {
      moreBtn.addEventListener("click", function () {
        var open = more.classList.toggle("is-open");
        moreBtn.setAttribute("aria-expanded", String(open));
      });
    }

    /* ---------- 3. Modal de review ---------- */
    var modal = document.getElementById("review-modal");
    if (!modal) return;

    var lastFocus = null;

    function openReview() {
      lastFocus = document.activeElement;
      modal.classList.add("is-open");
      modal.setAttribute("aria-hidden", "false");
      var closeBtn = modal.querySelector("[data-review-close]");
      if (closeBtn) closeBtn.focus();
    }

    function closeReview() {
      modal.classList.remove("is-open");
      modal.setAttribute("aria-hidden", "true");
      if (lastFocus) lastFocus.focus();
    }

    document.querySelectorAll("[data-review-open]").forEach(function (el) {
      el.addEventListener("click", openReview);
    });

    document.querySelectorAll("[data-review-close]").forEach(function (el) {
      el.addEventListener("click", closeReview);
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && modal.classList.contains("is-open")) closeReview();
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
