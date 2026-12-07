<?php

require 'tools/bootstrap.php';
require 'tools/layout.php';
require 'tools/SQLHelper.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!isset($_POST['url_text']) || !is_string($_POST['url_text'])) {
    render_error('Nothing to shorten', 'Open the form and paste a URL first.');
    exit;
}

$url_text = normalize_http_url($_POST['url_text']);
if ($url_text === null) {
    render_error('Invalid URL', 'That address is not valid. Use an http:// or https:// link.');
    exit;
}

$password_hash = null;
$link_password = $_POST['link_password'] ?? '';
if ($link_password !== '' && is_string($link_password)) {
    if (strlen($link_password) < 6 || strlen($link_password) > 72) {
        render_error('Invalid password', 'Password must be 6-72 characters.');
        exit;
    }
    $password_hash = password_hash($link_password, PASSWORD_DEFAULT);
}

$sqlManager = new SQLHelper();
$url_id = null;
for ($attempt = 0; $attempt < 5; $attempt++) {
    $candidate = random_strings(8);
    $inserted = $sqlManager->queryPrepared(
        "INSERT INTO `amirbaha_urlshort_tb` (`url_id`,`url_text`,`password_hash`) VALUES (?, ?, ?)",
        "sss",
        [$candidate, $url_text, $password_hash]
    );
    if ($inserted !== false) {
        $url_id = $candidate;
        break;
    }
}

if ($url_id === null) {
    render_error('Something went wrong', 'Could not create the short link. Try again.');
    exit;
}

$short_link = short_link_url($url_id);
$escaped_link = h($short_link);

render_page('Link created', '<section class="f-card">
  <h1 class="f-title">Link created</h1>
  <div class="f-msg f-msg-success" role="status"><span class="f-msg-icon">&#10003;</span><span>Your short link is ready.</span></div>
  <div class="f-field">
    <label for="short_link">Short link</label>
    <input id="short_link" type="text" value="' . $escaped_link . '" readonly onfocus="this.select()">
  </div>
  <div class="f-actions">
    <a class="f-btn f-btn-primary" href="' . $escaped_link . '" target="_blank" rel="noopener">Open link</a>
    <a class="f-btn" href="index.php">Create another</a>
  </div>
</section>');

function render_error(string $title, string $message): void {
    render_page($title, '<section class="f-card">
  <h1 class="f-title">' . h($title) . '</h1>
  <div class="f-msg f-msg-error" role="alert"><span class="f-msg-icon">!</span><span>' . h($message) . '</span></div>
  <div class="f-actions"><a class="f-btn f-btn-primary" href="index.php">Try again</a></div>
</section>');
}
