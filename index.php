<?php
include 'tools/layout.php';

if (isset($_GET['url_id'])) {
    $not_found = '<section class="f-card">
  <h1 class="f-title">Link not found</h1>
  <div class="f-msg f-msg-error" role="alert"><span class="f-msg-icon">!</span><span>This short link does not exist.</span></div>
  <div class="f-actions"><a class="f-btn f-btn-primary" href="index.php">Create a link</a></div>
</section>';

    $url_id = $_GET['url_id'];
    if (!is_string($url_id) || !preg_match('/^[A-Za-z0-9]{1,8}$/', $url_id)) {
        http_response_code(404);
        render_page('Link not found', $not_found);
        exit;
    }
    include 'tools/SQLHelper.php';
    $sqlManager = new SQLHelper();
    $result = $sqlManager->queryPrepared("SELECT url_text FROM `amirbaha_urlshort_tb` WHERE url_id = ?", "s", [$url_id]);
    $row = $result ? $result->fetch_assoc() : null;
    if (!$row) {
        http_response_code(404);
        render_page('Link not found', $not_found);
        exit;
    }
    $url_text = $row["url_text"];
    $sqlManager->queryPrepared("UPDATE `amirbaha_urlshort_tb` SET click_number = click_number + 1 WHERE url_id = ?", "s", [$url_id]);
    header('Location: ' . $url_text, true, 302);
    exit;
}

render_page('Link Shorter', '<section class="f-card">
  <h1 class="f-title">Link Shorter</h1>
  <p class="f-subtitle">Paste a long address and get a short link you can share.</p>
  <form action="api.php" method="post" class="f-form">
    <div class="f-field">
      <label for="url_text">Your URL</label>
      <input type="url" name="url_text" id="url_text" placeholder="https://example.com/long/path" required autofocus>
      <span class="f-hint">http:// and https:// links only.</span>
    </div>
    <button type="submit" class="f-btn f-btn-primary" id="short_it">Short it</button>
  </form>
</section>');
