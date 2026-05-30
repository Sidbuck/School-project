<?php
require_once __DIR__ . '/BaseModel.php';

class SubjectModel extends BaseModel {
    protected string $table = 'subjects';

    public function getAll(): array {
        return $this->conn->query("SELECT id, name FROM subjects ORDER BY name")->fetchAll();
    }

    public function insert(array $data): void {
        $this->conn->prepare("INSERT INTO subjects (name) VALUES (?)")->execute([trim($data['name'])]);
    }

    public function update(int $id, array $data): void {
        $this->conn->prepare("UPDATE subjects SET name=? WHERE id=?")->execute([trim($data['name']), $id]);
    }

    public function getColumns(): array {
        return ['id' => 'ID', 'name' => 'Tantárgy neve'];
    }

    public function getFormFields(): array {
        return [
            ['name' => 'name', 'label' => 'Tantárgy neve', 'type' => 'text', 'placeholder' => 'pl. Matematika'],
        ];
    }
}
