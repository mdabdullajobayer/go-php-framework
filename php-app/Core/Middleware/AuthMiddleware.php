<?php
namespace Core\Middleware;

use Core\Request;
use Core\Response;
use Core\Exceptions\UnauthorizedException;

/**
 * AuthMiddleware - Simple token-based authentication
 */
class AuthMiddleware implements MiddlewareInterface
{
    private array $validTokens;

    public function __construct(array $validTokens = [])
    {
        $this->validTokens = $validTokens ?: ['test-token-123', 'admin-token-456'];
    }

    public function handle(Request $request, callable $next): Response
    {
        $token = $request->header('Authorization');

        // Remove "Bearer " prefix if present
        if ($token && strpos($token, 'Bearer ') === 0) {
            $token = substr($token, 7);
        }

        if (!$token || !in_array($token, $this->validTokens, true)) {
            throw new UnauthorizedException('Invalid or missing authentication token');
        }

        return $next($request);
    }
}
