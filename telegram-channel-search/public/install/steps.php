<?php
/**
 * 安装向导步骤
 */

$stepFile = ROOT_PATH . 'app/View/install/steps/' . $step . '.php';
if (file_exists($stepFile)) {
    include $stepFile;
} else {
    echo '<div class="alert alert-error">步骤文件不存在: ' . htmlspecialchars($step) . '</div>';
}