INSERT INTO users (username, password, role)
VALUES
    ('kolya', 'turbosvin228', 'user'),
    ('sergey', 'aboba1312', 'user'),
    ('roma', 'goidazov', 'user')
ON DUPLICATE KEY UPDATE
    password = VALUES(password),
    role = 'user';


INSERT INTO posts (
    author_id,
    title,
    content,
    is_private,
    created_at
)

SELECT
    id,
    'Правила!',
    'Я внимательно слежу за доской и захожу сюда каждую минуту. Пожалуйста, соблюдайте закон РФ, иначе ваш пост будет удален с позором.',
    FALSE,
    CURRENT_TIMESTAMP - INTERVAL 20 HOUR
FROM users
WHERE username = 'admin'

UNION ALL

SELECT
    id,
    'План развития проекта',
    'Нужно проверить приватные записи пользователей и подготовить новую функцию диагностики. 2FA для пользователей будет как-нибудь потом. В следующей жизни.',
    TRUE,
    CURRENT_TIMESTAMP - INTERVAL 19 HOUR
FROM users
WHERE username = 'admin'

UNION ALL

SELECT
    id,
    'Всем привет',
    'Сегодня с Денчиком пили пиво, у вас как жизнь?',
    FALSE,
    CURRENT_TIMESTAMP - INTERVAL 15 HOUR
FROM users
WHERE username = 'kolya'

UNION ALL

SELECT
    id,
    'Roblox пароль',
    'Absolute11YO!',
    TRUE,
    CURRENT_TIMESTAMP - INTERVAL 14 HOUR
FROM users
WHERE username = 'kolya'

UNION ALL

SELECT
    id,
    'pixel',
    'недавно купил новую мобилу вместо айфона. теперь наконец-то плачу картой с телефона, а гои с айфонами продолжают ходить с кардхолдерами ))',
    FALSE,
    CURRENT_TIMESTAMP - INTERVAL 10 HOUR
FROM users
WHERE username = 'sergey'

UNION ALL

SELECT
    id,
    'не оч',
    'андроид конечно такая себе система... но я никому не скажу, я ж не лох какой-то',
    TRUE,
    CURRENT_TIMESTAMP - INTERVAL 9 HOUR
FROM users
WHERE username = 'sergey'

UNION ALL

SELECT
    id,
    'Коля',
    'На Альфа цтф Коля опять посидел с дипсиком 5 минут и ушел. Помогите кто нибудь пожалуйста',
    FALSE,
    CURRENT_TIMESTAMP - INTERVAL 5 HOUR
FROM users
WHERE username = 'roma'

UNION ALL

SELECT
    id,
    'Заметка',
    'Тест приваток. Прикольная платформа.',
    TRUE,
    CURRENT_TIMESTAMP - INTERVAL 4 HOUR
FROM users
WHERE username = 'roma';
