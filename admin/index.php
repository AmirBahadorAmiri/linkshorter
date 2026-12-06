<?php

require '../tools/bootstrap.php';
require '../tools/auth.php';
require '../tools/layout.php';
require '../tools/SQLHelper.php';

session_boot();
require_admin();

$sqlManager = new SQLHelper();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_verify();
    $id = $_POST['id'] ?? '';
    if (is_valid_url_id($id)) {
        $sqlManager->queryPrepared("DELETE FROM `amirbaha_urlshort_tb` WHERE url_id = ?", "s", [$id]);
        flash_set('Link deleted.');
    }
    header('Location: index.php');
    exit;
}

// shortcut: cap 200 rows, add paging if it grows
$result = $sqlManager->queryPrepared(
    "SELECT url_id, url_text, click_number, (password_hash IS NOT NULL) AS has_password
     FROM `amirbaha_urlshort_tb` ORDER BY click_number DESC LIMIT 200",
    "",
    []
);

$rows = '';
$count = 0;
while ($result && ($row = $result->fetch_assoc())) {
    $count++;
    $id = (string) $row['url_id'];
    $rows .= '<tr>
      <td>' . h(short_link_url($id)) . '</td>
      <td class="f-cell-truncate" title="' . h((string) $row['url_text']) . '">' . h((string) $row['url_text']) . '</td>
      <td>' . ((int) $row['has_password'] === 1
            ? '<span class="f-badge f-badge-danger">Protected</span>'
            : '<span class="f-badge">Public</span>') . '</td>
      <td>' . (int) $row['click_number'] . '</td>
      <td class="f-actions">
        <a class="f-btn" href="link_edit.php?id=' . h($id) . '">Edit</a>
        <form action="index.php" method="post" onsubmit="return confirm(\'Delete this link?\')">
          ' . csrf_field() . '
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="' . h($id) . '">
          <button type="submit" class="f-btn">Delete</button>
        </form>
      </td>
    </tr>';
}
if ($count === 0) {
    $rows = '<tr><td colspan="5">No links yet.</td></tr>';
}

$flash = flash_take();
$flashBar = $flash === null ? '' : '<div class="f-msg f-msg-success" role="status"><span class="f-msg-icon">&#10003;</span><span>' . h($flash) . '</span></div>';

render_admin_page('Links', '<section class="f-card">
  <h1 class="f-title">Links</h1>
  <p class="f-subtitle">' . $count . ' link(s), most clicked first.</p>
  ' . $flashBar . '
  <div class="f-table-wrap">
    <table class="f-table">
      <thead><tr><th>Short link</th><th>Target</th><th>Password</th><th>Clicks</th><th>Actions</th></tr></thead>
      <tbody>' . $rows . '</tbody>
    </table>
  </div>
</section>', 'links');
