<?php

require 'tools/bootstrap.php';
require 'tools/layout.php';
require 'tools/SQLHelper.php';

session_boot();

$not_found = '<section class="f-card">
  <h1 class="f-title">Link not found</h1>
  <div class="f-msg f-msg-error" role="alert"><span class="f-msg-icon">!</span><span>This short link does not exist.</span></div>
  <div class="f-actions"><a class="f-btn f-btn-primary" href="index.php">Create a link</a></div>
</section>';

$url_id = $_GET['url_id'] ?? '';
if (!is_valid_url_id($url_id)) {
    http_response_code(404);
    render_page('Link not found', $not_found);
    exit;
}

$sqlManager = new SQLHelper();
$result = $sqlManager->queryPrepared("SELECT url_text, password_hash FROM `amirbaha_urlshort_tb` WHERE url_id = ?", "s", [$url_id]);
$row = $result ? $result->fetch_assoc() : null;
if (!$row) {
    http_response_code(404);
    render_page('Link not found', $not_found);
    exit;
}

$already = isset($_SESSION['unlocked'][$url_id])
    && is_string($_SESSION['unlocked'][$url_id])
    && hash_equals(hash('sha256', (string) $row['password_hash']), $_SESSION['unlocked'][$url_id]);

if ($row['password_hash'] === null || $already) {
    header('Location: index.php?url_id=' . $url_id);
    exit;
}

$error = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $now = time();
    $try = $_SESSION['pw_try'][$url_id] ?? ['count' => 0, 't' => $now];
    if (!is_array($try) || !isset($try['count'], $try['t']) || $now - (int) $try['t'] > 900) {
        $try = ['count' => 0, 't' => $now];
    }

    if ($try['count'] >= 5) {
        $error = 'Too many attempts. Try again later.';
    } elseif (password_verify(post_str('password'), $row['password_hash'])) {
        unset($_SESSION['pw_try'][$url_id]);
        $_SESSION['unlocked'][$url_id] = hash('sha256', $row['password_hash']);
        session_regenerate_id(true);
        header('Location: index.php?url_id=' . $url_id);
        exit;
    } else {
        $try['count']++;
        $_SESSION['pw_try'][$url_id] = $try;
        $error = 'Wrong password.';
    }
}

$errorBar = $error === null ? '' : '<div class="f-msg f-msg-error" role="alert"><span class="f-msg-icon">!</span><span>' . h($error) . '</span></div>';

render_page('Protected link', '<section class="f-card">
  <h1 class="f-title">Protected link</h1>
  <p class="f-subtitle">This link is protected. Enter its password to continue.</p>
  ' . $errorBar . '
  <form action="unlock.php?url_id=' . h($url_id) . '" method="post" class="f-form">
    ' . csrf_field() . '
    <div class="f-field">
      <label for="password">Password</label>
      <input type="password" name="password" id="password" autocomplete="current-password" required autofocus>
    </div>
    <button type="submit" class="f-btn f-btn-primary">Unlock</button>
  </form>
  <p class="f-hint"><a href="index.php">Create your own</a></p>
</section>');
