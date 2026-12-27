<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/page.php';
$user = require_page_user();
render_app_start('Budget planner', 'budget', $user, 'budget.js');
?>
<div class="page-toolbar">
  <p class="page-intro">Give your money a plan that works for you.</p>
  <label class="period-control"><i class="fa-regular fa-calendar"></i><span class="visually-hidden">Select budget month</span><input type="month" id="budget-month"></label>
</div>
<section class="budget-layout">
  <article class="panel budget-main-panel">
    <div class="budget-illustration"><span><i class="fa-solid fa-wallet"></i></span><div><span class="eyebrow">MONTHLY PLAN</span><h2>Your spending budget</h2><p>Set a comfortable spending limit for the month.</p></div></div>
    <form id="budget-form" class="budget-form" novalidate>
      <label for="budget-amount">Monthly budget amount</label>
      <div class="budget-amount-wrap"><span>₹</span><input type="number" id="budget-amount" min="0.01" max="9999999999.99" step="0.01" placeholder="Enter your budget" required><button type="submit" class="button button-primary" id="save-budget"><i class="fa-solid fa-check"></i> Save budget</button></div>
      <div class="form-message" id="budget-form-message" role="alert"></div>
    </form>
    <div class="budget-progress-area">
      <div class="progress-labels"><span>Budget used</span><strong id="budget-percent">—</strong></div>
      <div class="progress-track"><div class="progress-fill" id="budget-progress"></div></div>
      <div class="progress-caption"><span id="budget-spent">Spent ₹0</span><span id="budget-remaining">Set a budget to track the rest</span></div>
    </div>
    <div id="budget-status" class="budget-status hidden" role="status"></div>
    <button type="button" class="text-button delete-budget hidden" id="delete-budget"><i class="fa-regular fa-trash-can"></i> Remove this month's budget</button>
  </article>
  <aside class="budget-side">
    <article class="panel budget-tip"><span class="tip-icon"><i class="fa-regular fa-lightbulb"></i></span><span class="eyebrow">A GENTLE NUDGE</span><h3>Leave a little breathing room.</h3><p>A useful budget is one you can live with. Start with your essentials, then adjust as you learn what works.</p></article>
    <article class="panel budget-threshold"><div class="threshold-item"><span class="threshold-dot green-dot"></span><span><strong>On track</strong><small>Less than 80% used</small></span></div><div class="threshold-item"><span class="threshold-dot amber-dot"></span><span><strong>Getting close</strong><small>80% or more used</small></span></div><div class="threshold-item"><span class="threshold-dot red-dot"></span><span><strong>Over budget</strong><small>Spending passed your limit</small></span></div></article>
  </aside>
</section>
<?php render_app_end(); ?>
