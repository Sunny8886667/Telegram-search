<?php
/**
 * 系统设置
 */

define('ROOT_PATH', dirname(dirname(__DIR__)) . '/');
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('CORE_PATH', ROOT_PATH . 'core/');
define('LOG_PATH', ROOT_PATH . 'logs/');

require_once CORE_PATH . 'Loader.php';
require_once CORE_PATH . 'Config.php';
require_once CORE_PATH . 'Session.php';
require_once CORE_PATH . 'Logger.php';

\Core\Config::init(CONFIG_PATH);
\Core\Session::start();
\Core\Database::init(\Core\Config::get('database'));
\Core\Logger::init(ROOT_PATH . 'logs/', 'info');

if (!\Core\Session::isLogin()) {
    header('Location: login.php');
    exit;
}

$error = \Core\Session::getFlash('error') ?? '';
$success = \Core\Session::getFlash('success') ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_bot_config') {
        $searchLimit = (int)($_POST['search_limit'] ?? 20);
        $rateLimit = (int)($_POST['rate_limit_seconds'] ?? 5);

        // 保存到 bot.php
        $botConfig = [
            'token' => trim($_POST['bot_token'] ?? ''),
            'bot_name' => trim($_POST['bot_name'] ?? ''),
            'bot_username' => trim($_POST['bot_username'] ?? ''),
            'search_limit' => $searchLimit,
            'rate_limit_seconds' => $rateLimit
        ];
        $content = "<?php\nreturn " . var_export($botConfig, true) . ";\n";
        $writeResult = @file_put_contents(CONFIG_PATH . 'bot.php', $content);
        if ($writeResult === false) {
            \Core\Session::setFlash('error', '写入 bot.php 失败，请检查目录权限');
            header('Location: settings.php');
            exit;
        }

        $settingsToSave = [
            'search_limit' => $searchLimit,
            'rate_limit_seconds' => $rateLimit,
            'bot_username' => trim($_POST['bot_username'] ?? ''),
            'bot_name' => trim($_POST['bot_name'] ?? '')
        ];
        foreach ($settingsToSave as $key => $value) {
            $exists = \Core\Database::fetch("SELECT id FROM settings WHERE setting_key = ?", [$key]);
            if ($exists) {
                \Core\Database::update('settings', ['setting_value' => (string)$value, 'setting_type' => 'string'], 'setting_key = ?', [$key]);
            } else {
                \Core\Database::insert('settings', ['setting_key' => $key, 'setting_value' => (string)$value, 'setting_type' => 'string']);
            }
        }
        \Core\Session::setFlash('success', 'Bot 配置已保存');
    } elseif ($action === 'save_redis_config') {
        $redisConfig = [
            'host' => trim($_POST['redis_host'] ?? '127.0.0.1'),
            'port' => (int)($_POST['redis_port'] ?? 6379),
            'password' => $_POST['redis_password'] ?? '',
            'database' => (int)($_POST['redis_database'] ?? 0),
            'timeout' => 5
        ];
        $content = "<?php\nreturn " . var_export($redisConfig, true) . ";\n";
        file_put_contents(CONFIG_PATH . 'redis.php', $content);
        \Core\Session::setFlash('success', 'Redis 配置已保存');
    } elseif ($action === 'save_setting') {
        $key = trim($_POST['setting_key'] ?? '');
        $value = trim($_POST['setting_value'] ?? '');
        if (!empty($key)) {
            $exists = \Core\Database::fetch("SELECT id FROM settings WHERE setting_key = ?", [$key]);
            if ($exists) {
                \Core\Database::update('settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
            } else {
                \Core\Database::insert('settings', ['setting_key' => $key, 'setting_value' => $value, 'setting_type' => 'string']);
            }
            \Core\Session::setFlash('success', '设置已保存');
        }
    }

    header('Location: settings.php');
    exit;
}

