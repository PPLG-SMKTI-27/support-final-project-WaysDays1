<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/Database.php';

/**
 * User Model handles all database operations for users
 */
class User {
    private \PDO $conn;
    private string $table = "users";
    private string $uploadPath;

    public function __construct() {
        $db = new Database();
        $this->conn = $db->connect();
        $this->uploadPath = __DIR__ . '/../../public/uploads/';
    }

    /**
     * Get all users
     */
    public function all(): array {
        $stmt = $this->conn->query("SELECT * FROM {$this->table} ORDER BY id DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Find a specific user by ID
     */
    public function find(int $id): ?array {
        $stmt = $this->conn->prepare("SELECT * FROM {$this->table} WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Create a new user
     */
    public function create(array $data, ?array $file = null): bool {
        try {
            $photo = $this->handleFileUpload($file);
            
            $stmt = $this->conn->prepare(
                "INSERT INTO {$this->table} (name, email, photo) VALUES (?, ?, ?)"
            );
            return $stmt->execute([$data['name'], $data['email'], $photo]);
        } catch (\Exception $e) {
            // If something goes wrong, delete the uploaded file
            if (isset($photo) && file_exists($this->uploadPath . $photo)) {
                unlink($this->uploadPath . $photo);
            }
            throw $e;
        }
    }

    /**
     * Update an existing user
     */
    public function update(int $id, array $data, ?array $file = null): bool {
        try {
            $currentUser = $this->find($id);
            if (!$currentUser) {
                throw new \Exception("User not found");
            }

            // Handle file upload if new file is provided
            $photo = $this->handleFileUpload($file);
            
            $stmt = $this->conn->prepare(
                "UPDATE {$this->table} SET name = ?, email = ?" . 
                ($photo ? ", photo = ?" : "") . 
                " WHERE id = ?"
            );

            $params = [$data['name'], $data['email']];
            if ($photo) {
                $params[] = $photo;
                // Delete old photo if exists
                if ($currentUser['photo'] && file_exists($this->uploadPath . $currentUser['photo'])) {
                    unlink($this->uploadPath . $currentUser['photo']);
                }
            }
            $params[] = $id;

            return $stmt->execute($params);
        } catch (\Exception $e) {
            // If something goes wrong, delete the newly uploaded file
            if (isset($photo) && file_exists($this->uploadPath . $photo)) {
                unlink($this->uploadPath . $photo);
            }
            throw $e;
        }
    }

    /**
     * Delete a user
     */
    public function delete(int $id): bool {
        try {
            // Get user photo before deletion
            $user = $this->find($id);
            if (!$user) {
                throw new \Exception("User not found");
            }

            $stmt = $this->conn->prepare("DELETE FROM {$this->table} WHERE id = ?");
            $result = $stmt->execute([$id]);

            // Delete photo file if exists
            if ($result && $user['photo'] && file_exists($this->uploadPath . $user['photo'])) {
                unlink($this->uploadPath . $user['photo']);
            }

            return $result;
        } catch (\Exception $e) {
            throw $e;
        }
    }

    /**
     * Handle file upload
     */
    private function handleFileUpload(?array $file): ?string {
        if (!$file || empty($file['name'])) {
            return null;
        }

        // Generate unique filename
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = uniqid('user_', true) . '.' . $ext;
        $path = $this->uploadPath . $filename;

        // Create upload directory if it doesn't exist
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0777, true);
        }

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $path)) {
            throw new \Exception("Failed to upload file");
        }

        return $filename;
    }
}
?>