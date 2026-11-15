<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$admin = requireAdministrator();

$errors = [];
$editPost = null;

$diagnosticTarget = '127.0.0.1';
$diagnosticOutput = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete_post') {
        $postId = filter_var(
            $_POST['post_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($postId === false) {
            $errors[] = 'Неверный id поста';
        } else {
            $statement = database()->prepare(
                'DELETE FROM posts
                 WHERE id = :id'
            );

            $statement->execute([
                'id' => $postId,
            ]);

            redirect('/admin.php?deleted=1');
        }
    }

    if ($action === 'update_post') {
        $postId = filter_var(
            $_POST['post_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $title = trim((string) ($_POST['title'] ?? ''));
        $content = (string) ($_POST['content'] ?? '');
        $isPrivate = isset($_POST['is_private']);

        if ($postId === false) {
            $errors[] = 'Неверный id поста';
        }

        if ($title === '') {
            $errors[] = 'Заголовок не может быть пустым.';
        } elseif (strlen($title) > 255) {
            $errors[] = 'Заголовок слишком длинный.';
        }

        if (trim($content) === '') {
            $errors[] = 'Текст поста не может быть пустым.';
        } elseif (strlen($content) > 60000) {
            $errors[] = 'Текст поста слишком длинный.';
        }

        if ($errors === []) {
            $statement = database()->prepare(
                'UPDATE posts
                 SET
                    title = :title,
                    content = :content,
                    is_private = :is_private
                 WHERE id = :id'
            );

            $statement->execute([
                'id' => $postId,
                'title' => $title,
                'content' => $content,
                'is_private' => (int) $isPrivate,
            ]);

            redirect('/admin.php?updated=1');
        }

        $editPost = [
            'id' => $postId,
            'title' => $title,
            'content' => $content,
            'is_private' => (int) $isPrivate,
        ];
    }

    if ($action === 'diagnostic') {
        $diagnosticTarget = trim(
            (string) ($_POST['target'] ?? '')
        );

        if ($diagnosticTarget === '') {
            $errors[] = 'Укажите адрес хоста!';
        } else {

            $command = 'ping -c 1 -W 2 '
                . $diagnosticTarget
                . ' 2>&1';

            $diagnosticOutput = shell_exec($command);

            if ($diagnosticOutput === null) {
                $diagnosticOutput = 'Результата нет. Странно...';
            }
        }
    }
}

if ($editPost === null) {
    $editPostId = filter_input(
        INPUT_GET,
        'edit',
        FILTER_VALIDATE_INT
    );

    if ($editPostId !== null && $editPostId !== false) {
        $statement = database()->prepare(
            'SELECT id, title, content, is_private
             FROM posts
             WHERE id = :id
             LIMIT 1'
        );

        $statement->execute([
            'id' => $editPostId,
        ]);

        $result = $statement->fetch();

        if (is_array($result)) {
            $editPost = $result;
        } else {
            $errors[] = 'Пост не найден.';
        }
    }
}

$posts = database()->query(
    'SELECT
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
     ORDER BY
        posts.created_at DESC,
        posts.id DESC'
)->fetchAll();

$pageTitle = 'Админка';
$widePage = true;

require __DIR__ . '/includes/page-start.php';

?>
<div class="board">
    <nav class="admin-nav">
        <a class="text-link" href="/">
            ← Вернуться на доску
        </a>

        <span>
            Администратор:
            <strong><?= escape($admin['username']) ?></strong>
        </span>
    </nav>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="notice notice--success">
            Пост удалён.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated'])): ?>
        <div class="notice notice--success">
            Пост изменён.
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

    <?php if ($editPost !== null): ?>
        <section class="panel">
            <h1 class="panel__title">
                Редактирование поста #<?= (int) $editPost['id'] ?>
            </h1>

            <form class="form" method="post">
                <input
                    type="hidden"
                    name="action"
                    value="update_post"
                >

                <input
                    type="hidden"
                    name="post_id"
                    value="<?= (int) $editPost['id'] ?>"
                >

                <label class="field">
                    <span class="field__label">Заголовок</span>

                    <input
                        class="field__input"
                        type="text"
                        name="title"
                        value="<?= escape((string) $editPost['title']) ?>"
                        maxlength="255"
                        required
                    >
                </label>

                <label class="field">
                    <span class="field__label">Содержимое</span>

                    <textarea
                        class="field__input post-editor"
                        name="content"
                        maxlength="60000"
                        required
                    ><?= escape((string) $editPost['content']) ?></textarea>
                </label>

                <label class="privacy-field">
                    <input
                        type="checkbox"
                        name="is_private"
                        value="1"
                        <?= (bool) $editPost['is_private']
                            ? 'checked'
                            : '' ?>
                    >

                    <span>Приватный пост</span>
                </label>

                <div class="admin-actions">
                    <button class="button" type="submit">
                        Сохранить
                    </button>

                    <a
                        class="button button--secondary"
                        href="/admin.php"
                    >
                        Отмена
                    </a>
                </div>
            </form>
        </section>
    <?php endif; ?>

    <section class="feed">
        <div class="feed__heading">
            <h1 class="feed__title">Все публикации</h1>

            <a class="refresh-link" href="/admin.php">
                <span
                    class="refresh-link__icon"
                    aria-hidden="true"
                >↻</span>

                <span>Обновить</span>
            </a>
        </div>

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
                        <h2 class="post__title">
                            <?= escape($post['title']) ?>
                        </h2>

                        <?php if ((bool) $post['is_private']): ?>
                            <span class="privacy-badge">
                                Приватный
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="post__content"><?= $post['content'] ?></div>

                    <div class="admin-actions">
                        <a
                            class="button button--small"
                            href="/admin.php?edit=<?= (int) $post['id'] ?>"
                        >
                            Редактировать
                        </a>

                        <form
                            method="post"
                            onsubmit="return confirm('Удалить этот пост?')"
                        >
                            <input
                                type="hidden"
                                name="action"
                                value="delete_post"
                            >

                            <input
                                type="hidden"
                                name="post_id"
                                value="<?= (int) $post['id'] ?>"
                            >

                            <button
                                class="button button--danger button--small"
                                type="submit"
                            >
                                Удалить
                            </button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel">
        <h2 class="panel__title">Диагностика узла</h2>

        <p>
            Проверка доступности сервера с помощью ping
        </p>

        <form class="form" method="post">
            <input
                type="hidden"
                name="action"
                value="diagnostic"
            >

            <label class="field">
                <span class="field__label">
                    IP/домен хоста
                </span>

                <input
                    class="field__input"
                    type="text"
                    name="target"
                    value="<?= escape($diagnosticTarget) ?>"
                    placeholder="127.0.0.1"
                    required
                >
            </label>

            <button class="button" type="submit">
                Запустить диагностику
            </button>
        </form>

        <?php if ($diagnosticOutput !== null): ?>
            <pre class="diagnostic-output"><?= escape($diagnosticOutput) ?></pre>
        <?php endif; ?>
    </section>
</div>
<?php

require __DIR__ . '/includes/page-end.php';