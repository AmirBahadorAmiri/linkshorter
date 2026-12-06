<?php

require 'tools/layout.php';
include 'tools/SQLHelper.php';

if (!isset($_POST['url_text']) || !is_string($_POST['url_text'])) {
    render_error('Nothing to shorten', 'Open the form and paste a URL first.');
    exit;
}

$url_text = trim($_POST['url_text']);
$parts = parse_url($url_text);
if ($parts === false || empty($parts['scheme'])) {
    $url_text = 'https://' . $url_text;
}
$parts = parse_url($url_text);
if ($parts === false || !isset($parts['scheme']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true) || empty($parts['host']) || strlen($url_text) > 2048 || preg_match('/[\x00-\x1F\x7F]/', $url_text)) {
    render_error('Invalid URL', 'That address is not valid. Use an http:// or https:// link.');
    exit;
}

$sqlManager = new SQLHelper();
$url_id = null;
for ($attempt = 0; $attempt < 5; $attempt++) {
    $candidate = random_strings(8);
    try {
        $inserted = $sqlManager->queryPrepared("INSERT INTO `amirbaha_urlshort_tb` (`url_id`,`url_text`) VALUES (?, ?)", "ss", [$candidate, $url_text]);
    } catch (mysqli_sql_exception $e) {
        $inserted = false;
    }
    if ($inserted !== false) {
        $url_id = $candidate;
        break;
    }
}

if ($url_id === null) {
    render_error('Something went wrong', 'Could not create the short link. Try again.');
    exit;
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
if ($dir === '.' || $dir === '/') {
    $dir = '';
}
$short_link = $scheme . '://' . $_SERVER['HTTP_HOST'] . $dir . '/?url_id=' . $url_id;
$escaped_link = htmlspecialchars($short_link, ENT_QUOTES, 'UTF-8');

render_page('Link created', '<section class="f-card">
  <h1 class="f-title">Link created</h1>
  <div class="f-msg f-msg-success" role="status"><span class="f-msg-icon">&#10003;</span><span>Your short link is ready.</span></div>
  <div class="f-field">
    <label for="short_link">Short link</label>
    <input id="short_link" type="text" value="' . $escaped_link . '" readonly onfocus="this.select()">
  </div>
  <div class="f-actions">
    <a class="f-btn f-btn-primary" href="' . $escaped_link . '">Open link</a>
    <a class="f-btn" href="index.php">Create another</a>
  </div>
</section>');

function render_error(string $title, string $message): void {
    $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $m = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    render_page($title, '<section class="f-card">
  <h1 class="f-title">' . $t . '</h1>
  <div class="f-msg f-msg-error" role="alert"><span class="f-msg-icon">!</span><span>' . $m . '</span></div>
  <div class="f-actions"><a class="f-btn f-btn-primary" href="index.php">Try again</a></div>
</section>');
}

function random_strings($length_of_string) {
    $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    $result = '';
    for ($i = 0; $i < $length_of_string; $i++) {
        $result .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $result;
}
