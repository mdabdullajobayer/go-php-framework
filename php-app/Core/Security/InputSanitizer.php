<?php

namespace Core\Security;

class InputSanitizer
{
    public static function sanitize(mixed $data): mixed
    {
        if (is_array($data)) {
            return array_map([self::class, 'sanitize'], $data);
        }
        
        if (is_string($data)) {
            // XSS protection
            return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        }
        
        return $data;
    }
    
    public static function sanitizeSQL(string $input): string
    {
        return addslashes($input);
    }
}