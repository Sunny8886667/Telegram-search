<?php
/**
 * 频道搜索结果页
 */

define('ROOT_PATH', dirname(__DIR__) . '/');
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('CORE_PATH', ROOT_PATH . 'core/');
define('APP_PATH', ROOT_PATH . 'app/');

$lockFile = CONFIG_PATH . 'installed.lock';
if (!file_exists($lockFile)) {
    header('Location: ./install/');
    exit;
}

require_once CORE_PATH . 'Loader.php';
require_once CORE_PATH . 'Config.php';

\Core\Config::init(CONFIG_PATH);
\Core\Database::init(\Core\Config::get('database'));

$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;

if (empty($query)) {
    header('Location: index.php');
    exit;
}

// 获取搜索结果
$likeQuery = '%' . \Core\Database::escape($query) . '%';
$sql = "SELECT * FROM channels WHERE status = 1 AND (title LIKE ? OR username LIKE ? OR description LIKE ?) ORDER BY search_score DESC, view_count DESC LIMIT ? OFFSET ?";
$params = [$likeQuery, $likeQuery, $likeQuery, $limit, $offset];
$results = \Core\Database::fetchAll($sql, $params) ?: [];

// 记录搜索
if (!empty($results)) {
    \Core\Database::insert('search_logs', [
        'user_id' => 0,
        'keyword' => $query,
        'result_count' => count($results),
        'search_time' => date('Y-m-d H:i:s')
    ]);
}

// 获取推荐频道
$ads = \Core\Database::fetchAll(
    "SELECT c.*, a.position as ad_position FROM channels c INNER JOIN ads a ON c.id = a.channel_id WHERE a.ad_type = 'search' AND a.status = 1 ORDER BY a.position ASC LIMIT 5"
) ?: [];

// 获取标签频道
$taggedChannels = \Core\Database::fetchAll(
    "SELECT id, title, username, type, badge, member_count FROM channels WHERE status = 1 AND badge IS NOT NULL AND badge != '' ORDER BY search_score DESC LIMIT 5"
) ?: [];

// 总数
$total = \Core\Database::fetchColumn(
    "SELECT COUNT(*) FROM channels WHERE status = 1 AND (title LIKE ? OR username LIKE ? OR description LIKE ?)",
    [$likeQuery, $likeQuery, $likeQuery]
) ?: 0;
$totalPages = ceil($total / $limit);

// 统计数据
$stats = [
    'channels' => \Core\Database::fetchColumn("SELECT COUNT(*) FROM channels WHERE status = 1"),
    'users' => \Core\Database::fetchColumn("SELECT COUNT(*) FROM users"),
    'today_searches' => \Core\Database::fetchColumn("SELECT COUNT(*) FROM search_logs WHERE search_time >= CURDATE()")
];

