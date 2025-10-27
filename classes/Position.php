<?php
require_once "Database.php";

class Position {
    private $conn;

    public function __construct() {
        $this->conn = (new Database())->getConnection();
    }

    // Add a new position
    public function create($name) {
        $stmt = $this->conn->prepare("INSERT INTO positions (name) VALUES (:name)");
        return $stmt->execute([
            ':name' => htmlspecialchars($name)
        ]);
    }

    // Get all positions
    public function getAll() {
        $stmt = $this->conn->query("SELECT * FROM positions ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get a single position by ID
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM positions WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Update position
    public function update($id, $name) {
        $stmt = $this->conn->prepare("UPDATE positions SET name = :name WHERE id = :id");
        return $stmt->execute([
            ':id' => $id,
            ':name' => htmlspecialchars($name)
        ]);
    }

    // Delete position
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM positions WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
?>
