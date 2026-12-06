<?php

require_once __DIR__ . '/bootstrap.php';

function render_complaint_form(array $old = [], ?string $error = null): string {
    $phone = h((string) ($old['phone'] ?? ''));
    $email = h((string) ($old['email'] ?? ''));
    $url = h((string) ($old['url'] ?? ''));
    $message = h((string) ($old['message'] ?? ''));
    $errorBar = $error === null ? '' : '<div class="f-msg f-msg-error" role="alert"><span class="f-msg-icon">!</span><span>' . h($error) . '</span></div>';
    return '<section class="f-card">
  <h2 class="f-title">Report a link</h2>
  <p class="f-subtitle">Something wrong with a short link? Tell us and get a tracking code.</p>
  ' . $errorBar . '
  <form action="complain.php" method="post" class="f-form">
    ' . csrf_field() . '
    <div class="f-field">
      <label for="phone">Phone</label>
      <input type="tel" name="phone" id="phone" value="' . $phone . '" placeholder="+1 555 0100" required>
    </div>
    <div class="f-field">
      <label for="email">Email</label>
      <input type="email" name="email" id="email" value="' . $email . '" placeholder="you@example.com" required>
    </div>
    <div class="f-field">
      <label for="url">Short link</label>
      <input type="text" name="url" id="url" value="' . $url . '" placeholder="http://localhost/.../?url_id=abc123 or abc123" required>
    </div>
    <div class="f-field">
      <label for="message">Message</label>
      <textarea name="message" id="message" rows="4" minlength="10" maxlength="5000" placeholder="What is wrong with this link?" required>' . $message . '</textarea>
      <span class="f-hint">10 to 5000 characters.</span>
    </div>
    <button type="submit" class="f-btn f-btn-primary">Submit complaint</button>
  </form>
  <p class="f-hint"><a href="track.php">Track a complaint</a></p>
</section>';
}
