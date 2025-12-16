<?php
namespace Core\Middleware;

use Core\Request;
use Core\Response;

/**
 * CorsMiddleware - Handle CORS headers
 */
class CorsMiddleware implements MiddlewareInterface
{
    private array $config;

    public function __construct(array $config = [])
    {
        $this->config = array_merge([
            'allowed_origins' => ['*'],
            'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'OPTIONS'],
            'allowed_headers' => ['Content-Type', 'Authorization'],
            'max_age' => 86400
        ], $config);
    }

    public function handle(Request $request, callable $next): Response
    {
        // Handle preflight OPTIONS request
        if ($request->getMethod() === 'OPTIONS') {
            return $this->preflightResponse();
        }

        $response = $next($request);

        // Add CORS headers to the response
        $response->setHeader('Access-Control-Allow-Origin', implode(', ', $this->config['allowed_origins']));
        $response->setHeader('Access-Control-Allow-Methods', implode(', ', $this->config['allowed_methods']));
        $response->setHeader('Access-Control-Allow-Headers', implode(', ', $this->config['allowed_headers']));

        return $response;
    }

    private function preflightResponse(): Response
    {
        return (new Response([], 200))
            ->setHeader('Access-Control-Allow-Origin', implode(', ', $this->config['allowed_origins']))
            ->setHeader('Access-Control-Allow-Methods', implode(', ', $this->config['allowed_methods']))
            ->setHeader('Access-Control-Allow-Headers', implode(', ', $this->config['allowed_headers']))
            ->setHeader('Access-Control-Max-Age', (string) $this->config['max_age']);
    }
}
