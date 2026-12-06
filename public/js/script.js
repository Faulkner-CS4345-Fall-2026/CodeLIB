/* ==========================================================================
   CodeLIB - shared site layout
   Builds the header and footer once and injects them into every page.

   Each page just needs:
     <header data-site-header></header>
     ...page content...
     <footer data-site-footer></footer>
     <script src="/js/script.js"></script>

   To add or rename a link, edit NAV_LINKS / FOOTER_LINKS below.

   The last item in the header is "Sign in" or "Sign out". The page asks
   /account/status.php whether this browser is signed in. Until the answer arrives
   it uses what it learned on the previous page, so the menu does not flicker.
   ========================================================================== */

(function () {
  "use strict";

  // "match" lists the folders/pages that should highlight the link.
  const NAV_LINKS = [
    { href: "/search/search.php",         label: "Search",     match: ["/search/"] },
    { href: "/my-entries/my-entries.php", label: "My Entries", match: ["/my-entries/", "/forms/"] },
    { href: "/about.php",                 label: "About",      match: ["/about.php"] }
  ];

  const SIGN_IN  = { href: "/account/sign-in.php", label: "Sign in",  match: ["/account/sign-in.php"] };
  const SIGN_OUT = { href: "/account/logout.php",  label: "Sign out", match: [] };

  const FOOTER_LINKS = [
    { href: "/index.php", label: "Home",  match: ["/index.php"] },
    { href: "/about.php", label: "About", match: ["/about.php"] }
  ];

  // "/" is the home page.
  const currentPath = (location.pathname === "/" ? "/index.php" : location.pathname).toLowerCase();

  function isCurrent(item) {
    return item.match.some(function (part) {
      return part.endsWith("/") ? currentPath.startsWith(part) : currentPath === part;
    });
  }

  function link(item, className) {
    return "<li" + (className ? ' class="' + className + '"' : "") + '><a href="' + item.href + '"' +
           (isCurrent(item) ? ' aria-current="page"' : "") + ">" +
           item.label + "</a></li>";
  }

  // What this browser learned on the previous page (just a display hint, never trusted).
  function readHint() {
    try { return sessionStorage.getItem("codelib-signed-in") === "yes"; } catch (error) { return false; }
  }

  function writeHint(signedIn) {
    try { sessionStorage.setItem("codelib-signed-in", signedIn ? "yes" : "no"); } catch (error) { /* storage unavailable */ }
  }

  let signedIn = readHint();

  function headerHTML() {
    return '<nav aria-label="Main navigation">' +
      "<ul>" +
        '<li><a href="/index.php"' + (isCurrent({ match: ["/index.php"] }) ? ' aria-current="page"' : "") + ">" +
          '<img src="/assets/CodeLIBImage.svg" alt="CodeLIB home">' +
        "</a></li>" +
        NAV_LINKS.map(function (item) { return link(item); }).join("") +
        link(signedIn ? SIGN_OUT : SIGN_IN, "nav-auth") +
      "</ul>" +
    "</nav>";
  }

  function footerHTML() {
    return '<nav aria-label="Footer navigation">' +
      "<ul>" + FOOTER_LINKS.map(function (item) { return link(item); }).join("") + "</ul>" +
    "</nav>" +
    "<p>&copy; " + new Date().getFullYear() + " CodeLIB. All rights reserved.</p>";
  }

  // Swap Sign in <-> Sign out without rebuilding the menu, so a keyboard user's focus stays put.
  function updateAuthLink() {
    const anchor = document.querySelector("header .nav-auth a");
    if (!anchor) { renderHeader(); return; }
    const item = signedIn ? SIGN_OUT : SIGN_IN;
    anchor.setAttribute("href", item.href);
    anchor.textContent = item.label;
    if (isCurrent(item)) { anchor.setAttribute("aria-current", "page"); } else { anchor.removeAttribute("aria-current"); }
  }

  function renderHeader() {
    const header = document.querySelector("header[data-site-header]");
    if (header) header.innerHTML = headerHTML();
  }

  function inject() {
    renderHeader();
    const footer = document.querySelector("footer[data-site-footer]");
    if (footer) footer.innerHTML = footerHTML();
    refreshSignInState();
  }

  // Ask the server who is signed in, and fix the last menu item if the hint was wrong.
  function refreshSignInState() {
    fetch("/account/status.php", { credentials: "same-origin", headers: { Accept: "application/json" } })
      .then(function (response) { return response.ok ? response.json() : null; })
      .then(function (data) {
        if (!data) return;
        const nowSignedIn = data.signedIn === true;
        writeHint(nowSignedIn);
        if (nowSignedIn !== signedIn) {
          signedIn = nowSignedIn;
          updateAuthLink();
        }
      })
      .catch(function () { /* offline or no PHP: keep the menu as it is */ });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", inject);
  } else {
    inject();
  }
})();
