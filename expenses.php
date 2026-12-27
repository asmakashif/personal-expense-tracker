<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/page.php';
$user = require_page_user();
render_app_start('Transactions', 'expenses', $user, 'expenses.js');
?>
<div class="page-toolbar">
  <p class="page-intro">All your spending, in one tidy place.</p>
  <button type="button" class="button button-primary" id="add-expense"><i class="fa-solid fa-plus"></i> Add expense</button>
</div>
<section class="panel transactions-panel">
  <div class="filter-row">
    <label class="search-field"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="expense-search" placeholder="Search expenses…" aria-label="Search expenses"></label>
    <label class="select-control"><span class="visually-hidden">Filter by category</span><select id="category-filter"><option value="">All categories</option><option>Rent</option><option>Bills</option><option>Food</option><option>Transport</option></select><i class="fa-solid fa-chevron-down"></i></label>
    <label class="period-control period-control-compact"><i class="fa-regular fa-calendar"></i><span class="visually-hidden">Filter by month</span><input type="month" id="month-filter"></label>
    <label class="select-control"><span class="visually-hidden">Sort expenses</span><select id="sort-filter"><option value="date:desc">Newest first</option><option value="date:asc">Oldest first</option><option value="amount:desc">Amount: high to low</option><option value="amount:asc">Amount: low to high</option></select><i class="fa-solid fa-chevron-down"></i></label>
  </div>
  <div class="table-scroll"><table class="data-table"><thead><tr><th>Expense</th><th>Category</th><th>Date</th><th>Payment</th><th class="align-right">Amount</th><th><span class="visually-hidden">Actions</span></th></tr></thead><tbody id="expenses-body"><tr><td colspan="6"><div class="loading-state"><span class="spinner"></span> Loading expenses…</div></td></tr></tbody></table></div>
  <div class="table-footer"><span id="results-count">—</span><div class="pagination" id="pagination"></div></div>
</section>
<dialog class="expense-dialog" id="expense-dialog">
  <form id="expense-form" novalidate>
    <div class="dialog-heading"><div><span class="eyebrow">TRANSACTION DETAILS</span><h2 id="expense-dialog-title">Add expense</h2></div><button type="button" class="icon-button" id="close-expense-dialog" aria-label="Close"><i class="fa-solid fa-xmark"></i></button></div>
    <input type="hidden" name="id">
    <div class="form-grid">
      <label class="field-full">Expense title<input name="title" type="text" maxlength="120" placeholder="e.g. Weekly groceries" required></label>
      <label>Amount<div class="amount-input"><span>₹</span><input name="amount" type="number" min="0.01" max="9999999999.99" step="0.01" placeholder="0.00" required></div></label>
      <label>Category<select name="category" required><option value="">Choose category</option><option>Rent</option><option>Bills</option><option>Food</option><option>Transport</option><option>Others</option></select></label>
      <label>Date<input name="expenseDate" type="date" required></label>
      <label>Payment method<select name="paymentMethod" required><option value="">Choose method</option><option>Cash</option><option>Credit Card</option><option>Debit Card</option><option>UPI</option><option>Net Banking</option></select></label>
      <label class="field-full">Description <span class="optional">(optional)</span><textarea name="description" rows="3" maxlength="500" placeholder="Add a note about this expense"></textarea></label>
    </div>
    <div class="form-message" id="expense-form-message" role="alert"></div>
    <div class="dialog-actions"><button type="button" class="button button-secondary" id="cancel-expense">Cancel</button><button type="submit" class="button button-primary" id="save-expense"><i class="fa-solid fa-check"></i> Save expense</button></div>
  </form>
</dialog>
<?php render_app_end(); ?>
