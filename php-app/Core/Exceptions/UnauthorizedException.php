<?php
namespace Core\Exceptions;

class UnauthorizedException extends BaseException
{
    public function __construct(string $message = "Unauthorized", array $context = [])
    {
        parent::__construct($message, 401, $context);
    }
}
