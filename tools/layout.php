<?php

require_once __DIR__ . '/bootstrap.php';

function app_base_path(): string {
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if (preg_match('~/admin$~', $dir)) {
        $dir = substr($dir, 0, -6);
    }
    return ($dir === '' || $dir === '.' || $dir === '/') ? '/' : $dir . '/';
}

function render_page(string $title, string $content, string $pageClass = ''): void {
    $t = h($title);
    $class = trim('f-page ' . $pageClass);
    $base = app_base_path();
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>$t</title>
<link rel="shortcut icon" href="{$base}icon-128x128.png" type="image/x-icon">
<link rel="stylesheet" href="{$base}tools/fluent.css">
</head>
<body>
<main class="$class">
$content
</main>
</body>
</html>
HTML;
}

function render_admin_page(string $title, string $content, string $active): void {
    header('X-Frame-Options: DENY');
    $items = [
        'links' => ['index.php', 'Links'],
        'complaints' => ['complaints.php', 'Complaints'],
        'password' => ['password.php', 'Password'],
        'site' => ['../index.php', 'View site'],
    ];
    $nav = '';
    foreach ($items as $key => [$href, $label]) {
        $class = $key === $active ? ' class="is-active"' : '';
        $nav .= '<a href="' . h($href) . '"' . $class . '>' . h($label) . '</a>';
    }
    $logout = '<form action="logout.php" method="post">' . csrf_field()
        . '<button type="submit" class="f-btn">Sign out</button></form>';
    render_page($title, '<nav class="f-nav">' . $nav . $logout . '</nav>' . $content, 'f-page-wide');
}
