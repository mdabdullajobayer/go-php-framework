<?php

namespace Core\Security;

class CsrfProtection
{
    private string $tokenKey = '_csrf_token';
    
    public function generateToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $_SESSION[$this->tokenKey] = $token;
        return $token;
    }
    
    public function validateToken(string $token): bool
    {
        return isset($_SESSION[$this->tokenKey]) 
            && hash_equals($_SESSION[$this->tokenKey], $token);
    }
}