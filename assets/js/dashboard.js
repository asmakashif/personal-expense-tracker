(() => {
  const monthInput = document.getElementById("dashboard-month");
  const yearSelect = document.getElementById("chart-year");
  if (!monthInput || !yearSelect) return;

  const now = new Date();
  const currentMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}`;
  monthInput.value = currentMonth;
  for (let year = now.getFullYear() + 1; year >= 2000; year -= 1) {
    const option = document.createElement("option");
    option.value = String(year);
    option.textContent = String(year);
    yearSelect.append(option);
  }
  yearSelect.value = String(now.getFullYear());

  let chart;
  let loadSequence = 0;
  const alertBox = document.getElementById("budget-alert");
  const recent = document.getElementById("recent-transactions");
  const chartColors = ["#4c7396", "#6db38b", "#d9a14c", "#8195b4", "#55948b", "#c98769", "#7382a8", "#87aa83", "#cbab68", "#697b92", "#69a99b", "#a68bb1"];

  function renderRecent(items) {
    if (!items.length) {
      recent.innerHTML = '<div class="empty-state"><i class="fa-regular fa-face-smile"></i><strong>No transactions yet</strong><span>Your latest expenses will show up here.</span></div>';
      return;
    }
    recent.innerHTML = items.map((item) => `
      <div class="recent-item">
        <span class="category-icon ${item.category.toLowerCase()}"><i class="fa-solid ${window.PET.categoryIcon(item.category)}"></i></span>
        <span class="recent-copy"><strong>${window.PET.escapeHtml(item.title)}</strong><small>${window.PET.escapeHtml(item.category)} · ${window.PET.dateLabel(item.expense_date, { day: "numeric", month: "short" })}</small></span>
        <span class="recent-amount">${window.PET.money(item.amount)}</span>
      </div>`).join("");
  }

  function renderChart(rows) {
    const canvas = document.getElementById("spending-chart");
    const labels = rows.map((row) => window.PET.monthLabel(row.month, { month: "short" }));
    const values = rows.map((row) => Number(row.total));
    if (chart) chart.destroy();
    chart = new Chart(canvas, {
      type: "bar",
      data: { labels, datasets: [{ data: values, backgroundColor: chartColors, borderRadius: 5, maxBarThickness: 30, borderSkipped: false }] },
      options: {
        responsive: true, maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: { callbacks: { label: (context) => ` ${window.PET.money(context.raw)}` } },
        },
        scales: {
          x: { grid: { display: false }, border: { display: false }, ticks: { color: "#8d98a5", font: { family: "DM Sans", size: 10 } } },
          y: { beginAtZero: true, border: { display: false, dash: [3, 4] }, grid: { color: "#edf0f3" }, ticks: { color: "#9aa4b0", font: { family: "DM Sans", size: 9 }, callback: (value) => `₹${Number(value).toLocaleString("en-IN")}` } },
        },
      },
    });
  }

  async function loadDashboard() {
    if (!monthInput.value) return;
    const requestId = ++loadSequence;
    const [year, monthNumber] = monthInput.value.split("-");
    const selectedYear = yearSelect.value || year;
    try {
      const data = await window.PET.api(`api/dashboard.php?month=${encodeURIComponent(monthInput.value)}&year=${encodeURIComponent(selectedYear)}`);
      if (requestId !== loadSequence) return;
      const summary = data.summary;
      document.getElementById("total-expenses").textContent = window.PET.money(summary.monthTotal);
      document.getElementById("monthly-budget").textContent = summary.budgetTotal > 0 ? window.PET.money(summary.budgetTotal) : "Not set";
      document.getElementById("remaining-budget").textContent = summary.budgetTotal > 0 ? window.PET.money(summary.remainingBudget) : "—";
      document.getElementById("transaction-count").textContent = Number(summary.monthCount).toLocaleString("en-IN");
      document.getElementById("expense-period").textContent = window.PET.monthLabel(monthInput.value);
      document.getElementById("budget-hint").textContent = summary.budgetTotal > 0 ? "Your planned monthly limit" : "Set a budget to stay on track";
      document.getElementById("remaining-hint").textContent = summary.remainingBudget < 0 ? "You’re over this month’s budget" : "Budget less your spending";
      renderRecent(data.recentExpenses);
      renderChart(data.monthlyTrend);
      alertBox.className = "budget-alert hidden";
      if (summary.budgetTotal > 0 && summary.budgetUtilization >= 100) {
        alertBox.className = "budget-alert over";
        alertBox.textContent = `You’ve spent ${Math.round(summary.budgetUtilization)}% of your ${window.PET.monthLabel(monthInput.value)} budget. You’re over the limit.`;
      } else if (summary.budgetTotal > 0 && summary.budgetUtilization >= 80) {
        alertBox.className = "budget-alert";
        alertBox.textContent = `You’ve used ${Math.round(summary.budgetUtilization)}% of your ${window.PET.monthLabel(monthInput.value)} budget.`;
      }
    } catch (error) {
      recent.innerHTML = `<div class="error-state"><i class="fa-solid fa-circle-exclamation"></i> ${window.PET.escapeHtml(error.message)}</div>`;
      window.PET.toast(error.message, "error");
    }
  }

  monthInput.addEventListener("change", () => {
    const year = monthInput.value.slice(0, 4);
    if ([...yearSelect.options].some((option) => option.value === year)) yearSelect.value = year;
    loadDashboard();
  });
  yearSelect.addEventListener("change", loadDashboard);
  loadDashboard();
})();
