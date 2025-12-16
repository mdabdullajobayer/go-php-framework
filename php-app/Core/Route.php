<?php
namespace Core;

/**
 * Route - Represents a single route in the application
 */
class Route
{
    private array $methods;
    private string $uri;
    private $action;
    private array $middleware = [];
    private ?string $name = null;
    private array $where = [];

    public function __construct(array $methods, string $uri, $action)
    {
        $this->methods = $methods;
        $this->uri = $uri;
        $this->action = $action;
    }

    /**
     * Add middleware to this route
     */
    public function middleware($middleware): self
    {
        $this->middleware = is_array($middleware) ? $middleware : [$middleware];
        return $this;
    }

    /**
     * Set route name
     */
    public function name(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    /**
     * Add parameter constraints
     */
    public function where(string $param, string $pattern): self
    {
        $this->where[$param] = $pattern;
        return $this;
    }

    /**
     * Check if the given URI matches this route
     */
    public function matches(string $uri): array|false
    {
        $pattern = $this->compilePattern();
        
        if (preg_match($pattern, $uri, $matches)) {
            array_shift($matches); // Remove full match
            return $matches;
        }

        return false;
    }

    /**
     * Compile the route pattern to regex
     */
    private function compilePattern(): string
    {
        $pattern = $this->uri;

        // Replace {param} with regex capture groups
        $pattern = preg_replace_callback('/\{(\w+)\}/', function ($matches) {
            $param = $matches[1];
            
            // Check if there's a custom constraint
            if (isset($this->where[$param])) {
                return '(' . $this->where[$param] . ')';
            }

            // Default: match any non-slash characters
            return '([^/]+)';
        }, $pattern);

        return '#^' . $pattern . '$#';
    }

    /**
     * Get the route action
     */
    public function getAction()
    {
        return $this->action;
    }

    /**
     * Get route middleware
     */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * Get route methods
     */
    public function getMethods(): array
    {
        return $this->methods;
    }

    /**
     * Get route URI
     */
    public function getUri(): string
    {
        return $this->uri;
    }

    /**
     * Get route name
     */
    public function getName(): ?string
    {
        return $this->name;
    }
}
