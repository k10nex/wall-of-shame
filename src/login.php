<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (currentUser() !== null) {
    redirect('/');
}

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $statement = database()->prepare(
        'SELECT id, username, password, role
         FROM users
         WHERE username = :username
         LIMIT 1'
    );

    $statement->execute([
        'username' => $username,
    ]);

    $user = $statement->fetch();

    if (
        !is_array($user)
        || $password !== $user['password']
    ) {
        $errors[] = 'Неверное имя пользователя или пароль(';
    } elseif ($user['role'] === 'admin') {
        session_regenerate_id(true);

        unset($_SESSION['user']);

        $_SESSION['pending_2fa'] = [
            'user_id' => (int) $user['id'],
            'created_at' => time(),
        ];

        redirect('/2fa.php');
    } else {
        completeLogin($user);
        redirect('/');
    }
}

$pageTitle = 'Вход на Доску позора';

require __DIR__ . '/includes/page-start.php';

?>
<section class="panel">
    <h1 class="panel__title">Вход</h1>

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
            <span class="field__label">Имя пользователя</span>
            <input
                class="field__input"
                type="text"
                name="username"
                value="<?= escape($username) ?>"
                autocomplete="username"
                required
            >
        </label>

        <label class="field">
            <span class="field__label">Пароль</span>
            <input
                class="field__input"
                type="password"
                name="password"
                autocomplete="current-password"
                required
            >
        </label>

        <button class="button" type="submit">
            Войти
        </button>
    </form>

    <p class="form-note">
        Еще нет аккаунта?
        <a class="text-link" href="/register.php">
            Зарегистрироваться
        </a>
    </p>
</section>
<?php

require __DIR__ . '/includes/page-end.php';