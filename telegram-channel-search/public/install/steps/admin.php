<?php
// 管理员设置步骤

// 重新计算路径
$rootPath = dirname(dirname(dirname(__DIR__))) . '/';
$configPath = $rootPath . 'config/';
$corePath = $rootPath . 'core/';

$error = '';
$success = false;

// 检查数据库配置是否存在
if (!file_exists($configPath . 'database.php')) {
    header('Location: ?step=database');
    exit;
}

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    // 验证
    if (empty($username) || empty($password)) {
        $error = '请填写所有字段';
    } elseif (strlen($username) < 3) {
        $error = '用户名至少3个字符';
    } elseif (strlen($password) < 6) {
        $error = '密码至少6个字符';
    } elseif ($password !== $password2) {
        $error = '两次密码不一致';
    } else {
        // 加载数据库配置
        $dbConfig = require $configPath . 'database.php';
        
        // 连接数据库
        try {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', 
                $dbConfig['host'], 
                $dbConfig['port'] ?? 3306, 
                $dbConfig['database']
            );
            $pdo = new \PDO($dsn, $dbConfig['username'], $dbConfig['password']);
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            
            // 创建管理员
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $now = date('Y-m-d H:i:s');
            
            $stmt = $pdo->prepare("INSERT INTO admins (username, password, created_at) VALUES (?, ?, ?)");
            $stmt->execute([$username, $hash, $now]);
            
            // 保存安装完成标记
            file_put_contents($configPath . 'installed.lock', $now);
            
            $pdo = null;
            $success = true;
            
        } catch (\PDOException $e) {
            $error = '创建管理员失败: ' . $e->getMessage();
        }
    }
}
?>

<h2 style="text-align:center;margin-bottom:20px;">管理员设置</h2>
<p style="text-align:center;color:#666;margin-bottom:30px;">
    设置后台管理员登录账户
</p>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <strong>管理员创建成功！</strong>
    </div>
    <div style="text-align:center;margin-top:30px;">
        <a href="?step=finish" class="btn btn-primary">完成安装</a>
    </div>
<?php else: ?>
    <form method="POST" action="?step=admin">
        <div class="form-group">
            <label>管理员用户名 *</label>
            <input type="text" name="username" placeholder="输入用户名" required minlength="3">
            <span class="hint">至少3个字符，用于登录后台</span>
        </div>

        <div class="form-group">
            <label>登录密码 *</label>
            <input type="password" name="password" placeholder="输入密码" required minlength="6">
            <span class="hint">至少6个字符</span>
        </div>

        <div class="form-group">
            <label>确认密码 *</label>
            <input type="password" name="password2" placeholder="再次输入密码" required minlength="6">
        </div>

        <div style="text-align:center;margin-top:30px;">
            <a href="?step=database" class="btn btn-secondary">上一步</a>
            <button type="submit" class="btn btn-primary">创建管理员</button>
        </div>
    </form>
<?php endif; ?>