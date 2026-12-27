<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/page.php';
$user = require_page_user();
render_app_start('Overview', 'dashboard', $user, 'dashboard.js');
?>
<div class="page-toolbar">
  <div><p class="page-intro">Here’s your money at a glance.</p></div>
  <label class="period-control"><i class="fa-regular fa-calendar"></i><span class="visually-hidden">Select month</span><input type="month" id="dashboard-month"></label>
</div>
<div id="budget-alert" class="budget-alert hidden" role="status"></div>
<section class="summary-grid" aria-label="Monthly summary">
  <article class="summary-card">
    <div class="summary-top"><span class="summary-icon icon-navy"><i class="fa-solid fa-arrow-trend-down"></i></span><span class="summary-label">Total expenses</span></div>
    <strong class="summary-value" id="total-expenses">—</strong><span class="summary-hint" id="expense-period">For the selected month</span>
  </article>
  <article class="summary-card">
    <div class="summary-top"><span class="summary-icon icon-green"><i class="fa-solid fa-wallet"></i></span><span class="summary-label">Monthly budget</span></div>
    <strong class="summary-value" id="monthly-budget">—</strong><span class="summary-hint" id="budget-hint">Set a budget to stay on track</span>
  </article>
  <article class="summary-card">
    <div class="summary-top"><span class="summary-icon icon-sand"><i class="fa-solid fa-coins"></i></span><span class="summary-label">Remaining budget</span></div>
    <strong class="summary-value" id="remaining-budget">—</strong><span class="summary-hint" id="remaining-hint">Budget less your spending</span>
  </article>
  <article class="summary-card">
    <div class="summary-top"><span class="summary-icon icon-blue"><i class="fa-solid fa-receipt"></i></span><span class="summary-label">Transactions</span></div>
    <strong class="summary-value" id="transaction-count">—</strong><span class="summary-hint">Recorded this month</span>
  </article>
</section>
<section class="dashboard-grid">
  <article class="panel chart-panel">
    <div class="panel-heading"><div><span class="eyebrow">SPENDING OVER TIME</span><h2>Monthly spending</h2></div><label class="select-control"><span class="visually-hidden">Chart year</span><select id="chart-year"></select><i class="fa-solid fa-chevron-down"></i></label></div>
    <div class="chart-wrap chart-wrap-tall"><canvas id="spending-chart" aria-label="Monthly spending bar chart"></canvas></div>
  </article>
  <article class="panel recent-panel">
    <div class="panel-heading"><div><span class="eyebrow">LATEST ACTIVITY</span><h2>Recent transactions</h2></div><a class="text-link" href="expenses.php">See all <i class="fa-solid fa-arrow-right"></i></a></div>
    <div id="recent-transactions" class="recent-list"><div class="loading-state"><span class="spinner"></span> Loading transactions…</div></div>
  </article>
</section>
<div class="dashboard-bottom">
  <div class="insight-card">
    <span class="insight-icon"><i class="fa-solid fa-seedling"></i></span>
    <div><strong>Build a habit, not a budget headache.</strong><p>Track little and often to make your monthly review easier.</p></div>
    <a class="button button-secondary button-small" href="expenses.php">Add expense <i class="fa-solid fa-plus"></i></a>
  </div>
</div>
<?php render_app_end(); ?>
