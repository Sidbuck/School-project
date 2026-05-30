<?php
require_once __DIR__ . '/BaseModel.php';

class ClassModel extends BaseModel {
    protected string $table = 'classes';

    public function getAll(): array {
        return $this->conn->query(
            "SELECT id, year, grade, letter,
                    CONCAT(grade, letter) AS display_name
             FROM classes ORDER BY year, grade, letter"
        )->fetchAll();
    }

    public function getById(int $id): array {
        $stmt = $this->conn->prepare(
            "SELECT id, year, grade, letter, CONCAT(grade, letter) AS display_name FROM classes WHERE id=?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: [];
    }

    
    public function getByYear(string $year): array {
        $stmt = $this->conn->prepare(
            "SELECT id, year, grade, letter, CONCAT(grade, letter) AS display_name
             FROM classes WHERE year=? ORDER BY grade, letter"
        );
        $stmt->execute([$year]);
        return $stmt->fetchAll();
    }

    public function insert(array $data): void {
        $this->conn->prepare("INSERT INTO classes (grade, letter, year) VALUES (?,?,?)")
            ->execute([(int)$data['grade'], strtoupper(trim($data['letter'])), trim($data['year'])]);
    }

    public function update(int $id, array $data): void {
        $this->conn->prepare("UPDATE classes SET grade=?, letter=?, year=? WHERE id=?")
            ->execute([(int)$data['grade'], strtoupper(trim($data['letter'])), trim($data['year']), $id]);
    }

    public function getColumns(): array {
        return [
            'id'           => 'ID',
            'year'         => 'Tanév',
            'display_name' => 'Osztály',
        ];
    }

    public function getFormFields(): array {
        return [
            ['name' => 'year',   'label' => 'Tanév',         'type' => 'text',   'placeholder' => 'pl. 2024/2025'],
            ['name' => 'grade',  'label' => 'Évfolyam (1-13)','type' => 'number', 'placeholder' => '9'],
            ['name' => 'letter', 'label' => 'Betűjel',       'type' => 'text',   'placeholder' => 'A'],
        ];
    }
}
