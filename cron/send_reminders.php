<?php
/**
 * CRON-скрипт для відправки нагадувань
 * 
 * Налаштування crontab (кожну хвилину):
 * * * * * * php /path/to/cron/send_reminders.php --key=YOUR_SECRET_KEY
 * 
 * Або через HTTP (з секретним ключем):
 * curl https://yoursite.com/cron/send_reminders.php?key=YOUR_SECRET_KEY
 */

// Перевірка ключа безпеки
$secretKey = null;

// Підтримка CLI та HTTP
if (php_sapi_name() === 'cli') {
    // CLI: --key=VALUE
    foreach ($argv as $arg) {
        if (str_starts_with($arg, '--key=')) {
            $secretKey = substr($arg, 6);
        }
    }
} else {
    // HTTP
    $secretKey = $_GET['key'] ?? null;
}

// Завантаження .env
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (strpos($line, '=') !== false) {
            [$name, $value] = explode('=', $line, 2);
            $_ENV[trim($name)] = trim($value);
        }
    }
}

// Перевірка секретного ключа
$envKey = $_ENV['CRON_SECRET_KEY'] ?? 'default_cron_key_change_me';
if ($secretKey !== $envKey) {
    $msg = "Unauthorized: невірний ключ безпеки.\n";
    if (php_sapi_name() !== 'cli') {
        http_response_code(403);
    }
    echo $msg;
    exit(1);
}

// Autoloader
require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;
use App\Core\Mailer;
use App\Models\Reminder;
use App\Models\Notification;
use App\Models\Event;
use App\Models\ActivityLog;

// Логування
function cronLog(string $message): void {
    $timestamp = date('Y-m-d H:i:s');
    $logFile = __DIR__ . '/../storage/logs/cron_' . date('Y-m-d') . '.log';
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
    if (php_sapi_name() === 'cli') {
        echo "[$timestamp] $message\n";
    }
}

cronLog("=== Запуск CRON: відправка нагадувань ===");

try {
    // Оновлення статусів прострочених подій
    $event = new Event();
    $event->updateExpiredStatuses();
    cronLog("Оновлено статуси прострочених подій.");

    // Отримання pending нагадувань
    $reminder = new Reminder();
    $pending = $reminder->getPendingReminders();
    $count = count($pending);
    cronLog("Знайдено $count нагадувань для відправки.");

    if ($count === 0) {
        cronLog("Немає нагадувань. Завершення.");
        exit(0);
    }

    $sent = 0;
    $failed = 0;
    $notification = new Notification();

    foreach ($pending as $rem) {
        cronLog("Обробка нагадування ID={$rem['id']} для події '{$rem['event_title']}'...");

        $success = false;

        // Спроба відправки email
        if ($rem['type'] === 'email' || $rem['type'] === 'both') {
            $emailSent = Mailer::send(
                $rem['user_email'],
                "Нагадування: {$rem['event_title']}",
                Mailer::buildReminderTemplate(
                    $rem['event_title'],
                    $rem['event_date'],
                    $rem['event_location'] ?? null,
                    $rem['event_description'] ?? null,
                    $rem['user_name']
                )
            );

            if ($emailSent) {
                cronLog("  ✓ Email відправлено на {$rem['user_email']}");
                $success = true;
            } else {
                cronLog("  ✗ Помилка відправки email на {$rem['user_email']}");
            }
        }

        // Створення веб-сповіщення
        if ($rem['type'] === 'web' || $rem['type'] === 'both') {
            $timeLeft = getTimeLeftText($rem['event_date']);
            $notification->createReminder(
                $rem['user_id'],
                $rem['event_id'],
                "Нагадування: {$rem['event_title']}",
                "Подія «{$rem['event_title']}» — $timeLeft"
            );
            cronLog("  ✓ Веб-сповіщення створено");
            $success = true;
        }

        // Позначити як відправлене
        if ($success) {
            $reminder->markAsSent($rem['id']);
            $sent++;
            cronLog("  ✓ Нагадування ID={$rem['id']} позначено як відправлене.");
        } else {
            $failed++;
            cronLog("  ✗ Не вдалося обробити нагадування ID={$rem['id']}");
        }
    }

    cronLog("=== Підсумок: відправлено=$sent, помилок=$failed ===");

    // Запис в журнал активності
    ActivityLog::log(null, 'cron_reminders', "Відправлено: $sent, помилок: $failed");

} catch (\Exception $e) {
    cronLog("ПОМИЛКА: " . $e->getMessage());
    cronLog("Trace: " . $e->getTraceAsString());
    exit(1);
}

cronLog("=== CRON завершено успішно ===");


/**
 * Отримати текст "скільки часу залишилось"
 */
function getTimeLeftText(string $eventDate): string {
    $now = new \DateTime();
    $event = new \DateTime($eventDate);
    $diff = $now->diff($event);

    if ($diff->invert) {
        return 'подія вже відбулася';
    }

    if ($diff->days > 0) {
        $days = $diff->days;
        $word = match (true) {
            $days % 10 === 1 && $days % 100 !== 11 => 'день',
            in_array($days % 10, [2, 3, 4]) && !in_array($days % 100, [12, 13, 14]) => 'дні',
            default => 'днів'
        };
        return "через $days $word";
    }

    if ($diff->h > 0) {
        $hours = $diff->h;
        $word = match (true) {
            $hours % 10 === 1 && $hours !== 11 => 'годину',
            in_array($hours % 10, [2, 3, 4]) && !in_array($hours, [12, 13, 14]) => 'години',
            default => 'годин'
        };
        return "через $hours $word";
    }

    $minutes = $diff->i;
    $word = match (true) {
        $minutes % 10 === 1 && $minutes !== 11 => 'хвилину',
        in_array($minutes % 10, [2, 3, 4]) && !in_array($minutes, [12, 13, 14]) => 'хвилини',
        default => 'хвилин'
    };
    return "через $minutes $word";
}
