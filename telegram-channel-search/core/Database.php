<?php
/**
 * PDO 数据库封装类
 */

namespace Core;

use PDO;
use PDOException;
use Exception;

class Database
{
    private static ?PDO $instance = null;
    private static array $config = [];

    public static function init(array $config): void
    {
        self::$config = $config;
    }

    public static function getInstance(): PDO
    {
        if (self::$instance === null) {
            self::connect();
        }
        // 检查连接是否仍然可用（MySQL server has gone away）
        if (!self::ping()) {
            self::close();
            self::connect();
        }
        return self::$instance;
    }

    private static function ping(): bool
    {
        try {
            if (self::$instance === null) return false;
            self::$instance->query('SELECT 1');
            return true;
        } catch (\PDOException $e) {
            return false;
        }
    }

    private static function connect(): void
    {
        $c = self::$config;

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $c['host'],
            $c['port'] ?? 3306,
            $c['database'],
            $c['charset'] ?? 'utf8mb4'
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ];

        try {
            self::$instance = new PDO(
                $dsn,
                $c['username'],
                $c['password'],
                $options
            );
        } catch (PDOException $e) {
            throw new Exception('数据库连接失败: ' . $e->getMessage());
        }
    }

    /**
     * 执行预处理查询
     */
    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $pdo = self::getInstance();
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (\PDOException $e) {
            // 如果是连接断开，尝试重连后重试
            if (str_contains($e->getMessage(), 'server has gone away') 
                || str_contains($e->getMessage(), 'Lost connection')) {
                self::close();
                $pdo = self::getInstance();
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                return $stmt;
            }
            throw $e;
        }
    }

    /**
     * 获取单行
     */
    public static function fetch(string $sql, array $params = []): ?array
    {
        $result = self::query($sql, $params)->fetch();
        return $result ?: null;
    }

    /**
     * 获取所有行
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * 获取单个值
     */
    public static function fetchColumn(string $sql, array $params = [], int $column = 0): mixed
    {
        $result = self::query($sql, $params)->fetchColumn($column);
        return $result === false ? null : $result;
    }

    /**
     * 插入数据
     */
    public static function insert(string $table, array $data): int
    {
        $fields = array_keys($data);
        $values = array_values($data);
        $placeholders = array_fill(0, count($fields), '?');

        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $table,
            '`' . implode('`, `', $fields) . '`',
            implode(', ', $placeholders)
        );

        self::query($sql, $values);
        return (int) self::getInstance()->lastInsertId();
    }

    /**
     * 更新数据
     */
    public static function update(string $table, array $data, string $where, array $whereParams = []): int
    {
        $set = [];
        foreach (array_keys($data) as $field) {
            $set[] = "`{$field}` = ?";
        }

        $sql = sprintf(
            'UPDATE `%s` SET %s WHERE %s',
            $table,
            implode(', ', $set),
            $where
        );

        $params = array_merge(array_values($data), $whereParams);
        return self::query($sql, $params)->rowCount();
    }

    /**
     * 删除数据
     */
    public static function delete(string $table, string $where, array $params = []): int
    {
        $sql = sprintf('DELETE FROM `%s` WHERE %s', $table, $where);
        return self::query($sql, $params)->rowCount();
    }

    /**
     * 转义字符串
     */
    public static function escape(string $str): string
    {
        return addslashes($str);
    }

    /**
     * 开始事务
     */
    public static function begin(): void
    {
        self::getInstance()->beginTransaction();
    }

    /**
     * 提交事务
     */
    public static function commit(): void
    {
        self::getInstance()->commit();
    }

    /**
     * 回滚事务
     */
    public static function rollback(): void
    {
        if (self::$instance && self::$instance->inTransaction()) {
            self::$instance->rollBack();
        }
    }

    /**
     * 测试数据库连接
     */
    public static function testConnection(array $config): array
    {
        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;charset=%s',
                $config['host'],
                $config['port'] ?? 3306,
                $config['charset'] ?? 'utf8mb4'
            );

            $pdo = new PDO($dsn, $config['username'], $config['password']);
            $pdo = null;
            return ['success' => true, 'message' => '数据库连接成功'];
        } catch (PDOException $e) {
            return ['success' => false, 'message' => '连接失败: ' . $e->getMessage()];
        }
    }

    /**
     * 执行 SQL 文件
     */
    public static function execSqlFile(string $sqlFile): array
    {
        if (!file_exists($sqlFile)) {
            return ['success' => false, 'message' => 'SQL文件不存在'];
        }

        $sql = file_get_contents($sqlFile);
        $pdo = self::getInstance();

        try {
            $statements = array_filter(
                array_map('trim', explode(';', $sql)),
                fn($s) => !empty($s) && !preg_match('/^--/', $s)
            );

            foreach ($statements as $statement) {
                $pdo->exec($statement);
            }

            return ['success' => true, 'message' => 'SQL 执行成功'];
        } catch (\PDOException $e) {
            return ['success' => false, 'message' => 'SQL 执行失败: ' . $e->getMessage()];
        }
    }

    public static function close(): void
    {
        self::$instance = null;
    }
}