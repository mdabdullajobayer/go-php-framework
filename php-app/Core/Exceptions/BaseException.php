<?php
namespace Core\Exceptions;

/**
 * Base Exception for the framework
 */
class BaseException extends \Exception
{
    protected array $context = [];

    public function __construct(string $message = "", int $code = 0, array $context = [])
    {
        parent::__construct($message, $code);
        $this->context = $context;
    }

    public function getContext(): array
    {
        return $this->context;
    }
}
