<?php
/**
 * Управління користувачами (адмін)
 */
$pageTitle = 'Користувачі';
$currentPage = 'admin';
require __DIR__ . '/../layouts/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-users-cog"></i> Управління користувачами</h1>
    <a href="/admin" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Адмін-панель</a>
</div>

<div class="card">
    <div class="card-header">
        <h3>Всього: <?= $users['total'] ?> користувачів</h3>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Ім'я</th>
                        <th>Email</th>
                        <th>Роль</th>
                        <th>Статус</th>
                        <th>Реєстрація</th>
                        <th>Останній вхід</th>
                        <th>Дії</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users['data'] as $user): ?>
                        <tr>
                            <td><?= $user['id'] ?></td>
                            <td><strong><?= htmlspecialchars($user['name']) ?></strong></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <span class="badge badge-<?= $user['role'] === 'admin' ? 'danger' : 'primary' ?>">
                                    <?= $user['role'] === 'admin' ? 'Адмін' : 'Користувач' ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge badge-<?= $user['is_active'] ? 'success' : 'secondary' ?>">
                                    <?= $user['is_active'] ? 'Активний' : 'Неактивний' ?>
                                </span>
                            </td>
                            <td><small><?= date('d.m.Y', strtotime($user['created_at'])) ?></small></td>
                            <td><small><?= $user['last_login_at'] ? date('d.m.Y H:i', strtotime($user['last_login_at'])) : '—' ?></small></td>
                            <td>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <div class="action-buttons">
                                        <a href="/admin/users/toggle?id=<?= $user['id'] ?>"
                                           class="btn btn-sm btn-<?= $user['is_active'] ? 'warning' : 'success' ?>"
                                           title="<?= $user['is_active'] ? 'Деактивувати' : 'Активувати' ?>">
                                            <i class="fas fa-<?= $user['is_active'] ? 'ban' : 'check' ?>"></i>
                                        </a>
                                        <a href="/admin/users/delete?id=<?= $user['id'] ?>" class="btn btn-sm btn-danger"
                                           onclick="return confirm('Видалити користувача та всі його дані?')" title="Видалити">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">Ви</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($users['pages'] > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $users['pages']; $i++): ?>
                    <a href="/admin/users?page=<?= $i ?>" class="pagination-link <?= $i === $users['current'] ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
