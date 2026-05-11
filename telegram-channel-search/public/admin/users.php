<?php
/**
 * 用户管理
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
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'toggle_status' && $id > 0) {
        $user = \Core\Database::fetch("SELECT status FROM users WHERE id = ?", [$id]);
        if ($user) {
            $newStatus = $user['status'] == 1 ? 0 : 1;
            \Core\Database::update('users', ['status' => $newStatus], 'id = ?', [$id]);
            \Core\Session::setFlash('success', '状态已更新');
        }
    } elseif ($action === 'delete' && $id > 0) {
        \Core\Database::delete('users', 'id = ?', [$id]);
        \Core\Session::setFlash('success', '用户已删除');
    }

    header('Location: users.php');
    exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$total = \Core\Database::fetchColumn("SELECT COUNT(*) FROM users");
$users = \Core\Database::fetchAll("SELECT * FROM users ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}") ?: [];
$pagination = ['total' => $total, 'page' => $page, 'limit' => $limit, 'total_pages' => ceil($total / $limit)];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户管理 - Telegram频道搜索平台</title>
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
        .main { flex: 1; padding: 30px; }
        h2 { font-size: 18px; margin-bottom: 20px; }
        .card { background: #fff; border-radius: 12px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        .table th { background: #f8f9fa; font-weight: 500; color: #666; font-size: 13px; }
        .table tr:hover { background: #f8f9fa; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; }
        .badge-active { background: #d4edda; color: #155724; }
        .badge-disabled { background: #e2e3e5; color: #383d41; }
        .btn-small { padding: 6px 12px; background: #667eea; color: #fff; border: none; border-radius: 6px; font-size: 12px; cursor: pointer; }
        .btn-small.danger { background: #dc3545; }
        .pagination { display: flex; justify-content: center; gap: 5px; margin-top: 20px; }
        .pagination a, .pagination span { padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; text-decoration: none; color: #333; }
        .pagination .current { background: #667eea; color: #fff; border-color: #667eea; }
        .flash-error { background: #f8d7da; color: #721c24; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
        .flash-success { background: #d4edda; color: #155724; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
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
            <a href="users.php" class="active">用户管理</a>
            <a href="ads.php">广告管理</a>
            <a href="buttons.php">按钮配置</a>
            <a href="settings.php">系统设置</a>
        </div>
        <div class="main">
            <?php if ($error): ?><div class="flash-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="flash-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <h2>用户管理</h2>
            <div class="card">
                <table class="table">
                    <thead><tr><th>ID</th><th>User ID</th><th>用户名</th><th>名字</th><th>搜索次数</th><th>提交频道</th><th>状态</th><th>注册时间</th><th>操作</th></tr></thead>
                    <tbody>
                        <?php foreach (($users ?? []) as $u): ?>
                        <tr>
                            <td><?php echo $u['id']; ?></td>
                            <td><?php echo $u['user_id']; ?></td>
                            <td><?php echo $u['username'] ? '@' . htmlspecialchars($u['username']) : '-'; ?></td>
                            <td><?php echo htmlspecialchars(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')); ?></td>
                            <td><?php echo number_format($u['search_count']); ?></td>
                            <td><?php echo number_format($u['add_channel_count']); ?></td>
                            <td><span class="badge <?php echo $u['status'] ? 'badge-active' : 'badge-disabled'; ?>"><?php echo $u['status'] ? '正常' : '禁用'; ?></span></td>
                            <td><?php echo $u['created_at']; ?></td>
                            <td>
                                <form method="POST" style="display:inline;"><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="id" value="<?php echo $u['id']; ?>"><button type="submit" class="btn-small"><?php echo $u['status'] ? '禁用' : '启用'; ?></button></form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('确定删除?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $u['id']; ?>"><button type="submit" class="btn-small danger">删除</button></form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if ($pagination['total_pages'] > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?><a href="?page=<?php echo $page - 1; ?>">上一页</a><?php endif; ?>
                    <span class="current"><?php echo $page; ?> / <?php echo $pagination['total_pages']; ?></span>
                    <?php if ($page < $pagination['total_pages']): ?><a href="?page=<?php echo $page + 1; ?>">下一页</a><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>