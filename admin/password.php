<?php

require '../tools/bootstrap.php';
require '../tools/auth.php';
require '../tools/layout.php';
require '../tools/SQLHelper.php';

session_boot();
require_admin();

$sqlManager = new SQLHelper();
$error = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $current = post_str('current_password');
    $new = post_str('new_password');
    $confirm = post_str('confirm_password');

    $result = $sqlManager->queryPrepared("SELECT password_hash FROM `amirbaha_admin_tb` WHERE admin_id = ?", "i", [$_SESSION['admin_id']]);
    $row = $result ? $result->fetch_assoc() : null;

    if (!$row || !password_verify($current, $row['password_hash'])) {
        $error = 'Current password is wrong.';
    } elseif (strlen($new) < 6 || strlen($new) > 72) {
        $error = 'Password must be 6-72 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        $sqlManager->queryPrepared(
            "UPDATE `amirbaha_admin_tb` SET password_hash = ? WHERE admin_id = ?",
            "si",
            [password_hash($new, PASSWORD_DEFAULT), $_SESSION['admin_id']]
        );
        flash_set('Password updated.');
        header('Location: password.php');
        exit;
    }
}

$flash = flash_take();
$flashBar = $flash === null ? '' : '<div class="f-msg f-msg-success" role="status"><span class="f-msg-icon">&#10003;</span><span>' . h($flash) . '</span></div>';
$errorBar = $error === null ? '' : '<div class="f-msg f-msg-error" role="alert"><span class="f-msg-icon">!</span><span>' . h($error) . '</span></div>';

render_admin_page('Change password', '<section class="f-card">
  <h1 class="f-title">Change password</h1>
  <p class="f-subtitle">Signed in as admin.</p>
  ' . $flashBar . $errorBar . '
  <form action="password.php" method="post" class="f-form">
    ' . csrf_field() . '
    <div class="f-field">
      <label for="current_password">Current password</label>
      <input type="password" name="current_password" id="current_password" autocomplete="current-password" required>
    </div>
    <div class="f-field">
      <label for="new_password">New password</label>
      <input type="password" name="new_password" id="new_password" minlength="6" maxlength="72" autocomplete="new-password" required>
      <span class="f-hint">6 to 72 characters.</span>
    </div>
    <div class="f-field">
      <label for="confirm_password">Confirm new password</label>
      <input type="password" name="confirm_password" id="confirm_password" minlength="6" maxlength="72" autocomplete="new-password" required>
    </div>
    <button type="submit" class="f-btn f-btn-primary">Update password</button>
  </form>
</section>', 'password');
