<?php
if (isset($_GET['url_id'])) {
    $url_id = $_GET['url_id'];
    if (!is_string($url_id) || !preg_match('/^[A-Za-z0-9]{1,8}$/', $url_id)) {
        http_response_code(404);
        echo "Not found.";
        exit;
    }
    include 'tools/SQLHelper.php';
    $sqlManager = new SQLHelper();
    $result = $sqlManager->queryPrepared("SELECT url_text FROM `amirbaha_urlshort_tb` WHERE url_id = ?", "s", [$url_id]);
    $row = $result ? $result->fetch_assoc() : null;
    if (!$row) {
        http_response_code(404);
        echo "Not found.";
        exit;
    }
    $url_text = $row["url_text"];
    $sqlManager->queryPrepared("UPDATE `amirbaha_urlshort_tb` SET click_number = click_number + 1 WHERE url_id = ?", "s", [$url_id]);
    header('Location: ' . $url_text, true, 302);
    exit;
}
?>
<!DOCTYPE html>
<html lang="fa">
<head>
    <title>Link Shorter</title>
    <link rel="shortcut icon" href="icon-128x128.png" type="image/x-icon" />
    <link rel="stylesheet" href="tools/bootstrap-5.3.5-dist/css/bootstrap.min.css">
</head>
<body style="padding: 16px;">
<form action="api.php" method="post">
    <label for="url_text" class="form-label">Your URL</label>
    <input type="url" class="form-control" name="url_text" id="url_text" placeholder="Insert Your URL">
    <input style="margin-top: 16px" type="submit" class="btn btn-primary" id="short_it" value="Short it">
</form>
</body>
</html>
