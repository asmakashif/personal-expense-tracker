(() => {
  const body = document.getElementById("expenses-body");
  if (!body) return;
  const search = document.getElementById("expense-search");
  const category = document.getElementById("category-filter");
  const month = document.getElementById("month-filter");
  const sort = document.getElementById("sort-filter");
  const dialog = document.getElementById("expense-dialog");
  const form = document.getElementById("expense-form");
  const formMessage = document.getElementById("expense-form-message");
  const pageSize = 10;
  let currentPage = 1;
  let currentTotal = 0;
  let debounceTimer;
  let requestSequence = 0;

  function showLoading() {
    body.innerHTML = '<tr><td colspan="6"><div class="loading-state"><span class="spinner"></span> Loading expenses…</div></td></tr>';
  }

  function renderRows(items) {
    if (!items.length) {
      body.innerHTML = '<tr><td colspan="6"><div class="empty-state"><i class="fa-regular fa-folder-open"></i><strong>No matching expenses</strong><span>Add an expense or adjust your search filters.</span></div></td></tr>';
      return;
    }
    body.innerHTML = items.map((item) => `
      <tr>
        <td><div class="table-expense"><span class="category-icon ${item.category.toLowerCase()}"><i class="fa-solid ${window.PET.categoryIcon(item.category)}"></i></span><span class="table-expense-copy"><strong>${window.PET.escapeHtml(item.title)}</strong>${item.description ? `<small>${window.PET.escapeHtml(item.description)}</small>` : ""}</span></div></td>
        <td><span class="category-pill">${window.PET.escapeHtml(item.category)}</span></td>
        <td>${window.PET.dateLabel(item.expense_date)}</td>
        <td>${window.PET.escapeHtml(item.payment_method)}</td>
        <td class="table-amount">${window.PET.money(item.amount)}</td>
        <td><div class="row-actions"><button class="icon-button edit-action" type="button" aria-label="Edit ${window.PET.escapeHtml(item.title)}" data-action="edit" data-id="${item.id}"><i class="fa-regular fa-pen-to-square"></i></button><button class="icon-button delete-action" type="button" aria-label="Delete ${window.PET.escapeHtml(item.title)}" data-action="delete" data-id="${item.id}"><i class="fa-regular fa-trash-can"></i></button></div></td>
      </tr>`).join("");
  }

  function renderPagination(page, total) {
    const pages = Math.ceil(total / pageSize);
    const pagination = document.getElementById("pagination");
    if (pages <= 1) {
      pagination.innerHTML = "";
      return;
    }
    pagination.innerHTML = `<button type="button" data-page="${page - 1}" aria-label="Previous page" ${page <= 1 ? "disabled" : ""}><i class="fa-solid fa-chevron-left"></i></button><span>Page ${page} of ${pages}</span><button type="button" data-page="${page + 1}" aria-label="Next page" ${page >= pages ? "disabled" : ""}><i class="fa-solid fa-chevron-right"></i></button>`;
  }

  async function loadExpenses() {
    const requestId = ++requestSequence;
    showLoading();
    const [sortField, direction] = sort.value.split(":");
    const params = new URLSearchParams({ page: String(currentPage), search: search.value.trim(), category: category.value, sort: sortField, direction });
    if (month.value) params.set("month", month.value);
    try {
      const data = await window.PET.api(`api/expenses.php?${params}`);
      if (requestId !== requestSequence) return;
      currentTotal = data.total;
      const lastPage = Math.max(1, Math.ceil(currentTotal / pageSize));
      if (currentPage > lastPage) {
        currentPage = lastPage;
        loadExpenses();
        return;
      }
      renderRows(data.items);
      const start = currentTotal === 0 ? 0 : (data.page - 1) * pageSize + 1;
      const end = Math.min(data.page * pageSize, currentTotal);
      document.getElementById("results-count").textContent = currentTotal ? `Showing ${start}–${end} of ${currentTotal} expenses` : "No expenses found";
      renderPagination(data.page, currentTotal);
    } catch (error) {
      if (requestId !== requestSequence) return;
      body.innerHTML = `<tr><td colspan="6"><div class="error-state"><i class="fa-solid fa-circle-exclamation"></i> ${window.PET.escapeHtml(error.message)}</div></td></tr>`;
      window.PET.toast(error.message, "error");
    }
  }

  function resetForm(item = null) {
    form.reset();
    form.elements.id.value = item?.id || "";
    form.elements.title.value = item?.title || "";
    form.elements.amount.value = item?.amount || "";
    form.elements.category.value = item?.category || "";
    const localDate = new Date();
    const today = `${localDate.getFullYear()}-${String(localDate.getMonth() + 1).padStart(2, "0")}-${String(localDate.getDate()).padStart(2, "0")}`;
    form.elements.expenseDate.value = item?.expense_date || today;
    form.elements.paymentMethod.value = item?.payment_method || "";
    form.elements.description.value = item?.description || "";
    formMessage.textContent = "";
    document.getElementById("expense-dialog-title").textContent = item ? "Edit expense" : "Add expense";
    document.getElementById("save-expense").innerHTML = item ? '<i class="fa-solid fa-check"></i> Save changes' : '<i class="fa-solid fa-check"></i> Save expense';
  }

  function openDialog(item = null) {
    resetForm(item);
    if (typeof dialog.showModal === "function") dialog.showModal();
    else dialog.setAttribute("open", "");
    form.elements.title.focus();
  }

  function closeDialog() {
    if (typeof dialog.close === "function") dialog.close();
    else dialog.removeAttribute("open");
  }

  document.getElementById("add-expense").addEventListener("click", () => openDialog());
  document.getElementById("close-expense-dialog").addEventListener("click", closeDialog);
  document.getElementById("cancel-expense").addEventListener("click", closeDialog);
  dialog.addEventListener("click", (event) => { if (event.target === dialog) closeDialog(); });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    formMessage.textContent = "";
    if (!form.reportValidity()) return;
    const values = Object.fromEntries(new FormData(form).entries());
    const isEdit = Boolean(values.id);
    const button = document.getElementById("save-expense");
    button.disabled = true;
    try {
      await window.PET.api("api/expenses.php", { method: isEdit ? "PUT" : "POST", body: JSON.stringify(values) });
      closeDialog();
      window.PET.toast(isEdit ? "Expense updated." : "Expense added.");
      await loadExpenses();
    } catch (error) {
      formMessage.textContent = error.message;
    } finally {
      button.disabled = false;
    }
  });

  body.addEventListener("click", async (event) => {
    const button = event.target.closest("button[data-action]");
    if (!button) return;
    const id = button.dataset.id;
    if (button.dataset.action === "edit") {
      try {
        const result = await window.PET.api(`api/expenses.php?id=${encodeURIComponent(id)}`);
        openDialog(result.item);
      } catch (error) {
        window.PET.toast(error.message, "error");
      }
      return;
    }
    const row = button.closest("tr");
    const title = row.querySelector(".table-expense-copy strong").textContent;
    if (!window.confirm(`Delete “${title}”? This cannot be undone.`)) return;
    button.disabled = true;
    try {
      await window.PET.api(`api/expenses.php?id=${encodeURIComponent(id)}`, { method: "DELETE" });
      window.PET.toast("Expense deleted.");
      await loadExpenses();
    } catch (error) {
      button.disabled = false;
      window.PET.toast(error.message, "error");
    }
  });

  document.getElementById("pagination").addEventListener("click", (event) => {
    const button = event.target.closest("button[data-page]");
    if (!button || button.disabled) return;
    currentPage = Number(button.dataset.page);
    loadExpenses();
  });

  function resetAndLoad() {
    currentPage = 1;
    loadExpenses();
  }
  search.addEventListener("input", () => {
    window.clearTimeout(debounceTimer);
    debounceTimer = window.setTimeout(resetAndLoad, 250);
  });
  [category, month, sort].forEach((element) => element.addEventListener("change", resetAndLoad));
  loadExpenses();
})();
