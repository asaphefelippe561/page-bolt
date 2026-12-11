/* ==========================================================================
   Página "quiz-robusta" — comportamento
   1. Quiz: cada resposta avança para a etapa indicada em data-next.
   2. Guia: revela os blocos .reveal ao rolar.
   ========================================================================== */

(function () {
  "use strict";

  /* ---------- 1. Quiz ---------- */

  function goToStep(n) {
    var target = document.getElementById("step-" + n);
    if (!target) return;

    document.querySelectorAll(".step").forEach(function (step) {
      step.classList.remove("is-active");
    });
    target.classList.add("is-active");

    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  function initQuiz() {
    document.querySelectorAll("[data-next]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        goToStep(btn.getAttribute("data-next"));
      });
    });
  }

  /* ---------- 2. Revelar ao rolar ---------- */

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
    initQuiz();
    initReveal();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
