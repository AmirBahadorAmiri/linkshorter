<?php

require '../tools/bootstrap.php';
require '../tools/auth.php';
require '../tools/layout.php';
require '../tools/SQLHelper.php';

session_boot();
require_admin();

$sqlManager = new SQLHelper();

$id = $_GET['id'] ?? '';
$row = null;
if (is_valid_url_id($id)) {
    $result = $sqlManager->queryPrepared("SELECT url_text, password_hash FROM `amirbaha_urlshort_tb` WHERE url_id = ?", "s", [$id]);
    $row = $result ? $result->fetch_assoc() : null;
}

if (!$row) {
    http_response_code(404);
    render_admin_page('Link not found', '<section class="f-card">
  <h1 class="f-title">Link not found</h1>
  <div class="f-msg f-msg-error" role="alert"><span class="f-msg-icon">!</span><span>This short link does not exist.</span></div>
  <div class="f-actions"><a class="f-btn f-btn-primary" href="index.php">Back to links</a></div>
</section>', 'links');
    exit;
}

$error = null;
$url_value = (string) $row['url_text'];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'save') {
    csrf_verify();
    $url_value = post_str('url_text');
    $new_url = normalize_http_url($url_value);
    if ($new_url === null) {
        $error = 'Enter a valid http:// or https:// URL.';
    } else {
        $new_hash = $row['password_hash'];
        $password = post_str('password');
        if (isset($_POST['remove_password'])) {
            $new_hash = null;
        } elseif ($password !== '') {
            if (strlen($password) < 6 || strlen($password) > 72) {
                $error = 'Password must be 6-72 characters.';
            } else {
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
            }
        }
        if ($error === null) {
            $sqlManager->queryPrepared(
                "UPDATE `amirbaha_urlshort_tb` SET url_text = ?, password_hash = ? WHERE url_id = ?",
                "sss",
                [$new_url, $new_hash, $id]
            );
            flash_set('Link saved.');
            header('Location: link_edit.php?id=' . $id);
            exit;
        }
    }
}

$flash = flash_take();
$flashBar = $flash === null ? '' : '<div class="f-msg f-msg-success" role="status"><span class="f-msg-icon">&#10003;</span><span>' . h($flash) . '</span></div>';
$errorBar = $error === null ? '' : '<div class="f-msg f-msg-error" role="alert"><span class="f-msg-icon">!</span><span>' . h($error) . '</span></div>';
$protected = $row['password_hash'] !== null;
$statusBadge = $protected
    ? '<span class="f-badge f-badge-danger">Protected</span>'
    : '<span class="f-badge">Public</span>';
$removeField = $protected
    ? '<div class="f-field"><label for="remove_password"><input type="checkbox" name="remove_password" id="remove_password" value="1"> Remove password</label></div>'
    : '';

render_admin_page('Edit link', '<section class="f-card">
  <h1 class="f-title">Edit link</h1>
  <p class="f-subtitle">' . h(short_link_url($id)) . ' ' . $statusBadge . '</p>
  ' . $flashBar . $errorBar . '
  <form action="link_edit.php?id=' . h($id) . '" method="post" class="f-form">
    ' . csrf_field() . '
    <input type="hidden" name="action" value="save">
    <div class="f-field">
      <label for="url_text">Target URL</label>
      <input type="url" name="url_text" id="url_text" value="' . h($url_value) . '" required>
    </div>
    <div class="f-field">
      <label for="password">Link password</label>
      <input type="password" name="password" id="password" minlength="6" maxlength="72" autocomplete="new-password">
      <span class="f-hint">Leave blank to keep the current password.</span>
    </div>
    ' . $removeField . '
    <button type="submit" class="f-btn f-btn-primary">Save</button>
  </form>
  <div class="f-actions"><a class="f-btn" href="index.php">Back to links</a></div>
</section>', 'links');
