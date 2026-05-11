<?php
// 环境检测步骤

// 重新计算路径
$rootPath = dirname(dirname(dirname(__DIR__))) . '/';
$configPath = $rootPath . 'config/';
$logsPath = $rootPath . 'logs/';

$checks = [
    'php' => [
        'name' => 'PHP 版本',
        'check' => version_compare(PHP_VERSION, '8.0.0', '>='),
        'required' => 'PHP 8.0+',
        'current' => PHP_VERSION
    ],
    'pdo_mysql' => [
        'name' => 'PDO MySQL 扩展',
        'check' => extension_loaded('pdo_mysql'),
        'required' => '必须',
        'current' => extension_loaded('pdo_mysql') ? '已安装' : '未安装'
    ],
    'redis' => [
        'name' => 'Redis 扩展',
        'check' => extension_loaded('redis'),
        'required' => '推荐',
        'current' => extension_loaded('redis') ? '已安装' : '未安装'
    ],
    'json' => [
        'name' => 'JSON 扩展',
        'check' => extension_loaded('json'),
        'required' => '必须',
        'current' => extension_loaded('json') ? '已安装' : '未安装'
    ],
    'mbstring' => [
        'name' => 'MBString 扩展',
        'check' => extension_loaded('mbstring'),
        'required' => '必须',
        'current' => extension_loaded('mbstring') ? '已安装' : '未安装'
    ],
    'curl' => [
        'name' => 'CURL 扩展',
        'check' => extension_loaded('curl'),
        'required' => '必须',
        'current' => extension_loaded('curl') ? '已安装' : '未安装'
    ],
    'config_writable' => [
        'name' => 'config 目录可写',
        'check' => is_writable($configPath),
        'required' => '必须',
        'current' => is_writable($configPath) ? '可写' : '不可写'
    ],
    'log_writable' => [
        'name' => 'logs 目录可写',
        'check' => is_writable($logsPath),
        'required' => '必须',
        'current' => is_writable($logsPath) ? '可写' : '不可写'
    ]
];

$allPassed = true;
foreach ($checks as $check) {
    if (!$check['check']) {
        $allPassed = false;
        break;
    }
}
?>

<h2 style="text-align:center;margin-bottom:20px;">环境检测</h2>
<p style="text-align:center;color:#666;margin-bottom:30px;">
    请确保以下环境要求都已满足
</p>

<ul class="env-list">
    <?php foreach ($checks as $key => $item): ?>
        <li class="<?php echo $item['check'] ? 'ok' : 'fail'; ?>">
            <span class="env-name"><?php echo $item['name']; ?></span>
            <span class="env-status">
                <?php echo $item['check'] ? '✓' : '✗'; ?>
                <?php echo $item['current']; ?>
                <?php if (!$item['check']): ?>
                    <small>(需要 <?php echo $item['required']; ?>)</small>
                <?php endif; ?>
            </span>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($allPassed): ?>
    <div class="alert alert-success" style="margin-top:20px;">
        环境检测通过，所有要求均已满足！
    </div>
    <div style="text-align:center;margin-top:30px;">
        <a href="?step=database" class="btn btn-primary">下一步</a>
    </div>
<?php else: ?>
    <div class="alert alert-error" style="margin-top:20px;">
        <strong>环境检测未通过！</strong><br>
        请先修复上述问题后再继续安装。
    </div>
    <div style="text-align:center;margin-top:30px;">
        <button onclick="location.reload()" class="btn btn-secondary">重新检测</button>
    </div>
<?php endif; ?>