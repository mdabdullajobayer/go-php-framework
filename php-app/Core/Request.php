<?php
namespace Core;

/**
 * Request - HTTP Request Abstraction
 * 
 * Encapsulates all incoming request data:
 * - Route information
 * - Query parameters
 * - Request body (JSON)
 * - Headers
 * - Metadata from Go Engine
 */
class Request
{
    private string $route;
    private string $method;
    private array $query = [];
    private array $body = [];
    private array $headers = [];
    private array $metadata = [];
    private array $routeParams = [];

    public function __construct(string $route, array $data = [], array $metadata = [])
    {
        $this->route = $route;
        $this->metadata = $metadata;
        
        // Parse method from route or default to GET
        $this->method = $data['method'] ?? 'GET';
        
        // Parse query parameters
        $this->query = $data['query'] ?? [];
        
        // Parse request body
        $this->body = $data['body'] ?? [];
        
        // Parse headers
        $this->headers = $data['headers'] ?? [];
    }

    /**
     * Get the request route/path
     */
    public function getRoute(): string
    {
        return $this->route;
    }

    /**
     * Get the request URI (alias for getRoute)
     */
    public function getUri(): string
    {
        return $this->route;
    }

    /**
     * Get the HTTP method
     */
    public function getMethod(): string
    {
        return strtoupper($this->method);
    }

    /**
     * Get query parameter
     */
    public function query(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->query;
        }

        return $this->query[$key] ?? $default;
    }

    /**
     * Get request body parameter
     */
    public function input(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->body;
        }

        // Support dot notation for nested keys
        if (strpos($key, '.') !== false) {
            return $this->getNestedValue($this->body, $key, $default);
        }

        return $this->body[$key] ?? $default;
    }

    /**
     * Get header value
     */
    public function header(string $key, $default = null)
    {
        $key = strtolower($key);
        return $this->headers[$key] ?? $default;
    }

    /**
     * Get all request data (query + body)
     */
    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    /**
     * Check if request has a specific key
     */
    public function has(string $key): bool
    {
        return isset($this->body[$key]) || isset($this->query[$key]);
    }

    /**
     * Get only specific keys from request
     */
    public function only(array $keys): array
    {
        $data = $this->all();
        return array_intersect_key($data, array_flip($keys));
    }

    /**
     * Get all keys except specified ones
     */
    public function except(array $keys): array
    {
        $data = $this->all();
        return array_diff_key($data, array_flip($keys));
    }

    /**
     * Get metadata from Go Engine
     */
    public function metadata(?string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->metadata;
        }

        return $this->metadata[$key] ?? $default;
    }

    /**
     * Set route parameters (from router)
     */
    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    /**
     * Get route parameter
     */
    public function param(string $key, $default = null)
    {
        return $this->routeParams[$key] ?? $default;
    }

    /**
     * Get all route parameters
     */
    public function params(): array
    {
        return $this->routeParams;
    }

    /**
     * Check if request is GET
     */
    public function isGet(): bool
    {
        return $this->getMethod() === 'GET';
    }

    /**
     * Check if request is POST
     */
    public function isPost(): bool
    {
        return $this->getMethod() === 'POST';
    }

    /**
     * Get nested array value using dot notation
     */
    private function getNestedValue(array $array, string $key, $default = null)
    {
        $keys = explode('.', $key);
        
        foreach ($keys as $segment) {
            if (is_array($array) && array_key_exists($segment, $array)) {
                $array = $array[$segment];
            } else {
                return $default;
            }
        }

        return $array;
    }

    /**
     * Create Request from Go Engine task data
     */
    public static function fromTaskData(array $taskData): self
    {
        $route = $taskData['route'] ?? '/';
        $data = $taskData['data'] ?? [];
        $metadata = $taskData['metadata'] ?? [];

        return new self($route, $data, $metadata);
    }
}
