<?php
/**
 * 核心配置类
 * PHP 5.6+ 兼容
 */

namespace Core;

class Config
{
    private static $config = [];
    private static $configPath = '';

    public static function init($configPath)
    {
        self::$configPath = rtrim($configPath, '/');
        self::load();
    }

    private static function load()
    {
        $dbFile = self::$configPath . '/database.php';
        $appFile = self::$configPath . '/app.php';
        $botFile = self::$configPath . '/bot.php';

        if (file_exists($dbFile)) {
            self::$config['database'] = require $dbFile;
        }
        if (file_exists($appFile)) {
            self::$config['app'] = require $appFile;
        }
        if (file_exists($botFile)) {
            self::$config['bot'] = require $botFile;
        }
    }

    public static function get($key, $default = null)
    {
        $keys = explode('.', $key);
        $value = self::$config;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    public static function set($key, $value)
    {
        $keys = explode('.', $key);
        $config = &self::$config;

        foreach ($keys as $i => $k) {
            if ($i === count($keys) - 1) {
                $config[$k] = $value;
            } else {
                if (!isset($config[$k]) || !is_array($config[$k])) {
                    $config[$k] = [];
                }
                $config = &$config[$k];
            }
        }
    }

    public static function save($group)
    {
        if (!isset(self::$config[$group])) {
            return false;
        }

        $file = self::$configPath . '/' . $group . '.php';
        $content = "<?php\nreturn " . var_export(self::$config[$group], true) . ";\n";

        return file_put_contents($file, $content) !== false;
    }

    public static function all()
    {
        return self::$config;
    }
}