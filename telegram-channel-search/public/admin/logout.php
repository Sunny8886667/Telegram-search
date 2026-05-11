<?php
/**
 * 后台退出登录
 */

define('ROOT_PATH', dirname(dirname(__DIR__)) . '/');
define('CONFIG_PATH', ROOT_PATH . 'config/');
define('CORE_PATH', ROOT_PATH . 'core/');

require_once CORE_PATH . 'Loader.php';
require_once CORE_PATH . 'Config.php';
require_once CORE_PATH . 'Session.php';

\Core\Config::init(CONFIG_PATH);
\Core\Session::start();

\Core\Session::logout();

header('Location: login.php');
exit;