"use strict";

/*
 * AI Map Generator bridge for Azgaar's Fantasy Map Generator (vendored, v1.99).
 *
 * This file is NOT part of upstream FMG. It reads a "map spec" produced by an
 * LLM (heightmap template in Azgaar's native DSL + generation options) that the
 * parent PHP page stores in sessionStorage, and configures FMG so that its
 * regular boot-time generation renders exactly that world.
 *
 * It runs as the last `defer` script, i.e. after every FMG module has loaded
 * and the DOM is fully parsed, but before `DOMContentLoaded` triggers the
 * boot generation in main.js. Because generate() -> randomizeOptions() honours
 * per-option "locks", locking the options we set prevents them from being
 * randomized, so the very first (and only) generation uses our spec.
 */
(function applyAiMapSpec() {
  const SPEC_KEY = "aiMapSpec";

  let spec = null;
  try {
    const raw = sessionStorage.getItem(SPEC_KEY);
    if (raw) spec = JSON.parse(raw);
  } catch (err) {
    console.error("[ai-map] could not read spec from sessionStorage:", err);
  }
  if (!spec || typeof spec !== "object") return; // no spec -> plain FMG behaviour

  try {
    // 1) Register the AI-produced heightmap template as a selectable template.
    if (typeof heightmapTemplates === "object" && typeof spec.template === "string" && spec.template.trim()) {
      heightmapTemplates.customAI = {name: "Custom (AI)", template: spec.template.trim(), probability: 0};
      applyOption(byId("templateInput"), "customAI", "Custom (AI)");
      lock("template");
    }

    const opts = spec.options && typeof spec.options === "object" ? spec.options : {};

    // 2) Lock the numeric generation options so randomizeOptions() keeps them.
    const setLocked = (id, value) => {
      if (value === undefined || value === null || value === "") return;
      const input = byId(id + "Input");
      const output = byId(id + "Output");
      if (input) input.value = value;
      if (output) output.value = value;
      lock(id);
    };

    setLocked("regions", opts.states); // FMG "regions" == number of states
    setLocked("cultures", opts.cultures);
    setLocked("religions", opts.religions);
    setLocked("provinces", opts.provinces);

    // 3) Force the world name.
    if (typeof spec.name === "string" && spec.name.trim()) {
      const mapNameEl = byId("mapName");
      if (mapNameEl) mapNameEl.value = spec.name.trim();
      lock("mapName");
    }

    console.info("[ai-map] spec applied:", spec.name || "(unnamed)");
  } catch (err) {
    console.error("[ai-map] failed to apply spec:", err);
  }

  // 4) Clean up the embedded view: close the intro/changelog dialogs FMG opens
  //    on first visit or version change (the changelog is shown ~6s after load),
  //    since this runs inside an iframe. Prevent it from re-appearing too.
  const closeDialogs = () => {
    try {
      if (window.jQuery) {
        jQuery(".ui-dialog-content").each(function () {
          const $el = jQuery(this);
          if ($el.dialog("instance") && $el.dialog("isOpen")) $el.dialog("close");
        });
      }
    } catch (err) {
      /* non-fatal */
    }
  };

  window.addEventListener("load", () => {
    // Mark this FMG version as seen so the update window stops scheduling itself.
    try {
      if (typeof version !== "undefined") localStorage.setItem("version", version);
    } catch (err) {
      /* ignore */
    }

    // Poll-close dialogs across the first ~9s to catch the delayed changelog.
    let ticks = 0;
    const timer = setInterval(() => {
      closeDialogs();
      if (++ticks >= 9) clearInterval(timer);
    }, 1000);

    // Notify the parent page that the map finished rendering.
    setTimeout(() => {
      try {
        if (window.parent && window.parent !== window) {
          window.parent.postMessage({type: "ai-map-ready", name: spec.name || null}, "*");
        }
      } catch (err) {
        /* cross-origin: ignore */
      }
    }, 2000);
  });
})();
