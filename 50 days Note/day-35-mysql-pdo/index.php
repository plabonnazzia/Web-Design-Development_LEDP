<?php
/**
 * Day 35 - schema browser.
 * If MySQL is reachable: list tables + row counts + the 5 most recent notices.
 * If not: show setup instructions (this is the path testable without a DB).
 */

declare(strict_types=1);

require __DIR__ . '/db.php';

$connectionError = null;
$tables = [];
$notices = [];

try {
    $pdo = db();

    // SHOW TABLES returns one column per row -- fetch with numeric index
    $rows = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM);
    foreach ($rows as $row) {
        $table = (string) $row[0];
        // Table names cannot be bound as placeholders; whitelist instead
        if (!preg_match('/^[a-z0-9_]+$/i', $table)) {
            continue;
        }
        $count = (int) $pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
        $tables[$table] = $count;
    }

    // Prepared statement + bound parameter (the pattern used from here on)
    $stmt = $pdo->prepare(
        'SELECT title, published_on, is_pinned
           FROM notices
       ORDER BY is_pinned DESC, published_on DESC
          LIMIT :limit'
    );
    $stmt->bindValue(':limit', 5, PDO::PARAM_INT);
    $stmt->execute();
    $notices = $stmt->fetchAll();
} catch (PDOException $ex) {
    // Deliberately do NOT print $ex->getMessage() to the page: it can leak
    // host names, usernames and query fragments.
    $connectionError = 'Could not connect to the demo database.';
    error_log('[day35] PDO connection failed: ' . $ex->getMessage());
}

/** 7-day rule, SQL-side equivalent shown for reference (see the query below). */
$sevenDaysAgo = date('Y-m-d', strtotime('-7 days'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Day 35 - MySQL &amp; PDO</title>
  <style>
    body { font-family: system-ui, "Segoe UI", Arial, sans-serif; line-height: 1.6;
           max-width: 900px; margin: 0 auto; padding: 16px; color: #1b1b1b; }
    h2 { color: #0b3d91; border-bottom: 1px solid #e3e8ef; padding-bottom: 4px; }
    code { background: #0f172a; color: #d1fae5; padding: 1px 6px; border-radius: 6px;
           font-family: Consolas, monospace; font-size: 0.9em; }
    pre { background: #0f172a; color: #d1fae5; padding: 12px; border-radius: 6px;
          overflow-x: auto; font-size: 0.88rem; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #cbd5e1; padding: 6px 10px; text-align: left; font-size: 0.93rem; }
    th { background: #0b3d91; color: #fff; }
    .warn { background: #fff7ed; border: 1px solid #f59e0b; border-left-width: 6px;
            padding: 14px 18px; border-radius: 8px; }
    .ok { background: #dcfce7; border: 1px solid #16a34a; padding: 12px 16px; border-radius: 8px; }
    .muted { color: #64748b; font-size: 0.9rem; }
    .new { background: #16a34a; color: #fff; border-radius: 999px; padding: 1px 9px;
           font-size: 0.72rem; font-weight: 700; margin-left: 6px; }
  </style>
</head>
<body>

<h1>Day 35 — MySQL schema + PDO</h1>

<?php if ($connectionError !== null): ?>

  <div class="warn">
    <strong><?= e($connectionError) ?></strong>
    <p class="mb-0" style="margin-bottom:0">
      That is expected if no MySQL server is running. To use this page:
    </p>
    <ol>
      <li><code>docker compose up -d</code> at the repo root (PHP + MySQL), or start XAMPP's MySQL.</li>
      <li>Import the schema:
        <code>mysql -u demo -p webdesign_demo &lt; day-35-mysql-pdo/database.sql</code></li>
      <li>Reload this page. Env vars: <code>DB_HOST</code>, <code>DB_NAME</code>,
          <code>DB_USER</code>, <code>DB_PASS</code>.</li>
    </ol>
    <p class="muted" style="margin-bottom:0">
      The connection error itself was written to the PHP error log, not to this page —
      error messages can leak credentials.
    </p>
  </div>

  <h2>What this page does when the DB is up</h2>
  <ul>
    <li>Lists every table with its row count (<code>SHOW TABLES</code> + <code>COUNT(*)</code>).</li>
    <li>Shows the 5 latest notices using a <strong>prepared statement</strong> with a bound
        <code>:limit</code> parameter.</li>
    <li>Applies the same <strong>7-day NEW rule</strong> as the HTML template, in PHP.</li>
  </ul>

<?php else: ?>

  <div class="ok">Connected to the demo database. Tables found: <?= count($tables) ?>.</div>

  <h2>Tables</h2>
  <table>
    <tr><th>Table</th><th>Rows</th></tr>
    <?php foreach ($tables as $table => $count): ?>
      <tr><td><code><?= e($table) ?></code></td><td><?= (int) $count ?></td></tr>
    <?php endforeach; ?>
  </table>

  <h2>Latest notices</h2>
  <table>
    <tr><th>Title</th><th>Published</th><th>New?</th></tr>
    <?php foreach ($notices as $notice): ?>
      <?php
        // Identical rule to day 30 (JS) and to project 01's PHP
        $isNew = $notice['published_on'] <= date('Y-m-d')
              && $notice['published_on'] >= $sevenDaysAgo;
      ?>
      <tr>
        <td><?= e((string) $notice['title']) ?></td>
        <td><?= e((string) $notice['published_on']) ?></td>
        <td><?= $isNew ? '<span class="new">NEW</span>' : '—' ?></td>
      </tr>
    <?php endforeach; ?>
  </table>

  <p class="muted">
    In SQL the same test is:
    <code>WHERE published_on &gt;= DATE_SUB(CURDATE(), INTERVAL 7 DAY)</code>
    — day 36 uses that form in a prepared query.
  </p>

<?php endif; // connectionError ?>

<h2>Why PDO?</h2>
<ul>
  <li>One API for MySQL/SQLite/PostgreSQL — swapping the DSN is enough.</li>
  <li>Exceptions instead of silently returning <code>false</code>.</li>
  <li>Prepared statements: values can never be parsed as SQL.</li>
  <li><code>ATTR_EMULATE_PREPARES = false</code> → the server really prepares the query.</li>
</ul>

<p class="muted">Day 35 — next: full CRUD with prepared statements.</p>

</body>
</html>
