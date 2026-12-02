/* ==========================================================================
   CodeLIB - home page
   Loads the "snippet of the day" from api/snippet-of-the-day.php and shows it.
   If the request fails (for example the page is opened without PHP), the
   section simply stays hidden and the rest of the page works as normal.
   ========================================================================== */

(function () {
  "use strict";

  const section = document.querySelector("[data-snippet]");
  if (!section) return;

  const titleEl    = section.querySelector("[data-snippet-title]");
  const langEl     = section.querySelector("[data-snippet-language]");
  const descEl     = section.querySelector("[data-snippet-description]");
  const codeEl     = section.querySelector("[data-snippet-code]");
  const copyBtn    = section.querySelector("[data-snippet-copy]");
  const statusEl   = section.querySelector("[data-snippet-status]");

  async function loadSnippet() {
    try {
      const response = await fetch("/api/snippet-of-the-day.php", { headers: { Accept: "application/json" } });
      if (!response.ok) throw new Error("HTTP " + response.status);

      const snippet = await response.json();
      if (!snippet.title || !snippet.code) throw new Error("Unexpected response");

      // textContent (not innerHTML) so snippet code is never treated as markup.
      titleEl.textContent = snippet.title;
      langEl.textContent  = snippet.language || "";
      descEl.textContent  = snippet.description || "";
      codeEl.textContent  = snippet.code;

      section.hidden = false;
    } catch (error) {
      console.warn("Snippet of the day unavailable:", error);
    }
  }

  async function copySnippet() {
    try {
      await navigator.clipboard.writeText(codeEl.textContent);
      statusEl.textContent = "Copied to clipboard.";
    } catch (error) {
      statusEl.textContent = "Copy failed. Select the code and copy it manually.";
    }
    setTimeout(function () { statusEl.textContent = ""; }, 3000);
  }

  copyBtn.addEventListener("click", copySnippet);
  loadSnippet();
})();
