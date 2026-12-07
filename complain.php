<?php

require 'tools/bootstrap.php';
require 'tools/layout.php';
require 'tools/complaint_form.php';
require 'tools/SQLHelper.php';

session_boot();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    render_page('Report a link', render_complaint_form() . '<p class="f-hint"><a href="index.php">Back to link shortener</a></p>');
    exit;
}

csrf_verify();

$phone = trim(post_str('phone'));
$email = mb_strtolower(trim(post_str('email')));
$url_input = trim(post_str('url'));
$message = trim(post_str('message'));
$old = ['phone' => $phone, 'email' => $email, 'url' => $url_input, 'message' => $message];

$error = null;
if (!preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
    $error = 'Enter a valid phone number (7 to 20 digits, spaces, + or -).';
} elseif ($email === '' || strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    $error = 'Enter a valid email address.';
} elseif (!mb_check_encoding($message, 'UTF-8') || mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
    $error = 'The message must be 10 to 5000 characters.';
}

$url_id = $url_input;
if (preg_match('/[?&]url_id=([A-Za-z0-9]{1,8})/', $url_input, $m)) {
    $url_id = $m[1];
} else {
    $segment = parse_url($url_input, PHP_URL_PATH);
    if (is_string($segment) && trim(basename($segment)) !== '') {
        $url_id = trim(basename($segment));
    }
}
if ($error === null && !is_valid_url_id($url_id)) {
    $error = 'That short link was not found.';
}

$sqlManager = new SQLHelper();
$url_row = null;
if ($error === null) {
    $result = $sqlManager->queryPrepared("SELECT url_text FROM `amirbaha_urlshort_tb` WHERE url_id = ?", "s", [$url_id]);
    $url_row = $result ? $result->fetch_assoc() : null;
    if (!$url_row) {
        $error = 'That short link was not found.';
    }
}

if ($error !== null) {
    http_response_code(422);
    render_page('Report a link', render_complaint_form($old, $error));
    exit;
}

$tracking_code = null;
for ($attempt = 0; $attempt < 5; $attempt++) {
    $candidate = random_code(10);
    $inserted = $sqlManager->queryPrepared(
        "INSERT INTO `amirbaha_complaint_tb` (`url_id`,`url_text`,`phone`,`email`,`message`,`tracking_code`) VALUES (?,?,?,?,?,?)",
        "ssssss",
        [$url_id, $url_row['url_text'], $phone, $email, $message, $candidate]
    );
    if ($inserted !== false) {
        $tracking_code = $candidate;
        break;
    }
}

if ($tracking_code === null) {
    http_response_code(422);
    render_page('Report a link', render_complaint_form($old, 'Could not save the complaint. Try again.'));
    exit;
}

$_SESSION['complaint_done'] = ['code' => $tracking_code, 'email' => $email];
header('Location: track.php');
exit;
