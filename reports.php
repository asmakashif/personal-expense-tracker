<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/page.php';
$user = require_page_user();
render_app_start('Reports', 'reports', $user, 'reports.js');
?>
<div class="page-toolbar">
  <p class="page-intro">A thoughtful look at where your money went.</p>
  <div class="toolbar-actions"><label class="period-control"><i class="fa-regular fa-calendar"></i><span class="visually-hidden">Select report month</span><input type="month" id="report-month"></label><button type="button" class="button button-secondary" id="export-report"><i class="fa-solid fa-download"></i> Export CSV</button><button type="button" class="button button-secondary print-button" id="print-report"><i class="fa-solid fa-print"></i><span>Print</span></button></div>
</div>
<section class="summary-grid report-summary">
  <article class="summary-card"><div class="summary-top"><span class="summary-icon icon-navy"><i class="fa-solid fa-arrow-trend-down"></i></span><span class="summary-label">Total spending</span></div><strong class="summary-value" id="report-total">—</strong><span class="summary-hint" id="report-month-label">Selected month</span></article>
  <article class="summary-card"><div class="summary-top"><span class="summary-icon icon-blue"><i class="fa-solid fa-receipt"></i></span><span class="summary-label">Transactions</span></div><strong class="summary-value" id="report-count">—</strong><span class="summary-hint">For this month</span></article>
  <article class="summary-card"><div class="summary-top"><span class="summary-icon icon-green"><i class="fa-solid fa-ranking-star"></i></span><span class="summary-label">Top category</span></div><strong class="summary-value summary-value-text" id="report-category">—</strong><span class="summary-hint">By total spending</span></article>
  <article class="summary-card"><div class="summary-top"><span class="summary-icon icon-sand"><i class="fa-regular fa-calendar"></i></span><span class="summary-label">Average per day</span></div><strong class="summary-value" id="report-average">—</strong><span class="summary-hint">Monthly average</span></article>
</section>
<section class="report-grid">
  <article class="panel report-chart-panel"><div class="panel-heading"><div><span class="eyebrow">CATEGORY BREAKDOWN</span><h2>Where it went</h2></div></div><div class="chart-wrap chart-wrap-donut"><canvas id="category-chart" aria-label="Expense totals by category"></canvas></div><div id="category-legend" class="custom-legend"></div></article>
  <article class="panel report-chart-panel"><div class="panel-heading"><div><span class="eyebrow">MONTHLY OVERVIEW</span><h2>Spending trend</h2></div></div><div class="chart-wrap chart-wrap-report"><canvas id="report-trend-chart" aria-label="Monthly spending trend"></canvas></div></article>
</section>
<div class="comparison-card" id="month-comparison"><span class="comparison-icon"><i class="fa-solid fa-scale-balanced"></i></span><div><strong>Compared with last month</strong><p id="comparison-text">Loading your monthly comparison…</p></div></div>
<section class="panel report-category-panel"><div class="panel-heading"><div><span class="eyebrow">THE DETAILS</span><h2>Category totals</h2></div></div><div id="category-details"><div class="loading-state"><span class="spinner"></span> Loading report…</div></div></section>
<?php render_app_end(); ?>
