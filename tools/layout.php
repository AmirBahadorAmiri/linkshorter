<?php

function render_page(string $title, string $content): void {
    $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>$t</title>
<link rel="shortcut icon" href="icon-128x128.png" type="image/x-icon">
<link rel="stylesheet" href="tools/fluent.css">
</head>
<body>
<main class="f-page">
$content
</main>
</body>
</html>
HTML;
}
