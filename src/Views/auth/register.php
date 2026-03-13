<?php
/**
 * Сторінка реєстрації
 */
$old = $old ?? [];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Реєстрація — Event Reminder</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fas fa-bell"></i>
                </div>
                <h1>Реєстрація</h1>
                <p>Створіть обліковий запис для початку роботи</p>
            </div>

            <?php
            $flashError = \App\Core\Session::flash('flash_error');
            if ($flashError): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($flashError) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="/register" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

                <div class="form-group">
                    <label for="name">
                        <i class="fas fa-user"></i> Ім'я
                    </label>
                    <input type="text" id="name" name="name" class="form-control"
                           placeholder="Ваше ім'я" required
                           value="<?= htmlspecialchars($old['name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Електронна пошта
                    </label>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="your@email.com" required
                           value="<?= htmlspecialchars($old['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Пароль
                    </label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" class="form-control"
                               placeholder="Мінімум 6 символів" required minlength="6">
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password_confirm">
                        <i class="fas fa-lock"></i> Підтвердження пароля
                    </label>
                    <div class="password-wrapper">
                        <input type="password" id="password_confirm" name="password_confirm" class="form-control"
                               placeholder="Повторіть пароль" required minlength="6">
                        <button type="button" class="password-toggle" onclick="togglePassword('password_confirm')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-user-plus"></i> Зареєструватися
                </button>
            </form>

            <div class="auth-footer">
                <p>Вже маєте обліковий запис? <a href="/login">Увійти</a></p>
            </div>
        </div>
    </div>

    <script>
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const icon = field.parentElement.querySelector('.password-toggle i');
        if (field.type === 'password') {
            field.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            field.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }
    </script>
</body>
</html>
