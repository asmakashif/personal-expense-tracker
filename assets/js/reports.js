(() => {
  const monthInput = document.getElementById("report-month");
  if (!monthInput) return;
  const now = new Date();
  monthInput.value = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}`;
  let categoryChart;
  let trendChart;
  const colors = ["#5d9c79", "#607f9c", "#d4a052", "#8a7ca6"];

  function renderCategoryChart(categories) {
    const context = document.getElementById("category-chart");
    const labels = categories.map((item) => item.category);
    const values = categories.map((item) => Number(item.total));
    if (categoryChart) categoryChart.destroy();
    categoryChart = new Chart(context, {
      type: "doughnut",
      data: { labels, datasets: [{ data: values, backgroundColor: colors, borderColor: "#fff", borderWidth: 4, hoverOffset: 5 }] },
      options: {
        responsive: true, maintainAspectRatio: false, cutout: "72%",
        plugins: {
          legend: { display: false },
          tooltip: { callbacks: { label: (context) => ` ${context.label}: ${window.PET.money(context.raw)}` } },
        },
      },
    });
    document.getElementById("category-legend").innerHTML = categories.length
      ? categories.map((item, index) => `<div class="legend-item"><span class="legend-dot" style="background:${colors[index % colors.length]}"></span><span>${window.PET.escapeHtml(item.category)}</span><strong>${window.PET.money(item.total)}</strong></div>`).join("")
      : '<div class="empty-state">No category spending recorded for this month.</div>';
  }

  function renderTrend(rows) {
    const canvas = document.getElementById("report-trend-chart");
    if (trendChart) trendChart.destroy();
    trendChart = new Chart(canvas, {
      type: "line",
      data: {
        labels: rows.map((row) => window.PET.monthLabel(row.month, { month: "short" })),
        datasets: [{
          data: rows.map((row) => Number(row.total)), borderColor: "#428263", backgroundColor: "rgba(91, 157, 119, .12)",
          fill: true, tension: .35, pointRadius: 3, pointHoverRadius: 5, pointBackgroundColor: "#fff", pointBorderWidth: 2, pointBorderColor: "#428263",
        }],
      },
      options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: (context) => ` ${window.PET.money(context.raw)}` } } },
        scales: {
          x: { grid: { display: false }, border: { display: false }, ticks: { color: "#8d98a5", font: { family: "DM Sans", size: 9 } } },
          y: { beginAtZero: true, border: { display: false, dash: [3, 4] }, grid: { color: "#edf0f3" }, ticks: { color: "#9aa4b0", font: { family: "DM Sans", size: 9 }, callback: (value) => `₹${Number(value).toLocaleString("en-IN")}` } },
        },
      },
    });
  }

  function renderDetails(categories) {
    const container = document.getElementById("category-details");
    if (!categories.length) {
      container.innerHTML = '<div class="empty-state"><i class="fa-regular fa-folder-open"></i><strong>No spending this month</strong><span>Your category breakdown will appear once you add expenses.</span></div>';
      return;
    }
    const max = Math.max(...categories.map((item) => Number(item.total)));
    container.innerHTML = categories.map((item) => `
      <div class="category-detail">
        <span>${window.PET.escapeHtml(item.category)}</span>
        <span class="detail-bar-track"><span class="detail-bar" style="display:block;width:${Math.max(3, (Number(item.total) / max) * 100)}%"></span></span>
        <strong>${window.PET.money(item.total)}</strong>
        <span>${item.count} ${item.count === 1 ? "expense" : "expenses"}</span>
      </div>`).join("");
  }

  async function loadReport() {
    const month = monthInput.value;
    if (!month) return;
    try {
      const data = await window.PET.api(`api/reports.php?month=${encodeURIComponent(month)}`);
      document.getElementById("report-total").textContent = window.PET.money(data.total);
      document.getElementById("report-count").textContent = Number(data.transactionCount).toLocaleString("en-IN");
      document.getElementById("report-category").textContent = data.highestCategory || "—";
      document.getElementById("report-average").textContent = window.PET.money(data.averageDaily);
      document.getElementById("report-month-label").textContent = window.PET.monthLabel(month);
      if (data.previousMonthTotal === 0 && data.total === 0) {
        document.getElementById("comparison-text").textContent = "No spending recorded this month or last month.";
      } else if (data.previousMonthTotal === 0) {
        document.getElementById("comparison-text").textContent = `You spent ${window.PET.money(data.total)} this month. There was no spending recorded last month.`;
      } else {
        const direction = data.total > data.previousMonthTotal ? "more" : data.total < data.previousMonthTotal ? "less" : "the same";
        const percent = Math.abs(data.changePercent).toFixed(1);
        document.getElementById("comparison-text").textContent = `You spent ${window.PET.money(data.total)} this month — ${direction} than last month (${window.PET.money(data.previousMonthTotal)}), a ${percent}% change.`;
      }
      renderCategoryChart(data.categories);
      renderTrend(data.monthlyTrend);
      renderDetails(data.categories);
    } catch (error) {
      document.getElementById("category-details").innerHTML = `<div class="error-state">${window.PET.escapeHtml(error.message)}</div>`;
      window.PET.toast(error.message, "error");
    }
  }

  monthInput.addEventListener("change", loadReport);
  document.getElementById("export-report").addEventListener("click", () => {
    location.href = `api/reports.php?format=csv&month=${encodeURIComponent(monthInput.value)}`;
  });
  document.getElementById("print-report").addEventListener("click", () => window.print());
  loadReport();
})();
