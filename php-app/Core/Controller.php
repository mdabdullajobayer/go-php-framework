<?php
namespace Core;

/**
 * Controller - Base controller class
 * 
 * Provides common functionality for all controllers:
 * - Access to request
 * - JSON response helpers
 * - Validation helpers
 */
abstract class Controller
{
    protected Container $container;

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * Return a JSON response
     */
    protected function json(array $data, int $statusCode = 200): Response
    {
        return new Response($data, $statusCode);
    }

    /**
     * Return a success response
     */
    protected function success($data, string $message = 'Success'): Response
    {
        return new Response([
            'success' => true,
            'message' => $message,
            'data' => $data
        ]);
    }

    /**
     * Return an error response
     */
    protected function error(string $message, int $statusCode = 400): Response
    {
        return new Response([
            'success' => false,
            'message' => $message
        ], $statusCode);
    }

    /**
     * Validate request data
     */
    protected function validate(Request $request, array $rules): array
    {
        $validator = new Validator($request->all(), $rules);
        
        if (!$validator->passes()) {
            throw new Exceptions\ValidationException(
                'Validation failed',
                $validator->errors()
            );
        }

        return $validator->validated();
    }

    /**
     * Get a service from the container
     */
    protected function service(string $abstract)
    {
        return $this->container->make($abstract);
    }
}
