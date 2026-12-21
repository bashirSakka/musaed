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

    // Hide defaults
    defaultResults.style.display = "none";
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
window.addEventListener("load", () => {
  const rejected = document.querySelector(".modal[data-reopen]");
  if (rejected) bootstrap.Modal.getOrCreateInstance(rejected).show();
});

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

// Printable downloads (/export?format=print): open the print window, where the browser can save a PDF
document.querySelectorAll("[data-print]").forEach((b) => b.addEventListener("click", () => window.print()));
if (document.body.hasAttribute("data-print-on-load")) {
  window.addEventListener("load", () => window.print());
}
