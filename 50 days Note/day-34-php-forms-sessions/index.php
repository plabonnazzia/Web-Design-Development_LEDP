<?php
/**
 * Day 34 - form handling, validation, sessions.
 * Run: php -S localhost:8000
 *
 * Security notes (deliberately visible for study):
 *  - every echoed value goes through htmlspecialchars()
 *  - a per-session CSRF token guards the POST
 *  - validation happens SERVER-SIDE; the HTML attributes are UX only
 */

// --- Session must start before any output ---
session_set_cookie_params([
    'httponly' => true,                        // JS cannot read the cookie
    'samesite' => 'Lax',                       // basic CSRF defence
    // 'secure' => true,                        // enable when served over HTTPS
]);
session_start();

header('Content-Type: text/html; charset=utf-8');

function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

// --- CSRF token: create once per session, compare with hash_equals() ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- Application state kept in the session (demo only; DB comes day 37) ---
$_SESSION['visits']  = ($_SESSION['visits'] ?? 0) + 1;
$_SESSION['first_seen'] = $_SESSION['first_seen'] ?? date('Y-m-d H:i:s');

$errors   = [];
$old      = ['name' => '', 'email' => '', 'phone' => '', 'message' => ''];
$sent     = false;
$csrfPass = true;

/* ==================================================================
   PROCESS POST
   ================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) CSRF check FIRST — reject forged submissions
    $given = isset($_POST['csrf']) ? (string) $_POST['csrf'] : '';
    $csrfPass = hash_equals($_SESSION['csrf_token'], $given);

    // 2) Collect raw input (strings only), remember it for redisplay
    foreach ($old as $key => $_) {
        $old[$key] = isset($_POST[$key]) ? trim((string) $_POST[$key]) : '';
    }

    // 3) Validate — trim already applied; now presence, format, length
    if ($old['name'] === '') {
        $errors['name'] = 'Name is required.';
    } elseif (mb_strlen($old['name']) > 80) {
        $errors['name'] = 'Name must be 80 characters or fewer.';
    }

    if ($old['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'That does not look like a valid email address.';
    }

    if ($old['phone'] === '') {
        $errors['phone'] = 'Phone is required (demo format: 01XXXXXXXXX).';
    } elseif (!preg_match('/^01[0-9]{9}$/', $old['phone'])) {
        $errors['phone'] = 'Phone must be 11 digits starting with 01 (e.g. 01XXXXXXXXX).';
    }

    if ($old['message'] === '') {
        $errors['message'] = 'Message is required.';
    } elseif (mb_strlen($old['message']) > 1000) {
        $errors['message'] = 'Message must be 1000 characters or fewer.';
    }

    if (!$csrfPass) {
        $errors['csrf'] = 'Security token mismatch — please submit the form again.';
    }

    // 4) Everything valid → handle it (here: flash + "redirect" via ?sent=1)
    if ($errors === []) {
        $_SESSION['flash'] = 'Thanks ' . $old['name']
            . ' — your demo enquiry was accepted (nothing was actually sent anywhere).';
        $_SESSION['demo_submissions'][] = [
            'name'  => $old['name'],
            'email' => $old['email'],
            'at'    => date('Y-m-d H:i:s'),
        ];
        // Post/Redirect/Get: prevents double-submit on refresh
        header('Location: ?sent=1');
        exit;
    }
}

// Read a one-time flash message (then delete it)
$flash = null;
if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
if (isset($_GET['sent']) && $flash === null && !empty($_SESSION['last_flash'])) {
    $flash = $_SESSION['last_flash'];
}
if ($flash !== null) {
    $_SESSION['last_flash'] = $flash; // keep it for the redirect landing
}
$sent = isset($_GET['sent']);

// Reset-session button
if (isset($_GET['reset'])) {
    session_destroy();
    header('Location: ?');
    exit;
}

function field(string $name, string $label, string $type, array $old, array $errors, string $hint = ''): string
{
    $id = 'f_' . $name;
    $value = e($old[$name] ?? '');
    $err = isset($errors[$name])
        ? '<div class="err" role="alert">' . e($errors[$name]) . '</div>'
        : '';
    $described = isset($errors[$name]) ? ' aria-describedby="' . $id . '_err"' : '';
    $ariaInvalid = isset($errors[$name]) ? ' aria-invalid="true"' : '';
    $hintHtml = $hint !== '' ? '<div class="hint">' . e($hint) . '</div>' : '';

    return '<p>'
        . '<label for="' . $id . '">' . e($label) . '</label>'
        . '<input type="' . e($type) . '" id="' . $id . '" name="' . e($name) . '" '
        . 'value="' . $value . '"' . $described . $ariaInvalid . '>'
        . $hintHtml . $err
        . '</p>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Day 34 - PHP forms, validation, sessions</title>
  <style>
    body { font-family: system-ui, "Segoe UI", Arial, sans-serif; line-height: 1.6;
           max-width: 760px; margin: 0 auto; padding: 16px; color: #1b1b1b; }
    h2 { color: #0b3d91; border-bottom: 1px solid #e3e8ef; padding-bottom: 4px; }
    label { display: block; font-weight: 600; margin-top: 10px; }
    input, textarea { width: 100%; padding: 9px 12px; border: 1px solid #94a3b8;
                      border-radius: 6px; font-size: 1rem; box-sizing: border-box; }
    input:focus, textarea:focus { outline: 3px solid #f59e0b; outline-offset: 1px; border-color: #f59e0b; }
    button { padding: 10px 20px; border: 0; border-radius: 6px; background: #2563eb;
             color: #fff; font-weight: 600; cursor: pointer; font-size: 1rem; margin-top: 8px; }
    button.secondary { background: #475569; }
    .err { color: #b91c1c; font-size: 0.9rem; font-weight: 600; margin-top: 4px; }
    .hint { color: #64748b; font-size: 0.85rem; margin-top: 4px; }
    .flash { background: #dcfce7; border: 1px solid #16a34a; color: #14532d;
             padding: 12px 16px; border-radius: 8px; margin: 12px 0; }
    .session-box { background: #eef4ff; border: 1px dashed #2563eb; padding: 12px 16px;
                   border-radius: 8px; margin: 16px 0; font-size: 0.95rem; }
    .muted { color: #64748b; font-size: 0.9rem; }
    table { border-collapse: collapse; width: 100%; margin-top: 8px; }
    th, td { border: 1px solid #cbd5e1; padding: 6px 10px; text-align: left; font-size: 0.92rem; }
    th { background: #0b3d91; color: #fff; }
  </style>
</head>
<body>

<h1>Day 34 — Forms, validation, sessions</h1>

<?php if ($flash !== null): ?>
  <div class="flash" role="status"><?= e($flash) ?></div>
<?php endif; ?>

<?php if (isset($errors['csrf'])): ?>
  <div class="err" role="alert"><?= e($errors['csrf']) ?></div>
<?php endif; ?>

<!-- ================= FORM ================= -->
<h2>Enquiry form (demo)</h2>
<p class="muted">
  Server-side validation: required → format → length. Try submitting empty or
  with <code>not-an-email</code> / <code>12345</code> as phone.
</p>

<form action="" method="post" novalidate>
  <!-- CSRF token: hidden, but the server enforces it -->
  <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_token']) ?>">

  <?= field('name', 'Name', 'text', $old, $errors, 'Up to 80 characters.') ?>

  <?= field('email', 'Email', 'email', $old, $errors, 'Checked with filter_var().') ?>

  <?= field('phone', 'Mobile number', 'tel', $old, $errors, 'Pattern: 01 + 9 digits (dummy format).') ?>

  <p>
    <label for="f_message">Message</label>
    <textarea id="f_message" name="message" rows="5"
              maxlength="1000"><?= e($old['message']) ?></textarea>
    <?php if (isset($errors['message'])): ?>
      <div class="err" role="alert"><?= e($errors['message']) ?></div>
    <?php endif; ?>
  </p>

  <button type="submit">Send enquiry</button>
</form>

<?php if ($sent && $errors === []): ?>
  <h2>What just happened?</h2>
  <ol>
    <li>You POSTed the form; PHP filled <code>$_POST</code> for us.</li>
    <li>We validated every field <em>on the server</em> (HTML rules can be bypassed).</li>
    <li>Values passed → a flash message was stored in <code>$_SESSION</code>.</li>
    <li><code>header('Location: ?sent=1')</code> did the Post/Redirect/Get dance.</li>
    <li>This render read the flash once and deleted it (one-time message).</li>
  </ol>
<?php endif; ?>

<!-- ================= SESSION DEMO ================= -->
<h2>Session state</h2>
<div class="session-box">
  <strong>Visits this session:</strong> <?= (int) $_SESSION['visits'] ?><br>
  <strong>First seen:</strong> <?= e((string) $_SESSION['first_seen']) ?><br>
  <strong>Session ID length:</strong> <?= strlen(session_id()) ?> chars (never expose the raw ID!)<br>
  <strong>Accepted demo submissions stored:</strong>
  <?= isset($_SESSION['demo_submissions']) ? count($_SESSION['demo_submissions']) : 0 ?>
</div>

<?php if (!empty($_SESSION['demo_submissions'])): ?>
  <table>
    <caption class="muted">Stored in $_SESSION only — a database arrives on day 37</caption>
    <tr><th>Name</th><th>Email</th><th>Accepted at</th></tr>
    <?php foreach ($_SESSION['demo_submissions'] as $row): ?>
      <tr>
        <td><?= e($row['name']) ?></td>
        <td><?= e($row['email']) ?></td>
        <td><?= e($row['at']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>

<p>
  <a href="?reset=1"><button type="button" class="secondary">Reset session</button></a>
</p>

<p class="muted">Day 34 — next: MySQL, PDO and creating tables (database.sql).</p>

</body>
</html>
