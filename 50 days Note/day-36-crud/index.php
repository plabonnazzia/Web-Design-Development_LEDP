<?php
/**
 * Day 36 - READ: list + search courses, with delete forms (POST).
 */

declare(strict_types=1);

require __DIR__ . '/db.php';

$q       = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$sortKey = isset($_GET['sort']) ? (string) $_GET['sort'] : 'newest';
$courses = [];
$error   = null;

try {
    $pdo = db();

    // Wildcards go into the VALUE, never into the SQL text
    $sql = 'SELECT id, title, summary, duration_days, fee, mode, created_at
              FROM courses';
    $params = [];

    if ($q !== '') {
        $sql .= ' WHERE title LIKE :q';
        $params[':q'] = '%' . $q . '%';
    }

    // ORDER BY cannot be a placeholder -> whitelist through sort_clause()
    $sql .= ' ORDER BY ' . sort_clause($sortKey);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $courses = $stmt->fetchAll();
} catch (PDOException $ex) {
    $error = 'Database unavailable — import database.sql first (see README).';
    error_log('[day36] ' . $ex->getMessage());
}

$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Day 36 - CRUD: courses</title>
  <style>
    body { font-family: system-ui, "Segoe UI", Arial, sans-serif; line-height: 1.6;
           max-width: 960px; margin: 0 auto; padding: 16px; color: #1b1b1b; }
    h1 { color: #0b3d91; }
    table { border-collapse: collapse; width: 100%; margin: 12px 0; }
    th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; font-size: 0.93rem;
             vertical-align: top; }
    th { background: #0b3d91; color: #fff; }
    tr:nth-child(even) td { background: #f8fafc; }
    .btn { display: inline-block; padding: 6px 14px; border: 0; border-radius: 6px;
           background: #2563eb; color: #fff; text-decoration: none; font-size: 0.9rem;
           font-weight: 600; cursor: pointer; }
    .btn.danger { background: #b91c1c; }
    .btn.secondary { background: #475569; }
    .toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin: 12px 0; }
    input[type=search], select { padding: 7px 10px; border: 1px solid #94a3b8; border-radius: 6px; }
    .flash { background: #dcfce7; border: 1px solid #16a34a; padding: 10px 14px;
             border-radius: 8px; margin: 10px 0; }
    .err { background: #fee2e2; border: 1px solid #b91c1c; padding: 10px 14px;
           border-radius: 8px; margin: 10px 0; }
    .muted { color: #64748b; font-size: 0.88rem; }
    .mode { background: #e0e7ff; color: #1e3a8a; border-radius: 4px; padding: 1px 7px;
            font-size: 0.8rem; font-weight: 600; }
    form.inline { display: inline; }
  </style>
</head>
<body>

<h1>Courses (CRUD demo)</h1>
<p class="muted">Dummy course data. Create → <code>form.php</code>, Update → <code>form.php?id=…</code>,
  Delete → POST to <code>delete.php</code>.</p>

<?php if ($flash !== null): ?>
  <div class="flash" role="status"><?= e($flash) ?></div>
<?php endif; ?>

<?php if ($error !== null): ?>
  <div class="err" role="alert">
    <?= e($error) ?><br>
    <span class="muted">In my sandbox this is the expected state — no MySQL server was available
      to execute these queries, so the SQL is lint/review-verified only.</span>
  </div>
<?php endif; ?>

<form class="toolbar" method="get" action="index.php">
  <label for="q" class="muted">Search title</label>
  <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="e.g. wordpress">
  <label for="sort" class="muted">Sort</label>
  <select id="sort" name="sort">
    <?php foreach (['newest' => 'Newest', 'title' => 'Title A→Z', 'fee' => 'Fee low→high'] as $key => $label): ?>
      <option value="<?= e($key) ?>"<?= $sortKey === $key ? ' selected' : '' ?>><?= e($label) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Apply</button>
  <a class="btn secondary" href="form.php">+ New course</a>
</form>

<?php if ($error === null): ?>
  <table>
    <tr>
      <th>#</th><th>Title</th><th>Days</th><th>Fee (BDT)</th><th>Mode</th><th>Created</th><th>Actions</th>
    </tr>
    <?php if ($courses === []): ?>
      <tr><td colspan="7">No courses match “<?= e($q) ?>”.</td></tr>
    <?php endif; ?>
    <?php foreach ($courses as $course): ?>
      <tr>
        <td><?= (int) $course['id'] ?></td>
        <td>
          <strong><?= e((string) $course['title']) ?></strong><br>
          <span class="muted"><?= e((string) $course['summary']) ?></span>
        </td>
        <td><?= (int) $course['duration_days'] ?></td>
        <td><?= number_format((float) $course['fee'], 2) ?></td>
        <td><span class="mode"><?= e((string) $course['mode']) ?></span></td>
        <td><?= e((string) $course['created_at']) ?></td>
        <td>
          <a class="btn secondary" href="form.php?id=<?= (int) $course['id'] ?>">Edit</a>
          <!-- Delete is a POST form: links must never change state -->
          <form class="inline" method="post" action="delete.php"
                onsubmit="return confirm('Delete this demo course?');">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $course['id'] ?>">
            <button class="btn danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <p class="muted"><?= count($courses) ?> row(s). Every value above is passed through
    <code>e()</code> — output escaping, not input cleaning.</p>
<?php endif; ?>

</body>
</html>
