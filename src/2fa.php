<?php

declare(strict_types=1);

use OTPHP\InternalClock;
use OTPHP\TOTP;

require_once __DIR__ . '/includes/auth.php';

if (currentUser() !== null) {
    redirect('/');
}

$pending = $_SESSION['pending_2fa'] ?? null;

if (
    !is_array($pending)
    || !isset($pending['user_id'], $pending['created_at'])
) {
    redirect('/login.php');
}

if (time() - (int) $pending['created_at'] > 300) {
    unset($_SESSION['pending_2fa']);
    redirect('/login.php');
}

$statement = database()->prepare(
    'SELECT id, username, role
     FROM users
     WHERE id = :id
     LIMIT 1'
);

$statement->execute([
    'id' => (int) $pending['user_id'],
]);

$user = $statement->fetch();

if (
    !is_array($user)
    || $user['role'] !== 'admin'
) {
    unset($_SESSION['pending_2fa']);
    redirect('/login.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$code = trim((string) ($_POST['code'] ?? ''));
$secret = (string) getenv('ADMIN_TOTP_SECRET');

if ($secret === '') {
        $errors[] = 'TOTP-токен пустой. Стоит проверить логи.';
    } elseif (!preg_match('/^[0-9]{6}$/', $code)) {
        $errors[] = 'Код должен состоять из шести цифр!';
    } else {
        $totp = TOTP::createFromSecret(
            $secret,
            new InternalClock()
        )
            ->withPeriod(30)
            ->withDigest('sha1')
            ->withDigits(6);

        if (!$totp->verify($code, null, 10)) {
            $errors[] = 'Try harder...';
        } else {
            completeLogin($user);
            redirect('/');
        }
    }
}

$pageTitle = 'Двухфакторная аутентификация';

require __DIR__ . '/includes/page-start.php';

?>
<section class="panel">
    <h1 class="panel__title">Двухфакторная аутентификация</h1>

    <p>
        Введите шестизначный код из приложения-аутентификатора.
    </p>

    <?php if ($errors !== []): ?>
        <div class="notice notice--error">
            <ul class="error-list">
                <?php foreach ($errors as $error): ?>
                    <li><?= escape($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form class="form" method="post">
        <label class="field">
            <span class="field__label">Одноразовый код</span>
            <input
                class="field__input code-input"
                type="text"
                name="code"
                inputmode="numeric"
                pattern="[0-9]{6}"
                maxlength="6"
                autocomplete="one-time-code"
                autofocus
                required
            >
        </label>

        <button class="button" type="submit">
            Подтвердить
        </button>
    </form>

    <p class="form-note">
        <a class="text-link" href="/login.php">
            Вернуться ко входу
        </a>
    </p>
</section>
<?php

require __DIR__ . '/includes/page-end.php';