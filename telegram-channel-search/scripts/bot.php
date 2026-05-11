<?php
/**
 * Telegram Bot 入口 - 轮询模式
 * PHP 5.6+ 兼容
 */

define('ROOT_PATH', dirname(__DIR__) . '/');
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('CORE_PATH', ROOT_PATH . 'core/');
define('APP_PATH', ROOT_PATH . 'app/');
define('LOG_PATH', ROOT_PATH . 'logs/');

require_once CORE_PATH . 'Loader.php';

// 加载配置
$dbConfig = require CONFIG_PATH . 'database.php';
$botConfig = require CONFIG_PATH . 'bot.php';

\Core\Database::init($dbConfig);
\Core\Logger::init(LOG_PATH, 'info');

// 测试 Redis 连接（可选）
try {
    if (file_exists(CONFIG_PATH . 'redis.php')) {
        $redisConfig = require CONFIG_PATH . 'redis.php';
        \Core\Cache::init($redisConfig);
        \Core\Logger::info('Redis 连接成功');
    }
} catch (\Exception $e) {
    \Core\Logger::warning('Redis 连接失败: ' . $e->getMessage());
}

use App\Bot\TelegramBot;

// 设置错误处理
set_error_handler(function ($severity, $message, $file, $line) {
    \Core\Logger::error("PHP Error: {$message} in {$file}:{$line}");
});

set_exception_handler(function (\Throwable $e) {
    \Core\Logger::exception($e, 'Bot未捕获异常');
});

// 无限循环启动 Bot
while (true) {
    try {
        $bot = new TelegramBot($botConfig['token'], $botConfig);
        $bot->run();
    } catch (\Throwable $e) {
        \Core\Logger::exception($e, 'Bot运行异常，即将重启...');
        sleep(5);
    }
}