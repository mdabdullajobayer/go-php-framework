<?php
namespace Core;

/**
 * Router - HTTP Request Router
 * 
 * Features:
 * - Route registration with HTTP methods
 * - Dynamic route parameters
 * - Route groups with prefixes
 * - Middleware assignment per route
 * - Controller action dispatching
 */
class Router
{
    private Container $container;
    private array $routes = [];
    private array $groupStack = [];

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * Register a GET route
     */
    public function get(string $uri, $action): Route
    {
        return $this->addRoute('GET', $uri, $action);
    }

    /**
     * Register a POST route
     */
    public function post(string $uri, $action): Route
    {
        return $this->addRoute('POST', $uri, $action);
    }

    /**
     * Register a PUT route
     */
    public function put(string $uri, $action): Route
    {
        return $this->addRoute('PUT', $uri, $action);
    }

    /**
     * Register a DELETE route
     */
    public function delete(string $uri, $action): Route
    {
        return $this->addRoute('DELETE', $uri, $action);
    }

    /**
     * Register a route for any HTTP method
     */
    public function any(string $uri, $action): Route
    {
        return $this->addRoute(['GET', 'POST', 'PUT', 'DELETE', 'PATCH'], $uri, $action);
    }

    /**
     * Create a route group
     */
    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    /**
     * Add a route to the collection
     */
    private function addRoute($methods, string $uri, $action): Route
    {
        $methods = is_array($methods) ? $methods : [$methods];
        
        // Apply group attributes
        if (!empty($this->groupStack)) {
            $groupAttributes = end($this->groupStack);
            
            if (isset($groupAttributes['prefix'])) {
                $uri = trim($groupAttributes['prefix'], '/') . '/' . trim($uri, '/');
            }
        }

        $uri = '/' . trim($uri, '/');
        
        $route = new Route($methods, $uri, $action);

        foreach ($methods as $method) {
            $this->routes[$method][] = $route;
        }

        return $route;
    }

    /**
     * Dispatch the request to the matching route
     */
    public function dispatch(Request $request): Response
    {
        $method = $request->getMethod();
        $uri = $request->getUri();

        // Find matching route
        if (!isset($this->routes[$method])) {
            throw new Exceptions\NotFoundException("Route not found: {$uri}");
        }

        foreach ($this->routes[$method] as $route) {
            $params = $route->matches($uri);
            
            if ($params !== false) {
                $request->setRouteParams($params);
                
                // Apply route middleware
                return $this->runRouteMiddleware($route, $request);
            }
        }

        throw new Exceptions\NotFoundException("Route not found: {$uri}");
    }

    /**
     * Run route-specific middleware
     */
    private function runRouteMiddleware(Route $route, Request $request): Response
    {
        $middlewares = $route->getMiddleware();

        if (empty($middlewares)) {
            return $this->callAction($route, $request);
        }

        $pipeline = array_reduce(
            array_reverse($middlewares),
            function ($next, $middleware) {
                return function ($request) use ($middleware, $next) {
                    $middlewareInstance = $this->container->make($middleware);
                    return $middlewareInstance->handle($request, $next);
                };
            },
            function ($request) use ($route) {
                return $this->callAction($route, $request);
            }
        );

        return $pipeline($request);
    }

    /**
     * Call the route action (controller method or closure)
     */
    private function callAction(Route $route, Request $request): Response
    {
        $action = $route->getAction();

        // If action is a closure
        if ($action instanceof \Closure) {
            $result = $action($request);
            return $this->toResponse($result);
        }

        // If action is "Controller@method" string
        if (is_string($action) && strpos($action, '@') !== false) {
            [$controller, $method] = explode('@', $action);
            
            // Resolve controller from container
            $controllerInstance = $this->container->make($controller);
            
            if (!method_exists($controllerInstance, $method)) {
                throw new \Exception("Method {$method} not found in {$controller}");
            }

            // Call controller method
            $result = $controllerInstance->$method($request);
            return $this->toResponse($result);
        }

        // If action is array [Controller::class, 'method']
        if (is_array($action) && count($action) === 2) {
            [$controller, $method] = $action;
            $controllerInstance = $this->container->make($controller);
            
            $result = $controllerInstance->$method($request);
            return $this->toResponse($result);
        }

        throw new \Exception("Invalid route action");
    }

    /**
     * Convert various return types to Response
     */
    private function toResponse($result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result)) {
            return new Response($result);
        }

        if (is_string($result)) {
            return new Response(['data' => $result]);
        }

        return new Response(['data' => $result]);
    }

    /**
     * Get all registered routes
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }
}
