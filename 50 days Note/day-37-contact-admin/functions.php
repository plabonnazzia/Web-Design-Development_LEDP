<?php
/**
 * Day 37 - validation rules and authentication helpers.
 */

declare(strict_types=1);

require __DIR__ . '/db.php';

/**
 * Validate the contact form.
 *
 * @return array<string,string> field => message (empty array = valid)
 */
function validate_contact(array $input): array
{
    $errors = [];

    $name = trim((string) ($input['name'] ?? ''));
    if ($name === '') {
        $errors['name'] = 'Please enter your name.';
    } elseif (mb_strlen($name) > 120) {
        $errors['name'] = 'Name must be 120 characters or fewer.';
    }

    $email = trim((string) ($input['email'] ?? ''));
    if ($email === '') {
        $errors['email'] = 'Please enter an email address.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'That email address does not look valid.';
    }

    $phone = trim((string) ($input['phone'] ?? ''));
    if ($phone !== '' && !preg_match('/^01[0-9]{9}$/', $phone)) {
        $errors['phone'] = 'Phone must be 11 digits starting with 01 (dummy format).';
    }

    $message = trim((string) ($input['message'] ?? ''));
    if ($message === '') {
        $errors['message'] = 'Please write a message.';
    } elseif (mb_strlen($message) > 1000) {
        $errors['message'] = 'Message must be 1000 characters or fewer.';
    }

    return $errors;
}

/** True when the honeypot was filled or the form was submitted too fast. */
function looks_like_a_bot(array $input): bool
{
    if (!empty($input['website'])) {          // honeypot: humans never see this field
        return true;
    }
    $startedAt = (int) ($_SESSION['contact_started_at'] ?? 0);
    return $startedAt > 0 && (time() - $startedAt) < 3; // filled in under 3 seconds
}

/** Attempt a login. Returns true on success; regenerates the session id. */
function attempt_login(string $username, string $password): bool
{
    if ($username === '' || $password === '') {
        return false;
    }

    try {
        $stmt = db()->prepare('SELECT id, username, password_hash, role
                                 FROM admins WHERE username = :u LIMIT 1');
        $stmt->execute([':u' => $username]);
        $admin = $stmt->fetch();
    } catch (PDOException $ex) {
        error_log('[day37:login] ' . $ex->getMessage());
        return false; // fail closed
    }

    // password_verify() is constant-time-ish and handles the hash format
    if ($admin === false || !password_verify($password, (string) $admin['password_hash'])) {
        return false;
    }

    // Defend against session fixation: new id, keep the session data
    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id'       => (int) $admin['id'],
        'username' => (string) $admin['username'],
        'role'     => (string) $admin['role'],
    ];
    unset($_SESSION['csrf']); // fresh token after privilege change

    return true;
}

function current_admin(): ?array
{
    return isset($_SESSION['admin']) && is_array($_SESSION['admin']) ? $_SESSION['admin'] : null;
}

/** Guard clause for privileged pages. */
function require_admin(): void
{
    if (current_admin() === null) {
        flash('Please log in to open the dashboard.');
        header('Location: admin.php');
        exit;
    }
}

function logout(): void
{
    unset($_SESSION['admin']);
    session_regenerate_id(true);
}
