<?php
// 安装完成步骤

// 重新计算路径
$rootPath = dirname(dirname(dirname(__DIR__))) . '/';
$configPath = $rootPath . 'config/';

// 获取 Bot Token（如果有）
$botToken = '';
$configFile = $configPath . 'bot.php';
if (file_exists($configFile)) {
    $botConfig = require $configFile;
    $botToken = $botConfig['token'] ?? '';
}
?>

<h2 style="text-align:center;margin-bottom:20px;color:#28a745;">✓ 安装完成</h2>
<p style="text-align:center;color:#666;margin-bottom:30px;">
    Telegram 频道搜索平台已安装成功！
</p>

<div style="background:#f8f9fa;padding:20px;border-radius:10px;margin-bottom:20px;">
    <h4 style="margin-bottom:15px;">📖 使用指南</h4>

    <div style="margin-bottom:15px;">
        <strong>1. 启动 Bot</strong><br>
        <code style="background:#e9ecef;padding:2px 8px;border-radius:4px;font-size:13px;">
            php <?php echo realpath($rootPath); ?>/scripts/bot.php
        </code>
    </div>

    <div style="margin-bottom:15px;">
        <strong>2. 配置 Bot Token</strong><br>
        编辑 <code>config/bot.php</code>，设置你的 Telegram Bot Token
    </div>

    <div style="margin-bottom:15px;">
        <strong>3. Supervisor 配置</strong><br>
        参考 <code>supervisor/bot.conf</code> 配置守护进程
    </div>
</div>

<div style="background:#e7f3ff;padding:20px;border-radius:10px;margin-bottom:20px;">
    <h4 style="margin-bottom:10px;">🤖 Bot 命令</h4>
    <table style="width:100%;font-size:13px;border-collapse:collapse;">
        <tr style="border-bottom:1px solid #ddd;">
            <td style="padding:8px;font-weight:500;">/start</td>
            <td style="padding:8px;color:#666;">开始使用</td>
        </tr>
        <tr style="border-bottom:1px solid #ddd;">
            <td style="padding:8px;font-weight:500;">/search &lt;关键词&gt;</td>
            <td style="padding:8px;color:#666;">搜索频道</td>
        </tr>
        <tr style="border-bottom:1px solid #ddd;">
            <td style="padding:8px;font-weight:500;">/add</td>
            <td style="padding:8px;color:#666;">提交频道</td>
        </tr>
        <tr style="border-bottom:1px solid #ddd;">
            <td style="padding:8px;font-weight:500;">/help</td>
            <td style="padding:8px;color:#666;">帮助信息</td>
        </tr>
        <tr>
            <td style="padding:8px;font-weight:500;">/list</td>
            <td style="padding:8px;color:#666;">热门频道</td>
        </tr>
    </table>
</div>

<div style="text-align:center;margin-top:30px;">
    <a href="../docs.php" target="_blank" class="btn btn-secondary" style="margin-right:10px;">📖 使用文档</a>
    <a href="../admin/login.php" class="btn btn-primary">进入后台管理</a>
</div>