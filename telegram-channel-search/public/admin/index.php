<?php
/**
 * 后台首页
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

$stats = [];
$stats['channels'] = \Core\Database::fetchColumn("SELECT COUNT(*) FROM channels");
$stats['pending'] = \Core\Database::fetchColumn("SELECT COUNT(*) FROM channels WHERE status = 0");
$stats['ads'] = \Core\Database::fetchColumn("SELECT COUNT(*) FROM ads WHERE status = 1");
$stats['users'] = \Core\Database::fetchColumn("SELECT COUNT(*) FROM users");
$stats['today_searches'] = \Core\Database::fetchColumn("SELECT COUNT(*) FROM search_logs WHERE search_time >= CURDATE()");

$hotSearches = \Core\Database::fetchAll(
    "SELECT keyword, COUNT(*) as cnt FROM search_logs WHERE search_time >= CURDATE() GROUP BY keyword ORDER BY cnt DESC LIMIT 10"
) ?: [];

$recentChannels = \Core\Database::fetchAll(
    "SELECT * FROM channels ORDER BY submit_time DESC LIMIT 5"
) ?: [];

$error = \Core\Session::getFlash('error') ?? '';
$success = \Core\Session::getFlash('success') ?? '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>后台管理 - Telegram频道搜索平台</title>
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
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: #fff; padding: 20px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .stat-card h3 { color: #999; font-size: 13px; margin-bottom: 8px; }
        .stat-card .value { font-size: 28px; font-weight: 600; }
        .stat-card .sub { color: #999; font-size: 12px; margin-top: 5px; }
        .card { background: #fff; border-radius: 12px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .card h2 { font-size: 16px; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 15px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        .table th { background: #f8f9fa; font-weight: 500; color: #666; font-size: 13px; }
        .table tr:hover { background: #f8f9fa; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-approved { background: #d4edda; color: #155724; }
        .badge-rejected { background: #f8d7da; color: #721c24; }
        .btn-small { padding: 6px 12px; background: #667eea; color: #fff; border: none; border-radius: 6px; font-size: 12px; cursor: pointer; text-decoration: none; }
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
            <a href="index.php" class="active">数据概览</a>
            <a href="channels.php">频道管理</a>
            <a href="users.php">用户管理</a>
            <a href="ads.php">广告管理</a>
            <a href="buttons.php">按钮配置</a>
            <a href="settings.php">系统设置</a>
        </div>
        <div class="main">
            <?php if ($error): ?><div class="flash-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="flash-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <div class="stats">
                <div class="stat-card"><h3>频道总数</h3><div class="value"><?php echo number_format($stats['channels']); ?></div><div class="sub"><?php echo $stats['pending']; ?> 待审核</div></div>
                <div class="stat-card"><h3>用户总数</h3><div class="value"><?php echo number_format($stats['users']); ?></div><div class="sub">注册用户</div></div>
                <div class="stat-card"><h3>今日搜索</h3><div class="value"><?php echo number_format($stats['today_searches']); ?></div><div class="sub">搜索次数</div></div>
                <div class="stat-card"><h3>广告投放</h3><div class="value"><?php echo number_format($stats['ads']); ?></div><div class="sub">活跃广告</div></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                <div class="card">
                    <h2>今日热门搜索</h2>
                    <?php if (empty($hotSearches)): ?><p style="color:#999;">暂无数据</p>
                    <?php else: ?>
                    <table class="table"><thead><tr><th>关键词</th><th>次数</th></tr></thead><tbody>
                        <?php foreach (($hotSearches ?? []) as $item): ?><tr><td><?php echo htmlspecialchars($item['keyword']); ?></td><td><?php echo $item['cnt']; ?></td></tr><?php endforeach; ?>
                    </tbody></table><?php endif; ?>
                </div>
                <div class="card">
                    <h2>最新提交</h2>
                    <?php if (empty($recentChannels)): ?><p style="color:#999;">暂无数据</p>
                    <?php else: ?>
                    <table class="table"><thead><tr><th>频道</th><th>状态</th><th>操作</th></tr></thead><tbody>
                        <?php foreach (($recentChannels ?? []) as $ch): $statusMap = [0=>'待审核',1=>'已通过',2=>'已拒绝',3=>'已禁用']; $statusClass = [0=>'badge-pending',1=>'badge-approved',2=>'badge-rejected',3=>'badge-rejected']; ?>
                        <tr><td><?php echo htmlspecialchars($ch['title'] ?: $ch['username']); ?></td>
                            <td><span class="badge <?php echo $statusClass[$ch['status']]; ?>"><?php echo $statusMap[$ch['status']]; ?></span></td>
                            <td><a href="channels.php?action=edit&id=<?php echo $ch['id']; ?>" class="btn-small">查看</a></td>
                        </tr><?php endforeach; ?>
                    </tbody></table><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>