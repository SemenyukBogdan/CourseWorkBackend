<?php
/**
 * Клас відправки email-повідомлень
 * Використовує PHPMailer або вбудований mail() як fallback
 * 
 * @package App\Core
 */

namespace App\Core;

class Mailer
{
    /**
     * Відправка email-повідомлення
     * 
     * @param string $to      Адреса одержувача
     * @param string $subject Тема листа
     * @param string $body    HTML-тіло листа
     * @return bool
     */
    public static function send(string $to, string $subject, string $body): bool
    {
        // Спроба використати PHPMailer
        if (class_exists('\PHPMailer\PHPMailer\PHPMailer')) {
            return self::sendWithPhpMailer($to, $subject, $body);
        }

        // Fallback на вбудований mail()
        return self::sendWithMail($to, $subject, $body);
    }

    /**
     * Відправка через PHPMailer
     */
    private static function sendWithPhpMailer(string $to, string $subject, string $body): bool
    {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $_ENV['MAIL_HOST'] ?? 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = $_ENV['MAIL_USERNAME'] ?? '';
            $mail->Password   = $_ENV['MAIL_PASSWORD'] ?? '';
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int)($_ENV['MAIL_PORT'] ?? 587);
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(
                $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@eventreminder.local',
                $_ENV['MAIL_FROM_NAME'] ?? 'Event Reminder'
            );
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            $mail->AltBody = strip_tags($body);

            return $mail->send();
        } catch (\Exception $e) {
            error_log('Mailer Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Відправка через вбудований mail()
     */
    private static function sendWithMail(string $to, string $subject, string $body): bool
    {
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . ($_ENV['MAIL_FROM_NAME'] ?? 'Event Reminder') .
                ' <' . ($_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@eventreminder.local') . '>',
        ];

        return mail($to, $subject, $body, implode("\r\n", $headers));
    }

    /**
     * Створення HTML-шаблону для нагадування
     * 
     * @param array $event   Дані події
     * @param array $user    Дані користувача
     * @return string HTML-код листа
     */
    public static function buildReminderTemplate(array $event, array $user): string
    {
        $eventDate = date('d.m.Y H:i', strtotime($event['event_date']));
        $userName = htmlspecialchars($user['name']);
        $eventTitle = htmlspecialchars($event['title']);
        $eventDescription = htmlspecialchars($event['description'] ?? '');
        $eventLocation = htmlspecialchars($event['location'] ?? 'Не вказано');
        $priority = match ($event['priority'] ?? 'medium') {
            'high'   => '🔴 Високий',
            'medium' => '🟡 Середній',
            'low'    => '🟢 Низький',
            default  => '🟡 Середній',
        };

        return <<<HTML
        <!DOCTYPE html>
        <html lang="uk">
        <head><meta charset="UTF-8"></head>
        <body style="font-family: 'Segoe UI', Arial, sans-serif; background: #f5f5f5; padding: 20px;">
            <div style="max-width: 600px; margin: 0 auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 12px rgba(0,0,0,0.1);">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 30px; text-align: center;">
                    <h1 style="color: #fff; margin: 0; font-size: 24px;">🔔 Нагадування про подію</h1>
                </div>
                <div style="padding: 30px;">
                    <p style="font-size: 16px; color: #333;">Вітаємо, <strong>{$userName}</strong>!</p>
                    <p style="color: #666;">Нагадуємо вам про заплановану подію:</p>
                    <div style="background: #f8f9fa; border-left: 4px solid #667eea; padding: 20px; border-radius: 0 8px 8px 0; margin: 20px 0;">
                        <h2 style="color: #333; margin-top: 0;">{$eventTitle}</h2>
                        <p style="color: #666; margin: 5px 0;">📅 <strong>Дата:</strong> {$eventDate}</p>
                        <p style="color: #666; margin: 5px 0;">📍 <strong>Місце:</strong> {$eventLocation}</p>
                        <p style="color: #666; margin: 5px 0;">⚡ <strong>Пріоритет:</strong> {$priority}</p>
                        <p style="color: #666; margin: 5px 0;">📝 <strong>Опис:</strong> {$eventDescription}</p>
                    </div>
                    <p style="color: #999; font-size: 12px; text-align: center; margin-top: 30px;">
                        Цей лист згенеровано автоматично системою Event Reminder System.
                    </p>
                </div>
            </div>
        </body>
        </html>
        HTML;
    }
}
