<?php
namespace Core\Middleware;

use Core\Request;
use Core\Response;

/**
 * Middleware Interface
 * 
 * All middleware must implement this interface
 */
interface MiddlewareInterface
{
    /**
     * Handle the request
     * 
     * @param Request $request The incoming request
     * @param callable $next The next middleware in the pipeline
     * @return Response
     */
    public function handle(Request $request, callable $next): Response;
}
