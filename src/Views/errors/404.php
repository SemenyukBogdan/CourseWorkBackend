<?php
/**
 * Сторінка 404 — Не знайдено
 */
$pageTitle = 'Сторінку не знайдено';
require __DIR__ . '/../layouts/header.php';
?>

<div class="error-page">
    <div class="error-content">
        <h1 class="error-code">404</h1>
        <h2>Сторінку не знайдено</h2>
        <p>Вибачте, запитану сторінку не вдалося знайти.</p>
        <a href="/dashboard" class="btn btn-primary">
            <i class="fas fa-home"></i> На головну
        </a>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
