// Donations page. The modal reopening after a rejected form is handled in index.js.
// index.js runs this each time a page is shown, also after the navbar swaps one in.
function initDonations() {
  // Record donations: one line per donor, more added from the template
  const lines = document.querySelector("[data-donation-lines]");
  if (lines) {
    const template = document.querySelector("[data-line-template]");
    let next = lines.querySelectorAll("[data-donation-line]").length;

    const addLine = () => {
      const html = template.innerHTML.replaceAll("__i__", String(next++));
      lines.insertAdjacentHTML("beforeend", html);
      const added = lines.lastElementChild;
      // The new line starts with the type of the line above, which is usually the same
      const previous = added.previousElementSibling;
      if (previous) {
        added.querySelector('[name$="[support_id]"]').value = previous.querySelector('[name$="[support_id]"]').value;
      }
      added.querySelector('[name$="[donor]"]').focus();
    };

    document.querySelector("[data-add-line]").addEventListener("click", addLine);
    lines.addEventListener("click", (event) => {
      const remove = event.target.closest("[data-remove-line]");
      if (remove) remove.closest("[data-donation-line]").remove();
    });
}

  // Edit donation: one form on the page, filled from the donation whose button was clicked
  document.querySelectorAll("[data-edit-donation]").forEach((button) => {
    button.addEventListener("click", () => {
      const form = document.querySelector("#editDonationModal form");
      const donation = JSON.parse(button.dataset.editDonation);
      for (const [name, value] of Object.entries(donation)) {
        form.elements[name].value = value;
      }
    });
  });
}
