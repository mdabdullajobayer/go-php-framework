<?php
namespace Core;

/**
 * Application - The Heart of the Framework
 * 
 * Responsibilities:
 * - Bootstrap the framework (DI Container, Router, Config)
 * - Handle incoming requests through middleware pipeline
 * - Dispatch routes to controllers
 * - Return structured responses
 */
class Application
{
    private Container $container;
    private Router $router;
    private array $middleware = [];
    private array $config = [];
    private static ?Application $instance = null;

    public function __construct()
    {
        $this->container = new Container();
        $this->router = new Router($this->container);
        
        // Register core services in the container
        $this->registerCoreServices();
    }

    public static function getInstance(): Application
    {
        if (self::$instance === null) {
            self::$instance = new Application();
        }
        return self::$instance;
    }

    /**
     * Register core framework services
     */
    private function registerCoreServices(): void
    {
        // Register the container itself
        $this->container->singleton(Container::class, fn() => $this->container);
        
        // Register the router
        $this->container->singleton(Router::class, fn() => $this->router);
        
        // Register config as a singleton
        $this->container->singleton('config', fn() => $this->config);
    }

    /**
     * Set configuration
     */
    public function setConfig(array $config): void
    {
        $this->config = array_merge($this->config, $config);
    }

    /**
     * Get configuration value
     */
    public function config(string $key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }

    /**
     * Get the DI container
     */
    public function getContainer(): Container
    {
        return $this->container;
    }

    /**
     * Get the router instance
     */
    public function getRouter(): Router
    {
        return $this->router;
    }

    /**
     * Register a middleware
     */
    public function addMiddleware(string $middlewareClass): void
    {
        $this->middleware[] = $middlewareClass;
    }

    /**
     * Handle incoming request
     */
    public function handle(Request $request): Response
    {
        try {
            // Build middleware pipeline
            $pipeline = array_reduce(
                array_reverse($this->middleware),
                function ($next, $middleware) {
                    return function ($request) use ($middleware, $next) {
                        $middlewareInstance = $this->container->make($middleware);
                        return $middlewareInstance->handle($request, $next);
                    };
                },
                function ($request) {
                    // Final handler: route dispatching
                    return $this->router->dispatch($request);
                }
            );

            // Execute the pipeline
            return $pipeline($request);

        } catch (\Throwable $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Reset application state between requests
     */
    public function reset(): void
    {
        // Reset any stateful components
        // This is crucial for the persistent worker model
    }

    /**
     * Handle exceptions and convert to Response
     */
    private function handleException(\Throwable $e): Response
    {
        $statusCode = 500;
        $message = $e->getMessage();

        // Handle specific exception types
        if ($e instanceof \Core\Exceptions\NotFoundException) {
            $statusCode = 404;
        } elseif ($e instanceof \Core\Exceptions\ValidationException) {
            $statusCode = 422;
        } elseif ($e instanceof \Core\Exceptions\UnauthorizedException) {
            $statusCode = 401;
        }

        return new Response([
            'error' => true,
            'message' => $message,
            'trace' => $this->config('debug', false) ? $e->getTraceAsString() : null
        ], $statusCode);
    }

    /**
     * Load routes from a file
     */
    public function loadRoutes(string $routesFile): void
    {
        if (!file_exists($routesFile)) {
            throw new \Exception("Routes file not found: {$routesFile}");
        }

        // Pass the router to the routes file
        $router = $this->router;
        require $routesFile;
    }
}
