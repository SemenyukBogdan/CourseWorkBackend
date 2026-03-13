<?php
/**
 * Все події (адмін-перегляд)
 */
$pageTitle = 'Всі події';
$currentPage = 'admin';
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-calendar-alt"></i> Всі події системи</h1>
    <a href="/admin" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Адмін-панель</a>
</div>

<div class="card">
    <div class="card-header">
        <h3>Всього: <?= $events['total'] ?> подій</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Назва</th>
                        <th>Автор</th>
                        <th>Категорія</th>
                        <th>Дата</th>
                        <th>Пріоритет</th>
                        <th>Статус</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events['data'] as $event): ?>
                        <tr>
                            <td><?= $event['id'] ?></td>
                            <td><strong><?= htmlspecialchars($event['title']) ?></strong></td>
                            <td>
                                <?= htmlspecialchars($event['user_name']) ?><br>
                                <small class="text-muted"><?= htmlspecialchars($event['user_email']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($event['category_name'] ?? '—') ?></td>
                            <td><?= date('d.m.Y H:i', strtotime($event['event_date'])) ?></td>
                            <td>
                                <span class="priority-badge priority-<?= $event['priority'] ?>">
                                    <?= match($event['priority']) { 'high' => 'Високий', 'medium' => 'Середній', 'low' => 'Низький' } ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge status-<?= $event['status'] ?>">
                                    <?= match($event['status']) { 'upcoming' => 'Заплановано', 'completed' => 'Завершено', 'cancelled' => 'Скасовано' } ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($events['pages'] > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $events['pages']; $i++): ?>
                    <a href="/admin/events?page=<?= $i ?>" class="pagination-link <?= $i === $events['current'] ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
