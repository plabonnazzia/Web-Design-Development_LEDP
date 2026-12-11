<?php
/**
 * Day 37 - admin: login + dashboard (list/update/delete).
 * Every state change is POST + CSRF. No action link changes data.
 */

declare(strict_types=1);

require __DIR__ . '/functions.php';

$loginError = null;
$dbError    = null;

// ---------- logout ----------
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    logout();
    flash('You are logged out.');
    header('Location: admin.php');
    exit;
}

// ---------- handle POST actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash('Security token mismatch — nothing was changed.');
        header('Location: admin.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'login') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (attempt_login($username, $password)) {
            flash('Welcome back, ' . $username . '.');
            header('Location: admin.php');
            exit;
        }
        // Deliberately vague: never reveal whether the username exists
        $loginError = 'Wrong username or password.';
    } elseif ($action === 'toggle_read' || $action === 'delete_contact'
              || $action === 'set_status') {
        require_admin();
        $id = (int) ($_POST['id'] ?? 0);

        try {
            $pdo = db();

            if ($id < 1) {
                flash('Invalid record id — nothing was changed.');
            } elseif ($action === 'delete_contact') {
                $stmt = $pdo->prepare('DELETE FROM contacts WHERE id = :id LIMIT 1');
                $stmt->execute([':id' => $id]);
                flash($stmt->rowCount() === 1
                    ? 'Message #' . $id . ' deleted.'
                    : 'Message #' . $id . ' was not found.');
            } elseif ($action === 'toggle_read') {
                $stmt = $pdo->prepare('UPDATE contacts SET is_read = 1 - is_read WHERE id = :id');
                $stmt->execute([':id' => $id]);
                flash($stmt->rowCount() === 1
                    ? 'Message #' . $id . ' read-state flipped.'
                    : 'Message #' . $id . ' was not found.');
            } elseif ($action === 'set_status') {
                $status = (string) ($_POST['status'] ?? '');
                if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
                    flash('Unknown status — nothing was changed.');
                } else {
                    $stmt = $pdo->prepare('UPDATE admissions SET status = :s WHERE id = :id LIMIT 1');
                    $stmt->execute([':s' => $status, ':id' => $id]);
                    flash('Admission #' . $id . ' set to ' . $status . '.');
                }
            }
        } catch (PDOException $ex) {
            flash('Database error — nothing was changed.');
            error_log('[day37:admin] ' . $ex->getMessage());
        }
    }

    if ($loginError === null) {
        header('Location: admin.php');
        exit;
    }
}

$admin = current_admin();
$contacts = [];
$admissions = [];

// ---------- dashboard data ----------
if ($admin !== null) {
    try {
        $pdo = db();
        $contacts = $pdo->query(
            'SELECT id, name, email, phone, message, is_read, created_at
               FROM contacts ORDER BY is_read ASC, created_at DESC LIMIT 50'
        )->fetchAll();

        $admissions = $pdo->query(
            'SELECT id, name, email, phone, course, status, created_at
               FROM admissions ORDER BY created_at DESC LIMIT 50'
        )->fetchAll();
    } catch (PDOException $ex) {
        $dbError = 'Database unavailable — import database.sql (see README).';
        error_log('[day37:admin:list] ' . $ex->getMessage());
    }
}

