<?php

namespace Core\Logger;

class PerformanceMonitor
{
    private float $startTime;
    private float $startMemory;
    
    public function start(): void
    {
        $this->startTime = microtime(true);
        $this->startMemory = memory_get_usage();
    }
    
    public function end(): array
    {
        return [
            'execution_time' => round((microtime(true) - $this->startTime) * 1000, 2) . 'ms',
            'memory_used' => round((memory_get_usage() - $this->startMemory) / 1024 / 1024, 2) . 'MB',
            'peak_memory' => round(memory_get_peak_usage() / 1024 / 1024, 2) . 'MB'
        ];
    }
}