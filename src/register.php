<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$errors = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirmation = (string) (
        $_POST['password_confirmation'] ?? ''
    );

    if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
        $errors[] = 'Имя должно содержать от 3 до 50 латинских букв, цифр или символов _.';
    }

    if (strlen($password) < 1 || strlen($password) > 255) {
        $errors[] = 'Пароль должен содержать от 1 до 255 символов!';
    }

    if ($password !== $passwordConfirmation) {
        $errors[] = 'Введенные пароли не совпадают!';
    }

    if ($errors === []) {
        try {
            $statement = database()->prepare(
                'INSERT INTO users (username, password)
                 VALUES (:username, :password)'
            );

            $statement->execute([
                'username' => $username,
                'password' => $password,
            ]);

            redirect('/register.php?success=1');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'Пользователь с таким именем уже существует.';
            } else {
                throw $exception;
            }
        }
    }
}

$pageTitle = 'Регистрация на Доске позора';

require __DIR__ . '/includes/page-start.php';

?>
<section class="panel">
    <h1 class="panel__title">Регистрация</h1>

    <?php if (isset($_GET['success'])): ?>
        <div class="notice notice--success">
            Аккаунт создан! Можно логиниться.
        </div>
    <?php endif; ?>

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
                minlength="3"
                maxlength="50"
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
                maxlength="255"
                autocomplete="new-password"
                required
            >
        </label>

        <label class="field">
            <span class="field__label">Повторите пароль</span>
            <input
                class="field__input"
                type="password"
                name="password_confirmation"
                maxlength="255"
                autocomplete="new-password"
                required
            >
        </label>

        <button class="button" type="submit">
            Создать аккаунт
        </button>
    </form>

    <p class="form-note">
        Уже зарегистрированы?
        <a class="text-link" href="/login.php">Войти</a>
    </p>
</section>
<?php

require __DIR__ . '/includes/page-end.php';