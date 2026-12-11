/* ==========================================================================
   Página "bandeiras" — comportamento
   1. Destaca o país provável do visitante (fuso horário ou idioma do navegador).
      Só destaca; nunca redireciona.
   2. Revela as seções de conteúdo ao rolar.
   ========================================================================== */

(function () {
  "use strict";

  /* ---------- 1. País sugerido ---------- */

  // Fusos horários → código do país (mesmo código usado em data-cc no HTML)
  var TIMEZONE_RULES = [
    {
      cc: "US",
      pattern: /^America\/(New_York|Chicago|Denver|Los_Angeles|Phoenix|Anchorage|Adak|Boise|Detroit|Juneau|Sitka|Nome|Indiana|Kentucky|North_Dakota)|^Pacific\/Honolulu/,
    },
    { cc: "GB", pattern: /^Europe\/(London|Belfast)$/ },
    {
      cc: "CA",
      pattern: /^America\/(Toronto|Vancouver|Edmonton|Winnipeg|Halifax|St_Johns|Regina|Moncton|Montreal|Whitehorse|Yellowknife|Iqaluit)/,
    },
    { cc: "AU", pattern: /^Australia\// },
    { cc: "BR", pattern: /^America\/(Sao_Paulo|Bahia|Fortaleza|Recife|Belem|Manaus|Cuiaba|Campo_Grande|Porto_Velho|Boa_Vista|Rio_Branco|Maceio|Araguaina|Santarem|Noronha|Eirunepe)$/ },
    { cc: "MX", pattern: /^America\/(Mexico_City|Cancun|Merida|Monterrey|Matamoros|Chihuahua|Ciudad_Juarez|Ojinaga|Mazatlan|Bahia_Banderas|Hermosillo|Tijuana)$/ },
    { cc: "AR", pattern: /^America\/(Argentina\/|Buenos_Aires$|Cordoba$|Mendoza$)/ },
    { cc: "CO", pattern: /^America\/Bogota$/ },
    { cc: "CL", pattern: /^(America\/(Santiago|Punta_Arenas)|Pacific\/Easter)$/ },
    { cc: "ES", pattern: /^(Europe\/Madrid|Africa\/Ceuta|Atlantic\/Canary)$/ },
    { cc: "PT", pattern: /^(Europe\/Lisbon|Atlantic\/(Madeira|Azores))$/ },
    { cc: "DE", pattern: /^Europe\/(Berlin|Busingen)$/ },
    { cc: "FR", pattern: /^Europe\/Paris$/ },
    { cc: "IT", pattern: /^Europe\/Rome$/ },
  ];

  function getTimezone() {
    try {
      return Intl.DateTimeFormat().resolvedOptions().timeZone || "";
    } catch (e) {
      return "";
    }
  }

  function getLanguage() {
    try {
      return (navigator.language || "").toUpperCase();
    } catch (e) {
      return "";
    }
  }

  function detectCountry() {
    var tz = getTimezone();
    for (var i = 0; i < TIMEZONE_RULES.length; i++) {
      if (TIMEZONE_RULES[i].pattern.test(tz)) return TIMEZONE_RULES[i].cc;
    }

    // Fallback: região do idioma, ex.: "en-GB" → "GB"
    var codes = TIMEZONE_RULES.map(function (r) { return r.cc; }).join("|");
    var match = getLanguage().match(new RegExp("-(" + codes + ")$"));
    return match ? match[1] : "";
  }

  function highlightSuggestedCountry() {
    var cc = detectCountry();
    if (!cc) return;
    var flag = document.querySelector('.flag[data-cc="' + cc + '"]');
    if (flag) flag.classList.add("suggest");
  }

  /* ---------- 2. Revelar seções ao rolar ---------- */

  function revealSections() {
    var sections = document.querySelectorAll(".sec");

    if (!("IntersectionObserver" in window)) {
      sections.forEach(function (s) { s.classList.add("in"); });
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

    sections.forEach(function (s) { observer.observe(s); });
  }

  function init() {
    highlightSuggestedCountry();
    revealSections();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
