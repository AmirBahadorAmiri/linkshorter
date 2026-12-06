<?php

require '../tools/bootstrap.php';
require '../tools/auth.php';
require '../tools/layout.php';
require '../tools/SQLHelper.php';

session_boot();
require_admin();

$sqlManager = new SQLHelper();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'status') {
    csrf_verify();
    $complaint_id = filter_var($_POST['complaint_id'] ?? null, FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if ($complaint_id !== false && $complaint_id !== null
        && in_array($status, ['new', 'reviewing', 'resolved', 'rejected'], true)) {
        $sqlManager->queryPrepared(
            "UPDATE `amirbaha_complaint_tb` SET status = ? WHERE complaint_id = ?",
            "si",
            [$status, $complaint_id]
        );
        flash_set('Status updated.');
    }
    header('Location: complaints.php');
    exit;
}

$result = $sqlManager->queryPrepared(
    "SELECT complaint_id, tracking_code, url_id, email, phone, message, status, created_at
     FROM `amirbaha_complaint_tb` ORDER BY created_at DESC LIMIT 200",
    "",
    []
);

$statusLabels = ['new' => 'New', 'reviewing' => 'Reviewing', 'resolved' => 'Resolved', 'rejected' => 'Rejected'];
$rows = '';
$count = 0;
while ($result && ($row = $result->fetch_assoc())) {
    $count++;
    $options = '';
    foreach ($statusLabels as $value => $label) {
        $options .= '<option value="' . h($value) . '"' . ($row['status'] === $value ? ' selected' : '') . '>' . h($label) . '</option>';
    }
    $rows .= '<tr>
      <td>' . h((string) $row['tracking_code']) . '</td>
      <td>' . ($row['url_id'] === null ? '(link deleted)' : h((string) $row['url_id'])) . '</td>
      <td>' . h((string) $row['email']) . '</td>
      <td>
        <form action="complaints.php" method="post" class="f-actions">
          ' . csrf_field() . '
          <input type="hidden" name="action" value="status">
          <input type="hidden" name="complaint_id" value="' . (int) $row['complaint_id'] . '">
          <div class="f-field">
            <select name="status">' . $options . '</select>
          </div>
          <button type="submit" class="f-btn">Save</button>
        </form>
        <details>
          <summary>Details</summary>
          <p>' . h((string) $row['phone']) . '<br>' . nl2br(h((string) $row['message'])) . '<br><span class="f-hint">' . h((string) $row['created_at']) . '</span></p>
        </details>
      </td>
    </tr>';
}
if ($count === 0) {
    $rows = '<tr><td colspan="4">No complaints yet.</td></tr>';
}

$flash = flash_take();
$flashBar = $flash === null ? '' : '<div class="f-msg f-msg-success" role="status"><span class="f-msg-icon">&#10003;</span><span>' . h($flash) . '</span></div>';

render_admin_page('Complaints', '<section class="f-card">
  <h1 class="f-title">Complaints</h1>
  <p class="f-subtitle">' . $count . ' complaint(s), newest first.</p>
  ' . $flashBar . '
  <div class="f-table-wrap">
    <table class="f-table">
      <thead><tr><th>Tracking code</th><th>Link</th><th>Email</th><th>Status</th></tr></thead>
      <tbody>' . $rows . '</tbody>
    </table>
  </div>
</section>', 'complaints');
