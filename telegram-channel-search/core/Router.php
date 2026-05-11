<?php
/**
 * 简单的路由类
 */

namespace Core;

class Router
{
    private array $routes = [];
    private string $basePath = '';

    public function __construct(string $basePath = '')
    {
        $this->basePath = rtrim($basePath, '/');
    }

    /**
     * 注册路由
     */
    public function register(string $method, string $path, callable $callback): void
    {
        $pattern = $this->buildPattern($path);
        $this->routes[$method][$pattern] = [
            'pattern' => $pattern,
            'callback' => $callback,
            'path' => $path
        ];
    }

    /**
     * GET 路由
     */
    public function get(string $path, callable $callback): void
    {
        $this->register('GET', $path, $callback);
    }

    /**
     * POST 路由
     */
    public function post(string $path, callable $callback): void
    {
        $this->register('POST', $path, $callback);
    }

    /**
     * 任意方法
     */
    public function any(string $path, callable $callback): void
    {
        $this->register('GET', $path, $callback);
        $this->register('POST', $path, $callback);
    }

    /**
     * 路由分组（前缀）
     */
    public function group(string $prefix, callable $callback): void
    {
        $originalRoutes = $this->routes;
        $callback($this);
        $newRoutes = $this->routes;

        // 为新路由添加前缀
        foreach ($newRoutes as $method => $routes) {
            foreach ($routes as $pattern => $route) {
                if (!isset($originalRoutes[$method][$pattern])) {
                    unset($this->routes[$method][$pattern]);

                    $newPattern = $this->buildPattern($prefix . $route['path']);
                    $this->routes[$method][$newPattern] = $route;
                }
            }
        }
    }

    /**
     * 构建正则模式
     */
    private function buildPattern(string $path): string
    {
        // 替换 {param} 为正则
        $pattern = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $this->basePath . $pattern . '$#';
        return $pattern;
    }

    /**
     * 执行路由
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // 查找匹配的路由
        if (isset($this->routes[$method])) {
            foreach ($this->routes[$method] as $pattern => $route) {
                if (preg_match($pattern, $uri, $matches)) {
                    // 提取命名参数
                    $params = array_filter($matches, fn($v, $k) => is_string($k), ARRAY_FILTER_USE_BOTH);

                    // 处理控制器@方法 格式
                    if (is_string($route['callback'])) {
                        $parts = explode('@', $route['callback']);
                        if (count($parts) === 2) {
                            $controllerFile = __DIR__ . '/../app/Controller/' . $parts[0] . '.php';

                            if (file_exists($controllerFile)) {
                                require_once $controllerFile;

                                $controllerName = '\\App\\Controller\\' . $parts[0];
                                $controller = new $controllerName();

                                if (method_exists($controller, $parts[1])) {
                                    call_user_func_array([$controller, $parts[1]], $params);
                                    return;
                                }
                            }
                        }
                    }

                    call_user_func_array($route['callback'], $params);
                    return;
                }
            }
        }

        // 404
        http_response_code(404);
        echo json_encode(['error' => 'Not Found']);
    }
}