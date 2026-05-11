<?php
// 欢迎步骤

// 重新计算路径（从 steps/ 往上是 install、public、项目根）
$rootPath = dirname(dirname(dirname(__DIR__))) . '/';
$configPath = $rootPath . 'config/';
?>
<h2 style="text-align:center;margin-bottom:20px;">欢迎使用</h2>
<p style="text-align:center;color:#666;margin-bottom:30px;">
    这是一个 Telegram 频道搜索平台<br>
    支持自动收录、搜索排名、广告管理等功能
</p>

<div style="background:#f8f9fa;padding:20px;border-radius:10px;margin-bottom:20px;">
    <h4 style="margin-bottom:10px;">安装前请确认：</h4>
    <ul style="color:#666;font-size:14px;line-height:2;">
        <li>PHP 8.0+ 环境</li>
        <li>MySQL 8.0+ 数据库</li>
        <li>Redis 服务器</li>
        <li>Web 服务器 (Nginx/Apache)</li>
        <li>Supervisor 守护进程</li>
    </ul>
</div>

<div class="alert alert-success">
    <strong>提示：</strong> 安装向导将帮助您完成环境检测、数据库配置和管理员设置。
</div>

<div style="text-align:center;margin-top:30px;">
    <a href="?step=env" class="btn btn-primary">开始安装</a>
</div>