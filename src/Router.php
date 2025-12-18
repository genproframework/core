<?php

declare(strict_types=1);

namespace GenProFramework\Core;

/**
 * Router Class
 * 
 * HTTP request routing
 */
class Router
{
    protected array $routes = [];
    protected string $module = '';
    protected string $action = '';
    protected array $params = [];

    /**
     * Register a GET route
     */
    public function get(string $path, callable|array|string $handler): self
    {
        return $this->addRoute('GET', $path, $handler);
    }

    /**
     * Register a POST route
     */
    public function post(string $path, callable|array|string $handler): self
    {
        return $this->addRoute('POST', $path, $handler);
    }

    /**
     * Add route
     */
    protected function addRoute(string $method, string $path, callable|array|string $handler): self
    {
        $this->routes[$method][$path] = $handler;
        return $this;
    }

    /**
     * Dispatch the current request
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        
        // Remove query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        // Parse module and action from URI
        $this->parseUri($uri);

        // Check for registered routes first
        if (isset($this->routes[$method][$uri])) {
            $this->executeHandler($this->routes[$method][$uri]);
            return;
        }

        // Fallback to module/action routing
        $this->routeToModule();
    }

    /**
     * Parse URI to extract module and action
     */
    protected function parseUri(string $uri): void
    {
        $parts = array_filter(explode('/', trim($uri, '/')));
        
        $this->module = $parts[0] ?? 'home';
        $this->action = $parts[1] ?? 'index';
        $this->params = array_slice($parts, 2);
    }

    /**
     * Route to module controller
     */
    protected function routeToModule(): void
    {
        $controllerClass = ucfirst($this->module) . 'Controller';
        $actionMethod = $this->action;

        if (!class_exists($controllerClass)) {
            $this->notFound("Controller '{$controllerClass}' not found");
            return;
        }

        $controller = new $controllerClass();
        
        if (!method_exists($controller, $actionMethod)) {
            $this->notFound("Action '{$actionMethod}' not found in {$controllerClass}");
            return;
        }

        call_user_func_array([$controller, $actionMethod], $this->params);
    }

    /**
     * Execute route handler
     */
    protected function executeHandler(callable|array|string $handler): void
    {
        if (is_callable($handler)) {
            call_user_func($handler);
        } elseif (is_array($handler)) {
            [$class, $method] = $handler;
            (new $class())->$method();
        } elseif (is_string($handler) && str_contains($handler, '@')) {
            [$class, $method] = explode('@', $handler);
            (new $class())->$method();
        }
    }

    /**
     * Handle 404 not found
     */
    protected function notFound(string $message = 'Not Found'): void
    {
        http_response_code(404);
        echo $message;
    }

    /**
     * Get current module
     */
    public function getModule(): string
    {
        return $this->module;
    }

    /**
     * Get current action
     */
    public function getAction(): string
    {
        return $this->action;
    }
}
