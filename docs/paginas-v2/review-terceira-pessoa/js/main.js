/* ==========================================================================
   Página "review-terceira-pessoa" — comportamento
   1. Barra de progresso de leitura no topo.
   2. Barra fixa de compra aparece depois de 600px de rolagem.
   3. Revela os blocos .reveal ao rolar.
   ========================================================================== */

(function () {
  "use strict";

  var STICKY_OFFSET = 600;

  function initScroll() {
    var bar = document.getElementById("progress");
    var sticky = document.getElementById("sticky");

    function onScroll() {
      var doc = document.documentElement;
      var max = doc.scrollHeight - doc.clientHeight;
      if (bar) bar.style.width = (max > 0 ? (doc.scrollTop / max) * 100 : 0) + "%";
      if (sticky) sticky.classList.toggle("show", doc.scrollTop > STICKY_OFFSET);
    }

    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();
  }

  function initReveal() {
    var items = document.querySelectorAll(".reveal");

    if (!("IntersectionObserver" in window)) {
      items.forEach(function (el) { el.classList.add("in"); });
      return;
    }

    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          entry.target.classList.add("in");
          observer.unobserve(entry.target);
        });
      },
      { threshold: 0.12 }
    );

    items.forEach(function (el) { observer.observe(el); });
  }

  function init() {
    initScroll();
    initReveal();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
