<?php
/**
 * Day 36 - CREATE and UPDATE in one file.
 *  GET  form.php       -> empty form (INSERT on POST)
 *  GET  form.php?id=3  -> prefilled form (UPDATE on POST)
 *  POST (valid)        -> redirect to index.php (PRG)
 */

declare(strict_types=1);

require __DIR__ . '/db.php';

$id      = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : 0);
$isEdit  = $id > 0;
$errors  = [];
$row     = [
    'title' => '', 'summary' => '', 'duration_days' => '30',
    'fee' => '0', 'mode' => 'offline',
];
$dbError = null;

try {
    $pdo = db();

    // ---- GET edit: load the existing row ----
    if ($isEdit && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        $stmt = $pdo->prepare('SELECT title, summary, duration_days, fee, mode
                                 FROM courses WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $found = $stmt->fetch();
        if ($found === false) {
            flash('Course #' . $id . ' does not exist.');
            header('Location: index.php');
            exit;
        }
        $row = $found;
    }

    // ---- POST: validate then INSERT or UPDATE ----
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_ok()) {
            $errors['csrf'] = 'Security token mismatch — please submit again.';
        }

        $row['title']         = trim((string) ($_POST['title'] ?? ''));
        $row['summary']       = trim((string) ($_POST['summary'] ?? ''));
        $row['duration_days'] = (string) ($_POST['duration_days'] ?? '30');
        $row['fee']           = (string) ($_POST['fee'] ?? '0');
        $row['mode']          = (string) ($_POST['mode'] ?? 'offline');

        if ($row['title'] === '') {
            $errors['title'] = 'Title is required.';
        } elseif (mb_strlen($row['title']) > 150) {
            $errors['title'] = 'Title must be 150 characters or fewer.';
        }

        $days = filter_var($row['duration_days'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 365],
        ]);
        if ($days === false) {
            $errors['duration_days'] = 'Duration must be a whole number between 1 and 365.';
        }

        if (!is_numeric($row['fee']) || (float) $row['fee'] < 0) {
            $errors['fee'] = 'Fee must be zero or a positive number.';
        }

        if (!in_array($row['mode'], ALLOWED_MODES, true)) {
            $errors['mode'] = 'Mode must be offline, online or hybrid.';
        }

        if ($errors === []) {
            if ($isEdit) {
                $stmt = $pdo->prepare(
                    'UPDATE courses
                        SET title = :title, summary = :summary, duration_days = :days,
                            fee = :fee, mode = :mode
                      WHERE id = :id'
                );
                $stmt->execute([
                    ':title'   => $row['title'],
                    ':summary' => $row['summary'],
                    ':days'    => (int) $days,
                    ':fee'     => number_format((float) $row['fee'], 2, '.', ''),
                    ':mode'    => $row['mode'],
                    ':id'      => $id,
                ]);
                // rowCount() = 0 is not an error: the values may be unchanged
                flash('Course #' . $id . ' saved (' . $stmt->rowCount() . ' row affected).');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO courses (title, summary, duration_days, fee, mode)
                     VALUES (:title, :summary, :days, :fee, :mode)'
                );
                $stmt->execute([
                    ':title'   => $row['title'],
                    ':summary' => $row['summary'],
                    ':days'    => (int) $days,
                    ':fee'     => number_format((float) $row['fee'], 2, '.', ''),
                    ':mode'    => $row['mode'],
                ]);
                flash('Course created with id #' . (int) $pdo->lastInsertId() . '.');
            }

            // Post/Redirect/Get: a refresh can no longer re-submit
            header('Location: index.php');
            exit;
        }
    }
} catch (PDOException $ex) {
    $dbError = 'Database unavailable — import database.sql first (see README).';
    error_log('[day36:form] ' . $ex->getMessage());
}

