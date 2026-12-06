<?php

namespace App\Core;

/**
 * Simple Router
 * 
 * Routing berbasis method dan path.
 * Mendukung parameter dinamis seperti /project/{id}
 */
class Router
{
    private array $routes = [];
    private array $middlewares = [];

    /**
     * Daftarkan route GET
     */
    public function get(string $path, array|string $handler, array $middleware = []): void
    {
        $this->addRoute('GET', $path, $handler, $middleware);
    }

    /**
     * Daftarkan route POST
     */
    public function post(string $path, array|string $handler, array $middleware = []): void
    {
        $this->addRoute('POST', $path, $handler, $middleware);
    }

    /**
     * Daftarkan route
     */
    private function addRoute(string $method, string $path, array|string $handler, array $middleware): void
    {
        $this->routes[] = [
            'method'     => $method,
            'path'       => $path,
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    /**
     * Jalankan router
     */
    public function dispatch(): void
    {
        $method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $parsedPath = parse_url($rawUri, PHP_URL_PATH);
        $uri = rtrim(is_string($parsedPath) ? $parsedPath : '/', '/') ?: '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            // Konversi path menjadi regex (support {param})
            $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '([^/]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches); // buang full match

                // Jalankan middleware
                foreach ($route['middleware'] as $mw) {
                    $this->runMiddleware($mw);
                }

                // Jalankan handler
                $this->runHandler($route['handler'], $matches);
                return;
            }
        }

        // 404 Not Found (tanpa memantulkan URI mentah)
        http_response_code(404);
        echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>404 - Halaman Tidak Ditemukan - TIF Hub</title>'
            . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
            . '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">'
            . '<style>body{font-family:"Plus Jakarta Sans","Segoe UI",system-ui,-apple-system,sans-serif;background:#f1f5f9;color:#0f172a;margin:0;display:grid;place-items:center;min-height:100vh;padding:1rem}'
            . '.box{background:#fff;border-radius:18px;padding:2rem;max-width:460px;width:100%;text-align:center;box-shadow:0 12px 32px rgba(2,37,51,.08)}'
            . 'h1{margin:0 0 .5rem;font-size:1.5rem;font-weight:800}p{color:#475569;line-height:1.6;margin:0 0 1.25rem}'
            . 'a{display:inline-block;padding:.65rem 1.25rem;border-radius:12px;background:#037992;color:#fff;font-weight:700;text-decoration:none}</style></head>'
            . '<body><div class="box"><h1>404 · Halaman Tidak Ditemukan</h1>'
            . '<p>Halaman yang Anda cari tidak tersedia atau telah dipindahkan.</p>'
            . '<a href="/">Kembali ke Beranda</a></div></body></html>';
    }

    /**
     * Jalankan middleware
     */
    private function runMiddleware(string $middleware): void
    {
        match ($middleware) {
            'auth'    => Auth::requireLogin(),
            'admin'   => Auth::requireAdmin(),
            'student' => Auth::requireStudent(),
            'guest'   => $this->requireGuest(),
            default   => null,
        };
    }

    /**
     * Middleware: hanya untuk user yang belum login
     */
    private function requireGuest(): void
    {
        if (Auth::check()) {
            Auth::redirectByRole();
        }
    }

    /**
     * Jalankan controller/action
     */
    private function runHandler(array|string $handler, array $params): void
    {
        if (is_string($handler)) {
            // Format: "Controller@method"
            [$controllerName, $method] = explode('@', $handler);
        } else {
            // Format: [Controller::class, 'method']
            [$controllerName, $method] = $handler;
        }

        // Jika belum fully qualified, tambahkan namespace
        if (!str_contains($controllerName, '\\')) {
            $controllerName = 'App\\Controllers\\' . $controllerName;
        }

        if (!class_exists($controllerName)) {
            throw new \Exception("Controller not found: {$controllerName}");
        }

        $controller = new $controllerName();

        if (!method_exists($controller, $method)) {
            throw new \Exception("Method not found: {$controllerName}@{$method}");
        }

        call_user_func_array([$controller, $method], $params);
    }
}
