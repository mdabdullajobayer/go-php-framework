<?php

namespace Core\Security;

class RateLimiter
{
    private array $requests = [];
    private int $maxRequests = 60; // per minute
    
    public function isAllowed(string $ip): bool
    {
        $now = time();
        $this->requests[$ip] = array_filter(
            $this->requests[$ip] ?? [],
            fn($time) => $time > $now - 60
        );
        
        if (count($this->requests[$ip]) >= $this->maxRequests) {
            return false;
        }
        
        $this->requests[$ip][] = $now;
        return true;
    }
}