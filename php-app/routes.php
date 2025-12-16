<?php

use Core\Router;
use App\Controllers\HomeController;
use App\Controllers\UserController;
use App\Controllers\TaskController;

/**
 * Application Routes
 * 
 * Define all application routes here
 * The $router variable is passed from Application::loadRoutes()
 */

// Home routes
$router->get('/', [HomeController::class, 'index']);
$router->get('/health', [HomeController::class, 'health']);
$router->any('/echo', [HomeController::class, 'echo']);

// User CRUD routes
$router->get('/users', [UserController::class, 'index']);
$router->get('/users/{id}', [UserController::class, 'show'])->where('id', '[0-9]+');
$router->post('/users', [UserController::class, 'store']);
$router->put('/users/{id}', [UserController::class, 'update'])->where('id', '[0-9]+');
$router->delete('/users/{id}', [UserController::class, 'destroy'])->where('id', '[0-9]+');

// Task routes (for Go Engine parallel execution demo)
$router->post('/heavy/parallel', [TaskController::class, 'heavyParallel']);
$router->get('/slow/single', [TaskController::class, 'slowSingle']);
$router->any('/heavy/parallel/task/{taskId}', [TaskController::class, 'parallelSubtask']);

// API group example with prefix
$router->group(['prefix' => '/api/v1'], function (Router $router) {
    $router->get('/status', function ($request) {
        return new \Core\Response([
            'api_version' => '1.0',
            'status' => 'operational'
        ]);
    });
});

// Example with middleware (uncomment to use)
// $router->get('/protected', [UserController::class, 'index'])
//        ->middleware(\Core\Middleware\AuthMiddleware::class);