// 标签配置
$badgeLabel = [
    'verified' => '✅ 已认证',
    'guaranteed' => '💰 平台担保',
    'suspicious' => '⚠️ 涉嫌欺诈',
    'blocked' => '🚫 已封禁'
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($query); ?> - Telegram频道搜索</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f0f2f5; color: #333; }
        .navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h1 { font-size: 18px; }
        .navbar a { color: #fff; text-decoration: none; font-size: 14px; }
        .container { max-width: 900px; margin: 30px auto; padding: 0 20px; }
        .search-hero { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 40px 30px; border-radius: 16px; margin-bottom: 30px; text-align: center; }
        .search-hero h1 { color: #fff; font-size: 24px; margin-bottom: 20px; }
        .search-box { display: flex; max-width: 600px; margin: 0 auto; gap: 0; }
        .search-box input { flex: 1; padding: 14px 18px; border: none; border-radius: 8px 0 0 8px; font-size: 16px; outline: none; }
        .search-box button { padding: 14px 28px; background: #333; color: #fff; border: none; border-radius: 0 8px 8px 0; font-size: 16px; cursor: pointer; }
        .search-box button:hover { background: #555; }
        .results-info { background: #fff; padding: 20px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .results-info h2 { font-size: 18px; margin-bottom: 10px; }
        .results-info p { color: #666; font-size: 14px; }
        .results-info .query { color: #667eea; font-weight: 600; }
        .card { background: #fff; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .channel-card { transition: transform 0.2s, box-shadow 0.2s; }
        .channel-card:hover { transform: translateY(-3px); box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        .channel-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10px; }
        .channel-title { font-size: 16px; font-weight: 600; color: #333; }
        .channel-badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 12px; margin-left: 8px; }
        .badge-verified { background: #d4edda; color: #155724; }
        .badge-guaranteed { background: #d4edda; color: #155724; }
        .badge-suspicious { background: #f8d7da; color: #721c24; }
        .badge-blocked { background: #e2e3e5; color: #383d41; }
        .channel-username { color: #667eea; font-size: 14px; margin-bottom: 8px; }
        .channel-desc { color: #666; font-size: 13px; line-height: 1.6; margin-bottom: 12px; }
        .channel-meta { display: flex; justify-content: space-between; color: #999; font-size: 12px; }
        .ad-tag { display: inline-block; background: #fff3cd; color: #856404; font-size: 11px; padding: 2px 8px; border-radius: 4px; margin-left: 8px; }
        .pinned-section { margin-bottom: 20px; }
        .pinned-title { font-size: 14px; color: #666; margin-bottom: 10px; padding-left: 5px; }
        .pinned-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 15px; }
        .tag-label { color: #667eea; font-size: 13px; margin-left: 6px; }
        .empty { text-align: center; padding: 60px 20px; color: #999; }
        .empty-icon { font-size: 48px; margin-bottom: 15px; }
        .empty p { margin-bottom: 15px; }
        .back-link { display: inline-block; padding: 10px 20px; background: #667eea; color: #fff; text-decoration: none; border-radius: 8px; }
        .pagination { display: flex; justify-content: center; gap: 8px; margin-top: 30px; }
        .pagination a, .pagination span { padding: 8px 14px; background: #fff; color: #333; text-decoration: none; border-radius: 6px; font-size: 14px; }
        .pagination a:hover { background: #667eea; color: #fff; }
        .pagination .current { background: #667eea; color: #fff; }
        .pagination .disabled { color: #ccc; pointer-events: none; }
    </style>
</head>
<body>
    <div class="navbar">
        <h1>Telegram 频道搜索</h1>
        <a href="index.php">← 返回首页</a>
    </div>
    <div class="container">
        <div class="search-hero">
            <h1>搜索频道</h1>
            <form class="search-box" action="index.php" method="GET">
                <input type="text" name="q" value="<?php echo htmlspecialchars($query); ?>" placeholder="输入关键词搜索频道..." required>
                <button type="submit">搜索</button>
            </form>
        </div>

        <?php
        $botUsername = \Core\Config::get('bot_username') ?? '';
        if (!empty($botUsername)):
        ?>
        <div class="bot-cta">
            <div class="bot-cta-icon">🤖</div>
            <div class="bot-cta-info">
                <div class="bot-cta-title"><?php echo htmlspecialchars($botConfig['bot_name'] ?? 'Telegram Bot'); ?></div>
                <div class="bot-cta-desc">在 Telegram 中使用更方便，搜索更快，体验更好</div>
            </div>
            <a href="https://t.me/<?php echo htmlspecialchars($botUsername); ?>" target="_blank" class="bot-cta-btn">打开 Bot</a>
        </div>
        <?php endif; ?>

        <?php if (!empty($ads) || !empty($taggedChannels)): ?>
        <div class="pinned-section">
            <?php if (!empty($ads)): ?>
                <div class="pinned-title">📢 推广频道</div>
                <div class="pinned-grid">
                    <?php foreach ($ads as $ad): ?>
                        <?php $adTitle = $ad['title'] ?: ($ad['username'] ?: '未知'); $adUsername = $ad['username'] ?: ''; ?>
                        <div class="card channel-card">
                            <div class="channel-header">
                                <span class="channel-title"><?php echo htmlspecialchars($adTitle); ?><span class="ad-tag">推广</span></span>
                            </div>
                            <?php if ($adUsername): ?>
                                <div class="channel-username">@<?php echo htmlspecialchars($adUsername); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($ad['description'])): ?>
                                <div class="channel-desc"><?php echo htmlspecialchars(mb_substr($ad['description'], 0, 80)); ?>...</div>
                            <?php endif; ?>
                            <div class="channel-meta">
                                <?php if ($ad['member_count']): ?>
                                    <span><?php echo number_format($ad['member_count']); ?> 成员</span>
                                <?php else: ?>
                                    <span>Telegram 频道</span>
                                <?php endif; ?>
                                <?php if ($adUsername): ?>
                                    <a href="https://t.me/<?php echo htmlspecialchars($adUsername); ?>" target="_blank" style="color:#667eea;text-decoration:none;">进入 →</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($taggedChannels)): ?>
                <div class="pinned-title" style="margin-top:20px;">🏷️ 标签频道</div>
                <div class="pinned-grid">
                    <?php foreach ($taggedChannels as $tc): ?>
                        <?php $tcTitle = $tc['title'] ?: ($tc['username'] ?: '未知'); $tcUsername = $tc['username'] ?: ''; ?>
                        <div class="card channel-card">
                            <div class="channel-header">
                                <span class="channel-title">
                                    <?php echo htmlspecialchars($tcTitle); ?>
                                    <span class="channel-badge badge-<?php echo $tc['badge']; ?>">
                                        <?php echo isset($badgeLabel[$tc['badge']]) ? $badgeLabel[$tc['badge']] : $tc['badge']; ?>
                                    </span>
                                </span>
                            </div>
                            <?php if ($tcUsername): ?>
                                <div class="channel-username">@<?php echo htmlspecialchars($tcUsername); ?></div>
                            <?php endif; ?>
                            <div class="channel-meta">
                                <?php if ($tc['member_count']): ?>
                                    <span><?php echo number_format($tc['member_count']); ?> 成员</span>
                                <?php else: ?>
                                    <span>Telegram 频道</span>
                                <?php endif; ?>
                                <?php if ($tcUsername): ?>
                                    <a href="https://t.me/<?php echo htmlspecialchars($tcUsername); ?>" target="_blank" style="color:#667eea;text-decoration:none;">进入 →</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <div class="results-info">
            <h2>搜索结果</h2>
            <p>关键词 "<span class="query"><?php echo htmlspecialchars($query); ?></span>" 找到 <strong><?php echo number_format($total); ?></strong> 个频道</p>
        </div>

        <?php if (empty($results)): ?>
            <div class="card">
                <div class="empty">
                    <div class="empty-icon">🔍</div>
                    <p>未找到与 "<strong><?php echo htmlspecialchars($query); ?></strong>" 相关的频道</p>
                    <a href="index.php" class="back-link">返回首页</a>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($results as $ch): ?>
                <?php
                $chTitle = $ch['title'] ?: ($ch['username'] ?: '未知');
                $chUsername = $ch['username'] ?: '';
                $chBadge = $ch['badge'] ?? '';
                ?>
                <div class="card channel-card">
                    <div class="channel-header">
                        <span class="channel-title">
                            <?php echo htmlspecialchars($chTitle); ?>
                            <?php if ($chBadge && isset($badgeLabel[$chBadge])): ?>
                                <span class="channel-badge badge-<?php echo $chBadge; ?>">
                                    <?php echo $badgeLabel[$chBadge]; ?>
                                </span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <?php if ($chUsername): ?>
                        <div class="channel-username">@<?php echo htmlspecialchars($chUsername); ?></div>
                    <?php endif; ?>
                    <?php if (!empty($ch['description'])): ?>
                        <div class="channel-desc"><?php echo htmlspecialchars(mb_substr($ch['description'], 0, 100)); ?></div>
                    <?php endif; ?>
                    <div class="channel-meta">
                        <?php if (!empty($ch['member_count'])): ?>
                            <span><?php echo number_format($ch['member_count']); ?> 成员</span>
                        <?php else: ?>
                            <span>Telegram 频道</span>
                        <?php endif; ?>
                        <?php if ($chUsername): ?>
                            <a href="https://t.me/<?php echo htmlspecialchars($chUsername); ?>" target="_blank" style="color:#667eea;text-decoration:none;">进入 →</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?q=<?php echo urlencode($query); ?>&page=<?php echo $page - 1; ?>">上一页</a>
                <?php else: ?>
                    <span class="disabled">上一页</span>
                <?php endif; ?>
                <?php
                $start = max(1, $page - 2);
                $end = min($totalPages, $page + 2);
                for ($i = $start; $i <= $end; $i++):
                ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?q=<?php echo urlencode($query); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="?q=<?php echo urlencode($query); ?>&page=<?php echo $page + 1; ?>">下一页</a>
                <?php else: ?>
                    <span class="disabled">下一页</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>