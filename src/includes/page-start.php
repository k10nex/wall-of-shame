<?php

$pageTitle ??= 'Доска позора';

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <title><?= escape($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Alegreya+Sans:wght@400;500;700&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="/assets/styles.css">
</head>
<body>
    <main class="page<?= !empty($widePage) ? ' page--wide' : '' ?>">
        <div class="brand">
            <a class="brand__title" href="/">Доска позора</a>
            <p class="brand__subtitle">Добро пожаловать. Снова.</p>
        </div>