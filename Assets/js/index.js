// Everything a page sets up for itself. It runs when a page is first opened and again each time
// the navbar swaps a new page in (see the router at the end of this file).
function initPage() {
  const checkbox = document.querySelector("#check_kottab");
  const sonInput = document.querySelector("#son_name");
  if (checkbox) {
    const toggleSon = () => {
      sonInput.style.display = checkbox.checked ? "block" : "none";
    };
    toggleSon(); // the box may already be ticked when a rejected form is shown again
    checkbox.addEventListener("change", toggleSon);
  }

  // Live search logic
  const input = document.getElementById("searchInput");
  const defaultResults = document.getElementById("defaultResults");
  const resultsDiv = document.getElementById("searchResults");

  if (input && defaultResults && resultsDiv) {
    let timer;
    let request; // the search still running, if any

    // Replace the results with a message, and a link to sign in again if the session ended
    const showProblem = (expired) => {
      const box = document.createElement("div");
      box.className = "alert alert-danger py-2";
      box.setAttribute("role", "alert");
      box.textContent = expired
        ? resultsDiv.dataset.expired
        : resultsDiv.dataset.error;
      if (expired) {
        const link = document.createElement("a");
        link.href = window.location.href; // sends a signed-out visitor to the login page
        link.className = "alert-link ms-2";
        link.textContent = resultsDiv.dataset.login;
        box.append(" ", link);
      }
      resultsDiv.replaceChildren(box);
    };

    const search = async (query) => {
      const current = (request = new AbortController());
      try {
        const res = await fetch(
          `Controller/SearchController.php?search=${encodeURIComponent(query)}`,
          { signal: current.signal },
        );
        if (!res.ok) {
          if (!current.signal.aborted) showProblem(res.status === 401);
          return;
        }
        const html = await res.text();
        if (!current.signal.aborted) resultsDiv.innerHTML = html;
      } catch (err) {
        if (current.signal.aborted) return; // replaced by a newer search
        console.error("Search error:", err);
        showProblem(false);
      }
    };

    input.addEventListener("input", () => {
      const query = input.value.trim();
      clearTimeout(timer);
      request?.abort(); // an older search must not overwrite a newer one

      // If empty → show default results
      if (query === "") {
        defaultResults.style.display = "block";
        resultsDiv.innerHTML = "";
        return;
      }

      // Hide defaults, and shimmer in place of the results until they come
      defaultResults.style.display = "none";
      resultsDiv.replaceChildren(shimmer("search"));
      timer = setTimeout(() => search(query), 200); // wait for a pause in typing
    });

    // Enter would otherwise reload the page and lose the search
    input.form?.addEventListener("submit", (event) => event.preventDefault());
  }

  // Edit support: one form on the page, filled from the record whose button was clicked
  document.querySelectorAll("[data-edit-support]").forEach((button) => {
    button.addEventListener("click", () => {
      const form = document.querySelector("#editRecordModal form");
      const record = JSON.parse(button.dataset.editSupport);
      for (const [name, value] of Object.entries(record)) {
        form.elements[name].value = value;
      }
    });
  });

  // Reopen a form that was just rejected
  const rejected = document.querySelector(".modal[data-reopen]");
  if (rejected) bootstrap.Modal.getOrCreateInstance(rejected).show();

  // Clicking anywhere in a table row opens its link. Ctrl, middle and right clicks on the link still work as usual.
  document.querySelectorAll("tr[data-row-link]").forEach((row) => {
    row.addEventListener("click", (event) => {
      if (event.target.closest("a, button, input, label, .select-cell") || window.getSelection().toString()) return;
      row.querySelector("a").click();
    });
  });

  // Reports page: tick people, then message them
  const messageForm = document.getElementById("messageForm");
  if (messageForm) {
    const boxes = [...messageForm.querySelectorAll("[data-select-one]:not(:disabled)")];
    const all = messageForm.querySelector("[data-select-all]");
    const button = messageForm.querySelector("[data-message-button]");
    const count = messageForm.querySelector("[data-message-count]");
    const update = () => {
      const ticked = boxes.filter((box) => box.checked).length;
      count.textContent = ticked;
      button.disabled = ticked === 0;
      all.checked = ticked > 0 && ticked === boxes.length;
      all.indeterminate = ticked > 0 && ticked < boxes.length;
    };
    all.disabled = boxes.length === 0;
    all.addEventListener("change", () => {
      boxes.forEach((box) => (box.checked = all.checked));
      update();
    });
    boxes.forEach((box) => box.addEventListener("change", update));
    update(); // the browser may keep ticks after going back
  }

  // Message page: one text, a wa.me link per person with their name filled in.
  // wa.me is the app's only way of sending: WhatsApp opens with the text typed in and the user presses send.
  const messageText = document.querySelector("[data-message-text]");
  if (messageText) {
    const draftKey = messageText.dataset.storageKey;
    const preview = document.querySelector("[data-message-preview]");
    const nextButton = document.querySelector("[data-send-next]");
    const sentCount = document.querySelector("[data-sent-count]");
    const totalCount = document.querySelector("[data-total-count]");
    const rows = () => [...document.querySelectorAll("[data-recipient]")];

    const fill = (text, name) => text.replaceAll(/\{name\}|\{الاسم\}/g, name);
    const sendLink = (number, text) => `https://wa.me/${number}?text=${encodeURIComponent(text)}`;

    const refresh = () => {
      const text = messageText.value;
      const empty = text.trim() === "";
      preview.textContent = fill(text, preview.dataset.name);
      rows().forEach((row) => {
        const link = row.querySelector("[data-send-link]");
        link.classList.toggle("disabled", empty);
        link.setAttribute("aria-disabled", empty);
        if (empty) link.removeAttribute("href");
        else link.href = sendLink(row.dataset.number, fill(text, row.dataset.name));
      });
      const left = rows().filter((row) => !row.dataset.sent);
      nextButton.disabled = empty || left.length === 0;
      sentCount.textContent = rows().length - left.length;
      totalCount.textContent = rows().length;
    };

    const markSent = (row) => {
      row.dataset.sent = "1";
      row.querySelector("[data-sent-badge]").classList.remove("d-none");
      row.classList.add("bg-success-subtle");
      refresh();
    };

    document.querySelectorAll("[data-recipient]").forEach((row) => {
      // Runs before the browser follows the link, so the new tab still opens
      row.querySelector("[data-send-link]").addEventListener("click", () => markSent(row));
      row.querySelector("[data-remove]").addEventListener("click", () => {
        row.remove();
        refresh();
      });
    });

    nextButton.addEventListener("click", () => {
      const row = rows().find((r) => !r.dataset.sent);
      if (!row) return;
      window.open(row.querySelector("[data-send-link]").href, "_blank", "noopener");
      markSent(row);
    });

    // Keep the text if the page is reloaded or the user comes back to it
    messageText.value = sessionStorage.getItem(draftKey) ?? "";
    messageText.addEventListener("input", () => {
      sessionStorage.setItem(draftKey, messageText.value);
      refresh();
    });
    refresh();
  }

  // Choosing a support type puts its default amount in the amount box, unless something else was typed there
  document.querySelectorAll("select[data-amount-box]").forEach((select) => {
    const box = document.getElementById(select.dataset.amountBox);
    const defaultOf = () => select.selectedOptions[0]?.dataset.defaultAmount ?? "";
    let previous = defaultOf();
    select.addEventListener("focus", () => (previous = defaultOf())); // the edit form sets the type from code
    select.addEventListener("change", () => {
      if (box.value.trim() === "" || box.value.trim() === previous) box.value = defaultOf();
      previous = defaultOf();
    });
  });

  // Forms without a button: a new choice shows its page at once
  document.querySelectorAll("form[data-submit-on-change]").forEach((form) => {
    form.addEventListener("change", () => form.requestSubmit());
  });

  if (typeof initDonations === "function") initDonations();
}

