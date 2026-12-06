<?php

include 'tools/SQLHelper.php';

if (isset($_POST['url_text']) && is_string($_POST['url_text'])) {
    $url_text = trim($_POST['url_text']);
    $parts = parse_url($url_text);
    if ($parts === false || empty($parts['scheme'])) {
        $url_text = 'https://' . $url_text;
    }
    $parts = parse_url($url_text);
    if ($parts === false || !isset($parts['scheme']) || !in_array(strtolower($parts['scheme']), ['http', 'https'], true) || empty($parts['host']) || strlen($url_text) > 2048 || preg_match('/[\x00-\x1F\x7F]/', $url_text)) {
        echo "Invalid URL.";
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
        echo "Could not create short link. Please try again.";
        exit;
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
    if ($dir === '.' || $dir === '/') {
        $dir = '';
    }
    $short_link = $scheme . '://' . $_SERVER['HTTP_HOST'] . $dir . '/?url_id=' . $url_id;
    $escaped_link = htmlspecialchars($short_link, ENT_QUOTES, 'UTF-8');
    echo '<a href="' . $escaped_link . '">' . $escaped_link . '</a><br>';
    echo '<a href="index.php">Back to form</a>';
} else {
    echo "required values";
}

function random_strings($length_of_string) {
    $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
    $result = '';
    for ($i = 0; $i < $length_of_string; $i++) {
        $result .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $result;
}
