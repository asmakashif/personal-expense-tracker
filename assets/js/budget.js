(() => {
  const form = document.getElementById("budget-form");
  if (!form) return;
  const monthInput = document.getElementById("budget-month");
  const amountInput = document.getElementById("budget-amount");
  const message = document.getElementById("budget-form-message");
  const statusBox = document.getElementById("budget-status");
  const deleteButton = document.getElementById("delete-budget");
  const now = new Date();
  monthInput.value = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}`;

  async function loadBudget() {
    if (!monthInput.value) return;
    message.textContent = "";
    try {
      const data = await window.PET.api(`api/budgets.php?month=${encodeURIComponent(monthInput.value)}`);
      amountInput.value = data.amount > 0 ? data.amount : "";
      document.getElementById("budget-percent").textContent = data.amount > 0 ? `${Math.round(data.utilization)}%` : "—";
      document.getElementById("budget-spent").textContent = `Spent ${window.PET.money(data.spent)}`;
      document.getElementById("budget-remaining").textContent = data.amount > 0
        ? `${window.PET.money(Math.max(data.remaining, 0))} remaining`
        : "Set a budget to track the rest";
      const bar = document.getElementById("budget-progress");
      bar.style.width = `${Math.min(data.utilization, 100)}%`;
      bar.className = `progress-fill${data.status === "over" ? " over" : data.status === "warning" ? " warning" : ""}`;
      statusBox.className = `budget-status${data.status === "over" ? " over" : data.status === "warning" ? " warning" : ""}${data.amount > 0 ? "" : " hidden"}`;
      if (data.amount > 0 && data.status === "over") statusBox.textContent = `You’re over budget by ${window.PET.money(data.spent - data.amount)}. Consider reviewing your spending for this month.`;
      else if (data.amount > 0 && data.status === "warning") statusBox.textContent = `You’ve used ${Math.round(data.utilization)}% of your budget. You’re getting close to your limit.`;
      else if (data.amount > 0) statusBox.textContent = `You’re on track, with ${window.PET.money(data.remaining)} left in your budget.`;
      deleteButton.classList.toggle("hidden", data.amount <= 0);
    } catch (error) {
      window.PET.toast(error.message, "error");
    }
  }

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    message.textContent = "";
    if (!form.reportValidity()) return;
    const button = document.getElementById("save-budget");
    button.disabled = true;
    try {
      await window.PET.api("api/budgets.php", {
        method: "POST",
        body: JSON.stringify({ month: monthInput.value, amount: amountInput.value }),
      });
      window.PET.toast("Monthly budget saved.");
      await loadBudget();
    } catch (error) {
      message.textContent = error.message;
    } finally {
      button.disabled = false;
    }
  });

  deleteButton.addEventListener("click", async () => {
    if (!window.confirm(`Remove the budget for ${window.PET.monthLabel(monthInput.value)}?`)) return;
    try {
      await window.PET.api(`api/budgets.php?month=${encodeURIComponent(monthInput.value)}`, { method: "DELETE" });
      window.PET.toast("Monthly budget removed.");
      await loadBudget();
    } catch (error) {
      window.PET.toast(error.message, "error");
    }
  });

  monthInput.addEventListener("change", loadBudget);
  loadBudget();
})();
