<?php
namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * HomeController - Example controller for basic routes
 */
class HomeController extends Controller
{
    /**
     * Welcome endpoint
     */
    public function index(Request $request): Response
    {
        return $this->success([
            'message' => 'Welcome to PHP Framework on Go Engine!',
            'version' => '1.0.0',
            'features' => [
                'Router with dynamic parameters',
                'Middleware pipeline',
                'Dependency injection',
                'Database query builder',
                'Input validation',
                'Request/Response abstraction'
            ]
        ]);
    }

    /**
     * Echo endpoint - returns request data
     */
    public function echo(Request $request): Response
    {
        return $this->success([
            'route' => $request->getRoute(),
            'method' => $request->getMethod(),
            'query' => $request->query(),
            'body' => $request->input(),
            'metadata' => $request->metadata(),
        ], 'Request echoed successfully');
    }

    /**
     * Health check endpoint
     */
    public function health(Request $request): Response
    {
        return $this->json([
            'status' => 'healthy',
            'timestamp' => microtime(true),
            'pid' => getmypid()
        ]);
    }
}