$settings = \Core\Database::fetchAll("SELECT * FROM settings ORDER BY setting_key") ?: [];
$settingsMap = [];
foreach (($settings ?? []) as $s) {
    $settingsMap[$s['setting_key']] = $s;
}

$botConfig = file_exists(CONFIG_PATH . 'bot.php') ? require CONFIG_PATH . 'bot.php' : [];
$redisConfig = file_exists(CONFIG_PATH . 'redis.php') ? require CONFIG_PATH . 'redis.php' : [];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>系统设置 - Telegram频道搜索平台</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f6fa; color: #333; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; padding: 20px 30px; display: flex; justify-content: space-between; }
        .header h1 { font-size: 20px; }
        .header a { color: #fff; text-decoration: none; }
        .container { display: flex; min-height: 100vh; }
        .sidebar { width: 220px; background: #fff; border-right: 1px solid #eee; padding: 20px 0; }
        .sidebar a { display: block; padding: 12px 20px; color: #666; text-decoration: none; }
        .sidebar a:hover { background: #f5f6fa; color: #667eea; }
        .sidebar a.active { background: #eef0f5; color: #667eea; border-left: 3px solid #667eea; }
        .main { flex: 1; padding: 30px; max-width: 800px; }
        h2 { font-size: 18px; margin-bottom: 20px; }
        .card { background: #fff; border-radius: 12px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 15px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; }
        .form-group textarea { height: 80px; }
        .form-group small { color: #999; font-size: 12px; display: block; margin-top: 5px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .btn { padding: 12px 25px; background: #667eea; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .btn:hover { opacity: 0.9; }
        .btn-save { padding: 6px 16px; background: #667eea; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 13px; margin-left: 10px; }
        .btn-save:hover { opacity: 0.85; }
        .flash-error { background: #f8d7da; color: #721c24; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
        .flash-success { background: #d4edda; color: #155724; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
        .docs-btn { display: inline-block; padding: 10px 24px; background: #667eea; color: #fff; text-decoration: none; border-radius: 8px; font-size: 14px; margin-bottom: 20px; }
        .docs-btn:hover { opacity: 0.85; }
        .settings-table { width: 100%; }
        .settings-table th, .settings-table td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
        .settings-table th { color: #666; font-weight: 500; font-size: 13px; width: 150px; }
        .code { background: #f5f6fa; padding: 2px 6px; border-radius: 4px; font-family: monospace; font-size: 13px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Telegram频道搜索平台</h1>
        <a href="logout.php">退出登录</a>
    </div>
    <div class="container">
        <div class="sidebar">
            <a href="index.php">数据概览</a>
            <a href="channels.php">频道管理</a>
            <a href="users.php">用户管理</a>
            <a href="ads.php">广告管理</a>
            <a href="buttons.php">按钮配置</a>
            <a href="settings.php" class="active">系统设置</a>
        </div>
        <div class="main">
            <?php if ($error): ?><div class="flash-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="flash-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

            <a href="../docs.php" target="_blank" class="docs-btn">使用文档</a>

            <h2>Bot 配置</h2>
            <div class="card">
                <form method="POST">
                    <input type="hidden" name="action" value="save_bot_config">
                    <div class="form-group"><label>Bot Token</label><input type="text" name="bot_token" value="<?php echo htmlspecialchars($botConfig['token'] ?? ''); ?>" placeholder="请输入 Telegram Bot Token"><small>从 @BotFather 获取</small></div>
                    <div class="form-group"><label>Bot 显示名称</label><input type="text" name="bot_name" value="<?php echo htmlspecialchars($botConfig['bot_name'] ?? ''); ?>" placeholder="ChannelSearchBot"></div>
                    <div class="form-group"><label>Bot 用户名</label><input type="text" name="bot_username" value="<?php echo htmlspecialchars($botConfig['bot_username'] ?? ''); ?>" placeholder="YourBot（不要加@）"><small>填入 Bot 的用户名（不带 @），用于前台显示跳转链接</small></div>
                    <div class="form-row">
                        <div class="form-group"><label>搜索结果数量</label><input type="number" name="search_limit" value="<?php echo (int)($botConfig['search_limit'] ?? 20); ?>" min="1" max="100"></div>
                        <div class="form-group"><label>频率限制（秒）</label><input type="number" name="rate_limit_seconds" value="<?php echo (int)($botConfig['rate_limit_seconds'] ?? 5); ?>" min="1"><small>用户操作间隔</small></div>
                    </div>
                    <button type="submit" class="btn">保存 Bot 配置</button>
                </form>
            </div>

            <h2>Redis 配置</h2>
            <div class="card">
                <form method="POST">
                    <input type="hidden" name="action" value="save_redis_config">
                    <div class="form-row">
                        <div class="form-group"><label>主机</label><input type="text" name="redis_host" value="<?php echo htmlspecialchars($redisConfig['host'] ?? '127.0.0.1'); ?>"></div>
                        <div class="form-group"><label>端口</label><input type="number" name="redis_port" value="<?php echo (int)($redisConfig['port'] ?? 6379); ?>"></div>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>密码</label><input type="password" name="redis_password" value="<?php echo htmlspecialchars($redisConfig['password'] ?? ''); ?>" placeholder="留空则无密码"></div>
                        <div class="form-group"><label>数据库编号</label><input type="number" name="redis_database" value="<?php echo (int)($redisConfig['database'] ?? 0); ?>" min="0" max="15"></div>
                    </div>
                    <button type="submit" class="btn">保存 Redis 配置</button>
                </form>
            </div>

            <h2>系统设置</h2>
            <div class="card">
                <form method="POST">
                    <input type="hidden" name="action" value="save_setting">
                    <table class="settings-table">
                        <tr><th>site_name</th><td><input type="text" name="setting_value" value="<?php echo htmlspecialchars($settingsMap['site_name']['setting_value'] ?? ''); ?>" style="width:300px;"><button type="submit" class="btn-save">保存</button><input type="hidden" name="setting_key" value="site_name"></td></tr>
                    </table>
                </form>
                <form method="POST" style="margin-top:10px;">
                    <input type="hidden" name="action" value="save_setting">
                    <table class="settings-table">
                        <tr><th>channel_review_auto</th><td><select name="setting_value" style="width:150px;"><option value="0" <?php echo ($settingsMap['channel_review_auto']['setting_value'] ?? '0') === '0' ? 'selected' : ''; ?>>关闭</option><option value="1" <?php echo ($settingsMap['channel_review_auto']['setting_value'] ?? '0') === '1' ? 'selected' : ''; ?>>开启</option></select><button type="submit" class="btn-save">保存</button><input type="hidden" name="setting_key" value="channel_review_auto"></td></tr>
                    </table>
                </form>
                <form method="POST" style="margin-top:10px;">
                    <input type="hidden" name="action" value="save_setting">
                    <table class="settings-table">
                        <tr><th>cache_hot_search_ttl</th><td><input type="number" name="setting_value" value="<?php echo (int)($settingsMap['cache_hot_search_ttl']['setting_value'] ?? 300); ?>" style="width:150px;"> <small>秒</small><button type="submit" class="btn-save">保存</button><input type="hidden" name="setting_key" value="cache_hot_search_ttl"></td></tr>
                    </table>
                </form>
                <form method="POST" style="margin-top:10px;">
                    <input type="hidden" name="action" value="save_setting">
                    <table class="settings-table">
                        <tr><th>cache_hot_channel_ttl</th><td><input type="number" name="setting_value" value="<?php echo (int)($settingsMap['cache_hot_channel_ttl']['setting_value'] ?? 600); ?>" style="width:150px;"> <small>秒</small><button type="submit" class="btn-save">保存</button><input type="hidden" name="setting_key" value="cache_hot_channel_ttl"></td></tr>
                    </table>
                </form>
            </div>
        </div>
    </div>
</body>
</html>