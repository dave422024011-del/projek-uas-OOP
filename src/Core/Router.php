<?php
namespace App\Core;

/**
 * Class Router
 * 
 * Router sederhana untuk memetakan URL ke Controller@method.
 * Menerapkan: Constructor, Encapsulation.
 */
class Router
{
    /** @var array Daftar route yang terdaftar */
    private array $routes = [];

    /** @var string Base URL aplikasi */
    private string $baseUrl;

    /**
     * Constructor.
     * 
     * @param string $baseUrl Base URL dari config
     */
    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * Mendaftarkan route GET.
     * 
     * @param string $path URL path (misal: /rooms, /rooms/create)
     * @param string $controller Nama class Controller (tanpa namespace)
     * @param string $method Nama method di Controller
     * @return self
     */
    public function get(string $path, string $controller, string $method): self
    {
        $this->routes['GET'][$path] = ['controller' => $controller, 'method' => $method];
        return $this;
    }

    /**
     * Mendaftarkan route POST.
     * 
     * @param string $path URL path
     * @param string $controller Nama class Controller
     * @param string $method Nama method di Controller
     * @return self
     */
    public function post(string $path, string $controller, string $method): self
    {
        $this->routes['POST'][$path] = ['controller' => $controller, 'method' => $method];
        return $this;
    }

    /**
     * Menjalankan routing berdasarkan request URI saat ini.
     */
    public function dispatch(): void
    {
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $requestUri    = $this->parseUri();

        // Cek route statis (exact match)
        if (isset($this->routes[$requestMethod][$requestUri])) {
            $this->executeRoute($this->routes[$requestMethod][$requestUri]);
            return;
        }

        // Cek route dengan parameter (misal: /rooms/edit/{id})
        foreach ($this->routes[$requestMethod] ?? [] as $routePath => $routeInfo) {
            $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '([0-9]+)', $routePath);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $requestUri, $matches)) {
                array_shift($matches); // Hapus full match
                $this->executeRoute($routeInfo, $matches);
                return;
            }
        }

        // Route tidak ditemukan
        http_response_code(404);
        require_once __DIR__ . '/../../views/errors/404.php';
    }

    /**
     * Mengeksekusi route yang cocok.
     * 
     * @param array $routeInfo Info controller & method
     * @param array $params Parameter URL
     */
    private function executeRoute(array $routeInfo, array $params = []): void
    {
        $controllerName = 'App\\Controllers\\' . $routeInfo['controller'];
        $methodName     = $routeInfo['method'];

        if (!class_exists($controllerName)) {
            throw new \RuntimeException("Controller '{$controllerName}' tidak ditemukan.");
        }

        $controller = new $controllerName();

        if (!method_exists($controller, $methodName)) {
            throw new \RuntimeException("Method '{$methodName}' tidak ada di Controller '{$controllerName}'.");
        }

        call_user_func_array([$controller, $methodName], $params);
    }

    /**
     * Mem-parse URI request menjadi path relatif.
     * 
     * @return string
     */
    private function parseUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        // Hapus base path dari URI (misal /projek-uas-OOP/public)
        $basePath = parse_url($this->baseUrl, PHP_URL_PATH) ?? '';
        if (!empty($basePath) && str_starts_with($uri, $basePath)) {
            $uri = substr($uri, strlen($basePath));
        }

        // Hapus query string
        $uri = strtok($uri, '?');

        // Pastikan diawali /
        $uri = '/' . ltrim($uri, '/');

        return $uri === '' ? '/' : $uri;
    }

    /**
     * Mendapatkan base URL aplikasi.
     * 
     * @return string
     */
    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }
}
