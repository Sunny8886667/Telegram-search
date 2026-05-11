<?php
/**
 * 使用文档页 - 直接作为PHP运行，不受URL重写影响
 */
define('ROOT_PATH', dirname(__DIR__) . '/');
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('CORE_PATH', ROOT_PATH . 'core/');

$lockFile = CONFIG_PATH . 'installed.lock';
if (!file_exists($lockFile)) {
    header('Location: ./install/');
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>使用文档 - Telegram频道搜索平台</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f0f2f5; color: #333; }
.navbar { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
.navbar h1 { font-size: 18px; }
.navbar a { color: #fff; text-decoration: none; font-size: 14px; }
.container { max-width: 900px; margin: 30px auto; padding: 0 20px; }
.card { background: #fff; border-radius: 12px; padding: 30px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
h2 { font-size: 20px; margin-bottom: 15px; color: #667eea; border-bottom: 2px solid #eee; padding-bottom: 10px; }
h3 { font-size: 16px; margin: 20px 0 10px; color: #333; }
p { line-height: 1.8; margin-bottom: 15px; color: #555; }
.step { background: #f8f9fa; border-radius: 8px; padding: 15px 20px; margin-bottom: 15px; }
.step-num { display: inline-block; background: #667eea; color: #fff; width: 26px; height: 26px; border-radius: 50%; text-align: center; line-height: 26px; font-size: 13px; margin-right: 10px; }
.code { background: #1e1e2e; color: #cdd6f4; padding: 15px 20px; border-radius: 8px; font-family: 'Consolas', 'Monaco', monospace; font-size: 13px; overflow-x: auto; white-space: pre-wrap; margin: 10px 0; line-height: 1.6; }
.tip { background: #e7f5ff; border-left: 4px solid #667eea; padding: 12px 15px; border-radius: 0 8px 8px 0; margin: 15px 0; }
.tip-title { font-weight: 600; margin-bottom: 5px; color: #667eea; }
.tip-content { color: #555; font-size: 14px; }
.btn { display: inline-block; padding: 10px 24px; background: #667eea; color: #fff; text-decoration: none; border-radius: 8px; font-size: 14px; margin-top: 10px; }
.btn:hover { opacity: 0.85; }
.command { display: flex; align-items: center; gap: 10px; margin: 8px 0; }
.command-label { background: #667eea; color: #fff; padding: 3px 10px; border-radius: 4px; font-size: 12px; white-space: nowrap; }
.command-text { font-family: monospace; font-size: 13px; color: #333; background: #f0f0f0; padding: 5px 12px; border-radius: 4px; }
.tag-list { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0; }
.tag { display: inline-block; padding: 5px 15px; border-radius: 20px; font-size: 13px; }
.tag-verified { background: #d4edda; color: #155724; }
.tag-guaranteed { background: #d4edda; color: #155724; }
.tag-suspicious { background: #f8d7da; color: #721c24; }
.tag-blocked { background: #e2e3e5; color: #383d41; }
</style>
</head>
<body>
<div class="navbar">
  <h1>📖 使用文档 - Telegram频道搜索平台</h1>
  <a href="admin/">管理后台 →</a>
</div>
<div class="container">

<div class="card">
<h2>🤖 Bot 启动方法</h2>

<div class="step">
<h3>方式一：Supervisor 守护进程（推荐）</h3>
<p>Supervisor 是一个进程管理工具，能自动重启 Bot，适合长期运行。</p>
<div class="code"># 1. 安装 Supervisor（如果还没有）
yum install supervisor -y

# 2. 创建配置文件
vi /etc/supervisor/conf.d/bot.conf

# 3. 写入以下内容（路径改成你实际的）
[program:tg-channel-search-bot]
command=php /www/wwwroot/23.27.113.5/scripts/bot.php
directory=/www/wwwroot/23.27.113.5
user=www
autostart=true
autorestart=true
startsecs=10
stopwaitsecs=30
stdout_logfile=/www/wwwroot/23.27.113.5/logs/bot.log
stderr_logfile=/www/wwwroot/23.27.113.5/logs/bot_error.log

# 4. 启动
supervisorctl reread
supervisorctl update
supervisorctl start bot

# 常用命令
supervisorctl restart bot   # 重启
supervisorctl stop bot      # 停止
supervisorctl status bot    # 状态</div>
<div class="tip">
<div class="tip-title">💡 提示</div>
<div class="tip-content">宝塔面板自带Supervisor，可在"软件商店 → Supervisor"安装，然后添加守护进程。</div>
</div>
</div>

<div class="step">
<h3>方式二：nohup 后台运行</h3>
<div class="code">cd /www/wwwroot/23.27.113.5
nohup php scripts/bot.php > logs/bot.log 2>&1 &
ps aux | grep bot.php</div>
</div>

<div class="step">
<h3>方式三：screen 会话（适合调试）</h3>
<div class="code">screen -S bot
php scripts/bot.php
# 按 Ctrl+A 然后按 D 退出会话
# 重新进入：screen -r bot</div>
</div>
</div>

<div class="card">
<h2>🔑 配置 Bot Token</h2>
<ol style="margin: 15px 0; padding-left: 20px; color: #555; line-height: 2;">
  <li>打开 Telegram，搜索 <strong>@BotFather</strong></li>
  <li>发送 <code>/newbot</code> 创建新机器人</li>
  <li>给机器人起名字和用户名（必须以 bot 结尾）</li>
  <li>BotFather 会给你一个 Token</li>
</ol>
<div class="step">
<h3>填写 Token</h3>
<div class="code">vi /www/wwwroot/23.27.113.5/config/bot.php
# 把 token 改成你的
'token' => '你的Token在这里',</div>
</div>
</div>

<div class="card">
<h2>📋 Bot 命令说明</h2>
<div class="step"><div class="command"><span class="command-label">搜索</span><span class="command-text">直接发送关键词，如 音乐 电影</span></div></div>
<div class="step"><div class="command"><span class="command-label">搜索</span><span class="command-text">/search 编程</span></div></div>
<div class="step"><div class="command"><span class="command-label">添加频道</span><span class="command-text">/add 然后发送频道链接或用户名</span></div></div>
<div class="step"><div class="command"><span class="command-label">热门列表</span><span class="command-text">/list</span></div></div>
<div class="step"><div class="command"><span class="command-label">帮助</span><span class="command-text">/help</span></div></div>
<div class="step"><div class="command"><span class="command-label">自动收录</span><span class="command-text">直接发送频道链接，如 https://t.me/username 或 @username 即可自动收录</span></div></div>
</div>

<div class="card">
<h2>🏷️ 频道标签说明</h2>
<div class="tag-list"><span class="tag tag-verified">✅ 已认证 - 表示该频道已通过官方认证</span></div>
<div class="tag-list"><span class="tag tag-guaranteed">💰 平台担保 - 平台担保频道，交易更安全</span></div>
<div class="tag-list"><span class="tag tag-suspicious">⚠️ 涉嫌欺诈 - 涉嫌欺诈，请谨慎交易</span></div>
<div class="tag-list"><span class="tag tag-blocked">🚫 已封禁 - 已被封禁的频道</span></div>
<div class="tip">
<div class="tip-title">💡 显示效果</div>
<div class="tip-content">标签频道在 Bot 搜索结果和热门列表中会置顶显示，标签名称直接显示在频道名前面（如：✅ 已认证 [频道名]）。</div>
</div>
</div>

<div class="card">
<h2>🔧 常见问题</h2>

<div class="step">
<h3>Bot 显示"操作太频繁"</h3>
<p>搜索有频率限制（同一人 5 秒内不能发多个命令），可在后台「系统设置」里调整限制时间。</p>
</div>

<div class="step">
<h3>Bot 收不到消息</h3>
<div class="code">tail -f /www/wwwroot/23.27.113.5/logs/bot.log</div>
<p>常见问题：Token 填写错误、网络超时、按钮 URL 格式错误等。</p>
</div>

<div class="step">
<h3>Bot 发送消息失败</h3>
<p>按钮配置里如果有按钮填的是 Telegram 用户名（如 <code>@username</code>）而不是完整 URL（如 <code>https://t.me/username</code>），会导致整个消息发送失败。请到后台「按钮配置」检查并修正。</p>
</div>

<div class="step">
<h3>Bot 无反应但日志显示收到消息</h3>
<p>可能是按钮配置有问题导致消息发送失败。请检查日志里有没有 <code>Bad Request: inline keyboard button URL</code> 错误。</p>
</div>

<div class="step">
<h3>如何查看 / 重启 Bot</h3>
<div class="code">supervisorctl status
supervisorctl restart bot</div>
</div>
</div>

<div class="card" style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 12px; margin-bottom: 20px;">
<p style="color: #666; font-size: 14px;">技术支持请联系 Telegram：<a href="https://t.me/Bill_999" target="_blank">@Bill_999</a></p>
</div>

<div class="card" style="text-align: center; padding: 20px; background: #f8f9fa; border-radius: 12px; margin-bottom: 20px;">
<p style="color: #666; font-size: 14px;">技术支持请联系 Telegram：<a href="https://t.me/Bill_999" target="_blank">@Bill_999</a></p>
</div>

<div class="card" style="text-align: center; padding: 40px;">
<h2 style="border: none; color: #667eea;">🚀 开始使用</h2>
<p style="font-size: 16px; color: #666; margin-bottom: 20px;">配置完成后，直接在 Telegram 里给你的 Bot 发消息即可开始搜索！</p>
<a href="admin/" class="btn">进入管理后台</a>
</div>

</div>
</body>
</html>