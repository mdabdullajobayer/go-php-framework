<?php
namespace Core\Exceptions;

class NotFoundException extends BaseException
{
    public function __construct(string $message = "Resource not found", array $context = [])
    {
        parent::__construct($message, 404, $context);
    }
}