/** Render one labelled field with its error. */
function field_row(string $name, string $label, array $row, array $errors, string $inputHtml): string
{
    $hasError = isset($errors[$name]);
    $html  = '<p>';
    $html .= '<label for="f_' . e($name) . '">' . e($label) . '</label>';
    $html .= $inputHtml;
    if ($hasError) {
        $html .= '<span class="err">' . e($errors[$name]) . '</span>';
    }
    return $html . '</p>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Day 36 - <?= $isEdit ? 'Edit' : 'New' ?> course</title>
  <style>
    body { font-family: system-ui, "Segoe UI", Arial, sans-serif; line-height: 1.6;
           max-width: 720px; margin: 0 auto; padding: 16px; color: #1b1b1b; }
    h1 { color: #0b3d91; }
    label { display: block; font-weight: 600; margin-top: 10px; }
    input[type=text], input[type=number], textarea, select {
      width: 100%; padding: 9px 12px; border: 1px solid #94a3b8; border-radius: 6px;
      font-size: 1rem; box-sizing: border-box; }
    input:focus, textarea:focus, select:focus { outline: 3px solid #f59e0b; border-color: #f59e0b; }
    .err { color: #b91c1c; font-size: 0.88rem; font-weight: 600; display: block; margin-top: 4px; }
    .btn { padding: 10px 18px; border: 0; border-radius: 6px; background: #2563eb; color: #fff;
           font-weight: 600; cursor: pointer; font-size: 0.95rem; }
    .btn.secondary { background: #475569; text-decoration: none; display: inline-block; }
    .box { background: #fee2e2; border: 1px solid #b91c1c; padding: 10px 14px;
           border-radius: 8px; margin: 10px 0; }
    .muted { color: #64748b; font-size: 0.88rem; }
    .row2 { display: flex; gap: 12px; flex-wrap: wrap; }
    .row2 > p { flex: 1 1 200px; }
  </style>
</head>
<body>

<h1><?= $isEdit ? 'Edit course #' . (int) $id : 'New course' ?></h1>
<p class="muted">Every write is POST + CSRF-checked, then redirects (PRG).</p>

<?php if ($dbError !== null): ?>
  <div class="box" role="alert"><?= e($dbError) ?></div>
<?php endif; ?>

<?php if (isset($errors['csrf'])): ?>
  <div class="box" role="alert"><?= e($errors['csrf']) ?></div>
<?php endif; ?>

<form method="post" action="form.php<?= $isEdit ? '?id=' . (int) $id : '' ?>">
  <?= csrf_field() ?>
  <?php if ($isEdit): ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
  <?php endif; ?>

  <?= field_row('title', 'Title', $row, $errors,
      '<input type="text" id="f_title" name="title" maxlength="150" required value="'
      . e((string) $row['title']) . '">') ?>

  <?= field_row('summary', 'Summary', $row, $errors,
      '<textarea id="f_summary" name="summary" rows="4">' . e((string) $row['summary']) . '</textarea>') ?>

  <div class="row2">
    <?= field_row('duration_days', 'Duration (days)', $row, $errors,
        '<input type="number" id="f_duration_days" name="duration_days" min="1" max="365" value="'
        . e((string) $row['duration_days']) . '">') ?>

    <?= field_row('fee', 'Fee (BDT, demo)', $row, $errors,
        '<input type="number" id="f_fee" name="fee" min="0" step="0.01" value="'
        . e((string) $row['fee']) . '">') ?>
  </div>

  <?php $modeOptions = ''; ?>
  <?php foreach (ALLOWED_MODES as $mode): ?>
    <?php $modeOptions .= '<option value="' . e($mode) . '"'
        . ($row['mode'] === $mode ? ' selected' : '') . '>' . e($mode) . '</option>'; ?>
  <?php endforeach; ?>
  <?= field_row('mode', 'Mode', $row, $errors,
      '<select id="f_mode" name="mode">' . $modeOptions . '</select>') ?>

  <p>
    <button class="btn" type="submit"><?= $isEdit ? 'Save changes' : 'Create course' ?></button>
    <a class="btn secondary" href="index.php">Cancel</a>
  </p>
</form>

</body>
</html>
