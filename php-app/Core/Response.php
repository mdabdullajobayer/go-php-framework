<?php
namespace Core;

/**
 * Response - HTTP Response Abstraction
 * 
 * Encapsulates response data:
 * - JSON data
 * - Status code
 * - Headers
 */
class Response
{
    private array $data;
    private int $statusCode;
    private array $headers = [];

    public function __construct(array $data = [], int $statusCode = 200, array $headers = [])
    {
        $this->data = $data;
        $this->statusCode = $statusCode;
        $this->headers = $headers;
    }

    /**
     * Get response data
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * Set response data
     */
    public function setData(array $data): self
    {
        $this->data = $data;
        return $this;
    }

    /**
     * Get status code
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Set status code
     */
    public function setStatusCode(int $statusCode): self
    {
        $this->statusCode = $statusCode;
        return $this;
    }

    /**
     * Get headers
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Set a header
     */
    public function setHeader(string $key, string $value): self
    {
        $this->headers[$key] = $value;
        return $this;
    }

    /**
     * Add data to the response
     */
    public function with(string $key, $value): self
    {
        $this->data[$key] = $value;
        return $this;
    }

    /**
     * Convert to array for JSON encoding
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * Convert to JSON string
     */
    public function toJson(): string
    {
        return json_encode($this->data);
    }

    /**
     * Convert response to Go Engine format
     */
    public function toGoEngineFormat(): array
    {
        return [
            'status' => $this->statusCode >= 200 && $this->statusCode < 300 ? 'ok' : 'error',
            'result' => $this->data,
            'message' => $this->data['message'] ?? ''
        ];
    }

    /**
     * Create a success response
     */
    public static function success($data = [], string $message = 'Success'): self
    {
        return new self([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
    }

    /**
     * Create an error response
     */
    public static function error(string $message, int $statusCode = 400, array $errors = []): self
    {
        return new self([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], $statusCode);
    }

    /**
     * Create a not found response
     */
    public static function notFound(string $message = 'Resource not found'): self
    {
        return new self([
            'success' => false,
            'message' => $message
        ], 404);
    }

    /**
     * Create a validation error response
     */
    public static function validationError(array $errors): self
    {
        return new self([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => $errors
        ], 422);
    }
}
