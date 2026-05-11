<?php
/**
 * Redis 缓存封装类
 */

namespace Core;

use Redis;
use RedisException;

class Cache
{
    private static ?Redis $instance = null;
    private static array $config = [];

    public static function init(array $config): void
    {
        self::$config = $config;
    }

    public static function getInstance(): Redis
    {
        if (self::$instance === null) {
            self::connect();
        }
        return self::$instance;
    }

    private static function connect(): void
    {
        $c = self::$config;

        try {
            self::$instance = new Redis();
            self::$instance->connect(
                $c['host'] ?? '127.0.0.1',
                $c['port'] ?? 6379,
                $c['timeout'] ?? 5
            );

            if (!empty($c['password'])) {
                self::$instance->auth($c['password']);
            }

            if (isset($c['database'])) {
                self::$instance->select($c['database']);
            }
        } catch (RedisException $e) {
            throw new \Exception('Redis连接失败: ' . $e->getMessage());
        }
    }

    /**
     * 设置缓存
     */
    public static function set(string $key, mixed $value, int $ttl = 0): bool
    {
        $value = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;

        if ($ttl > 0) {
            return self::getInstance()->setex($key, $ttl, $value);
        }
        return self::getInstance()->set($key, $value);
    }

    /**
     * 获取缓存
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::getInstance()->get($key);

        if ($value === false) {
            return $default;
        }

        // 尝试解析 JSON
        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    /**
     * 删除缓存
     */
    public static function delete(string $key): bool
    {
        return self::getInstance()->del($key) > 0;
    }

    /**
     * 判断是否存在
     */
    public static function exists(string $key): bool
    {
        return self::getInstance()->exists($key) > 0;
    }

    /**
     * 自增
     */
    public static function increment(string $key, int $step = 1): int
    {
        return self::getInstance()->incrby($key, $step);
    }

    /**
     * 自减
     */
    public static function decrement(string $key, int $step = 1): int
    {
        return self::getInstance()->decrby($key, $step);
    }

    /**
     * 设置过期时间
     */
    public static function expire(string $key, int $ttl): bool
    {
        return self::getInstance()->expire($key, $ttl);
    }

    /**
     * 获取多个键
     */
    public static function getMultiple(array $keys, mixed $default = null): array
    {
        $values = self::getInstance()->getMultiple($keys);
        $result = [];

        foreach ($keys as $i => $key) {
            $value = $values[$i] ?? false;
            if ($value === false) {
                $result[$key] = $default;
            } else {
                $decoded = json_decode($value, true);
                $result[$key] = json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
            }
        }

        return $result;
    }

    /**
     * 设置多个键
     */
    public static function setMultiple(array $data, int $ttl = 0): bool
    {
        $pipe = self::getInstance()->multi(Redis::PIPELINE);

        foreach ($data as $key => $value) {
            $value = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
            if ($ttl > 0) {
                $pipe->setex($key, $ttl, $value);
            } else {
                $pipe->set($key, $value);
            }
        }

        return $pipe->exec() !== false;
    }

    /**
     * 删除多个键
     */
    public static function deleteMultiple(array $keys): int
    {
        return self::getInstance()->del($keys);
    }

    /**
     * 测试连接
     */
    public static function testConnection(array $config): array
    {
        try {
            $redis = new Redis();
            $redis->connect(
                $config['host'] ?? '127.0.0.1',
                $config['port'] ?? 6379,
                $config['timeout'] ?? 5
            );

            if (!empty($config['password'])) {
                $redis->auth($config['password']);
            }

            $redis->ping();
            $redis = null;

            return ['success' => true, 'message' => 'Redis 连接成功'];
        } catch (RedisException $e) {
            return ['success' => false, 'message' => '连接失败: ' . $e->getMessage()];
        }
    }

    public static function close(): void
    {
        if (self::$instance) {
            self::$instance->close();
            self::$instance = null;
        }
    }
}