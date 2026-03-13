<?php
/**
 * Форма редагування події
 */
$pageTitle = 'Редагування: ' . htmlspecialchars($event['title']);
$currentPage = 'events';
require __DIR__ . '/../layouts/header.php';

$eventDateVal = date('Y-m-d\TH:i', strtotime($event['event_date']));
$endDateVal = $event['end_date'] ? date('Y-m-d\TH:i', strtotime($event['end_date'])) : '';
?>

<div class="page-header">
    <h1><i class="fas fa-edit"></i> Редагування події</h1>
    <a href="/events/show?id=<?= $event['id'] ?>" class="btn btn-outline">
        <i class="fas fa-arrow-left"></i> Назад
    </a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="/events/update" class="event-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="event_id" value="<?= $event['id'] ?>">

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="title"><i class="fas fa-heading"></i> Назва *</label>
                    <input type="text" id="title" name="title" class="form-control"
                           required value="<?= htmlspecialchars($event['title']) ?>">
                </div>
                <div class="form-group">
                    <label for="category_id"><i class="fas fa-tag"></i> Категорія</label>
                    <select id="category_id" name="category_id" class="form-control">
                        <option value="">Без категорії</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $event['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="event_date"><i class="fas fa-calendar"></i> Початок *</label>
                    <input type="datetime-local" id="event_date" name="event_date" class="form-control"
                           required value="<?= $eventDateVal ?>">
                </div>
                <div class="form-group">
                    <label for="end_date"><i class="fas fa-calendar-check"></i> Завершення</label>
                    <input type="datetime-local" id="end_date" name="end_date" class="form-control"
                           value="<?= $endDateVal ?>">
                </div>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="priority"><i class="fas fa-flag"></i> Пріоритет</label>
                    <select id="priority" name="priority" class="form-control">
                        <option value="low" <?= $event['priority'] === 'low' ? 'selected' : '' ?>>🟢 Низький</option>
                        <option value="medium" <?= $event['priority'] === 'medium' ? 'selected' : '' ?>>🟡 Середній</option>
                        <option value="high" <?= $event['priority'] === 'high' ? 'selected' : '' ?>>🔴 Високий</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="status"><i class="fas fa-info-circle"></i> Статус</label>
                    <select id="status" name="status" class="form-control">
                        <option value="upcoming" <?= $event['status'] === 'upcoming' ? 'selected' : '' ?>>Заплановано</option>
                        <option value="completed" <?= $event['status'] === 'completed' ? 'selected' : '' ?>>Завершено</option>
                        <option value="cancelled" <?= $event['status'] === 'cancelled' ? 'selected' : '' ?>>Скасовано</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="location"><i class="fas fa-map-marker-alt"></i> Місце</label>
                    <input type="text" id="location" name="location" class="form-control"
                           value="<?= htmlspecialchars($event['location'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="color"><i class="fas fa-palette"></i> Колір</label>
                    <input type="color" id="color" name="color" class="form-control form-color"
                           value="<?= htmlspecialchars($event['color'] ?? '#667eea') ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="description"><i class="fas fa-align-left"></i> Опис</label>
                <textarea id="description" name="description" class="form-control" rows="4"><?= htmlspecialchars($event['description'] ?? '') ?></textarea>
            </div>

            <!-- Повторювання -->
            <div class="form-section">
                <h4><i class="fas fa-redo"></i> Повторювання</h4>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_recurring" value="1" id="isRecurring"
                               <?= $event['is_recurring'] ? 'checked' : '' ?>>
                        <span>Подія повторюється</span>
                    </label>
                </div>
                <div id="recurringOptions" style="display: <?= $event['is_recurring'] ? 'block' : 'none' ?>;">
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label>Частота</label>
                            <select name="recurrence_type" class="form-control">
                                <option value="daily" <?= ($event['recurrence_type'] ?? '') === 'daily' ? 'selected' : '' ?>>Щодня</option>
                                <option value="weekly" <?= ($event['recurrence_type'] ?? '') === 'weekly' ? 'selected' : '' ?>>Щотижня</option>
                                <option value="monthly" <?= ($event['recurrence_type'] ?? '') === 'monthly' ? 'selected' : '' ?>>Щомісяця</option>
                                <option value="yearly" <?= ($event['recurrence_type'] ?? '') === 'yearly' ? 'selected' : '' ?>>Щороку</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Повторювати до</label>
                            <input type="date" name="recurrence_end" class="form-control"
                                   value="<?= htmlspecialchars($event['recurrence_end'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save"></i> Зберегти зміни
                </button>
                <a href="/events/show?id=<?= $event['id'] ?>" class="btn btn-outline btn-lg">Скасувати</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('isRecurring')?.addEventListener('change', function() {
    document.getElementById('recurringOptions').style.display = this.checked ? 'block' : 'none';
});
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
