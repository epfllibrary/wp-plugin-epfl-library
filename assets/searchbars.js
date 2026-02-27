(function ($) {
  /**
   * EPFL Library Plugins – searchbars.js
   *
   * This file handles:
   * - the final placement of the search bar(s) in the DOM (jQuery)
   * - redirection logic on form submission
   *
   * Important: the search bar HTML is generated server-side by the WordPress plugin (PHP).
   */
  function trackSearchEvent(type, configuration) {
    if (typeof gtag === "function") {
      // console.log("Search tracked:", type, configuration);
      gtag("event", "library_searchbox", {
        search_type: type,
        search_category: configuration || undefined
      });
    }
  }

  function buildBeastUrl(query, lang) {
    var tab = "41SLSP_EPF_MyInst_and_CI";
    var search_scope = "MyInst_and_CI";

    var result =
      "https://epfl.swisscovery.ch/discovery/search?" +
      "tab=" + encodeURIComponent(tab) +
      "&search_scope=" + encodeURIComponent(search_scope) +
      "&vid=41SLSP_EPF:prod" +
      "&lang=" + encodeURIComponent(lang) +
      "&facet=rtype,exclude,reviews,lk";

    if (query && query.length > 0) {
      result += "&query=any,contains," + encodeURIComponent(query);
    }

    return result;
  }

  function buildInfoscienceUrl(query, configuration, lang) {
    var config = configuration || "researchoutputs";

    var result =
      "https://infoscience.epfl.ch/search?spc.page=1" +
      "&configuration=" + encodeURIComponent(config) +
      "&lang=" + encodeURIComponent(lang);

    if (query && query.length > 0) {
      result += "&query=" + encodeURIComponent(query);
    }

    return result;
  }

  /**
   * Positions the search bar(s) in the DOM.
   *
   * The HTML is injected into the content by the PHP plugin,
   * but the final placement is handled here using jQuery:
   * - If a ".hero" block exists → insert the search bar before it.
   * - Otherwise → insert it before ".entry-title" (if present).
   *
   * This avoids theme-dependent logic in the PHP layer.
   */
  function placeSearchBars($bars) {
    if (!$bars.length) return;

    if ($(".hero").length) {
      $bars.insertBefore(".hero");
      return;
    }

    // Fallback: some templates may not include an ".entry-title" element.
    if ($(".entry-title").length) {
      $bars.insertBefore(".entry-title");
    }
  }

  $(function () {
    var $beast = $("#searchbar");
    var $info = $("#infosciencebar");

    // Combine both search bars (if present) and insert them.
    // Order matters only if both are present.
    const $bars = $beast.add($info);
    placeSearchBars($bars);

    // BEAST form submission.
    if ($beast.length) {
      $beast.on("submit", "form[name='beast']", function (e) {
        e.preventDefault();
        var query = $("#querytext").val() || "";
        var lang = $beast.data("lang") || "fr";
        trackSearchEvent("beast_box");
        window.open(buildBeastUrl(query, lang));
      });
    }

    // Infoscience form submission.
    if ($info.length) {
      $info.on("submit", "form[name='infoscience']", function (e) {
        e.preventDefault();
        var query = $("#infoscience_querytext").val() || "";
        var configuration = $("#infoscience_configuration").val() || "researchoutputs";
        var lang = $info.data("lang") || "fr";
        trackSearchEvent("infoscience_box", configuration);
        window.open(buildInfoscienceUrl(query, configuration, lang));
      });
    }
  });
})(jQuery);
