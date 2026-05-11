<?php
/**
 * 自动加载类
 */

spl_autoload_register(function ($class) {
    $mapping = [
        'Core\\' => __DIR__ . '/',
        'App\\' => __DIR__ . '/../app/'
    ];

    foreach ($mapping as $prefix => $baseDir) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) === 0) {
            $relativeClass = substr($class, $len);
            $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

            if (file_exists($file)) {
                require_once $file;
            }
        }
    }
});