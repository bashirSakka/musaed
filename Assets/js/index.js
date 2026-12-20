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
  input.addEventListener("input", () => {
    const query = input.value.trim();

    // If empty → show default results
    if (query === "") {
      defaultResults.style.display = "block";
      resultsDiv.innerHTML = "";
      return;
    }

    // Hide defaults
    defaultResults.style.display = "none";

    fetch(
      `Controller/SearchController.php?search=${encodeURIComponent(query)}`,
    )
      .then((res) => res.text())
      .then((html) => {
        resultsDiv.innerHTML = html;
      })
      .catch((err) => {
        console.error("Search error:", err);
      });
  });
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
