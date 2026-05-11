<?php
/**
 * 安装引导程序
 * 检测是否已安装
 */

define('ROOT_PATH', dirname(__DIR__) . '/');
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('APP_PATH', ROOT_PATH . 'app/');
define('CORE_PATH', ROOT_PATH . 'core/');

// 加载核心类
require_once CORE_PATH . 'Loader.php';
require_once CORE_PATH . 'Config.php';

// 检查是否已安装
$lockFile = CONFIG_PATH . 'installed.lock';
$installed = file_exists($lockFile);

$step = $_GET['step'] ?? 'welcome';

// 步骤映射
$steps = ['welcome', 'env', 'database', 'admin', 'finish'];
$stepTitles = [
    'welcome' => '欢迎使用',
    'env' => '环境检测',
    'database' => '数据库配置',
    'admin' => '管理员设置',
    'finish' => '安装完成'
];

// 如果已安装且不是完成步骤，重定向
if ($installed && $step !== 'finish') {
    header('Location: ../public/admin/login.php?installed=1');
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Telegram 频道搜索平台 - 安装向导</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 600px;
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
            padding: 30px;
            text-align: center;
        }
        .header h1 { font-size: 24px; margin-bottom: 8px; }
        .header p { opacity: 0.9; font-size: 14px; }
        .step-bar {
            display: flex;
            justify-content: center;
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
        }
        .step {
            display: flex;
            align-items: center;
            margin: 0 15px;
        }
        .step-num {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #ddd;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
        }
        .step.active .step-num { background: #667eea; }
        .step.done .step-num { background: #28a745; }
        .step-title { margin-left: 8px; font-size: 13px; color: #666; }
        .step.active .step-title { color: #333; font-weight: 600; }
        .content { padding: 30px; }
        .footer {
            padding: 20px 30px;
            background: #f8f9fa;
            border-top: 1px solid #eee;
            display: flex;
            justify-content: space-between;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #fff;
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(102,126,234,0.4); }
        .btn-secondary {
            background: #e9ecef;
            color: #666;
        }
        .btn-secondary:hover { background: #dee2e6; }
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #333; }
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        .form-group input:focus { outline: none; border-color: #667eea; }
        .form-group .hint { font-size: 12px; color: #999; margin-top: 5px; }
        .env-list { list-style: none; }
        .env-list li {
            display: flex;
            justify-content: space-between;
            padding: 12px 15px;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        .env-list li.ok { border-left: 4px solid #28a745; }
        .env-list li.fail { border-left: 4px solid #dc3545; }
        .env-name { font-weight: 500; }
        .env-status { color: #666; }
        .env-list li.ok .env-status { color: #28a745; }
        .env-list li.fail .env-status { color: #dc3545; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Telegram 频道搜索平台</h1>
            <p>安装向导 - <?php echo $stepTitles[$step] ?? ''; ?></p>
        </div>

        <div class="step-bar">
            <?php foreach ($steps as $i => $s): ?>
                <div class="step <?php echo $s === $step ? 'active' : ''; ?> <?php echo array_search($s, $steps) < array_search($step, $steps) ? 'done' : ''; ?>">
                    <span class="step-num"><?php echo $i + 1; ?></span>
                    <span class="step-title"><?php echo $stepTitles[$s]; ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="content">
            <?php
            switch ($step) {
                case 'welcome':
                    include __DIR__ . '/steps/welcome.php';
                    break;
                case 'env':
                    include __DIR__ . '/steps/env.php';
                    break;
                case 'database':
                    include __DIR__ . '/steps/database.php';
                    break;
                case 'admin':
                    include __DIR__ . '/steps/admin.php';
                    break;
                case 'finish':
                    include __DIR__ . '/steps/finish.php';
                    break;
            }
            ?>
        </div>
    </div>
</body>
</html>