<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/User.php';

/**
 * UserController handles all user-related operations
 */
class UserController {
    private User $model;
    private array $errors = [];

    public function __construct() {
        $this->model = new User();
    }

    /**
     * Display a listing of users
     */
    public function index(): void {
        try {
            $users = $this->model->all();
            include __DIR__ . '/../Views/users/index.php';
        } catch (\PDOException $e) {
            $this->errors[] = "Database error: " . $e->getMessage();
            include __DIR__ . '/../Views/error.php';
        }
    }

    /**
     * Show the form for creating a new user
     */
    public function create(): void {
        include __DIR__ . '/../Views/users/create.php';
    }

    /**
     * Store a newly created user
     */
    public function store(): void {
        try {
            // Validate input
            $this->validateInput($_POST);
            
            if (!empty($this->errors)) {
                $_SESSION['errors'] = $this->errors;
                $_SESSION['old'] = $_POST;
                header("Location: index.php?action=create");
                return;
            }

            // Sanitize input
            $data = $this->sanitizeInput($_POST);
            
            // Handle file upload
            $file = isset($_FILES['photo']) ? $_FILES['photo'] : null;
            
            if ($this->model->create($data, $file)) {
                $_SESSION['success'] = "User created successfully!";
                header("Location: index.php");
            } else {
                throw new \Exception("Failed to create user");
            }
        } catch (\Exception $e) {
            $this->errors[] = "Error: " . $e->getMessage();
            $_SESSION['errors'] = $this->errors;
            header("Location: index.php?action=create");
        }
    }

    /**
     * Show the form for editing a user
     */
    public function edit(int $id): void {
        try {
            $user = $this->model->find($id);
            if (!$user) {
                throw new \Exception("User not found");
            }
            include __DIR__ . '/../Views/users/edit.php';
        } catch (\Exception $e) {
            $this->errors[] = "Error: " . $e->getMessage();
            include __DIR__ . '/../Views/error.php';
        }
    }

    /**
     * Update the specified user
     */
    public function update(int $id): void {
        try {
            // Validate input
            $this->validateInput($_POST);
            
            if (!empty($this->errors)) {
                $_SESSION['errors'] = $this->errors;
                $_SESSION['old'] = $_POST;
                header("Location: index.php?action=edit&id={$id}");
                return;
            }

            // Sanitize input
            $data = $this->sanitizeInput($_POST);
            
            // Handle file upload
            $file = isset($_FILES['photo']) ? $_FILES['photo'] : null;
            
            if ($this->model->update($id, $data, $file)) {
                $_SESSION['success'] = "User updated successfully!";
                header("Location: index.php");
            } else {
                throw new \Exception("Failed to update user");
            }
        } catch (\Exception $e) {
            $this->errors[] = "Error: " . $e->getMessage();
            $_SESSION['errors'] = $this->errors;
            header("Location: index.php?action=edit&id={$id}");
        }
    }

    /**
     * Delete the specified user
     */
    public function delete(int $id): void {
        try {
            if ($this->model->delete($id)) {
                $_SESSION['success'] = "User deleted successfully!";
            } else {
                throw new \Exception("Failed to delete user");
            }
        } catch (\Exception $e) {
            $_SESSION['errors'] = ["Error: " . $e->getMessage()];
        }
        header("Location: index.php");
    }

    /**
     * Validate user input
     */
    private function validateInput(array $data): void {
        if (empty($data['name'])) {
            $this->errors[] = "Name is required";
        } elseif (strlen($data['name']) < 2) {
            $this->errors[] = "Name must be at least 2 characters";
        }

        if (empty($data['email'])) {
            $this->errors[] = "Email is required";
        } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $this->errors[] = "Invalid email format";
        }

        if (isset($_FILES['photo']) && !empty($_FILES['photo']['name'])) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $this->errors[] = "Invalid file type. Allowed types: " . implode(', ', $allowed);
            }
            if ($_FILES['photo']['size'] > 5242880) { // 5MB
                $this->errors[] = "File size too large. Maximum size: 5MB";
            }
        }
    }

    /**
     * Sanitize user input
     */
    private function sanitizeInput(array $data): array {
        return [
            'name' => htmlspecialchars(trim($data['name']), ENT_QUOTES, 'UTF-8'),
            'email' => filter_var(trim($data['email']), FILTER_SANITIZE_EMAIL)
        ];
    }
}
?>