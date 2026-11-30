/* ==========================================================================
   CodeLIB - shared site layout
   Builds the header and footer once and injects them into every page.

   Each page just needs:
     <header data-site-header></header>
     ...page content...
     <footer data-site-footer></footer>
     <script src="script.js"></script>

   To add or rename a link, edit NAV_LINKS / FOOTER_LINKS below.
   ========================================================================== */

(function () {
  "use strict";

  const NAV_LINKS = [
    { href: "search.html",     label: "Search" },
    { href: "my-entries.html", label: "My Entries" },
    { href: "about.html",      label: "About" },
    { href: "SignIn.html",     label: "Account" }
  ];

  const FOOTER_LINKS = [
    { href: "index.html", label: "Home" },
    { href: "about.html", label: "About" }
  ];

  // File name of the page being viewed ("/" and "" both mean the home page).
  const currentPage = (location.pathname.split("/").pop() || "index.html").toLowerCase();

  function link(item) {
    const isCurrent = item.href.toLowerCase() === currentPage;
    return '<li><a href="' + item.href + '"' +
           (isCurrent ? ' aria-current="page"' : "") + ">" +
           item.label + "</a></li>";
  }

  const homeCurrent = currentPage === "index.html" ? ' aria-current="page"' : "";

  const headerHTML =
    '<nav aria-label="Main navigation">' +
      "<ul>" +
        '<li><a href="index.html"' + homeCurrent + '>' +
          '<img src="Assets/CodeLIBImage.svg" alt="CodeLIB home">' +
        "</a></li>" +
        NAV_LINKS.map(link).join("") +
      "</ul>" +
    "</nav>";

  const footerHTML =
    '<nav aria-label="Footer navigation">' +
      "<ul>" + FOOTER_LINKS.map(link).join("") + "</ul>" +
    "</nav>" +
    "<p>&copy; " + new Date().getFullYear() + " CodeLIB. All rights reserved.</p>";

  function inject() {
    const header = document.querySelector("header[data-site-header]");
    const footer = document.querySelector("footer[data-site-footer]");
    if (header) header.innerHTML = headerHTML;
    if (footer) footer.innerHTML = footerHTML;
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", inject);
  } else {
    inject();
  }
})();
