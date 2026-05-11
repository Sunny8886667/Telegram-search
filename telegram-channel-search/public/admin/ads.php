<?php
/**
 * 广告管理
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

// 处理POST请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $channelId = (int)($_POST['channel_id'] ?? 0);
        if ($channelId <= 0) {
            \Core\Session::setFlash('error', '请选择频道');
        } else {
            // 检查频道是否已收录
            $channel = \Core\Database::fetch("SELECT id, title, username, status FROM channels WHERE id = ?", [$channelId]);
            if (!$channel) {
                \Core\Session::setFlash('error', '频道不存在');
            } else {
                // 检查是否已是广告
                $existing = \Core\Database::fetch("SELECT id FROM ads WHERE channel_id = ?", [$channelId]);
                if ($existing) {
                    \Core\Session::setFlash('error', '该频道已经是广告');
                } else {
                    \Core\Database::insert('ads', [
                        'channel_id' => $channelId,
                        'ad_type' => 'search',
                        'position' => (int)($_POST['position'] ?? 1),
                        'status' => 1,
                        'created_by' => \Core\Session::get('admin_id'),
                        'created_at' => date('Y-m-d H:i:s')
                    ]);
                    \Core\Session::setFlash('success', '频道「' . ($channel['title'] ?: $channel['username']) . '」已添加为推荐频道');
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            \Core\Database::delete('ads', 'id = ?', [$id]);
            \Core\Session::setFlash('success', '已删除');
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $ad = \Core\Database::fetch("SELECT status FROM ads WHERE id = ?", [$id]);
            if ($ad) {
                $newStatus = $ad['status'] == 1 ? 0 : 1;
                \Core\Database::update('ads', ['status' => $newStatus], 'id = ?', [$id]);
                \Core\Session::setFlash('success', $newStatus == 1 ? '已启用' : '已禁用');
            }
        }
    } elseif ($action === 'set_badge') {
        $channelId = (int)($_POST['channel_id'] ?? 0);
        $badge = trim($_POST['badge'] ?? '');
        if ($channelId > 0) {
            if (empty($badge) || $badge === 'none') {
                \Core\Database::update('channels', ['badge' => null], 'id = ?', [$channelId]);
                \Core\Session::setFlash('success', '已清除标签');
            } else {
                \Core\Database::update('channels', ['badge' => $badge], 'id = ?', [$channelId]);
                \Core\Session::setFlash('success', '已设置标签');
            }
        }
    } elseif ($action === 'remove_badge') {
        $channelId = (int)($_POST['channel_id'] ?? 0);
        if ($channelId > 0) {
            \Core\Database::update('channels', ['badge' => null], 'id = ?', [$channelId]);
            \Core\Session::setFlash('success', '已移除标签');
        }
    }

    header('Location: ads.php');
    exit;
}

// 获取广告列表
$ads = \Core\Database::fetchAll(
    "SELECT a.*, c.title as channel_title, c.username as channel_username, c.status as channel_status
    FROM ads a
    LEFT JOIN channels c ON a.channel_id = c.id
    ORDER BY a.position ASC, a.id DESC"
) ?: [];

// 获取未收录为广告的已审核频道（用于添加）
$availableChannels = \Core\Database::fetchAll(
    "SELECT c.id, c.title, c.username FROM channels c
    LEFT JOIN ads a ON c.id = a.channel_id
    WHERE c.status = 1 AND a.id IS NULL
    ORDER BY c.search_score DESC LIMIT 50"
) ?: [];

// 预定义的标签选项
$badgeOptions = [
    'verified' => '✅ 已认证',
    'guaranteed' => '💰 平台担保',
    'suspicious' => '⚠️ 涉嫌欺诈',
    'blocked' => '🚫 已封禁'
];

// 所有频道（用于设置标签）
$allChannels = \Core\Database::fetchAll(
    "SELECT id, title, username, badge FROM channels WHERE status = 1 ORDER BY search_score DESC LIMIT 100"
) ?: [];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>广告与标签管理 - Telegram频道搜索平台</title>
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
        .card { background: #fff; border-radius: 12px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 25px; }
        .card h3 { font-size: 16px; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #eee; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        .table th { background: #f8f9fa; font-weight: 500; color: #666; font-size: 13px; }
        .table tr:hover { background: #f8f9fa; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 20px; font-size: 12px; }
        .badge-active { background: #d4edda; color: #155724; }
        .badge-disabled { background: #e2e3e5; color: #383d41; }
        .badge-guaranteed { background: #d4edda; color: #155724; }
        .badge-suspicious { background: #f8d7da; color: #721c24; }
        .btn-small { padding: 6px 12px; background: #667eea; color: #fff; border: none; border-radius: 6px; font-size: 12px; cursor: pointer; }
        .btn-small.success { background: #28a745; }
        .btn-small.danger { background: #dc3545; }
        .btn-small.secondary { background: #6c757d; }
        .flash-error { background: #f8d7da; color: #721c24; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
        .flash-success { background: #d4edda; color: #155724; padding: 12px 15px; border-radius: 8px; margin-bottom: 20px; }
        .form-row { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; font-size: 14px; }
        .form-group select, .form-group input { padding: 10px 12px; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; }
        .form-group select { min-width: 200px; }
        .form-group input[type="number"] { width: 100px; }
        .btn { padding: 10px 20px; background: #667eea; color: #fff; border: none; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .btn:hover { opacity: 0.9; }
        .tab-nav { display: flex; gap: 5px; margin-bottom: 20px; border-bottom: 2px solid #eee; }
        .tab-nav button { padding: 10px 20px; background: none; border: none; cursor: pointer; font-size: 14px; color: #666; border-bottom: 2px solid transparent; margin-bottom: -2px; }
        .tab-nav button.active { color: #667eea; border-bottom-color: #667eea; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .channel-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px; }
        .channel-item { background: #f8f9fa; padding: 15px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; }
        .channel-info { flex: 1; }
        .channel-info .name { font-weight: 500; margin-bottom: 3px; }
        .channel-info .username { color: #667eea; font-size: 13px; }
        .channel-badge { padding: 4px 10px; border-radius: 20px; font-size: 12px; background: #e9ecef; color: #495057; }
        .channel-badge.guaranteed { background: #d4edda; color: #155724; }
        .channel-badge.suspicious { background: #f8d7da; color: #721c24; }
        .channel-badge.blocked { background: #e2e3e5; color: #383d41; }
        .channel-badge.verified { background: #cce5ff; color: #004085; }
        .empty { text-align: center; padding: 40px; color: #999; }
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
            <a href="ads.php" class="active">广告与标签</a>
            <a href="buttons.php">按钮配置</a>
            <a href="settings.php">系统设置</a>
        </div>
        <div class="main">
            <?php if ($error): ?><div class="flash-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <?php if ($success): ?><div class="flash-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

            <div class="tab-nav">
                <button class="active" onclick="showTab('ads')">📢 推荐频道</button>
                <button onclick="showTab('badge')">🏷️ 频道标签</button>
            </div>

            <!-- 推荐频道管理 -->
            <div id="tab-ads" class="tab-content active">
                <div class="card">
                    <h3>添加推荐频道</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add">
                        <div class="form-row">
                            <div class="form-group">
                                <label>搜索频道</label>
                                <input type="text" id="search-ads-channel" placeholder="输入频道名称或用户名搜索..." oninput="filterChannelOptions('ads-channel-select', this.value)">
                            </div>
                            <div class="form-group">
                                <label>选择频道</label>
                                <select name="channel_id" id="ads-channel-select" required onchange="updateChannelInfo(this, 'ads-info')">
                                    <option value="">-- 请先搜索频道 --</option>
                                </select>
                                <small id="ads-info" style="color:#666;"></small>
                            </div>
                            <div class="form-group">
                                <label>排序（数字越小越靠前）</label>
                                <input type="number" name="position" value="1" min="1">
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn">添加推荐</button>
                            </div>
                        </div>
                    </form>
                    <div class="form-group" style="margin-top:10px;">
                        <label style="font-size:13px;color:#666;">或直接从列表选择（最多显示50个）：</label>
                        <select onchange="if(this.value){document.getElementById('ads-channel-select').value=this.value;document.getElementById('ads-channel-select').dispatchEvent(new Event('change'));}this.value=''">
                            <option value="">-- 选择已有频道 --</option>
                            <?php foreach (($availableChannels ?? []) as $ch): ?>
                                <option value="<?php echo $ch['id']; ?>"><?php echo htmlspecialchars(($ch['title'] ?: $ch['username']) . ' (@' . $ch['username'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="card">
                    <h3>推荐频道列表（显示在搜索结果最上方）</h3>
                    <?php if (empty($ads)): ?>
                        <div class="empty">暂无推荐频道</div>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>排序</th>
                                    <th>频道</th>
                                    <th>状态</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (($ads ?? []) as $ad): ?>
                                    <tr>
                                        <td><?php echo $ad['position']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($ad['channel_title'] ?: $ad['channel_username'] ?: 'N/A'); ?></strong>
                                            <br><small style="color:#666;">@<?php echo htmlspecialchars($ad['channel_username']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge <?php echo $ad['status'] ? 'badge-active' : 'badge-disabled'; ?>">
                                                <?php echo $ad['status'] ? '投放中' : '已暂停'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="id" value="<?php echo $ad['id']; ?>">
                                                <button type="submit" class="btn-small <?php echo $ad['status'] ? 'secondary' : 'success'; ?>">
                                                    <?php echo $ad['status'] ? '暂停' : '启用'; ?>
                                                </button>
                                            </form>
                                            <form method="POST" style="display:inline;" onsubmit="return confirm('确定删除?');">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo $ad['id']; ?>">
                                                <button type="submit" class="btn-small danger">删除</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 频道标签管理 -->
            <div id="tab-badge" class="tab-content">
                <div class="card">
                    <h3>设置频道标签</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="set_badge">
                        <div class="form-row">
                            <div class="form-group">
                                <label>搜索频道</label>
                                <input type="text" id="search-badge-channel" placeholder="输入频道名称或用户名搜索..." oninput="filterChannelOptions('badge-channel-select', this.value)">
                            </div>
                            <div class="form-group">
                                <label>选择频道</label>
                                <select name="channel_id" id="badge-channel-select" required onchange="updateChannelInfo(this, 'badge-info')">
                                    <option value="">-- 请先搜索频道 --</option>
                                </select>
                                <small id="badge-info" style="color:#666;"></small>
                            </div>
                            <div class="form-group">
                                <label>设置标签</label>
                                <select name="badge">
                                    <option value="none">-- 无标签 --</option>
                                    <?php foreach (($badgeOptions ?? []) as $key => $label): ?>
                                        <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>&nbsp;</label>
                                <button type="submit" class="btn">保存标签</button>
                            </div>
                        </div>
                    </form>
                    <div class="form-group" style="margin-top:10px;">
                        <label style="font-size:13px;color:#666;">或直接从列表选择（最多显示100个）：</label>
                        <select onchange="if(this.value){document.getElementById('badge-channel-select').value=this.value;document.getElementById('badge-channel-select').dispatchEvent(new Event('change'));}this.value=''">
                            <option value="">-- 选择已有频道 --</option>
                            <?php foreach (($allChannels ?? []) as $ch): ?>
                                <option value="<?php echo $ch['id']; ?>"><?php echo htmlspecialchars(($ch['title'] ?: $ch['username']) . ' (@' . $ch['username'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="card">
                    <h3>标签说明</h3>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;">
                        <?php foreach (($badgeOptions ?? []) as $key => $label): ?>
                            <div style="padding:15px;background:#f8f9fa;border-radius:8px;">
                                <strong><?php echo $label; ?></strong>
                                <p style="margin:5px 0 0;color:#666;font-size:13px;">
                                    <?php if ($key === 'verified'): ?>表示该频道已通过官方认证
                                    <?php elseif ($key === 'guaranteed'): ?>平台担保频道，交易更安全
                                    <?php elseif ($key === 'suspicious'): ?>涉嫌欺诈，请谨慎交易
                                    <?php elseif ($key === 'blocked'): ?>已被封禁的频道
                                    <?php endif; ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="card">
                    <h3>已设置标签的频道</h3>
                    <?php
                    $taggedChannels = \Core\Database::fetchAll(
                        "SELECT id, title, username, badge FROM channels WHERE badge IS NOT NULL AND badge != '' AND status = 1 ORDER BY badge"
                    ) ?: [];
                    ?>
                    <?php if (empty($taggedChannels)): ?>
                        <div class="empty">暂无带标签的频道</div>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>频道</th>
                                    <th>标签</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (($taggedChannels ?? []) as $ch): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($ch['title'] ?: $ch['username']); ?></strong>
                                            <br><small style="color:#666;">@<?php echo htmlspecialchars($ch['username']); ?></small>
                                        </td>
                                        <td>
                                            <span class="channel-badge <?php echo $ch['badge']; ?>">
                                                <?php echo isset($badgeOptions[$ch['badge']]) ? $badgeOptions[$ch['badge']] : $ch['badge']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="action" value="remove_badge">
                                                <input type="hidden" name="channel_id" value="<?php echo $ch['id']; ?>">
                                                <button type="submit" class="btn-small danger" onclick="return confirm('确定移除标签?')">移除标签</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showTab(tab) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-nav button').forEach(el => el.classList.remove('active'));
            document.getElementById('tab-' + tab).classList.add('active');
            event.target.classList.add('active');
        }

        // 所有频道数据（从后台PHP获取，输出到JS）
        const allChannels = [
            <?php
            $allChs = \Core\Database::fetchAll("SELECT id, title, username FROM channels WHERE status = 1 ORDER BY search_score DESC") ?: [];
            foreach ($allChs as $idx => $ch) {
                echo json_encode(['id' => $ch['id'], 'title' => $ch['title'], 'username' => $ch['username']]);
                if ($idx < count($allChs) - 1) echo ',';
            }
            ?>
        ];

        function filterChannelOptions(selectId, keyword) {
            const select = document.getElementById(selectId);
            keyword = keyword.trim().toLowerCase();
            
            // 保存当前选中值
            const selectedVal = select.value;
            
            // 清空并重建选项
            select.innerHTML = '<option value="">-- 搜索结果 --</option>';
            
            if (keyword.length === 0) {
                select.innerHTML = '<option value="">-- 请输入关键词搜索 --</option>';
                return;
            }
            
            const matched = allChannels.filter(ch => {
                const title = (ch.title || '').toLowerCase();
                const username = (ch.username || '').toLowerCase();
                return title.includes(keyword) || username.includes(keyword);
            }).slice(0, 50);
            
            if (matched.length === 0) {
                select.innerHTML = '<option value="">-- 未找到匹配的频道 --</option>';
                return;
            }
            
            matched.forEach(ch => {
                const label = (ch.title || ch.username) + (ch.username ? ' @' + ch.username : '');
                const opt = document.createElement('option');
                opt.value = ch.id;
                opt.textContent = label;
                select.appendChild(opt);
            });
        }

        function updateChannelInfo(select, infoId) {
            const val = select.value;
            const info = document.getElementById(infoId);
            if (!val || !info) { info.textContent = ''; return; }
            const ch = allChannels.find(c => c.id == val);
            if (ch) {
                info.textContent = '已选择：' + (ch.title || ch.username) + (ch.username ? ' (@' + ch.username + ')' : '');
            }
        }
    </script>
</body>
</html>