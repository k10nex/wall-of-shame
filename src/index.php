<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
$user = currentUser();

$pageTitle = 'Доска позора';

require __DIR__ . '/includes/page-start.php';

?>
<?php if ($user === null): ?>
    <section class="panel">
        <h1 class="panel__title">
            Начните позориться публично уже сегодня!
        </h1>

        <div class="form">
            <a class="button" href="/register.php">
                Зарегистрироваться
            </a>

            <a class="button" href="/login.php">
                Войти
            </a>
        </div>
    </section>
<?php else: ?>
    <section class="panel">
        <h1 class="panel__title">
            Привет, <?= escape($user['username']) ?>!
        </h1>

        <p>
            Роль:
            <?= escape($user['role']) ?>
        </p>

        <form method="post" action="/logout.php">
            <button class="button button--secondary" type="submit">
                Выйти
            </button>
        </form>
    </section>
<?php endif; ?>
<?php

require __DIR__ . '/includes/page-end.php';