<?php
/**
 * 前台入口
 */

define('ROOT_PATH', dirname(__DIR__) . '/');
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('CORE_PATH', ROOT_PATH . 'core/');
define('APP_PATH', ROOT_PATH . 'app/');

// 检查是否已安装
$lockFile = CONFIG_PATH . 'installed.lock';
if (!file_exists($lockFile)) {
    header('Location: ./install/');
    exit;
}

require_once CORE_PATH . 'Loader.php';
require_once CORE_PATH . 'Config.php';

\Core\Config::init(CONFIG_PATH);

// 加载数据库
\Core\Database::init(\Core\Config::get('database'));

// 默认显示首页
$page = $_GET['page'] ?? 'home';

// 路由
switch ($page) {
    case 'home':
    default:
        $stats = [
            'channels' => \Core\Database::fetchColumn("SELECT COUNT(*) FROM channels WHERE status = 1"),
            'users' => \Core\Database::fetchColumn("SELECT COUNT(*) FROM users"),
            'today_searches' => \Core\Database::fetchColumn("SELECT COUNT(*) FROM search_logs WHERE search_time >= CURDATE()")
        ];

        $hotChannels = \Core\Database::fetchAll(
            "SELECT * FROM channels WHERE status = 1 ORDER BY search_score DESC LIMIT 6"
        );
        ?>
        <!DOCTYPE html>
        <html lang="zh-CN">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Telegram 频道搜索平台</title>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body {
                    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    min-height: 100vh;
                    color: #333;
                }
                .hero {
                    text-align: center;
                    padding: 80px 20px 60px;
                    color: #fff;
                }
                .hero h1 { font-size: 42px; margin-bottom: 15px; }
                .hero p { font-size: 18px; opacity: 0.9; margin-bottom: 30px; }
                .search-box {
                    max-width: 600px;
                    margin: 0 auto;
                    display: flex;
                    gap: 10px;
                }
                .search-box input {
                    flex: 1;
                    padding: 15px 20px;
                    border: none;
                    border-radius: 50px;
                    font-size: 16px;
                    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
                }
                .search-box button {
                    padding: 15px 30px;
                    background: #fff;
                    color: #667eea;
                    border: none;
                    border-radius: 50px;
                    font-size: 16px;
                    font-weight: 600;
                    cursor: pointer;
                }
                .container { max-width: 1200px; margin: 0 auto; padding: 40px 20px; }
                .stats {
                    display: flex;
                    justify-content: center;
                    gap: 60px;
                    margin-bottom: 50px;
                }
                .stat {
                    text-align: center;
                    color: #fff;
                }
                .stat .value { font-size: 36px; font-weight: 700; }
                .stat .label { font-size: 14px; opacity: 0.8; }
                .section-title {
                    color: #fff;
                    font-size: 24px;
                    margin-bottom: 25px;
                    text-align: center;
                }
                .channels {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                    gap: 20px;
                }
                .channel-card {
                    background: #fff;
                    border-radius: 16px;
                    padding: 25px;
                    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
                    transition: transform 0.3s;
                }
                .channel-card:hover { transform: translateY(-5px); }
                .channel-card h3 { font-size: 16px; margin-bottom: 8px; color: #333; }
                .channel-card .username { color: #667eea; font-size: 14px; margin-bottom: 10px; }
                .channel-card .desc { color: #666; font-size: 13px; line-height: 1.6; margin-bottom: 15px; }
                .channel-card .meta { display: flex; justify-content: space-between; color: #999; font-size: 12px; }
                .bot-cta {
                    display: flex;
                    align-items: center;
                    gap: 15px;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    border-radius: 14px;
                    padding: 20px 25px;
                    margin: 20px 0;
                    color: #fff;
                }
                .bot-cta-icon { font-size: 36px; }
                .bot-cta-info { flex: 1; }
                .bot-cta-title { font-size: 17px; font-weight: 600; margin-bottom: 4px; }
                .bot-cta-desc { font-size: 13px; opacity: 0.85; }
                .bot-cta-btn {
                    padding: 10px 24px;
                    background: #fff;
                    color: #667eea;
                    border-radius: 25px;
                    text-decoration: none;
                    font-size: 14px;
                    font-weight: 600;
                    white-space: nowrap;
                    transition: transform 0.2s;
                }
                .bot-cta-btn:hover { transform: scale(1.05); }
            </style>
        </head>
        <body>
            <div class="hero">
                <h1>Telegram 频道搜索</h1>
                <p>发现优质 Telegram 频道，找到你感兴趣的内容</p>
                <form class="search-box" action="search.php" method="GET">
                    <input type="text" name="q" placeholder="输入关键词搜索频道..." required>
                    <button type="submit">搜索</button>
                </form>
            </div>

            <div class="container">
                <div class="stats">
                    <div class="stat">
                        <div class="value"><?php echo number_format($stats['channels']); ?></div>
                        <div class="label">收录频道</div>
                    </div>
                    <div class="stat">
                        <div class="value"><?php echo number_format($stats['users']); ?></div>
                        <div class="label">用户数</div>
                    </div>
                    <div class="stat">
                        <div class="value"><?php echo number_format($stats['today_searches']); ?></div>
                        <div class="label">今日搜索</div>
                    </div>
                </div>

                <?php
                $botConfig = \Core\Config::get('bot') ?: [];
                $botUsername = $botConfig['bot_username'] ?? '';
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

                <?php if (!empty($hotChannels)): ?>
                    <h2 class="section-title">热门频道</h2>
                    <div class="channels">
                        <?php foreach ($hotChannels as $ch): ?>
                            <div class="channel-card">
                                <h3><?php echo htmlspecialchars($ch['title']); ?></h3>
                                <?php if ($ch['username']): ?>
                                    <div class="username">@<?php echo htmlspecialchars($ch['username']); ?></div>
                                <?php endif; ?>
                                <?php if ($ch['description']): ?>
                                    <div class="desc"><?php echo htmlspecialchars($ch['description']); ?></div>
                                <?php endif; ?>
                                <div class="meta">
                                    <span><?php echo number_format($ch['member_count']); ?> 成员</span>
                                    <span><a href="https://t.me/<?php echo htmlspecialchars($ch['username']); ?>" target="_blank">打开</a></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </body>
        </html>
        <?php
        break;

    case 'search':
        header('Location: search.php?' . $_SERVER['QUERY_STRING']);
        break;
}