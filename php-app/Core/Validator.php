<?php
namespace Core;

/**
 * Validator - Input validation
 * 
 * Features:
 * - Common validation rules (required, email, min, max, etc.)
 * - Custom error messages
 * - Nested field validation
 */
class Validator
{
    private array $data;
    private array $rules;
    private array $errors = [];
    private array $validated = [];

    public function __construct(array $data, array $rules)
    {
        $this->data = $data;
        $this->rules = $rules;
        $this->validate();
    }

    /**
     * Perform validation
     */
    private function validate(): void
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $this->data[$field] ?? null;

            foreach ($rules as $rule) {
                $this->applyRule($field, $value, $rule);
            }

            // If field passed all validations, add to validated data
            if (!isset($this->errors[$field]) && isset($this->data[$field])) {
                $this->validated[$field] = $this->data[$field];
            }
        }
    }

    /**
     * Apply a single validation rule
     */
    private function applyRule(string $field, $value, string $rule): void
    {
        // Parse rule and parameters (e.g., "min:5" -> rule: "min", params: ["5"])
        $parts = explode(':', $rule);
        $ruleName = $parts[0];
        $params = isset($parts[1]) ? explode(',', $parts[1]) : [];

        $method = 'validate' . ucfirst($ruleName);

        if (!method_exists($this, $method)) {
            throw new \Exception("Validation rule '{$ruleName}' not found");
        }

        $passes = $this->$method($value, $params, $field);

        if (!$passes) {
            $this->addError($field, $this->getErrorMessage($field, $ruleName, $params));
        }
    }

    /**
     * Validation rule: required
     */
    private function validateRequired($value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        if (is_array($value) && empty($value)) {
            return false;
        }

        return true;
    }

    /**
     * Validation rule: email
     */
    private function validateEmail($value): bool
    {
        if ($value === null || $value === '') {
            return true; // Use 'required' to check for presence
        }

        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Validation rule: min
     */
    private function validateMin($value, array $params): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        $min = (int) $params[0];

        if (is_numeric($value)) {
            return $value >= $min;
        }

        if (is_string($value)) {
            return mb_strlen($value) >= $min;
        }

        if (is_array($value)) {
            return count($value) >= $min;
        }

        return false;
    }

    /**
     * Validation rule: max
     */
    private function validateMax($value, array $params): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        $max = (int) $params[0];

        if (is_numeric($value)) {
            return $value <= $max;
        }

        if (is_string($value)) {
            return mb_strlen($value) <= $max;
        }

        if (is_array($value)) {
            return count($value) <= $max;
        }

        return false;
    }

    /**
     * Validation rule: numeric
     */
    private function validateNumeric($value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        return is_numeric($value);
    }

    /**
     * Validation rule: integer
     */
    private function validateInteger($value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        return filter_var($value, FILTER_VALIDATE_INT) !== false;
    }

    /**
     * Validation rule: string
     */
    private function validateString($value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        return is_string($value);
    }

    /**
     * Validation rule: array
     */
    private function validateArray($value): bool
    {
        if ($value === null) {
            return true;
        }

        return is_array($value);
    }

    /**
     * Validation rule: in (value must be in a list)
     */
    private function validateIn($value, array $params): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        return in_array($value, $params, true);
    }

    /**
     * Validation rule: url
     */
    private function validateUrl($value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        return filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Validation rule: regex
     */
    private function validateRegex($value, array $params): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        $pattern = $params[0];
        return preg_match($pattern, $value) === 1;
    }

    /**
     * Validation rule: same (field must match another field)
     */
    private function validateSame($value, array $params, string $field): bool
    {
        $otherField = $params[0];
        $otherValue = $this->data[$otherField] ?? null;

        return $value === $otherValue;
    }

    /**
     * Validation rule: different (field must be different from another field)
     */
    private function validateDifferent($value, array $params, string $field): bool
    {
        $otherField = $params[0];
        $otherValue = $this->data[$otherField] ?? null;

        return $value !== $otherValue;
    }

    /**
     * Add an error message
     */
    private function addError(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = [];
        }

        $this->errors[$field][] = $message;
    }

    /**
     * Get error message for a rule
     */
    private function getErrorMessage(string $field, string $rule, array $params): string
    {
        $messages = [
            'required' => "The {$field} field is required.",
            'email' => "The {$field} must be a valid email address.",
            'min' => "The {$field} must be at least {$params[0]}.",
            'max' => "The {$field} must not exceed {$params[0]}.",
            'numeric' => "The {$field} must be a number.",
            'integer' => "The {$field} must be an integer.",
            'string' => "The {$field} must be a string.",
            'array' => "The {$field} must be an array.",
            'in' => "The {$field} must be one of: " . implode(', ', $params) . ".",
            'url' => "The {$field} must be a valid URL.",
            'regex' => "The {$field} format is invalid.",
            'same' => "The {$field} must match {$params[0]}.",
            'different' => "The {$field} must be different from {$params[0]}.",
        ];

        return $messages[$rule] ?? "The {$field} is invalid.";
    }

    /**
     * Check if validation passed
     */
    public function passes(): bool
    {
        return empty($this->errors);
    }

    /**
     * Check if validation failed
     */
    public function fails(): bool
    {
        return !$this->passes();
    }

    /**
     * Get all errors
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Get validated data
     */
    public function validated(): array
    {
        return $this->validated;
    }
}