$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Day 37 - Admin (demo)</title>
  <meta name="robots" content="noindex, nofollow">
  <style>
    body { font-family: system-ui, "Segoe UI", Arial, sans-serif; line-height: 1.6;
           max-width: 1000px; margin: 0 auto; padding: 16px; color: #1b1b1b; }
    h1 { color: #0b3d91; font-size: 1.5rem; margin-bottom: 4px; }
    h2 { color: #0b3d91; font-size: 1.2rem; border-bottom: 1px solid #e3e8ef; padding-bottom: 4px; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left;
             font-size: 0.9rem; vertical-align: top; }
    th { background: #0b3d91; color: #fff; }
    .btn { padding: 6px 12px; border: 0; border-radius: 6px; background: #2563eb; color: #fff;
           font-weight: 600; font-size: 0.85rem; cursor: pointer; }
    .btn.danger { background: #b91c1c; }
    .btn.ghost { background: #475569; }
    form.inline { display: inline; }
    input[type=text], input[type=password], select {
      padding: 8px 12px; border: 1px solid #94a3b8; border-radius: 6px; font-size: 0.95rem; }
    label { display: block; font-weight: 600; margin-top: 10px; }
    .card { border: 1px solid #e3e8ef; border-radius: 12px; padding: 20px; max-width: 420px;
            margin: 24px auto; box-shadow: 0 1px 3px rgba(16,35,63,.08); }
    .flash { background: #dcfce7; border: 1px solid #16a34a; padding: 10px 14px;
             border-radius: 8px; margin: 10px 0; }
    .err { background: #fee2e2; border: 1px solid #b91c1c; padding: 10px 14px;
           border-radius: 8px; margin: 10px 0; }
    .muted { color: #64748b; font-size: 0.87rem; }
    .pill { border-radius: 999px; padding: 2px 10px; font-size: 0.78rem; font-weight: 700; }
    .pill.unread { background: #fef3c7; color: #92400e; }
    .pill.read { background: #e2e8f0; color: #334155; }
    .pill.pending { background: #fef3c7; color: #92400e; }
    .pill.approved { background: #dcfce7; color: #166534; }
    .pill.rejected { background: #fee2e2; color: #991b1b; }
    .topbar { display: flex; justify-content: space-between; align-items: center;
              flex-wrap: wrap; gap: 10px; }
  </style>
</head>
<body>

<?php if ($admin === null): ?>

  <div class="card">
    <h1>Admin login (demo)</h1>
    <p class="muted">Demo credentials: <code>admin</code> / <code>demo1234</code></p>

    <?php if ($loginError !== null): ?>
      <div class="err" role="alert"><?= e($loginError) ?></div>
    <?php endif; ?>

    <form method="post" action="admin.php">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="login">
      <p>
        <label for="a_user">Username</label>
        <input type="text" id="a_user" name="username" autocomplete="username" required>
      </p>
      <p>
        <label for="a_pass">Password</label>
        <input type="password" id="a_pass" name="password" autocomplete="current-password" required>
      </p>
      <button class="btn" type="submit">Log in</button>
    </form>
    <p class="muted">Passwords are checked with <code>password_verify()</code> against a bcrypt hash.</p>
  </div>

<?php else: ?>

  <div class="topbar">
    <div>
      <h1>Dashboard (demo)</h1>
      <p class="muted">Signed in as <strong><?= e((string) $admin['username']) ?></strong>
        (<?= e((string) $admin['role']) ?>)</p>
    </div>
    <a class="btn ghost" href="admin.php?action=logout">Log out</a>
  </div>

  <?php if ($flash !== null): ?>
    <div class="flash" role="status"><?= e($flash) ?></div>
  <?php endif; ?>

  <?php if ($dbError !== null): ?>
    <div class="err" role="alert">
      <?= e($dbError) ?>
      <br><span class="muted">Expected in my sandbox — the queries were reviewed, not executed.</span>
    </div>
  <?php endif; ?>

  <h2>Contact messages (<?= count($contacts) ?>)</h2>
  <table>
    <tr><th>#</th><th>From</th><th>Message</th><th>Received</th><th>State</th><th>Actions</th></tr>
    <?php if ($contacts === []): ?>
      <tr><td colspan="6" class="muted">No messages (or the database is unavailable).</td></tr>
    <?php endif; ?>
    <?php foreach ($contacts as $c): ?>
      <tr>
        <td><?= (int) $c['id'] ?></td>
        <td>
          <strong><?= e((string) $c['name']) ?></strong><br>
          <span class="muted"><?= e((string) $c['email']) ?><br>
          <?= e((string) ($c['phone'] ?? '')) ?></span>
        </td>
        <td><?= e((string) $c['message']) ?></td>
        <td class="muted"><?= e((string) $c['created_at']) ?></td>
        <td>
          <span class="pill <?= ((int) $c['is_read'] === 1) ? 'read' : 'unread' ?>">
            <?= ((int) $c['is_read'] === 1) ? 'read' : 'unread' ?>
          </span>
        </td>
        <td>
          <form class="inline" method="post" action="admin.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="toggle_read">
            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <button class="btn" type="submit">Toggle read</button>
          </form>
          <form class="inline" method="post" action="admin.php"
                onsubmit="return confirm('Delete message #<?= (int) $c['id'] ?>?');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_contact">
            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <button class="btn danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>

  <h2>Admissions (<?= count($admissions) ?>)</h2>
  <table>
    <tr><th>#</th><th>Applicant</th><th>Course</th><th>Status</th><th>Set status</th></tr>
    <?php if ($admissions === []): ?>
      <tr><td colspan="5" class="muted">No applications (or the database is unavailable).</td></tr>
    <?php endif; ?>
    <?php foreach ($admissions as $a): ?>
      <tr>
        <td><?= (int) $a['id'] ?></td>
        <td>
          <strong><?= e((string) $a['name']) ?></strong><br>
          <span class="muted"><?= e((string) $a['email']) ?> · <?= e((string) $a['phone']) ?></span>
        </td>
        <td><?= e((string) $a['course']) ?></td>
        <td><span class="pill <?= e((string) $a['status']) ?>"><?= e((string) $a['status']) ?></span></td>
        <td>
          <form class="inline" method="post" action="admin.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="set_status">
            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <label class="muted" for="st_<?= (int) $a['id'] ?>">New status</label>
            <select id="st_<?= (int) $a['id'] ?>" name="status">
              <?php foreach (['pending', 'approved', 'rejected'] as $status): ?>
                <option value="<?= e($status) ?>"<?= $a['status'] === $status ? ' selected' : '' ?>>
                  <?= e($status) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <button class="btn" type="submit">Apply</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>

  <p class="muted">
    Every button above is a POST form carrying a CSRF token — no state-changing GET links exist.
    In WordPress this becomes a nonce + <code>current_user_can()</code> check (projects 01–07).
  </p>

<?php endif; ?>

</body>
</html>