// Grey shapes that shimmer where data is about to appear. "page" is a page being loaded,
// "statistics" the Statistics page with its charts, "search" the results of a live search.
// They are hidden from screen readers, which hear aria-busy.
function shimmer(kind) {
  const box = document.createElement("div");
  box.className = "shimmer-group";
  box.setAttribute("aria-hidden", "true");
  const cards = '<ul class="person-grid list-unstyled">' +
    '<li class="shimmer-card"><span class="shimmer shimmer-line w-25"></span><span class="shimmer shimmer-line shimmer-title w-75"></span><span class="shimmer shimmer-line w-50"></span><span class="shimmer shimmer-pill"></span></li>'.repeat(6) +
    "</ul>";
  const top = (button) =>
    `<div class="page-header"><span class="shimmer shimmer-heading"></span><span class="shimmer ${button}"></span></div>` +
    '<div class="shimmer-stats">' + '<span class="shimmer shimmer-stat"></span>'.repeat(3) + "</div>" +
    '<span class="shimmer shimmer-bar"></span>';
  // A month chart of bars of different heights, and two cards of lying-down bars
  const monthBars = [55, 80, 65, 95, 75, 40, 60, 85, 70, 90, 50, 65]
    .map((h) => `<span class="shimmer" style="height: ${h}%"></span>`).join("");
  const barList = '<div class="shimmer-card">' + '<span class="shimmer shimmer-title w-50"></span>' +
    [90, 60, 35].map((w) => `<span class="shimmer shimmer-line" style="width: ${w}%"></span>`).join("") + "</div>";
  box.innerHTML = kind === "search" ? cards
    : kind === "statistics"
      ? '<main class="container py-4">' + top("shimmer-filters") +
        '<div class="shimmer-card mb-4"><span class="shimmer shimmer-title w-25"></span>' +
        `<div class="shimmer-month-chart">${monthBars}</div></div>` +
        '<div class="row g-4"><div class="col-lg-6">' + barList + '</div><div class="col-lg-6">' + barList + "</div></div></main>"
      : '<main class="container py-4">' + top("shimmer-button") + cards + "</main>";
  return box;
}

