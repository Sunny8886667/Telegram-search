<?php
/**
 * 日志类
 * PHP 5.6+ 兼容
 */

namespace Core;

class Logger
{
    private static $logPath = '';
    private static $logLevel = 'info';
    private static $levels = [
        'error' => 0,
        'warning' => 1,
        'info' => 2,
        'debug' => 3
    ];

    public static function init($logPath, $level = 'info')
    {
        self::$logPath = rtrim($logPath, '/');
        self::$logLevel = $level;

        // 确保日志目录存在
        if (!is_dir(self::$logPath)) {
            mkdir(self::$logPath, 0755, true);
        }
    }

    public static function error($message, $context = [])
    {
        self::log('error', $message, $context);
    }

    public static function warning($message, $context = [])
    {
        self::log('warning', $message, $context);
    }

    public static function info($message, $context = [])
    {
        self::log('info', $message, $context);
    }

    public static function debug($message, $context = [])
    {
        self::log('debug', $message, $context);
    }

    private static function log($level, $message, $context = [])
    {
        $levelValue = isset(self::$levels[$level]) ? self::$levels[$level] : 0;
        $minLevel = isset(self::$levels[self::$logLevel]) ? self::$levels[self::$logLevel] : 0;

        if ($levelValue > $minLevel) {
            return;
        }

        $time = date('Y-m-d H:i:s');
        $contextStr = !empty($context) ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $logLine = "[{$time}] [{$level}] {$message}{$contextStr}\n";

        $filename = self::$logPath . '/' . date('Y-m-d') . '.log';
        @file_put_contents($filename, $logLine, FILE_APPEND);
    }

    /**
     * 记录 Bot 消息
     */
    public static function bot($message, $context = [])
    {
        self::log('info', '[BOT] ' . $message, $context);
    }

    /**
     * 记录搜索
     */
    public static function search($query, $userId, $results = 0)
    {
        self::log('info', '[SEARCH] query=' . $query . ' user_id=' . $userId . ' results=' . $results);
    }

    /**
     * 记录错误并返回
     */
    public static function exception($e, $extra = '')
    {
        $message = get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine();
        if ($extra) {
            $message .= ' | ' . $extra;
        }
        self::error($message, ['trace' => $e->getTraceAsString()]);
    }

    /**
     * 清理旧日志（保留天数）
     */
    public static function clean($days = 30)
    {
        $count = 0;
        $files = glob(self::$logPath . '/*.log');

        foreach ($files as $file) {
            if (is_file($file) && (time() - filemtime($file)) > ($days * 86400)) {
                if (unlink($file)) {
                    $count++;
                }
            }
        }

        return $count;
    }
}