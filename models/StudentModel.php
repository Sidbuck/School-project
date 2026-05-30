<?php
require_once __DIR__ . '/BaseModel.php';

class StudentModel extends BaseModel {
    protected string $table = 'students';

    public function getAll(): array {
        return $this->conn->query(
            "SELECT s.id, s.name, s.class_id,
                    CONCAT(c.grade, c.letter) AS class_name, c.year
             FROM students s
             JOIN classes c ON s.class_id = c.id
             ORDER BY c.year, c.grade, c.letter, s.name"
        )->fetchAll();
    }

    public function getById(int $id): array {
        $stmt = $this->conn->prepare(
            "SELECT s.*, CONCAT(c.grade, c.letter) AS class_name, c.year
             FROM students s JOIN classes c ON s.class_id = c.id
             WHERE s.id=?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: [];
    }

    public function getByClass(int $classId): array {
        $stmt = $this->conn->prepare(
            "SELECT s.*, CONCAT(c.grade, c.letter) AS class_name
             FROM students s JOIN classes c ON s.class_id = c.id
             WHERE s.class_id=? ORDER BY s.name"
        );
        $stmt->execute([$classId]);
        return $stmt->fetchAll();
    }

    public function insert(array $data): void {
        $this->conn->prepare("INSERT INTO students (class_id, name) VALUES (?,?)")
            ->execute([(int)$data['class_id'], trim($data['name'])]);
    }

    public function update(int $id, array $data): void {
        $this->conn->prepare("UPDATE students SET class_id=?, name=? WHERE id=?")
            ->execute([(int)$data['class_id'], trim($data['name']), $id]);
    }

    public function getColumns(): array {
        return [
            'id'         => 'ID',
            'name'       => 'Diák neve',
            'class_name' => 'Osztály',
            'year'       => 'Tanév',
        ];
    }

    public function getFormFields(): array {
        return [
            ['name' => 'class_id', 'label' => 'Osztály',   'type' => 'select', 'key' => 'class'],
            ['name' => 'name',     'label' => 'Diák neve', 'type' => 'text',   'placeholder' => 'Teljes név'],
        ];
    }

    public function getSelectOptions(): array {
        $rows = $this->conn->query(
            "SELECT id, CONCAT(year, ' – ', grade, letter) AS label
             FROM classes ORDER BY year, grade, letter"
        )->fetchAll();
        $opts = [];
        foreach ($rows as $r) $opts[$r['id']] = $r['label'];
        return ['class' => $opts];
    }
}
