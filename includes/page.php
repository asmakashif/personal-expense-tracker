<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function require_page_user(): array
{
    if (!isset($_SESSION['user_id']) || !is_int($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    $statement = database()->prepare('SELECT id, name, email FROM users WHERE id = :id');
    $statement->execute(['id' => $_SESSION['user_id']]);
    $user = $statement->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        header('Location: login.php');
        exit;
    }
    return $user;
}

function render_app_start(string $title, string $activePage, array $user, string $pageScript): void
{
    $pageTitles = [
        'dashboard' => 'Overview',
        'expenses' => 'Transactions',
        'reports' => 'Reports',
        'budget' => 'Budget planner',
    ];
    $pageTitle = $pageTitles[$activePage] ?? $title;
    $firstName = explode(' ', trim((string)$user['name']))[0] ?: (string)$user['name'];
    ?>
    <!doctype html>
    <html lang="en">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <meta name="theme-color" content="#f5f7fb">
      <title><?= h($title) ?> · Pennywise</title>
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
      <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
      <link rel="stylesheet" href="assets/css/style.css">
      <link rel="stylesheet" href="assets/css/responsive.css">
      <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" defer></script>
      <script src="assets/js/app.js" defer></script>
      <script src="assets/js/<?= h($pageScript) ?>" defer></script>
    </head>
    <body data-page="<?= h($activePage) ?>">
      <div class="app-shell" id="app" data-csrf="<?= h((string)$_SESSION['csrf_token']) ?>">
        <aside class="sidebar" id="sidebar">
          <a class="brand" href="dashboard.php" aria-label="Pennywise home">
            <span class="brand-mark"><i class="fa-solid fa-leaf"></i></span>
            <span>Pennywise<span class="brand-period">.</span></span>
          </a>
          <div class="nav-caption">WORKSPACE</div>
          <nav class="main-nav" aria-label="Main navigation">
            <a class="nav-link <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="dashboard.php"><i class="fa-solid fa-grid-2"></i><span>Overview</span></a>
            <a class="nav-link <?= $activePage === 'expenses' ? 'active' : '' ?>" href="expenses.php"><i class="fa-solid fa-arrow-right-arrow-left"></i><span>Transactions</span></a>
            <a class="nav-link <?= $activePage === 'reports' ? 'active' : '' ?>" href="reports.php"><i class="fa-solid fa-chart-pie"></i><span>Reports</span></a>
            <a class="nav-link <?= $activePage === 'budget' ? 'active' : '' ?>" href="budget.php"><i class="fa-solid fa-wallet"></i><span>Budget planner</span></a>
          </nav>
          <div class="sidebar-bottom">
            <div class="sidebar-note">
              <span class="note-icon"><i class="fa-regular fa-lightbulb"></i></span>
              <strong>Small steps add up</strong>
              <p>A little awareness goes a long way toward your goals.</p>
            </div>
            <div class="sidebar-profile">
              <span class="avatar"><?= h(strtoupper(substr((string)$user['name'], 0, 1))) ?></span>
              <span class="profile-copy"><strong><?= h($firstName) ?></strong><small>Personal account</small></span>
              <button type="button" class="icon-button logout-button" title="Sign out" aria-label="Sign out"><i class="fa-solid fa-arrow-right-from-bracket"></i></button>
            </div>
          </div>
        </aside>
        <main class="main-area">
          <header class="topbar">
            <button type="button" id="menu-toggle" class="icon-button menu-toggle" aria-label="Open navigation"><i class="fa-solid fa-bars"></i></button>
            <div class="page-heading"><span class="eyebrow">YOUR FINANCES</span><h1><?= h($pageTitle) ?></h1></div>
            <div class="topbar-right">
              <span class="today-label" id="today-label"></span>
              <span class="avatar avatar-small"><?= h(strtoupper(substr((string)$user['name'], 0, 1))) ?></span>
            </div>
          </header>
          <section class="page-content">
    <?php
}

function render_app_end(): void
{
    ?>
          </section>
        </main>
      </div>
      <div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="true"></div>
      <div class="sidebar-scrim" id="sidebar-scrim"></div>
    </body>
    </html>
    <?php
}
