<?php

require 'tools/bootstrap.php';
require 'tools/layout.php';
require 'tools/SQLHelper.php';

session_boot();
header('Referrer-Policy: no-referrer');

$done = $_SESSION['complaint_done'] ?? null;
unset($_SESSION['complaint_done']);

$code = '';
$email = '';
$lookup = false;
if (is_array($done) && isset($done['code'], $done['email'])) {
    $code = (string) $done['code'];
    $email = (string) $done['email'];
    $lookup = true;
} elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    $code = trim(post_str('code'));
    $email = trim(post_str('email'));
    $lookup = true;
}

$code = strtoupper($code);
$email = mb_strtolower($email);
$row = null;
$error = null;

if ($lookup) {
    if (!preg_match('/^[2-9A-HJ-KMNP-Z]{10}$/i', $code) || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $error = 'No complaint found for that code and email.';
    } else {
        $sqlManager = new SQLHelper();
        $result = $sqlManager->queryPrepared(
            "SELECT status, url_id, message, created_at FROM `amirbaha_complaint_tb` WHERE tracking_code = ? AND email = ? LIMIT 1",
            "ss",
            [$code, $email]
        );
        $row = $result ? $result->fetch_assoc() : null;
        if (!$row) {
            $error = 'No complaint found for that code and email.';
        }
    }
}

$statusLabels = ['new' => 'New', 'reviewing' => 'Reviewing', 'resolved' => 'Resolved', 'rejected' => 'Rejected'];

$content = '';
if ($row !== null) {
    $status = $row['status'];
    $content .= '<section class="f-card">
  <h1 class="f-title">Complaint status</h1>
  <div class="f-msg f-msg-success" role="status"><span class="f-msg-icon">&#10003;</span><span>Complaint found.</span></div>
  <div class="f-field">
    <label>Tracking code</label>
    <input type="text" value="' . h($code) . '" readonly onfocus="this.select()">
  </div>
  <div class="f-field">
    <label>Status</label>
    <span><span class="f-badge' . ($status === 'rejected' ? ' f-badge-danger' : '') . '">' . h($statusLabels[$status] ?? $status) . '</span></span>
  </div>
  <div class="f-field">
    <label>Reported link</label>
    <span>' . ($row['url_id'] === null ? '(link deleted)' : h((string) $row['url_id'])) . '</span>
  </div>
  <div class="f-field">
    <label>Submitted</label>
    <span>' . h((string) $row['created_at']) . '</span>
  </div>
  <div class="f-field">
    <label>Message</label>
    <span>' . nl2br(h((string) $row['message'])) . '</span>
  </div>
</section>';
} else {
    $errorBar = $error === null ? '' : '<div class="f-msg f-msg-error" role="alert"><span class="f-msg-icon">!</span><span>' . h($error) . '</span></div>';
    $content .= '<section class="f-card">
  <h1 class="f-title">Track a complaint</h1>
  <p class="f-subtitle">Enter the tracking code you got with your complaint and the same email address.</p>
  ' . $errorBar . '
  <form action="track.php" method="post" class="f-form">
    ' . csrf_field() . '
    <div class="f-field">
      <label for="code">Tracking code</label>
      <input type="text" name="code" id="code" value="' . h($code) . '" maxlength="10" autocomplete="off" required>
    </div>
    <div class="f-field">
      <label for="track_email">Email</label>
      <input type="email" name="email" id="track_email" value="' . h($email) . '" required>
    </div>
    <button type="submit" class="f-btn f-btn-primary">Check status</button>
  </form>
  <p class="f-hint"><a href="index.php">Back to link shortener</a></p>
</section>';
}

render_page('Complaint status', $content);
