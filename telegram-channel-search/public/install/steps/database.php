<?php
// 数据库配置步骤

// 重新计算路径
$rootPath = dirname(dirname(dirname(__DIR__))) . '/';
$corePath = $rootPath . 'core/';
$configPath = $rootPath . 'config/';
$dbInitPath = $rootPath . 'database/';

$error = '';
$success = false;

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['host'] ?? '');
    $port = trim($_POST['port'] ?? '3306');
    $database = trim($_POST['database'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // 验证
    if (empty($host) || empty($database) || empty($username)) {
        $error = '请填写所有必填字段';
    } else {
        // 测试连接
        try {
            $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, (int)$port);
            $pdo = new \PDO($dsn, $username, $password);
            
            // 创建数据库
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$database}`");
            
            // 读取并执行 SQL 文件
            $sqlFile = $dbInitPath . 'init.sql';
            if (file_exists($sqlFile)) {
                $sql = file_get_contents($sqlFile);
                
                // 分割 SQL 语句（支持注释）
                $statements = [];
                $current = '';
                $lines = explode("\n", $sql);
                
                foreach ($lines as $line) {
                    $line = trim($line);
                    // 跳过注释行
                    if (preg_match('/^--/', $line) || preg_match('/^#/', $line)) {
                        continue;
                    }
                    $current .= $line . "\n";
                    // 检测语句结束
                    if (substr(trim($current), -1) === ';') {
                        $stmt = trim(trim($current), ';');
                        if (!empty($stmt)) {
                            $statements[] = $stmt;
                        }
                        $current = '';
                    }
                }
                
                foreach ($statements as $statement) {
                    if (!empty(trim($statement))) {
                        $pdo->exec($statement);
                    }
                }
            }
            
            // 保存配置
            $dbConfig = [
                'host' => $host,
                'port' => (int)$port,
                'database' => $database,
                'username' => $username,
                'password' => $password,
                'charset' => 'utf8mb4'
            ];

            $configContent = "<?php\nreturn " . var_export($dbConfig, true) . ";\n";
            file_put_contents($configPath . 'database.php', $configContent);
            
            $pdo = null;
            $success = true;
            
        } catch (\PDOException $e) {
            $error = '数据库连接失败: ' . $e->getMessage();
        }
    }
}
?>

<h2 style="text-align:center;margin-bottom:20px;">数据库配置</h2>
<p style="text-align:center;color:#666;margin-bottom:30px;">
    请填写 MySQL 数据库连接信息
</p>

<?php if ($error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <strong>数据库配置成功！</strong><br>
        已创建数据库并导入初始表结构。
    </div>
    <div style="text-align:center;margin-top:30px;">
        <a href="?step=admin" class="btn btn-primary">下一步</a>
    </div>
<?php else: ?>
    <form method="POST" action="?step=database">
        <div class="form-group">
            <label>数据库主机 *</label>
            <input type="text" name="host" value="127.0.0.1" placeholder="127.0.0.1" required>
        </div>

        <div class="form-group">
            <label>端口 *</label>
            <input type="number" name="port" value="3306" placeholder="3306" required>
        </div>

        <div class="form-group">
            <label>数据库名称 *</label>
            <input type="text" name="database" placeholder="telegram_channel_search" required>
        </div>

        <div class="form-group">
            <label>用户名 *</label>
            <input type="text" name="username" placeholder="root" required>
        </div>

        <div class="form-group">
            <label>密码</label>
            <input type="password" name="password" placeholder="留空则无密码">
        </div>

        <div style="text-align:center;margin-top:30px;">
            <a href="?step=env" class="btn btn-secondary">上一步</a>
            <button type="submit" class="btn btn-primary">测试并保存</button>
        </div>
    </form>
<?php endif; ?>