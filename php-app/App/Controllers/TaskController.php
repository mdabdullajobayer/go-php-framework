<?php
namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * TaskController - Handles parallel task demonstration
 * This works with the Go Engine's parallel fan-out feature
 */
class TaskController extends Controller
{
    /**
     * Handle heavy parallel tasks
     */
    public function heavyParallel(Request $request): Response
    {
        $taskId = $request->input('task_id', 'unknown');
        $delay = rand(1, 3);

        // Simulate heavy computation
        sleep($delay);

        return $this->success([
            'task_id' => $taskId,
            'route' => $request->getRoute(),
            'processed_by_pid' => getmypid(),
            'delay_seconds' => $delay,
            'timestamp' => microtime(true),
            'message' => "Task {$taskId} completed"
        ]);
    }

    /**
     * Handle slow single task
     */
    public function slowSingle(Request $request): Response
    {
        // Simulate slow operation (but within timeout)
        sleep(3);

        return $this->success([
            'route' => $request->getRoute(),
            'processed_by_pid' => getmypid(),
            'delay_seconds' => 3,
            'timestamp' => microtime(true),
            'message' => 'Slow task completed successfully'
        ]);
    }

    /**
     * Handle individual parallel subtask
     */
    public function parallelSubtask(Request $request): Response
    {
        $taskId = $request->param('taskId');
        $delay = rand(1, 2);

        sleep($delay);

        return $this->json([
            "task_{$taskId}_result" => [
                'completed' => true,
                'duration' => $delay,
                'pid' => getmypid(),
                'timestamp' => microtime(true)
            ]
        ]);
    }
}
