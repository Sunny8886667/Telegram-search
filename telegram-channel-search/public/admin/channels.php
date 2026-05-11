<?php
/**
 * 频道管理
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

// PHP8 compatibility: initialize all variables
$searchKeyword = '';
$pagination = ['total_pages' => 0, 'page' => 1, 'limit' => 20, 'total' => 0];
$channels = [];

// GET方式处理单个操作（通过/拒绝/删除链接）
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = (int)$_GET['id'];
    if ($id > 0 && in_array($action, ['approve', 'reject', 'delete'])) {
        if ($action === 'approve') {
            \Core\Database::update('channels', ['status' => 1, 'approved_time' => date('Y-m-d H:i:s'), 'approved_by' => \Core\Session::get('admin_id')], 'id = ?', [$id]);
            \Core\Session::setFlash('success', '已通过审核');
        } elseif ($action === 'reject') {
            \Core\Database::update('channels', ['status' => 2, 'approved_time' => date('Y-m-d H:i:s'), 'approved_by' => \Core\Session::get('admin_id')], 'id = ?', [$id]);
            \Core\Session::setFlash('success', '已拒绝');
        } elseif ($action === 'delete') {
            \Core\Database::delete('channels', 'id = ?', [$id]);
            \Core\Session::setFlash('success', '已删除');
        }
        header('Location: channels.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 单个操作
    if (in_array($action, ['approve', 'reject', 'delete'])) {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            if ($action === 'approve') {
                \Core\Database::update('channels', [
                    'status' => 1,
                    'approved_time' => date('Y-m-d H:i:s'),
                    'approved_by' => \Core\Session::get('admin_id')
                ], 'id = ?', [$id]);
                \Core\Session::setFlash('success', '已通过审核');
            } elseif ($action === 'reject') {
                \Core\Database::update('channels', [
                    'status' => 2,
                    'approved_time' => date('Y-m-d H:i:s'),
                    'approved_by' => \Core\Session::get('admin_id')
                ], 'id = ?', [$id]);
                \Core\Session::setFlash('success', '已拒绝');
            } elseif ($action === 'delete') {
                \Core\Database::delete('channels', 'id = ?', [$id]);
                \Core\Session::setFlash('success', '已删除');
            }
        }
    }
    // 批量操作
    elseif (in_array($action, ['batch_approve', 'batch_reject', 'batch_delete'])) {
        $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? array_map('intval', $_POST['ids']) : [];
        $ids = array_filter($ids, function($id) { return $id > 0; });

        if (!empty($ids)) {
            $count = 0;
            foreach ($ids as $id) {
                if ($action === 'batch_approve') {
                    \Core\Database::update('channels', [
                        'status' => 1,
                        'approved_time' => date('Y-m-d H:i:s'),
                        'approved_by' => \Core\Session::get('admin_id')
                    ], 'id = ?', [$id]);
                    $count++;
                } elseif ($action === 'batch_reject') {
                    \Core\Database::update('channels', [
                        'status' => 2,
                        'approved_time' => date('Y-m-d H:i:s'),
                        'approved_by' => \Core\Session::get('admin_id')
                    ], 'id = ?', [$id]);
                    $count++;
                } elseif ($action === 'batch_delete') {
                    \Core\Database::delete('channels', 'id = ?', [$id]);
                    $count++;
                }
            }
            \Core\Session::setFlash('success', "已对 {$count} 个频道执行操作");
        } else {
            \Core\Session::setFlash('error', '请先选择要操作的频道');
        }
    }
    // 批量录入
    elseif ($action === 'batch_import') {
        $importText = trim($_POST['import_text'] ?? '');
        $autoApprove = isset($_POST['auto_approve']) ? 1 : 0;

        if (empty($importText)) {
            \Core\Session::setFlash('error', '请输入要录入的频道');
        } else {
            $lines = array_filter(array_map('trim', explode("\n", $importText)));
            $successCount = 0;
            $duplicateCount = 0;
            $errorCount = 0;

            foreach ($lines as $line) {
                if (empty($line)) continue;

                // 优先从管道符提取标题，剩余部分再解析
                $title = '';
                $parts = explode('|', $line, 2);
                if (count($parts) >= 2) {
                    $title = trim($parts[0]);
                    $line = trim($parts[1]);
                }

                $channelData = parseChannelLink($line);
                if (!$channelData['username'] && !$channelData['chat_id']) {
                    $errorCount++;
                    continue;
                }

                $exists = null;
                if ($channelData['username']) {
                    $exists = \Core\Database::fetch("SELECT id FROM channels WHERE username = ?", [$channelData['username']]);
                } elseif ($channelData['chat_id']) {
                    $exists = \Core\Database::fetch("SELECT id FROM channels WHERE chat_id = ?", [$channelData['chat_id']]);
                }

                if ($exists) {
                    $duplicateCount++;
                    continue;
                }

                \Core\Database::insert('channels', [
                    'chat_id' => $channelData['chat_id'] ?? '',
                    'title' => $title ?: ($channelData['username'] ? '@' . $channelData['username'] : '未知'),
                    'username' => $channelData['username'] ?? null,
                    'type' => $channelData['type'] ?? 1,
                    'submit_time' => date('Y-m-d H:i:s'),
                    'status' => $autoApprove ? 1 : 0,
                    'approved_time' => $autoApprove ? date('Y-m-d H:i:s') : null,
                    'approved_by' => $autoApprove ? \Core\Session::get('admin_id') : 0,
                    'search_score' => 0
                ]);
                $successCount++;
            }

            $msg = "成功录入 {$successCount} 个频道";
            if ($duplicateCount > 0) $msg .= "，跳过 {$duplicateCount} 个重复";
            if ($errorCount > 0) $msg .= "，{$errorCount} 个解析失败";
            \Core\Session::setFlash('success', $msg);
        }
    }
    // 快速添加
    elseif ($action === 'quick_add') {
        $username = trim($_POST['username'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $memberCount = (int)($_POST['member_count'] ?? 0);

        if (empty($username)) {
            \Core\Session::setFlash('error', '用户名不能为空');
        } else {
            $username = ltrim($username, '@');
            $exists = \Core\Database::fetch("SELECT id FROM channels WHERE username = ?", [$username]);
            if ($exists) {
                \Core\Session::setFlash('error', '频道 @' . $username . ' 已存在');
            } else {
                \Core\Database::insert('channels', [
                    'chat_id' => '',
                    'title' => $title ?: '@' . $username,
                    'username' => $username,
                    'description' => $description,
                    'member_count' => $memberCount,
                    'submit_time' => date('Y-m-d H:i:s'),
                    'status' => 1,
                    'approved_time' => date('Y-m-d H:i:s'),
                    'approved_by' => \Core\Session::get('admin_id'),
                    'search_score' => 0
                ]);
                \Core\Session::setFlash('success', '频道 @' . $username . ' 已添加');
            }
        }
    }

    header('Location: channels.php');
    exit;
}

// 解析频道链接（支持 @username、t.me/xxx、t.me/join/xxx、t.me/c/xxxxx 格式）
function parseChannelLink($input) {
    $result = ['username' => null, 'chat_id' => null, 'type' => 1];
    $input = trim($input);

    if (strpos($input, '@') === 0) {
        $username = trim(substr($input, 1));
        if (isValidUsername($username)) {
            $result['username'] = $username;
            $result['type'] = guessEntityType($username);
        }
    } elseif (strpos($input, 't.me/') !== false) {
        if (preg_match('/t\.me\/join\/([^\/\?\s]+)/i', $input, $matches)) {
            $result['username'] = 'join/' . $matches[1];
            $result['type'] = 2;
        } elseif (preg_match('/t\.me\/c\/(\d+)/i', $input, $matches)) {
            $result['chat_id'] = '-' . $matches[1];
            $result['type'] = guessEntityTypeFromChatId('-' . $matches[1]);
        } elseif (preg_match('/t\.me\/([^\/\?\s]+)/i', $input, $matches)) {
            $username = ltrim($matches[1], '+');
            if (isValidUsername($username)) {
                $result['username'] = $username;
                $result['type'] = guessEntityType($username);
            }
        }
    } elseif (isValidUsername($input)) {
        $result['username'] = $input;
        $result['type'] = guessEntityType($input);
    }

    return $result;
}

function isValidUsername($username) {
    return preg_match('/^[a-zA-Z][\w]{3,30}$/', $username) === 1;
}

function guessEntityType($username) {
    return substr($username, -3) === 'bot' ? 3 : 1;
}

function guessEntityTypeFromChatId($chatId) {
    if (strpos($chatId, '-100') === 0) return 1;
    if (strpos($chatId, '-1') === 0) return 2;
    return 0;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

$statusFilter = $_GET['status'] ?? '';
$where = '1=1';
$params = [];

if ($statusFilter !== '' && is_numeric($statusFilter)) {
    $where .= ' AND status = ?';
    $params[] = (int)$statusFilter;
}

$searchKeyword = trim($_GET['q'] ?? '');
if ($searchKeyword) {
    $where .= ' AND (title LIKE ? OR username LIKE ?)';
    $params[] = '%' . $searchKeyword . '%';
    $params[] = '%' . $searchKeyword . '%';
}

$total = \Core\Database::fetchColumn("SELECT COUNT(*) FROM channels WHERE {$where}", $params);
$channels = \Core\Database::fetchAll(
    "SELECT * FROM channels WHERE {$where} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
    $params
) ?: [];

$pagination = [
    'total' => $total,
    'page' => $page,
    'limit' => $limit,
    'total_pages' => ceil($total / $limit)
];

$statusMap = [0 => '待审核', 1 => '已通过', 2 => '已拒绝', 3 => '已禁用'];
$statusClass = [0 => 'badge-pending', 1 => 'badge-approved', 2 => 'badge-rejected', 3 => 'badge-rejected'];
$typeMap = [0 => '未知', 1 => '频道', 2 => '群组', 3 => 'Bot', 4 => '个人'];
$typeIcon = [0 => '❓', 1 => '📢', 2 => '👥', 3 => '🤖', 4 => '👤'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>频道管理 - Telegram频道搜索平台</title>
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
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .topbar h2 { font-size: 18px; }
        .search-box { display: flex; gap: 10px; }
        .search-box input, .search-box select { padding: 8px 15px; border: 1px solid #ddd; border-radius: 8px; }
        .search-box button { padding: 8px 20px; background: #667eea; color: #fff; border: none; border-radius: 8px; cursor: pointer; }
        .btn { padding: 8px 16px; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .btn-primary { background: #667eea; color: #fff; }
        .btn-secondary { background: #e9ecef; color: #333; }
        .btn-success { background: #28a745; color: #fff; }
        .btn-danger { background: #dc3545; color: #fff; }
        .card { background: #fff; border-radius: 12px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .card h3 { font-size: 16px; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        .table th { background: #f8f9fa; font-weight: 500; color: #666; font-size: 13px; }
        .table tr:hover { background: #f8f9fa; }
        .table input[type="checkbox"] { width: 18px; height: 18px; cursor: pointer; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-approved { background: #d4edda; color: #155724; }
        .badge-rejected { background: #f8d7da; color: #721c24; }
        .badge-disabled { background: #e2e3e5; color: #383d41; }
        .btn-small { padding: 6px 12px; background: #667eea; color: #fff; border: none; border-radius: 6px; font-size: 12px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-small.success { background: #28a745; }
        .btn-small.danger { background: #dc3545; }
        .btn-small.secondary { background: #6c757d; }
        .pagination { display: flex; justify-content: center; gap: 5px; margin-top: 20px; }
        .pagination a, .pagination span { padding: 8px 12px; border: 1px solid #ddd; border-radius: 6px; text-decoration: none; color: #333; }
        .pagination .current { background: #667eea; color: #fff; border-color: #667eea; }
        .flash-error { background: #f8d7da; color: #721c24; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
        .flash-success { background: #d4edda; color: #155724; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
        .modal { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; overflow-y: auto; padding: 20px; }
        .modal.show { display: flex; }
        .modal-content { background: #fff; border-radius: 12px; padding: 30px; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto; }
        .modal h3 { margin-bottom: 20px; font-size: 18px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; }
        .form-group textarea { height: 200px; font-family: monospace; }
        .form-group small { color: #999; font-size: 12px; display: block; margin-top: 3px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .checkbox-group { display: flex; align-items: center; gap: 8px; }
        .checkbox-group input { width: auto; }
        .modal-buttons { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .import-help { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 15px; font-size: 13px; color: #666; }
        .import-help code { background: #e9ecef; padding: 2px 6px; border-radius: 4px; }
        .batch-bar { display: flex; gap: 10px; align-items: center; margin-bottom: 15px; flex-wrap: wrap; }
        .batch-bar label { cursor: pointer; }
        .type-tag { padding: 2px 8px; border-radius: 4px; font-size: 11px; }
        .type-0 { background: #eee; color: #666; }
        .type-1 { background: #e7f3ff; color: #1890ff; }
        .type-2 { background: #f6ffed; color: #52c41a; }
        .type-3 { background: #fff1f0; color: #ff4d4f; }
        .type-4 { background: #f9f0ff; color: #722ed1; }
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
            <a href="channels.php" class="active">频道管理</a>
            <a href="users.php">用户管理</a>
            <a href="ads.php">广告与标签</a>
            <a href="buttons.php">按钮配置</a>
            <a href="settings.php">系统设置</a>
        </div>
        <div class="main">
            <?php if ($error): ?><div class="flash-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="flash-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

            <div class="topbar">
                <h2>频道管理</h2>
                <div style="display:flex;gap:10px;">
                    <button class="btn btn-secondary" onclick="openQuickAddModal()">+ 快速添加</button>
                    <button class="btn btn-primary" onclick="openImportModal()">📥 批量录入</button>
                </div>
            </div>

            <form method="GET" class="search-box" style="margin-bottom:20px;">
                <select name="status">
                    <option value="">全部状态</option>
                    <option value="0" <?php echo $statusFilter === '0' ? 'selected' : ''; ?>>待审核</option>
                    <option value="1" <?php echo $statusFilter === '1' ? 'selected' : ''; ?>>已通过</option>
                    <option value="2" <?php echo $statusFilter === '2' ? 'selected' : ''; ?>>已拒绝</option>
                    <option value="3" <?php echo $statusFilter === '3' ? 'selected' : ''; ?>>已禁用</option>
                </select>
                <input type="text" name="q" placeholder="搜索频道名称或用户名" value="<?php echo htmlspecialchars($searchKeyword ?? ''); ?>">
                <button type="submit">搜索</button>
            </form>

            <div class="card">
                <!-- 批量操作表单 -->
                <form method="POST" id="batchForm">
                    <input type="hidden" name="action" id="batchAction" value="">
                    <div class="batch-bar">
                        <input type="checkbox" id="checkAll" onclick="toggleCheckAll()">
                        <label for="checkAll">全选</label>
                        <span id="selectedCount" style="color:#999;font-size:13px;margin-left:10px;"></span>
                        <div style="margin-left:auto;display:flex;gap:10px;">
                            <button type="submit" class="btn btn-success" onclick="submitBatch('batch_approve')">批量通过</button>
                            <button type="submit" class="btn btn-danger" onclick="submitBatch('batch_reject')">批量拒绝</button>
                            <button type="submit" class="btn btn-danger" onclick="submitBatch('batch_delete')">批量删除</button>
                        </div>
                    </div>

                    <table class="table">
                        <thead>
                            <tr>
                                <th style="width:40px;"></th>
                                <th>ID</th>
                                <th>类型</th>
                                <th>频道信息</th>
                                <th>用户名</th>
                                <th>成员数</th>
                                <th>状态</th>
                                <th>提交时间</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (($channels ?? []) as $ch): ?>
                            <?php $type = isset($ch['type']) ? $ch['type'] : 1; ?>
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="<?php echo $ch['id']; ?>" class="row-checkbox"></td>
                                <td><?php echo $ch['id']; ?></td>
                                <td><span class="type-tag type-<?php echo $type; ?>"><?php echo $typeIcon[$type] . ' ' . $typeMap[$type]; ?></span></td>
                                <td><?php echo htmlspecialchars($ch['title'] ?: '-'); ?></td>
                                <td><?php echo $ch['username'] ? '@' . htmlspecialchars($ch['username']) : '-'; ?></td>
                                <td><?php echo number_format($ch['member_count']); ?></td>
                                <td><span class="badge <?php echo $statusClass[$ch['status']]; ?>"><?php echo $statusMap[$ch['status']]; ?></span></td>
                                <td><?php echo $ch['submit_time']; ?></td>
                                <td>
                                    <?php if ($ch['status'] === 0): ?>
                                        <a href="?action=approve&id=<?php echo $ch['id']; ?>" class="btn-small success">通过</a>
                                        <a href="?action=reject&id=<?php echo $ch['id']; ?>" class="btn-small danger">拒绝</a>
                                    <?php endif; ?>
                                    <a href="?action=delete&id=<?php echo $ch['id']; ?>" class="btn-small danger" onclick="return confirm('确定删除?')">删除</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($channels)): ?>
                            <tr><td colspan="9" style="text-align:center;color:#999;padding:40px;">暂无频道</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </form>

                <?php if (($pagination['total_pages'] ?? 0) > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?><a href="?page=<?php echo $page - 1; ?>&status=<?php echo $statusFilter; ?>&q=<?php echo urlencode($searchKeyword); ?>">上一页</a><?php endif; ?>
                    <span class="current"><?php echo $page; ?> / <?php echo $pagination['total_pages']; ?></span>
                    <?php if ($page < $pagination['total_pages']): ?><a href="?page=<?php echo $page + 1; ?>&status=<?php echo $statusFilter; ?>&q=<?php echo urlencode($searchKeyword); ?>">下一页</a><?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 快速添加弹窗 -->
    <div id="quickAddModal" class="modal">
        <div class="modal-content">
            <h3>快速添加频道</h3>
            <form method="POST">
                <input type="hidden" name="action" value="quick_add">
                <div class="form-group">
                    <label>用户名 *</label>
                    <input type="text" name="username" placeholder="@username 或 username" required>
                    <small>输入频道用户名，不要带 @</small>
                </div>
                <div class="form-group">
                    <label>标题</label>
                    <input type="text" name="title" placeholder="频道显示名称">
                </div>
                <div class="form-group">
                    <label>描述</label>
                    <textarea name="description" placeholder="频道描述（可选）"></textarea>
                </div>
                <div class="form-group">
                    <label>成员数</label>
                    <input type="number" name="member_count" value="0" min="0">
                </div>
                <div class="modal-buttons">
                    <button type="button" class="btn btn-secondary" onclick="closeQuickAddModal()">取消</button>
                    <button type="submit" class="btn btn-primary">添加</button>
                </div>
            </form>
        </div>
    </div>

    <!-- 批量录入弹窗 -->
    <div id="importModal" class="modal">
        <div class="modal-content">
            <h3>批量录入频道</h3>
            <form method="POST">
                <input type="hidden" name="action" value="batch_import">
                <div class="import-help">
                    <strong>支持格式：</strong><br>
                    • <code>@username</code> - 单个用户名<br>
                    • <code>频道标题|@username</code> - 标题+用户名<br>
                    • <code>https://t.me/username</code> - 链接<br>
                    • <code>https://t.me/join/xxxxx</code> - 私人邀请链接<br>
                    • 每行一个
                </div>
                <div class="form-group">
                    <label>频道列表</label>
                    <textarea name="import_text" placeholder="示例：
@channel1
@channel2
AI频道|@ai_channel
https://t.me/tech_news"></textarea>
                    <small>每行一个频道，支持多种格式</small>
                </div>
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" name="auto_approve" id="auto_approve" value="1">
                        <label for="auto_approve">自动审核通过（不勾选则默认待审核）</label>
                    </div>
                </div>
                <div class="modal-buttons">
                    <button type="button" class="btn btn-secondary" onclick="closeImportModal()">取消</button>
                    <button type="submit" class="btn btn-primary">开始录入</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openQuickAddModal() { document.getElementById('quickAddModal').classList.add('show'); }
        function closeQuickAddModal() { document.getElementById('quickAddModal').classList.remove('show'); }
        function openImportModal() { document.getElementById('importModal').classList.add('show'); }
        function closeImportModal() { document.getElementById('importModal').classList.remove('show'); }

        function toggleCheckAll() {
            const checked = document.getElementById('checkAll').checked;
            document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = checked);
            updateSelectedCount();
        }

        document.querySelectorAll('.row-checkbox').forEach(cb => cb.addEventListener('change', updateSelectedCount));
        function updateSelectedCount() {
            const count = document.querySelectorAll('.row-checkbox:checked').length;
            document.getElementById('selectedCount').textContent = count > 0 ? `已选择 ${count} 个` : '';
        }

        function submitBatch(action) {
            event.preventDefault();
            const checked = document.querySelectorAll('.row-checkbox:checked');
            if (checked.length === 0) {
                alert('请先选择要操作的频道');
                return;
            }
            if (action === 'batch_delete' && !confirm(`确定删除选中的 ${checked.length} 个频道？`)) return;
            if (action === 'batch_reject' && !confirm(`确定拒绝选中的 ${checked.length} 个频道？`)) return;
            if (action === 'batch_approve' && !confirm(`确定通过选中的 ${checked.length} 个频道？`)) return;

            document.getElementById('batchAction').value = action;
            document.getElementById('batchForm').submit();
        }

        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', function(e) {
                if (e.target === this) this.classList.remove('show');
            });
        });
    </script>
</body>
</html>