<?php
require_once __DIR__ . '/../config/Database.php';

abstract class BaseModel {
    protected PDO $conn;
    protected string $table = '';

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function getAll(): array {
        return $this->conn->query("SELECT * FROM `{$this->table}`")->fetchAll();
    }

    public function getById(int $id): array {
        $stmt = $this->conn->prepare("SELECT * FROM `{$this->table}` WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: [];
    }

    public function delete(int $id): void {
        $this->conn->prepare("DELETE FROM `{$this->table}` WHERE id = ?")->execute([$id]);
    }

    abstract public function insert(array $data): void;
    abstract public function update(int $id, array $data): void;
    abstract public function getColumns(): array;
    abstract public function getFormFields(): array;
    public function getSelectOptions(): array { return []; }
}
