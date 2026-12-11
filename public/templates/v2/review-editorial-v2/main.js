/* ==========================================================================
   Página "review-advertorial" — comportamento
   Enche o anel e as barras da nota quando o scorecard aparece na tela.
   (A classe "js" no <html> é adicionada por um script inline no <head>.)
   ========================================================================== */

(function () {
  "use strict";

  function init() {
    var card = document.getElementById("scorecard");
    if (!card) return;

    if (!("IntersectionObserver" in window)) {
      card.classList.add("animate");
      return;
    }

    var observer = new IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (!entry.isIntersecting) return;
          card.classList.add("animate");
          observer.unobserve(card);
        });
      },
      { threshold: 0.35 }
    );

    observer.observe(card);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
