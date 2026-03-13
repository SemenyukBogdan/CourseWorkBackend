<?php
/**
 * Сторінка профілю користувача
 */
$pageTitle = 'Профіль';
$currentPage = 'profile';
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-user-cog"></i> Налаштування профілю</h1>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-user-edit"></i> Особисті дані</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="/profile/update">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

                <div class="form-group">
                    <label for="name">Ім'я</label>
                    <input type="text" id="name" name="name" class="form-control"
                           value="<?= htmlspecialchars($user['name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Електронна пошта</label>
                    <input type="email" id="email" name="email" class="form-control"
                           value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="timezone">Часовий пояс</label>
                    <select id="timezone" name="timezone" class="form-control">
                        <option value="Europe/Kyiv" <?= ($user['timezone'] ?? '') === 'Europe/Kyiv' ? 'selected' : '' ?>>Київ (UTC+2/+3)</option>
                        <option value="Europe/London" <?= ($user['timezone'] ?? '') === 'Europe/London' ? 'selected' : '' ?>>Лондон (UTC+0/+1)</option>
                        <option value="Europe/Berlin" <?= ($user['timezone'] ?? '') === 'Europe/Berlin' ? 'selected' : '' ?>>Берлін (UTC+1/+2)</option>
                        <option value="America/New_York" <?= ($user['timezone'] ?? '') === 'America/New_York' ? 'selected' : '' ?>>Нью-Йорк (UTC-5/-4)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="email_notifications" value="1"
                               <?= ($user['email_notifications'] ?? 1) ? 'checked' : '' ?>>
                        <span>Отримувати email-нагадування</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Зберегти зміни
                </button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-key"></i> Зміна пароля</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="/profile/password">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

                <div class="form-group">
                    <label for="current_password">Поточний пароль</label>
                    <input type="password" id="current_password" name="current_password"
                           class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="new_password">Новий пароль</label>
                    <input type="password" id="new_password" name="new_password"
                           class="form-control" required minlength="6">
                </div>

                <div class="form-group">
                    <label for="new_password_confirm">Підтвердження</label>
                    <input type="password" id="new_password_confirm" name="new_password_confirm"
                           class="form-control" required minlength="6">
                </div>

                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-key"></i> Змінити пароль
                </button>
            </form>
        </div>
    </div>
</div>

<div class="card mt-20">
    <div class="card-header">
        <h3><i class="fas fa-info-circle"></i> Інформація про акаунт</h3>
    </div>
    <div class="card-body">
        <div class="info-grid">
            <div class="info-item">
                <span class="info-label">Роль:</span>
                <span class="badge badge-<?= $user['role'] === 'admin' ? 'danger' : 'primary' ?>">
                    <?= $user['role'] === 'admin' ? 'Адміністратор' : 'Користувач' ?>
                </span>
            </div>
            <div class="info-item">
                <span class="info-label">Дата реєстрації:</span>
                <span><?= date('d.m.Y H:i', strtotime($user['created_at'])) ?></span>
            </div>
            <div class="info-item">
                <span class="info-label">Останній вхід:</span>
                <span><?= $user['last_login_at'] ? date('d.m.Y H:i', strtotime($user['last_login_at'])) : 'Невідомо' ?></span>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
