<?php
/**
 * Список подій із фільтрацією та пагінацією
 */
$pageTitle = 'Мої події';
$currentPage = 'events';
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-calendar-alt"></i> Мої події</h1>
    <div class="page-actions">
        <a href="/events/calendar" class="btn btn-outline">
            <i class="fas fa-calendar"></i> Календар
        </a>
        <a href="/events/create" class="btn btn-primary">
            <i class="fas fa-plus"></i> Нова подія
        </a>
    </div>
</div>

<!-- Фільтри -->
<div class="card mb-20">
    <div class="card-body">
        <form method="GET" action="/events" class="filter-form">
            <div class="filter-row">
                <div class="form-group">
                    <input type="text" name="search" class="form-control" placeholder="Пошук..."
                           value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <select name="status" class="form-control">
                        <option value="">Всі статуси</option>
                        <option value="upcoming" <?= ($filters['status'] ?? '') === 'upcoming' ? 'selected' : '' ?>>Заплановані</option>
                        <option value="completed" <?= ($filters['status'] ?? '') === 'completed' ? 'selected' : '' ?>>Завершені</option>
                        <option value="cancelled" <?= ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Скасовані</option>
                    </select>
                </div>
                <div class="form-group">
                    <select name="priority" class="form-control">
                        <option value="">Всі пріоритети</option>
                        <option value="high" <?= ($filters['priority'] ?? '') === 'high' ? 'selected' : '' ?>>Високий</option>
                        <option value="medium" <?= ($filters['priority'] ?? '') === 'medium' ? 'selected' : '' ?>>Середній</option>
                        <option value="low" <?= ($filters['priority'] ?? '') === 'low' ? 'selected' : '' ?>>Низький</option>
                    </select>
                </div>
                <div class="form-group">
                    <select name="category_id" class="form-control">
                        <option value="">Всі категорії</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($filters['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <input type="date" name="date_from" class="form-control" placeholder="Від"
                           value="<?= htmlspecialchars($filters['date_from'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <input type="date" name="date_to" class="form-control" placeholder="До"
                           value="<?= htmlspecialchars($filters['date_to'] ?? '') ?>">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Знайти
                </button>
                <a href="/events" class="btn btn-outline">
                    <i class="fas fa-times"></i> Скинути
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Результати -->
<div class="card">
    <div class="card-header">
        <h3>Знайдено: <?= $events['total'] ?> подій</h3>
    </div>
    <div class="card-body">
        <?php if (empty($events['data'])): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-plus fa-3x"></i>
                <h3>Подій не знайдено</h3>
                <p>Створіть свою першу подію, щоб почати використовувати систему нагадувань.</p>
                <a href="/events/create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Створити подію
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Подія</th>
                            <th>Дата</th>
                            <th>Категорія</th>
                            <th>Пріоритет</th>
                            <th>Статус</th>
                            <th>Дії</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($events['data'] as $event): ?>
                            <tr>
                                <td>
                                    <div class="event-table-title">
                                        <?php if ($event['color']): ?>
                                            <span class="color-dot" style="background-color: <?= htmlspecialchars($event['color']) ?>"></span>
                                        <?php endif; ?>
                                        <a href="/events/show?id=<?= $event['id'] ?>">
                                            <?= htmlspecialchars($event['title']) ?>
                                        </a>
                                        <?php if ($event['is_recurring']): ?>
                                            <i class="fas fa-redo-alt" title="Повторювана подія"></i>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($event['location']): ?>
                                        <small class="text-muted"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($event['location']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="date-cell">
                                        <strong><?= date('d.m.Y', strtotime($event['event_date'])) ?></strong>
                                        <small><?= date('H:i', strtotime($event['event_date'])) ?></small>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($event['category_name']): ?>
                                        <span class="category-tag" style="background-color: <?= htmlspecialchars($event['category_color'] ?? '#667eea') ?>20; color: <?= htmlspecialchars($event['category_color'] ?? '#667eea') ?>">
                                            <?= htmlspecialchars($event['category_name']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="priority-badge priority-<?= $event['priority'] ?>">
                                        <?= match($event['priority']) { 'high' => '🔴 Високий', 'medium' => '🟡 Середній', 'low' => '🟢 Низький' } ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?= $event['status'] ?>">
                                        <?= match($event['status']) { 'upcoming' => 'Заплановано', 'completed' => 'Завершено', 'cancelled' => 'Скасовано' } ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="/events/show?id=<?= $event['id'] ?>" class="btn btn-sm btn-info" title="Перегляд">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="/events/edit?id=<?= $event['id'] ?>" class="btn btn-sm btn-warning" title="Редагувати">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="/events/export?id=<?= $event['id'] ?>" class="btn btn-sm btn-outline" title="Експорт iCal">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <a href="/events/delete?id=<?= $event['id'] ?>" class="btn btn-sm btn-danger" title="Видалити"
                                           onclick="return confirm('Справді видалити цю подію?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Пагінація -->
            <?php if ($events['pages'] > 1): ?>
                <div class="pagination">
                    <?php
                    $queryParams = $filters;
                    for ($i = 1; $i <= $events['pages']; $i++):
                        $queryParams['page'] = $i;
                        $url = '/events?' . http_build_query($queryParams);
                    ?>
                        <a href="<?= $url ?>" class="pagination-link <?= $i === $events['current'] ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
