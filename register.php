<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f5f7fb">
  <title>Create account · Pennywise</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/responsive.css">
  <script src="assets/js/app.js" defer></script><script src="assets/js/auth.js" defer></script>
</head>
<body class="auth-page" data-csrf="<?= htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
  <main class="auth-layout">
    <section class="auth-story">
      <a class="brand brand-light" href="index.php"><span class="brand-mark"><i class="fa-solid fa-leaf"></i></span><span>Pennywise<span class="brand-period">.</span></span></a>
      <div class="story-content">
        <span class="story-kicker"><i class="fa-solid fa-sparkles"></i> Start with a clear picture</span>
        <h1>Your goals<br>deserve a plan.</h1>
        <p>Bring your spending into focus and make confident choices with a dashboard that feels refreshingly simple.</p>
        <div class="story-stat"><span class="stat-check"><i class="fa-solid fa-check"></i></span><span><strong>Private by design.</strong><small>Your account and expenses are yours alone.</small></span></div>
      </div>
      <div class="story-footer">A little clarity changes everything.</div>
      <span class="story-orb orb-one"></span><span class="story-orb orb-two"></span>
    </section>
    <section class="auth-panel">
      <div class="auth-card">
        <span class="eyebrow">GET STARTED</span><h2>Create your account</h2>
        <p class="auth-subtitle">Your personal money dashboard is a few details away.</p>
        <form id="auth-form" data-mode="register" novalidate>
          <label for="name">Your name</label>
          <div class="input-wrap"><i class="fa-regular fa-user"></i><input id="name" name="name" type="text" autocomplete="name" placeholder="Alex Morgan" required maxlength="120"></div>
          <label for="email">Email address</label>
          <div class="input-wrap"><i class="fa-regular fa-envelope"></i><input id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com" required maxlength="254"></div>
          <label for="password">Create a password</label>
          <div class="input-wrap"><i class="fa-solid fa-lock"></i><input id="password" name="password" type="password" autocomplete="new-password" placeholder="At least 10 characters" required minlength="10"><button type="button" class="password-toggle" aria-label="Show password"><i class="fa-regular fa-eye"></i></button></div>
          <div class="form-message" id="form-message" role="alert"></div>
          <button class="button button-primary auth-submit" type="submit"><span>Create account</span><i class="fa-solid fa-arrow-right"></i></button>
        </form>
        <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
      </div>
      <span class="auth-copyright">© <?= date('Y') ?> Pennywise · Your finances stay yours.</span>
    </section>
  </main>
  <div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="true"></div>
</body>
</html>
