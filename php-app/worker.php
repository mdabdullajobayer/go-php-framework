<?php
/**
 * worker.php - PHP Framework Entry Point for Go Engine
 * 
 * This is the persistent PHP worker that communicates with the Go Engine.
 * It receives task data via STDIN, processes it through the framework,
 * and returns results via STDOUT.
 */

// Load the framework
require_once __DIR__ . '/bootstrap.php';

use Core\Application;
use Core\Request;
use Core\Database\Database;

// Initialize the application
$app = Application::getInstance();

// Load configuration
$config = require __DIR__ . '/config.php';
$app->setConfig($config);

// Configure database (if needed)
if (isset($config['database'])) {
    Database::getInstance()->configure($config['database']);
}

// Register global middleware (optional)
// $app->addMiddleware(\Core\Middleware\LoggingMiddleware::class);
// $app->addMiddleware(\Core\Middleware\CorsMiddleware::class);

// Load routes
$app->loadRoutes(__DIR__ . '/routes.php');

/**
 * Reset application state between requests
 * Critical for persistent worker model to avoid memory leaks and state pollution
 */
function resetState() {
    // Clear any global state
    // Database connections are reused (connection pooling)
    // but you can close them if needed:
    // Database::getInstance()->closeAll();
    
    // Reset PHP's internal state
    gc_collect_cycles();
}

/**
 * Main worker loop - continuously processes tasks from Go Engine
 */
while (true) {
    // Read task data from STDIN (sent by Go Engine)
    $input = stream_get_contents(STDIN);
    
    // Graceful shutdown: if input is empty, Go Engine has closed
    if (empty(trim($input))) {
        exit(0);
    }

    $response = ['status' => 'error', 'message' => 'Internal worker error', 'result' => []];
    
    try {
        // Parse incoming JSON
        $taskData = json_decode($input, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON input: " . json_last_error_msg());
        }
        
        // Reset state before processing
        resetState();
        
        // Create Request from task data
        $request = Request::fromTaskData($taskData);
        
        // Handle the request through the framework
        $frameworkResponse = $app->handle($request);
        
        // Convert Response to Go Engine format
        $response = $frameworkResponse->toGoEngineFormat();

    } catch (\Core\Exceptions\ValidationException $e) {
        // Handle validation errors
        $response = [
            'status' => 'error',
            'message' => $e->getMessage(),
            'result' => ['errors' => $e->getErrors()]
        ];
    } catch (\Throwable $e) {
        // Handle all other errors
        $response = [
            'status' => 'error',
            'message' => "PHP Error: " . $e->getMessage(),
            'result' => [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $config['debug'] ? $e->getTraceAsString() : null
            ]
        ];
    }

    // Send response back to Go Engine via STDOUT
    echo json_encode($response) . "\n";
    flush();
}