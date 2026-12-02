/* ==========================================================================
   CodeLIB - My Entries pages (my-entries.php, entry-form.php, entry-delete.php)

   Everything here is a convenience. The pages work without JavaScript; the
   filter box and the copy button simply stay hidden.
   ========================================================================== */

(function () {
  "use strict";

  /* ---- Sidebar: filter the snippet list as you type ---- */
  const filterGroup = document.querySelector("[data-filter]");

  if (filterGroup) {
    const input      = filterGroup.querySelector("input");
    const items      = Array.from(document.querySelectorAll(".snippet-list li"));
    const emptyNote  = document.querySelector("[data-filter-empty]");
    const liveStatus = document.querySelector("[data-filter-status]");

    filterGroup.hidden = false;

    input.addEventListener("input", function () {
      const words = input.value.toLowerCase().split(/\s+/).filter(Boolean);
      let shown = 0;

      items.forEach(function (item) {
        const text  = (item.dataset.search || "").toLowerCase();
        const match = words.every(function (word) { return text.includes(word); });
        item.hidden = !match;
        if (match) shown++;
      });

      emptyNote.hidden = shown !== 0;
      liveStatus.textContent = words.length
        ? shown + (shown === 1 ? " snippet shown" : " snippets shown")
        : "";
    });
  }

  /* ---- Snippet page: copy the code ---- */
  const copyButton = document.querySelector("[data-copy-code]");
  const codeBlock  = document.querySelector("[data-entry-code]");
  const copyNote   = document.querySelector("[data-copy-status]");

  if (copyButton && codeBlock && copyNote) {
    copyButton.hidden = false;

    copyButton.addEventListener("click", async function () {
      try {
        await navigator.clipboard.writeText(codeBlock.textContent);
        copyNote.textContent = "Copied to clipboard.";
      } catch (error) {
        copyNote.textContent = "Copy failed. Select the code and copy it manually.";
      }
      setTimeout(function () { copyNote.textContent = ""; }, 3000);
    });
  }

  /* ---- Form pages: move keyboard focus to the error list after a failed save ---- */
  const errorSummary = document.querySelector("[data-error-summary]");
  if (errorSummary) {
    errorSummary.focus();
  }
})();
