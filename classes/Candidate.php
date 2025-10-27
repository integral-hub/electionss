<?php
require_once "Database.php";

class Candidate {
    private $conn;

    public function __construct() {
        $this->conn = (new Database())->getConnection();
    }

    // Add a new candidate (with image URL)
    public function create($name, $position_id, $urlpath = null) {
        $stmt = $this->conn->prepare("
            INSERT INTO candidates (name, position_id, image) 
            VALUES (:name, :position_id, :image)
        ");
        return $stmt->execute([
            ':name' => htmlspecialchars($name),
            ':position_id' => $position_id,
            ':image' => $urlpath
        ]);
    }
    
    // Get all candidates
    public function getAll() {
        $stmt = $this->conn->query("
            SELECT c.id, c.name, c.image, c.position_id, p.name AS position 
            FROM candidates c 
            JOIN positions p ON c.position_id = p.id
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get candidates by position
    public function getByPosition($position_id) {
        $stmt = $this->conn->prepare("SELECT * FROM candidates WHERE position_id = :position_id");
        $stmt->execute([':position_id' => $position_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get a single candidate by ID
    public function getById($id) {
        $stmt = $this->conn->prepare("SELECT * FROM candidates WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    public function getByName($name) {
        $stmt = $this->conn->prepare("SELECT * FROM candidates WHERE name = :name");
        $stmt->execute([':name' => $name]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    // Update candidate (handles image URL)
    public function update($id, $name, $position_id, $urlpath = null) {
        // If new image provided, update it, else keep old one
        if ($urlpath) {
            $stmt = $this->conn->prepare("
                UPDATE candidates 
                SET name = :name, position_id = :position_id, image = :image 
                WHERE id = :id
            ");
            return $stmt->execute([
                ':id' => $id,
                ':name' => htmlspecialchars($name),
                ':position_id' => $position_id,
                ':image' => $urlpath
            ]);
        } else {
            $stmt = $this->conn->prepare("
                UPDATE candidates 
                SET name = :name, position_id = :position_id 
                WHERE id = :id
            ");
            return $stmt->execute([
                ':id' => $id,
                ':name' => htmlspecialchars($name),
                ':position_id' => $position_id
            ]);
        }
    }

    // Delete candidate
    public function delete($id) {
        $stmt = $this->conn->prepare("DELETE FROM candidates WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
?>
