<?php
/**
 * Day 36 - DELETE. POST-only + CSRF, then redirect (PRG).
 * A GET request is rejected outright: links must never change state.
 */

declare(strict_types=1);

require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
       . '<title>405 Method Not Allowed</title></head><body>'
       . '<h1>405 — Method Not Allowed</h1>'
       . '<p>Deleting requires a POST form. A link is never allowed to delete data.</p>'
       . '<p><a href="index.php">Back to the course list</a></p>'
       . '</body></html>';
    exit;
}

if (!csrf_ok()) {
    flash('Security token mismatch — nothing was deleted.');
    header('Location: index.php');
    exit;
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    flash('Missing course id — nothing was deleted.');
    header('Location: index.php');
    exit;
}

try {
    $pdo  = db();
    $stmt = $pdo->prepare('DELETE FROM courses WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);

    // rowCount() 0 means "no row with that id", not "SQL failed"
    flash($stmt->rowCount() === 1
        ? 'Course #' . $id . ' deleted.'
        : 'Course #' . $id . ' was not found.');
} catch (PDOException $ex) {
    // A FK constraint would land here, e.g. admissions still pointing at the course
    flash('Could not delete course #' . $id . ' — it may still be referenced by other rows.');
    error_log('[day36:delete] ' . $ex->getMessage());
}

header('Location: index.php');
exit;
