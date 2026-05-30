<?php
require_once __DIR__ . '/BaseModel.php';

class YearModel extends BaseModel {
    protected string $table = 'classes';

    public function getAll(): array {
        return $this->conn->query(
            "SELECT DISTINCT year AS id, year AS nev FROM classes ORDER BY year"
        )->fetchAll();
    }

    
    public function getById(int $id): array { return []; }
    public function getByYear(string $year): array {
        $stmt = $this->conn->prepare("SELECT DISTINCT year AS id, year AS nev FROM classes WHERE year=?");
        $stmt->execute([$year]);
        return $stmt->fetch() ?: [];
    }

    public function insert(array $data): void {}
    public function update(int $id, array $data): void {}
    public function getColumns(): array { return []; }
    public function getFormFields(): array { return []; }
}
