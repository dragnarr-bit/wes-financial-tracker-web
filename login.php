<?php
require_once __DIR__ . '/auth.php';
wesStartSession();

// Already signed in -> go to the app.
if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $error    = '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        try {
            $pdo  = budgetConnection();
            $stmt = $pdo->prepare(
                'SELECT id, display_name, email, password FROM wb_users WHERE email = :email LIMIT 1'
            );
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            $valid = false;
            if ($user) {
                $stored = $user['password'];
                if (preg_match('/^[a-f0-9]{32}$/i', $stored)) {
                    // Legacy MD5: verify, then upgrade to a modern hash.
                    $valid = hash_equals(strtolower($stored), md5($password));
                    if ($valid) {
                        $pdo->prepare('UPDATE wb_users SET password = :p WHERE id = :id')
                            ->execute([':p' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
                    }
                } else {
                    $valid = password_verify($password, $stored);
                    if ($valid && password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                        $pdo->prepare('UPDATE wb_users SET password = :p WHERE id = :id')
                            ->execute([':p' => password_hash($password, PASSWORD_DEFAULT), ':id' => $user['id']]);
                    }
                }
            }

            if ($valid) {
                session_regenerate_id(true);
                $_SESSION['user_id']      = (int)$user['id'];
                $_SESSION['display_name'] = $user['display_name'];
                $_SESSION['email']        = $user['email'];
                header('Location: index.php');
                exit;
            }
            $error = 'Incorrect email or password.';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Unable to connect to the database. Please try again.';
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'Something went wrong. Please try again.';
        }
    }

    // Post/redirect/get: show the error on the login page.
    $_SESSION['login_error'] = $error;
    $_SESSION['login_email'] = $email;
    header('Location: login.php');
    exit;
}

// GET: render login.html with any flash error / remembered email.
$error = $_SESSION['login_error'] ?? '';
$email = $_SESSION['login_email'] ?? '';
unset($_SESSION['login_error'], $_SESSION['login_email']);

$html = file_get_contents(__DIR__ . '/login.html');
$errorHtml = $error !== ''
    ? '<p class="form-error" role="alert" style="color:#b3261e;font-size:13px;margin:0 0 12px">'
        . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</p>'
    : '';
$html = str_replace('<!--LOGIN_ERROR-->', $errorHtml, $html);
$html = str_replace('<!--LOGIN_EMAIL-->', htmlspecialchars($email, ENT_QUOTES, 'UTF-8'), $html);

header('Cache-Control: no-store');
header('Content-Type: text/html; charset=utf-8');
echo $html;
