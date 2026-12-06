<?php

require '../tools/bootstrap.php';
require '../tools/auth.php';
require '../tools/layout.php';

session_boot();

if (admin_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $error = attempt_admin_login(trim(post_str('username')), post_str('password'));
    if ($error === null) {
        header('Location: index.php');
        exit;
    }
}

$errorBar = $error === null ? '' : '<div class="f-msg f-msg-error" role="alert"><span class="f-msg-icon">!</span><span>' . h($error) . '</span></div>';

render_page('Admin sign in', '<section class="f-card">
  <h1 class="f-title">Admin sign in</h1>
  <p class="f-subtitle">Manage links and complaints.</p>
  ' . $errorBar . '
  <form action="login.php" method="post" class="f-form">
    ' . csrf_field() . '
    <div class="f-field">
      <label for="username">Username</label>
      <input type="text" name="username" id="username" autocomplete="username" required autofocus>
    </div>
    <div class="f-field">
      <label for="password">Password</label>
      <input type="password" name="password" id="password" autocomplete="current-password" required>
    </div>
    <button type="submit" class="f-btn f-btn-primary">Sign in</button>
  </form>
  <p class="f-hint"><a href="../index.php">Back to link shortener</a></p>
</section>');
