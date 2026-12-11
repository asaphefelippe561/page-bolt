/* ==========================================================================
   Página "robusta" — comportamento
   1. Barra de progresso de leitura, barra fixa de compra e botão "voltar ao topo".
   2. Revela os blocos .reveal ao rolar.
   3. Contadores animados (elementos com data-count).
   ========================================================================== */

(function () {
  "use strict";

  var SHOW_AFTER = 600;        // px rolados até mostrar barra fixa e "voltar ao topo"
  var COUNT_DURATION = 1400;   // ms da animação dos contadores

  /* ---------- 1. Rolagem ---------- */

  function initScroll() {
    var bar = document.getElementById("progress");
    var sticky = document.getElementById("sticky");
    var toTop = document.getElementById("totop");

    function onScroll() {
      var doc = document.documentElement;
      var max = doc.scrollHeight - doc.clientHeight;
      var y = doc.scrollTop;
      if (bar) bar.style.width = (max > 0 ? (y / max) * 100 : 0) + "%";
      if (sticky) sticky.classList.toggle("show", y > SHOW_AFTER);
      if (toTop) toTop.classList.toggle("on", y > SHOW_AFTER);
    }

    window.addEventListener("scroll", onScroll, { passive: true });
    onScroll();

    if (toTop) {
      var goTop = function () { window.scrollTo({ top: 0, behavior: "smooth" }); };
      toTop.addEventListener("click", goTop);
      toTop.addEventListener("keydown", function (e) {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          goTop();
        }
      });
    }
  }

  /* ---------- 2. Revelar ao rolar ---------- */

  function onceVisible(elements, threshold, callback) {
    if (!("IntersectionObserver" in window)) {
      elements.forEach(callback);
      return;
    }

    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          callback(entry.target);
          observer.unobserve(entry.target);
        });
      },
      { threshold: threshold }
    );

    elements.forEach(function (el) { observer.observe(el); });
  }

  function initReveal() {
    onceVisible(document.querySelectorAll(".reveal"), 0.15, function (el) {
      el.classList.add("in");
    });
  }

  /* ---------- 3. Contadores ---------- */

  function animateCount(el) {
    var target = Number(el.getAttribute("data-count"));
    var start = null;

    function tick(ts) {
      if (start === null) start = ts;
      var progress = Math.min((ts - start) / COUNT_DURATION, 1);
      el.textContent = progress < 1 ? Math.floor(progress * target) : target;
      if (progress < 1) requestAnimationFrame(tick);
    }

    requestAnimationFrame(tick);
  }

  function initCounters() {
    onceVisible(document.querySelectorAll("[data-count]"), 0.6, animateCount);
  }

  function init() {
    initScroll();
    initReveal();
    initCounters();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
