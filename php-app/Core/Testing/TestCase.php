<?php

namespace Core\Testing;

abstract class TestCase
{
    protected function setUp(): void
    {
        // Setup before each test
    }
    
    protected function tearDown(): void
    {
        // Cleanup after each test
    }
    
    protected function assertEquals($expected, $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new \Exception($message ?: "Expected $expected, got $actual");
        }
    }
    
    protected function assertTrue($condition, string $message = ''): void
    {
        if (!$condition) {
            throw new \Exception($message ?: "Assertion failed");
        }
    }
    
    protected function assertFalse($condition, string $message = ''): void
    {
        if ($condition) {
            throw new \Exception($message ?: "Assertion failed");
        }
    }
}