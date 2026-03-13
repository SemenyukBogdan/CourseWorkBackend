<?php
/**
 * Клас підключення до бази даних (Singleton)
 * Забезпечує єдине з'єднання з MySQL через PDO
 * 
 * @package App\Core
 */

namespace App\Core;

use PDO;
use PDOException;

class Database
{
    /** @var Database|null Єдиний екземпляр класу */
    private static ?Database $instance = null;

    /** @var PDO Об'єкт PDO для роботи з БД */
    private PDO $pdo;

    /**
     * Приватний конструктор — ініціалізує з'єднання
     * 
     * @throws PDOException при помилці підключення
     */
    private function __construct()
    {
        $config = require __DIR__ . '/../../config/database.php';

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['database'],
            $config['charset']
        );

        try {
            $this->pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
        } catch (PDOException $e) {
            error_log('Database connection error: ' . $e->getMessage());
            throw new PDOException('Помилка підключення до бази даних: ' . $e->getMessage());
        }
    }

    /**
     * Отримання єдиного екземпляру класу (патерн Singleton)
     * 
     * @return Database
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Отримання PDO-об'єкта
     * 
     * @return PDO
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }

    /**
     * Виконання підготовленого запиту з параметрами
     * 
     * @param string $sql     SQL-запит з плейсхолдерами
     * @param array  $params  Масив параметрів для прив'язки
     * @return \PDOStatement
     */
    public function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Отримання одного рядка з результату запиту
     * 
     * @param string $sql     SQL-запит
     * @param array  $params  Параметри
     * @return array|false
     */
    public function fetch(string $sql, array $params = []): array|false
    {
        return $this->query($sql, $params)->fetch();
    }

    /**
     * Отримання всіх рядків з результату запиту
     * 
     * @param string $sql     SQL-запит
     * @param array  $params  Параметри
     * @return array
     */
    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Отримання останнього вставленого ID
     * 
     * @return string
     */
    public function lastInsertId(): string
    {
        return $this->pdo->lastInsertId();
    }

    /**
     * Початок транзакції
     */
    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    /**
     * Підтвердження транзакції
     */
    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    /**
     * Відкат транзакції
     */
    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }

    /** Заборона клонування */
    private function __clone() {}

    /** Заборона серіалізації */
    public function __wakeup()
    {
        throw new \Exception('Cannot unserialize singleton');
    }
}