// The shimmer that looks like the page at this address
function shimmerFor(url) {
  return shimmer(new URL(url, location.href).pathname.endsWith("/statistics") ? "statistics" : "page");
}

initPage();

// Navbar routing: the navbar stays on screen and its links load only the page below it.
// The server sends just that page when asked with X-Page-Only, and marks the answer with the same header.
// Anything else (a login page after the session ended, an error, no connection) is opened the normal way.
(() => {
  const menu = document.querySelector(".app-navbar");
  if (!menu || !document.getElementById("page")) return;

  let loading; // the page still loading, if any
  let shown = location.pathname + location.search; // the page on screen; a change of #hash alone is not a new page

  // The menu item of the page, and the language link, which keeps the page and its parameters
  const updateMenu = (current) => {
    menu.querySelectorAll("[data-path]").forEach((link) => {
      const active = link.dataset.path === current;
      link.classList.toggle("active", active);
      if (active) link.setAttribute("aria-current", "page");
      else link.removeAttribute("aria-current");
    });
    menu.querySelectorAll("[data-lang-link]").forEach((link) => {
      const params = new URLSearchParams(location.search);
      params.set("lang", link.dataset.langLink);
      link.href = "?" + params.toString();
    });
  };

  const open = async (url, addToHistory) => {
    loading?.abort();
    const current = (loading = new AbortController());
    const page = document.getElementById("page");
    page.setAttribute("aria-busy", "true");
    page.replaceChildren(shimmerFor(url));
    try {
      const res = await fetch(url, { headers: { "X-Page-Only": "1" }, signal: current.signal });
      if (!res.ok || res.headers.get("X-Page-Only") !== "1") {
        location.assign(res.url || url);
        return;
      }
      const html = await res.text();
      if (current.signal.aborted) return;
      const next = new DOMParser().parseFromString(html, "text/html").getElementById("page");
      if (!next) {
        location.assign(res.url || url);
        return;
      }
      if (addToHistory) history.pushState(null, "", res.url); // the address after any redirect
      else if (res.url !== location.href) history.replaceState(null, "", res.url);
      shown = location.pathname + location.search;
      page.replaceWith(document.adoptNode(next));
      document.title = next.dataset.title;
      updateMenu(next.dataset.nav);
      window.scrollTo(0, 0);
      initPage();
      const heading = next.querySelector("h1"); // screen readers start reading the new page
      if (heading) {
        heading.tabIndex = -1;
        heading.focus({ preventScroll: true });
      }
    } catch (err) {
      if (current.signal.aborted) return; // replaced by a newer page
      console.error("Page load error:", err);
      location.assign(url);
    }
  };

  menu.addEventListener("click", (event) => {
    const link = event.target.closest("a[data-nav-link]");
    // Ctrl, Shift, middle clicks and the like still open a new tab or window
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    if (link.origin !== location.origin) return;
    event.preventDefault();
    bootstrap.Collapse.getInstance(document.getElementById("mainMenu"))?.hide(); // the phone menu closes
    open(link.href, true);
  });

  window.addEventListener("popstate", () => {
    if (location.pathname + location.search === shown) return;
    open(location.href, false);
  });
})();

// Printable downloads (/export?format=print): open the print window, where the browser can save a PDF
document.querySelectorAll("[data-print]").forEach((b) => b.addEventListener("click", () => window.print()));
if (document.body.hasAttribute("data-print-on-load")) {
  window.addEventListener("load", () => window.print());
}
