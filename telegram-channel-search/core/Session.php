<?php
/**
 * 安全会话管理类
 * PHP 5.6+ 兼容
 */

namespace Core;

class Session
{
    private static $started = false;
    private static $sessionName = 'TG_SEARCH_SID';
    private static $lifetime = 7200; // 2小时

    public static function start()
    {
        if (self::$started) {
            return;
        }

        // 安全会话设置
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 0);
        ini_set('session.use_strict_mode', 1);

        session_name(self::$sessionName);
        session_set_cookie_params(self::$lifetime, '/', '', false, true);

        session_start();
        self::$started = true;

        // 检查会话是否过期
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > self::$lifetime) {
            self::destroy();
            return;
        }

        // 更新最后活动时间
        $_SESSION['last_activity'] = time();

        // 生成新的会话ID（防止会话固定攻击）
        if (!isset($_SESSION['initiated'])) {
            session_regenerate_id(true);
            $_SESSION['initiated'] = true;
            $_SESSION['fingerprint'] = self::getFingerprint();
        } else {
            // 验证指纹
            if (self::getFingerprint() !== $_SESSION['fingerprint']) {
                self::destroy();
            }
        }
    }

    /**
     * 获取浏览器指纹
     */
    private static function getFingerprint()
    {
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        $lang = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) ? $_SERVER['HTTP_ACCEPT_LANGUAGE'] : '';
        $enc = isset($_SERVER['HTTP_ACCEPT_ENCODING']) ? $_SERVER['HTTP_ACCEPT_ENCODING'] : '';
        return hash('sha256', $ua . $lang . $enc);
    }

    /**
     * 设置会话数据
     */
    public static function set($key, $value)
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    /**
     * 获取会话数据
     */
    public static function get($key, $default = null)
    {
        self::start();
        return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
    }

    /**
     * 删除会话数据
     */
    public static function delete($key)
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * 检查是否登录
     */
    public static function isLogin()
    {
        self::start();
        return isset($_SESSION['admin_id']) && $_SESSION['admin_id'] > 0;
    }

    /**
     * 登录
     */
    public static function login($adminId, $username)
    {
        self::start();
        session_regenerate_id(true);

        $_SESSION['admin_id'] = $adminId;
        $_SESSION['admin_username'] = $username;
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
        $_SESSION['fingerprint'] = self::getFingerprint();
    }

    /**
     * 登出
     */
    public static function logout()
    {
        self::destroy();
    }

    /**
     * 销毁会话
     */
    public static function destroy()
    {
        if (self::$started) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }
            session_destroy();
            self::$started = false;
        }
    }

    /**
     * 设置错误消息
     */
    public static function setFlash($type, $message)
    {
        self::start();
        if (!isset($_SESSION['flash'])) {
            $_SESSION['flash'] = [];
        }
        $_SESSION['flash'][$type] = $message;
    }

    /**
     * 获取并清除闪存消息
     */
    public static function getFlash($type)
    {
        self::start();
        $message = isset($_SESSION['flash'][$type]) ? $_SESSION['flash'][$type] : null;
        if (isset($_SESSION['flash'][$type])) {
            unset($_SESSION['flash'][$type]);
        }
        return $message;
    }

    /**
     * 获取当前会话ID
     */
    public static function id()
    {
        return session_id();
    }
}