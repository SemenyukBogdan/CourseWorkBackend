<?php
/**
 * Управління категоріями
 */
$pageTitle = 'Категорії';
$currentPage = 'categories';
require __DIR__ . '/../layouts/header.php';

$icons = ['calendar', 'briefcase', 'book', 'heart', 'activity', 'map-pin', 'users', 'star', 'music', 'film', 'coffee', 'gift', 'home', 'zap'];
?>

<div class="page-header">
    <h1><i class="fas fa-tags"></i> Категорії подій</h1>
</div>

<div class="grid grid-2">
    <!-- Форма створення -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-plus"></i> Нова категорія</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="/categories/store">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

                <div class="form-group">
                    <label for="name">Назва</label>
                    <input type="text" id="name" name="name" class="form-control"
                           placeholder="Назва категорії" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="color">Колір</label>
                    <input type="color" id="color" name="color" class="form-control form-color"
                           value="#667eea">
                </div>

                <div class="form-group">
                    <label>Іконка</label>
                    <div class="icon-picker">
                        <?php foreach ($icons as $icon): ?>
                            <label class="icon-option">
                                <input type="radio" name="icon" value="<?= $icon ?>" <?= $icon === 'calendar' ? 'checked' : '' ?>>
                                <span><i class="fas fa-<?= $icon ?>"></i></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Створити
                </button>
            </form>
        </div>
    </div>

    <!-- Список категорій -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-list"></i> Мої категорії</h3>
        </div>
        <div class="card-body">
            <?php if (empty($categories)): ?>
                <div class="empty-state">
                    <i class="fas fa-tags fa-3x"></i>
                    <p>Категорій поки немає</p>
                </div>
            <?php else: ?>
                <div class="category-list">
                    <?php foreach ($categories as $cat): ?>
                        <div class="category-item" id="cat-<?= $cat['id'] ?>">
                            <div class="category-info">
                                <span class="category-color" style="background-color: <?= htmlspecialchars($cat['color']) ?>">
                                    <i class="fas fa-<?= htmlspecialchars($cat['icon'] ?? 'calendar') ?>"></i>
                                </span>
                                <div>
                                    <strong><?= htmlspecialchars($cat['name']) ?></strong>
                                    <small><?= $cat['events_count'] ?? 0 ?> подій</small>
                                </div>
                            </div>
                            <div class="category-actions">
                                <button class="btn btn-sm btn-warning" onclick="editCategory(<?= $cat['id'] ?>, '<?= htmlspecialchars(addslashes($cat['name'])) ?>', '<?= $cat['color'] ?>', '<?= $cat['icon'] ?>')">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="/categories/delete?id=<?= $cat['id'] ?>" class="btn btn-sm btn-danger"
                                   onclick="return confirm('Видалити категорію? Події в ній збережуться без категорії.')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Модалка редагування -->
<div class="modal" id="editModal" style="display: none;">
    <div class="modal-overlay" onclick="document.getElementById('editModal').style.display='none'"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h3>Редагувати категорію</h3>
            <button class="modal-close" onclick="document.getElementById('editModal').style.display='none'">&times;</button>
        </div>
        <form method="POST" action="/categories/update">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="category_id" id="editCategoryId">
            <div class="modal-body">
                <div class="form-group">
                    <label>Назва</label>
                    <input type="text" name="name" id="editCategoryName" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Колір</label>
                    <input type="color" name="color" id="editCategoryColor" class="form-control form-color">
                </div>
                <div class="form-group">
                    <label>Іконка</label>
                    <div class="icon-picker">
                        <?php foreach ($icons as $icon): ?>
                            <label class="icon-option">
                                <input type="radio" name="icon" value="<?= $icon ?>" class="edit-icon-radio">
                                <span><i class="fas fa-<?= $icon ?>"></i></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">Зберегти</button>
                <button type="button" class="btn btn-outline" onclick="document.getElementById('editModal').style.display='none'">Скасувати</button>
            </div>
        </form>
    </div>
</div>

<script>
function editCategory(id, name, color, icon) {
    document.getElementById('editCategoryId').value = id;
    document.getElementById('editCategoryName').value = name;
    document.getElementById('editCategoryColor').value = color;
    document.querySelectorAll('.edit-icon-radio').forEach(r => {
        r.checked = r.value === icon;
    });
    document.getElementById('editModal').style.display = 'flex';
}
</script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
