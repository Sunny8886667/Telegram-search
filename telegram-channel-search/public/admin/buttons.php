<?php
/**
 * 按钮配置管理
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

    if ($action === 'add') {
        $data = [
            'button_key' => trim($_POST['button_key'] ?? ''),
            'button_text' => trim($_POST['button_text'] ?? ''),
            'button_type' => trim($_POST['button_type'] ?? 'command'),
            'button_value' => trim($_POST['button_value'] ?? ''),
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
            'is_visible' => isset($_POST['is_visible']) ? 1 : 0
        ];
        if (!empty($data['button_key']) && !empty($data['button_text']) && !empty($data['button_value'])) {
            \Core\Database::insert('bot_buttons', $data);
            \Core\Session::setFlash('success', '按钮已添加');
        } else {
            \Core\Session::setFlash('error', '请填写所有必填字段');
        }
    } elseif ($action === 'update' && $id > 0) {
        $data = [
            'button_text' => trim($_POST['button_text'] ?? ''),
            'button_type' => trim($_POST['button_type'] ?? 'command'),
            'button_value' => trim($_POST['button_value'] ?? ''),
            'sort_order' => (int)($_POST['sort_order'] ?? 0),
            'is_visible' => isset($_POST['is_visible']) ? 1 : 0
        ];
        \Core\Database::update('bot_buttons', $data, 'id = ?', [$id]);
        \Core\Session::setFlash('success', '按钮已更新');
    } elseif ($action === 'delete' && $id > 0) {
        \Core\Database::delete('bot_buttons', 'id = ?', [$id]);
        \Core\Session::setFlash('success', '按钮已删除');
    }

    header('Location: buttons.php');
    exit;
}

$buttons = \Core\Database::fetchAll("SELECT * FROM bot_buttons ORDER BY sort_order ASC") ?: [];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>按钮配置 - Telegram频道搜索平台</title>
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
        .topbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .topbar h2 { font-size: 18px; }
        .btn-primary { padding: 10px 20px; background: #667eea; color: #fff; border: none; border-radius: 8px; cursor: pointer; }
        .card { background: #fff; border-radius: 12px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        .table th { background: #f8f9fa; font-weight: 500; color: #666; font-size: 13px; }
        .table tr:hover { background: #f8f9fa; }
        .btn-small { padding: 6px 12px; background: #667eea; color: #fff; border: none; border-radius: 6px; font-size: 12px; cursor: pointer; }
        .btn-small.danger { background: #dc3545; }
        .flash-error { background: #f8d7da; color: #721c24; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
        .flash-success { background: #d4edda; color: #155724; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
        .modal { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; }
        .modal.show { display: flex; }
        .modal-content { background: #fff; border-radius: 12px; padding: 30px; width: 90%; max-width: 500px; }
        .modal h3 { margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; }
        .form-group small { color: #999; font-size: 12px; }
        .checkbox-group { display: flex; align-items: center; gap: 8px; }
        .checkbox-group input { width: auto; }
        .modal-buttons { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .btn { padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; }
        .btn-primary-custom { background: #667eea; color: #fff; }
        .btn-secondary { background: #e9ecef; color: #333; }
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
            <a href="buttons.php" class="active">按钮配置</a>
            <a href="settings.php">系统设置</a>
        </div>
        <div class="main">
            <?php if ($error): ?><div class="flash-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="flash-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <div class="topbar"><h2>按钮配置</h2><button class="btn-primary" onclick="openAddModal()">+ 添加按钮</button></div>
            <div class="card">
                <table class="table">
                    <thead><tr><th>排序</th><th>标识</th><th>文字</th><th>类型</th><th>值/链接</th><th>显示</th><th>操作</th></tr></thead>
                    <tbody>
                        <?php foreach (($buttons ?? []) as $btn): ?>
                        <tr>
                            <td><?php echo $btn['sort_order']; ?></td>
                            <td><code><?php echo htmlspecialchars($btn['button_key']); ?></code></td>
                            <td><?php echo htmlspecialchars($btn['button_text']); ?></td>
                            <td><?php echo $btn['button_type']; ?></td>
                            <td><?php echo htmlspecialchars($btn['button_value']); ?></td>
                            <td><?php echo $btn['is_visible'] ? '是' : '否'; ?></td>
                            <td>
                                <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($btn)); ?>)" class="btn-small">编辑</button>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('确定删除?');"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo $btn['id']; ?>"><button type="submit" class="btn-small danger">删除</button></form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div id="modal" class="modal">
        <div class="modal-content">
            <h3 id="modal-title">添加按钮</h3>
            <form method="POST">
                <input type="hidden" name="action" id="form-action" value="add">
                <input type="hidden" name="id" id="form-id" value="">
                <div class="form-group"><label>按钮标识 *</label><input type="text" name="button_key" id="form-key" placeholder="如: btn_search" required><small>英文唯一标识</small></div>
                <div class="form-group"><label>按钮文字 *</label><input type="text" name="button_text" id="form-text" placeholder="如: 搜索频道" required></div>
                <div class="form-group"><label>按钮类型</label><select name="button_type" id="form-type"><option value="command">命令 (如 /search)</option><option value="url">链接 (URL)</option><option value="callback">回调 (callback_data)</option></select></div>
                <div class="form-group"><label>值/链接 *</label><input type="text" name="button_value" id="form-value" placeholder="如: /search 或 https://..." required></div>
                <div class="form-group"><label>排序</label><input type="number" name="sort_order" id="form-sort" value="0"><small>数字越小越靠前</small></div>
                <div class="form-group"><div class="checkbox-group"><input type="checkbox" name="is_visible" id="form-visible" value="1" checked><label for="form-visible">显示此按钮</label></div></div>
                <div class="modal-buttons"><button type="button" class="btn btn-secondary" onclick="closeModal()">取消</button><button type="submit" class="btn btn-primary-custom">保存</button></div>
            </form>
        </div>
    </div>
    <script>
        const modal = document.getElementById('modal');
        function openAddModal() { document.getElementById('modal-title').textContent = '添加按钮'; document.getElementById('form-action').value = 'add'; document.getElementById('form-id').value = ''; document.getElementById('form-key').value = ''; document.getElementById('form-key').disabled = false; document.getElementById('form-text').value = ''; document.getElementById('form-type').value = 'command'; document.getElementById('form-value').value = ''; document.getElementById('form-sort').value = '0'; document.getElementById('form-visible').checked = true; modal.classList.add('show'); }
        function openEditModal(btn) { document.getElementById('modal-title').textContent = '编辑按钮'; document.getElementById('form-action').value = 'update'; document.getElementById('form-id').value = btn.id; document.getElementById('form-key').value = btn.button_key; document.getElementById('form-key').disabled = true; document.getElementById('form-text').value = btn.button_text; document.getElementById('form-type').value = btn.button_type; document.getElementById('form-value').value = btn.button_value; document.getElementById('form-sort').value = btn.sort_order; document.getElementById('form-visible').checked = btn.is_visible == 1; modal.classList.add('show'); }
        function closeModal() { modal.classList.remove('show'); }
        modal.addEventListener('click', function(e) { if (e.target === modal) closeModal(); });
    </script>
</body>
</html>