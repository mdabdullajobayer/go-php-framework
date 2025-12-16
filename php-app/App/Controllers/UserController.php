<?php
namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * UserController - Example CRUD controller
 */
class UserController extends Controller
{
    /**
     * List all users (mock data)
     */
    public function index(Request $request): Response
    {
        $users = [
            ['id' => 1, 'name' => 'John Doe', 'email' => 'john@example.com'],
            ['id' => 2, 'name' => 'Jane Smith', 'email' => 'jane@example.com'],
            ['id' => 3, 'name' => 'Bob Wilson', 'email' => 'bob@example.com'],
        ];

        return $this->success($users, 'Users retrieved successfully');
    }

    /**
     * Get a single user by ID
     */
    public function show(Request $request): Response
    {
        $id = $request->param('id');

        // Mock user data
        $user = [
            'id' => $id,
            'name' => 'User ' . $id,
            'email' => "user{$id}@example.com",
            'created_at' => date('Y-m-d H:i:s')
        ];

        return $this->success($user, 'User retrieved successfully');
    }

    /**
     * Create a new user
     */
    public function store(Request $request): Response
    {
        // Validate input
        $validated = $this->validate($request, [
            'name' => 'required|string|min:3|max:50',
            'email' => 'required|email',
            'age' => 'numeric|min:18|max:100'
        ]);

        // Mock user creation
        $user = [
            'id' => rand(1000, 9999),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'age' => $validated['age'] ?? null,
            'created_at' => date('Y-m-d H:i:s')
        ];

        return $this->json($user, 201);
    }

    /**
     * Update a user
     */
    public function update(Request $request): Response
    {
        $id = $request->param('id');

        // Validate input
        $validated = $this->validate($request, [
            'name' => 'string|min:3|max:50',
            'email' => 'email',
            'age' => 'numeric|min:18|max:100'
        ]);

        // Mock user update
        $user = [
            'id' => $id,
            'name' => $validated['name'] ?? 'User ' . $id,
            'email' => $validated['email'] ?? "user{$id}@example.com",
            'age' => $validated['age'] ?? null,
            'updated_at' => date('Y-m-d H:i:s')
        ];

        return $this->success($user, 'User updated successfully');
    }

    /**
     * Delete a user
     */
    public function destroy(Request $request): Response
    {
        $id = $request->param('id');

        return $this->success([
            'id' => $id,
            'deleted' => true
        ], 'User deleted successfully');
    }
}
