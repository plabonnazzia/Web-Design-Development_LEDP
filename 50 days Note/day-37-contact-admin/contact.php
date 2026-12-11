<?php
/**
 * Day 37 - public contact form: validate -> INSERT -> PRG.
 * Layout mirrors the day-31 template's contact section.
 */

declare(strict_types=1);

require __DIR__ . '/functions.php';

$errors  = [];
$old     = ['name' => '', 'email' => '', 'phone' => '', 'message' => ''];
$dbError = null;

// Timestamp for the "too fast to be human" check
$_SESSION['contact_started_at'] = $_SESSION['contact_started_at'] ?? time();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $errors['csrf'] = 'Security token mismatch — please submit the form again.';
    } else {
        foreach ($old as $key => $_) {
            $old[$key] = trim((string) ($_POST[$key] ?? ''));
        }

        $errors = validate_contact($_POST);

        if ($errors === [] && looks_like_a_bot($_POST)) {
            // Silently pretend success: bots learn nothing from a rejection
            flash('Thank you — your message has been received.');
            header('Location: contact.php?sent=1');
            exit;
        }

        if ($errors === []) {
            try {
                $stmt = db()->prepare(
                    'INSERT INTO contacts (name, email, phone, message)
                     VALUES (:name, :email, :phone, :message)'
                );
                $stmt->execute([
                    ':name'    => $old['name'],
                    ':email'   => $old['email'],
                    ':phone'   => $old['phone'] !== '' ? $old['phone'] : null,
                    ':message' => $old['message'],
                ]);

                flash('Thank you ' . $old['name']
                    . ' — your message was saved (reference #' . (int) db()->lastInsertId() . ').');
                unset($_SESSION['contact_started_at']);

                header('Location: contact.php?sent=1');
                exit;
            } catch (PDOException $ex) {
                $dbError = 'The message could not be saved because the database is unavailable.';
                error_log('[day37:contact] ' . $ex->getMessage());
            }
        }
    }
}

$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Day 37 - Contact (demo coaching centre)</title>
  <style>
    body { font-family: system-ui, "Segoe UI", Arial, sans-serif; line-height: 1.6;
           max-width: 760px; margin: 0 auto; padding: 16px; color: #1b1b1b; }
    header.hero { background: linear-gradient(135deg, #0b3d91, #1d4ed8); color: #fff;
                  padding: 28px 24px; border-radius: 12px; }
    header.hero h1 { margin: 0 0 6px; font-size: 1.6rem; }
    header.hero p { margin: 0; color: #dbe7f5; }
    h2 { color: #0b3d91; margin-top: 28px; }
    label { display: block; font-weight: 600; margin-top: 10px; }
    input, textarea { width: 100%; padding: 9px 12px; border: 1px solid #94a3b8;
                      border-radius: 6px; font-size: 1rem; box-sizing: border-box; }
    input:focus, textarea:focus { outline: 3px solid #f59e0b; border-color: #f59e0b; }
    button { padding: 10px 20px; border: 0; border-radius: 6px; background: #f59e0b;
             color: #1a202c; font-weight: 700; font-size: 1rem; cursor: pointer; margin-top: 12px; }
    .err { color: #b91c1c; font-size: 0.88rem; font-weight: 600; display: block; margin-top: 4px; }
    .flash { background: #dcfce7; border: 1px solid #16a34a; padding: 12px 16px;
             border-radius: 8px; margin: 14px 0; }
    .db { background: #fee2e2; border: 1px solid #b91c1c; padding: 12px 16px;
          border-radius: 8px; margin: 14px 0; }
    .muted { color: #64748b; font-size: 0.88rem; }
    /* Honeypot: hidden from humans, still in the DOM for naive bots */
    .hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
  </style>
</head>
<body>

<header class="hero">
  <h1>Shikkha Coaching (demo)</h1>
  <p>Contact form writing to MySQL — a fictional institution, dummy data only.</p>
</header>

<?php if ($flash !== null): ?>
  <div class="flash" role="status"><?= e($flash) ?></div>
<?php endif; ?>

<?php if ($dbError !== null): ?>
  <div class="db" role="alert">
    <?= e($dbError) ?>
    <br><span class="muted">Expected in my sandbox: no MySQL server was available, so the
      INSERT path is review-verified only. Run Docker/XAMPP to test it for real.</span>
  </div>
<?php endif; ?>

<?php if (isset($errors['csrf'])): ?>
  <div class="db" role="alert"><?= e($errors['csrf']) ?></div>
<?php endif; ?>

<h2>Send a message</h2>
<form method="post" action="contact.php" novalidate>
  <?= csrf_field() ?>

  <!-- Honeypot: real users never fill this -->
  <div class="hp" aria-hidden="true">
    <label for="hp_website">Website</label>
    <input type="text" id="hp_website" name="website" tabindex="-1" autocomplete="off">
  </div>

  <p>
    <label for="c_name">Name</label>
    <input type="text" id="c_name" name="name" maxlength="120" value="<?= e($old['name']) ?>">
    <?php if (isset($errors['name'])): ?><span class="err"><?= e($errors['name']) ?></span><?php endif; ?>
  </p>

  <p>
    <label for="c_email">Email</label>
    <input type="email" id="c_email" name="email" maxlength="190" value="<?= e($old['email']) ?>">
    <?php if (isset($errors['email'])): ?><span class="err"><?= e($errors['email']) ?></span><?php endif; ?>
  </p>

  <p>
    <label for="c_phone">Mobile (optional)</label>
    <input type="tel" id="c_phone" name="phone" maxlength="11" value="<?= e($old['phone']) ?>"
           placeholder="01XXXXXXXXX">
    <?php if (isset($errors['phone'])): ?><span class="err"><?= e($errors['phone']) ?></span><?php endif; ?>
  </p>

  <p>
    <label for="c_message">Message</label>
    <textarea id="c_message" name="message" rows="5" maxlength="1000"><?= e($old['message']) ?></textarea>
    <?php if (isset($errors['message'])): ?><span class="err"><?= e($errors['message']) ?></span><?php endif; ?>
  </p>

  <button type="submit">Send message</button>
</form>

<p class="muted">
  Admin dashboard: <a href="admin.php">admin.php</a> (demo login <code>admin</code> /
  <code>demo1234</code> — change it in any real deployment).
</p>

</body>
</html>
