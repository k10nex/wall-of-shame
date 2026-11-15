<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = currentUser();

$errors = [];
$title = '';
$content = '';
$isPrivate = false;
$posts = [];

$search = trim((string) ($_GET['q'] ?? ''));
$searchError = false;
$privateOnly = (string) ($_GET['private_only'] ?? '') === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = requireAuthentication();

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_post') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $content = (string) ($_POST['content'] ?? '');
        $isPrivate = isset($_POST['is_private']);

        if ($title === '') {
            $errors[] = 'Добавьте заголовок.';
        } elseif (strlen($title) > 255) {
            $errors[] = 'Заголовок слишком длинный.';
        }

        if (trim($content) === '') {
            $errors[] = 'Нельзя опубликовать пустой пост.';
        } elseif (strlen($content) > 60000) {
            $errors[] = 'Текст поста слишком длинный.';
        }

        if ($errors === []) {
            $statement = database()->prepare(
                'INSERT INTO posts (
                    author_id,
                    title,
                    content,
                    is_private
                 ) VALUES (
                    :author_id,
                    :title,
                    :content,
                    :is_private
                 )'
            );

            $statement->execute([
                'author_id' => $user['id'],
                'title' => $title,
                'content' => $content,
                'is_private' => (int) $isPrivate,
            ]);

            redirect('/?post_created=1');
        }
    }
}

if ($user !== null) {
    $currentUserId = (int) $user['id'];

    $query = '
        SELECT
            posts.id,
            posts.title,
            posts.content,
            posts.is_private,
            posts.created_at,
            posts.updated_at,
            users.username AS author_name
        FROM posts
        INNER JOIN users
            ON users.id = posts.author_id
        WHERE (
            posts.is_private = FALSE
            OR posts.author_id = ' . $currentUserId . '
        )
    ';

    if ($search !== '') {
        $query .= "
            AND CONCAT(
                posts.title,
                ' ',
                posts.content
            ) LIKE '%$search%'
        ";
    }

    if ($privateOnly) {
        $query .= '
            AND posts.is_private = TRUE
        ';
    }

    $query .= '
        ORDER BY
            posts.created_at DESC,
            posts.id DESC
    ';

    try {
        $posts = database()
            ->query($query)
            ->fetchAll();
    } catch (PDOException $exception) {
        $posts = [];
        $searchError = true;
    }
}

$pageTitle = 'Доска позора';
$widePage = $user !== null;

$refreshParameters = [];

if ($search !== '') {
    $refreshParameters['q'] = $search;
}

if ($privateOnly) {
    $refreshParameters['private_only'] = '1';
}

$refreshUrl = $refreshParameters === []
    ? '/'
    : '/?' . http_build_query($refreshParameters);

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
    <div class="board">
        <div class="session-bar">
            <p class="session-bar__user">
                Вы вошли как
                <strong><?= escape($user['username']) ?></strong>
            </p>

            <div class="session-actions">
                <?php if ($user['role'] === 'admin'): ?>
                    <a class="text-link" href="/admin.php">
                        Админка
                    </a>
                <?php endif; ?>

                <form method="post" action="/logout.php">
                    <button
                        class="button button--secondary button--small"
                        type="submit"
                    >
                        Выйти
                    </button>
                </form>
            </div>
        </div>

        <section class="panel">
            <h1 class="panel__title">Новый пост</h1>

            <?php if (isset($_GET['post_created'])): ?>
                <div class="notice notice--success">
                    Пост опубликован.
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
                <input
                    type="hidden"
                    name="action"
                    value="create_post"
                >

                <label class="field">
                    <span class="field__label">Заголовок</span>
                    <input
                        class="field__input"
                        type="text"
                        name="title"
                        value="<?= escape($title) ?>"
                        maxlength="255"
                        required
                    >
                </label>

                <label class="field">
                    <span class="field__label">Текст</span>
                    <textarea
                        class="field__input post-editor"
                        name="content"
                        maxlength="60000"
                        required
                    ><?= escape($content) ?></textarea>
                </label>

                <label class="privacy-field">
                    <input
                        type="checkbox"
                        name="is_private"
                        value="1"
                        <?= $isPrivate ? 'checked' : '' ?>
                    >

                    <span>
                        Сделать пост приватным (виден только мне)
                    </span>
                </label>

                <button class="button" type="submit">
                    Опубликовать
                </button>
            </form>
        </section>

        <section class="feed">
            
            <form class="search-form" method="get" action="/">
                <label class="search-form__field">
                    <span class="visually-hidden">Поиск постов</span>

                    <input
                        class="field__input"
                        type="search"
                        name="q"
                        value="<?= escape($search) ?>"
                        placeholder="Поиск по постам..."
                        maxlength="500"
                    >
                </label>

                <label class="private-filter">
                    <input
                        type="checkbox"
                        name="private_only"
                        value="1"
                        <?= $privateOnly ? 'checked' : '' ?>
                        onchange="this.form.submit()"
                    >

                    <span>Только приватные</span>
                </label>

                <button class="button button--small" type="submit">
                    Найти
                </button>

                <?php if ($search !== ''): ?>
                    <a
                        class="button button--secondary button--small"
                        href="/"
                    >
                        Сбросить
                    </a>
                <?php endif; ?>
            </form>

            <?php if ($searchError): ?>
                <div class="notice notice--error">
                    Поиск не выполнен.
                </div>
            <?php endif; ?>
        
        
            <div class="feed__heading">
            <h2 class="feed__title">
                <?php if ($search !== '' && $privateOnly): ?>
                    Поиск среди приватных записей
                <?php elseif ($search !== ''): ?>
                    Результаты поиска
                <?php elseif ($privateOnly): ?>
                    Мои приватные записи
                <?php else: ?>
                    Последние записи
                <?php endif; ?>
            </h2>

            <a
                class="refresh-link"
                href="<?= escape($refreshUrl) ?>"
            >
                <span class="refresh-link__icon" aria-hidden="true">↻</span>
                <span>Обновить</span>
            </a>
            </div>

            <?php if ($posts === []): ?>
                <p class="empty-feed">
                    <?php if ($search === ''): ?>
                        Пусто... Станете первым?
                    <?php else: ?>
                        По вашему запросу ничего не найдено.
                    <?php endif; ?>
                </p>
            <?php else: ?>
                <div class="post-list">
                    <?php foreach ($posts as $post): ?>
                        <article class="post">
                            <div class="post__meta">
                                <span>
                                    <?= escape($post['author_name']) ?>
                                </span>

                                <time>
                                    <?= escape($post['created_at']) ?>
                                </time>
                            </div>

                            <div class="post__heading">
                                <h3 class="post__title">
                                    <?= escape($post['title']) ?>
                                </h3>

                                <?php if ((bool) $post['is_private']): ?>
                                    <span class="privacy-badge">
                                        Приватный
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="post__content"><?= $post['content'] ?></div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>
<?php

require __DIR__ . '/includes/page-end.php';