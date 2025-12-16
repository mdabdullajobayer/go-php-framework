<?php
namespace Core\Middleware;

use Core\Request;
use Core\Response;

/**
 * LoggingMiddleware - Logs all incoming requests
 */
class LoggingMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $startTime = microtime(true);
        
        error_log(sprintf(
            "[%s] %s %s",
            date('Y-m-d H:i:s'),
            $request->getMethod(),
            $request->getUri()
        ));

        $response = $next($request);

        $duration = round((microtime(true) - $startTime) * 1000, 2);
        
        error_log(sprintf(
            "[%s] Completed in %sms with status %d",
            date('Y-m-d H:i:s'),
            $duration,
            $response->getStatusCode()
        ));

        return $response;
    }
}
