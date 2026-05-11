<?php
/**
 * 后台管理员登录
 */

define('ROOT_PATH', dirname(dirname(__DIR__)) . '/');
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('CORE_PATH', ROOT_PATH . 'core/');
define('LOG_PATH', ROOT_PATH . 'logs/');

require_once CORE_PATH . 'Loader.php';
require_once CORE_PATH . 'Config.php';
require_once CORE_PATH . 'Session.php';

\Core\Config::init(CONFIG_PATH);
\Core\Session::start();

if (\Core\Session::isLogin()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = '请输入用户名和密码';
    } else {
        $dbConfig = \Core\Config::get('database');
        if ($dbConfig) {
            \Core\Database::init($dbConfig);

            $admin = \Core\Database::fetch(
                "SELECT * FROM admins WHERE username = ? AND status = 1",
                [$username]
            );

            if ($admin && password_verify($password, $admin['password'])) {
                \Core\Session::login($admin['id'], $admin['username']);

                \Core\Database::update('admins', [
                    'last_login_time' => date('Y-m-d H:i:s'),
                    'last_login_ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                    'login_count' => $admin['login_count'] + 1
                ], 'id = ?', [$admin['id']]);

                header('Location: index.php');
                exit;
            } else {
                $error = '用户名或密码错误';
            }
        } else {
            $error = '系统未安装';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理员登录 - Telegram频道搜索平台</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-box {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 400px;
            padding: 40px;
        }
        .login-box h1 { text-align: center; color: #333; margin-bottom: 10px; font-size: 24px; }
        .login-box p { text-align: center; color: #666; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #333; }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
        }
        .form-group input:focus { outline: none; border-color: #667eea; }
        .btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
        }
        .btn:hover { opacity: 0.9; }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .footer { text-align: center; margin-top: 20px; color: #999; font-size: 12px; }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>Telegram频道搜索</h1>
        <p>管理员登录</p>

        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['installed'])): ?>
            <div style="background:#d4edda;color:#155724;padding:12px;border-radius:8px;margin-bottom:20px;">
                安装成功！请使用设置的管理员账户登录
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>用户名</label>
                <input type="text" name="username" placeholder="输入用户名" required autofocus>
            </div>
            <div class="form-group">
                <label>密码</label>
                <input type="password" name="password" placeholder="输入密码" required>
            </div>
            <button type="submit" class="btn">登录</button>
        </form>

        <div class="footer">&copy; <?php echo date('Y'); ?> Telegram Channel Search Platform</div>
    </div>
</body>
</html>