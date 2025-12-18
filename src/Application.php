<?php

declare(strict_types=1);

namespace GenProFramework\Core;

/**
 * Application Class
 * 
 * Main application bootstrap and runtime
 */
class Application
{
    protected static ?self $instance = null;
    protected array $config = [];
    protected ?Router $router = null;

    /**
     * Get application instance (singleton)
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    public function __construct()
    {
        self::$instance = $this;
    }

    /**
     * Set configuration
     */
    public function setConfig(array $config): self
    {
        $this->config = array_merge($this->config, $config);
        return $this;
    }

    /**
     * Get configuration value
     */
    public function getConfig(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    /**
     * Get router instance
     */
    public function getRouter(): Router
    {
        if ($this->router === null) {
            $this->router = new Router();
        }
        return $this->router;
    }

    /**
     * Run the application
     */
    public function run(): void
    {
        // Start session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Route the request
        $this->getRouter()->dispatch();
    }

    /**
     * Get base path
     */
    public function basePath(string $path = ''): string
    {
        $base = defined('GP_APPROOT') ? GP_APPROOT : dirname(__DIR__, 2);
        return $base . ($path ? DIRECTORY_SEPARATOR . ltrim($path, '/\\') : '');
    }

    /**
     * Get public path
     */
    public function publicPath(string $path = ''): string
    {
        return $this->basePath('public_html' . ($path ? '/' . ltrim($path, '/') : ''));
    }
}
