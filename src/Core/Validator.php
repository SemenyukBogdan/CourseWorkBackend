<?php
/**
 * Клас валідації вхідних даних
 * Забезпечує перевірку полів форм за набором правил
 * 
 * @package App\Core
 */

namespace App\Core;

class Validator
{
    /** @var array Масив помилок валідації */
    private array $errors = [];

    /** @var array Дані для валідації */
    private array $data;

    /**
     * @param array $data Вхідні дані (зазвичай $_POST)
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /**
     * Перевірка, що поле не порожнє
     * 
     * @param string $field Назва поля
     * @param string $label Людська назва поля
     * @return self
     */
    public function required(string $field, string $label = ''): self
    {
        $label = $label ?: $field;
        if (empty(trim($this->data[$field] ?? ''))) {
            $this->errors[$field] = "Поле «{$label}» є обов'язковим.";
        }
        return $this;
    }

    /**
     * Перевірка формату email
     * 
     * @param string $field Назва поля
     * @return self
     */
    public function email(string $field): self
    {
        if (!empty($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = 'Некоректний формат електронної пошти.';
        }
        return $this;
    }

    /**
     * Перевірка мінімальної довжини
     * 
     * @param string $field  Назва поля
     * @param int    $length Мінімальна довжина
     * @param string $label  Людська назва
     * @return self
     */
    public function minLength(string $field, int $length, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($this->data[$field]) && mb_strlen($this->data[$field]) < $length) {
            $this->errors[$field] = "Поле «{$label}» має містити щонайменше {$length} символів.";
        }
        return $this;
    }

    /**
     * Перевірка максимальної довжини
     * 
     * @param string $field  Назва поля
     * @param int    $length Максимальна довжина
     * @param string $label  Людська назва
     * @return self
     */
    public function maxLength(string $field, int $length, string $label = ''): self
    {
        $label = $label ?: $field;
        if (!empty($this->data[$field]) && mb_strlen($this->data[$field]) > $length) {
            $this->errors[$field] = "Поле «{$label}» не може перевищувати {$length} символів.";
        }
        return $this;
    }

    /**
     * Перевірка збігу двох полів (наприклад, пароль та підтвердження)
     * 
     * @param string $field1 Перше поле
     * @param string $field2 Друге поле
     * @param string $label  Назва
     * @return self
     */
    public function matches(string $field1, string $field2, string $label = 'Паролі'): self
    {
        if (($this->data[$field1] ?? '') !== ($this->data[$field2] ?? '')) {
            $this->errors[$field2] = "{$label} не збігаються.";
        }
        return $this;
    }

    /**
     * Перевірка, що значення є коректною датою
     * 
     * @param string $field  Назва поля
     * @param string $format Формат дати
     * @return self
     */
    public function date(string $field, string $format = 'Y-m-d'): self
    {
        if (!empty($this->data[$field])) {
            $date = \DateTime::createFromFormat($format, $this->data[$field]);
            if (!$date || $date->format($format) !== $this->data[$field]) {
                $this->errors[$field] = 'Некоректний формат дати.';
            }
        }
        return $this;
    }

    /**
     * Перевірка, що значення є коректним datetime
     * 
     * @param string $field Назва поля
     * @return self
     */
    public function datetime(string $field): self
    {
        if (!empty($this->data[$field])) {
            $date = \DateTime::createFromFormat('Y-m-d\TH:i', $this->data[$field]);
            if (!$date) {
                $date = \DateTime::createFromFormat('Y-m-d H:i:s', $this->data[$field]);
            }
            if (!$date) {
                $this->errors[$field] = 'Некоректний формат дати та часу.';
            }
        }
        return $this;
    }

    /**
     * Перевірка, що значення є числом
     * 
     * @param string $field Назва поля
     * @return self
     */
    public function numeric(string $field): self
    {
        if (!empty($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field] = 'Значення має бути числом.';
        }
        return $this;
    }

    /**
     * Перевірка, що значення знаходиться в допустимому списку
     * 
     * @param string $field   Назва поля
     * @param array  $allowed Масив допустимих значень
     * @return self
     */
    public function in(string $field, array $allowed): self
    {
        if (!empty($this->data[$field]) && !in_array($this->data[$field], $allowed)) {
            $this->errors[$field] = 'Обране неприпустиме значення.';
        }
        return $this;
    }

    /**
     * Перевірка унікальності значення в БД
     * 
     * @param string   $field  Назва поля
     * @param string   $table  Назва таблиці
     * @param string   $column Назва стовпця в БД
     * @param int|null $excludeId ID для виключення (при оновленні)
     * @return self
     */
    public function unique(string $field, string $table, string $column, ?int $excludeId = null): self
    {
        if (!empty($this->data[$field])) {
            $db = Database::getInstance();
            $sql = "SELECT COUNT(*) as cnt FROM {$table} WHERE {$column} = ?";
            $params = [$this->data[$field]];

            if ($excludeId !== null) {
                $sql .= " AND id != ?";
                $params[] = $excludeId;
            }

            $result = $db->fetch($sql, $params);
            if ($result['cnt'] > 0) {
                $this->errors[$field] = 'Дане значення вже зайнято.';
            }
        }
        return $this;
    }

    /**
     * Перевірка, чи є помилки
     * 
     * @return bool true, якщо помилок немає
     */
    public function isValid(): bool
    {
        return empty($this->errors);
    }

    /**
     * Отримання масиву помилок
     * 
     * @return array
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Отримання першої помилки
     * 
     * @return string|null
     */
    public function getFirstError(): ?string
    {
        return !empty($this->errors) ? reset($this->errors) : null;
    }
}
