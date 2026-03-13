<?php
/**
 * Форма створення нової події
 */
$pageTitle = 'Створити подію';
$currentPage = 'events';
$old = $old ?? [];
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-plus-circle"></i> Нова подія</h1>
    <a href="/events" class="btn btn-outline">
        <i class="fas fa-arrow-left"></i> Назад
    </a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="/events/store" class="event-form">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="title"><i class="fas fa-heading"></i> Назва події *</label>
                    <input type="text" id="title" name="title" class="form-control"
                           placeholder="Введіть назву" required maxlength="255"
                           value="<?= htmlspecialchars($old['title'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="category_id"><i class="fas fa-tag"></i> Категорія</label>
                    <select id="category_id" name="category_id" class="form-control">
                        <option value="">Без категорії</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"
                                    style="color: <?= htmlspecialchars($cat['color']) ?>"
                                    <?= ($old['category_id'] ?? '') == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="event_date"><i class="fas fa-calendar"></i> Дата та час початку *</label>
                    <input type="datetime-local" id="event_date" name="event_date" class="form-control"
                           required value="<?= htmlspecialchars($old['event_date'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="end_date"><i class="fas fa-calendar-check"></i> Дата завершення</label>
                    <input type="datetime-local" id="end_date" name="end_date" class="form-control"
                           value="<?= htmlspecialchars($old['end_date'] ?? '') ?>">
                </div>
            </div>

            <div class="grid grid-3">
                <div class="form-group">
                    <label for="priority"><i class="fas fa-flag"></i> Пріоритет</label>
                    <select id="priority" name="priority" class="form-control">
                        <option value="low" <?= ($old['priority'] ?? '') === 'low' ? 'selected' : '' ?>>🟢 Низький</option>
                        <option value="medium" <?= ($old['priority'] ?? 'medium') === 'medium' ? 'selected' : '' ?>>🟡 Середній</option>
                        <option value="high" <?= ($old['priority'] ?? '') === 'high' ? 'selected' : '' ?>>🔴 Високий</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="location"><i class="fas fa-map-marker-alt"></i> Місце</label>
                    <input type="text" id="location" name="location" class="form-control"
                           placeholder="Де відбудеться?"
                           value="<?= htmlspecialchars($old['location'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="color"><i class="fas fa-palette"></i> Колір</label>
                    <input type="color" id="color" name="color" class="form-control form-color"
                           value="<?= htmlspecialchars($old['color'] ?? '#667eea') ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="description"><i class="fas fa-align-left"></i> Опис</label>
                <textarea id="description" name="description" class="form-control" rows="4"
                          placeholder="Детальний опис події..."><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
            </div>

            <!-- Повторювання -->
            <div class="form-section">
                <h4><i class="fas fa-redo"></i> Повторювання</h4>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="is_recurring" value="1" id="isRecurring"
                               <?= !empty($old['is_recurring']) ? 'checked' : '' ?>>
                        <span>Подія повторюється</span>
                    </label>
                </div>
                <div id="recurringOptions" style="display: none;">
                    <div class="grid grid-2">
                        <div class="form-group">
                            <label for="recurrence_type">Частота</label>
                            <select id="recurrence_type" name="recurrence_type" class="form-control">
                                <option value="daily">Щодня</option>
                                <option value="weekly" selected>Щотижня</option>
                                <option value="monthly">Щомісяця</option>
                                <option value="yearly">Щороку</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="recurrence_end">Повторювати до</label>
                            <input type="date" id="recurrence_end" name="recurrence_end" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Нагадування -->
            <div class="form-section">
                <h4><i class="fas fa-bell"></i> Нагадування</h4>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="create_reminders" value="1" checked>
                        <span>Створити автоматичні нагадування (за 1 год та 1 день)</span>
                    </label>
                </div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="custom_remind_at">Додаткове нагадування</label>
                        <input type="datetime-local" id="custom_remind_at" name="custom_remind_at" class="form-control">
                    </div>
                    <div class="form-group">
                        <label for="reminder_type">Тип нагадування</label>
                        <select id="reminder_type" name="reminder_type" class="form-control">
                            <option value="both">Email + Web</option>
                            <option value="email">Тільки Email</option>
                            <option value="web">Тільки Web</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-save"></i> Створити подію
                </button>
                <a href="/events" class="btn btn-outline btn-lg">Скасувати</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('isRecurring')?.addEventListener('change', function() {
    document.getElementById('recurringOptions').style.display = this.checked ? 'block' : 'none';
});
// Ініціалізація при завантаженні
if (document.getElementById('isRecurring')?.checked) {
    document.getElementById('recurringOptions').style.display = 'block';
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
