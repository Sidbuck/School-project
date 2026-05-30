<?php
require_once __DIR__ . '/BaseModel.php';

class GradeModel extends BaseModel {
    protected string $table = 'grades';

    public function getAll(): array {
        return $this->conn->query(
            "SELECT g.id, s.name AS student_name, sub.name AS subject_name, g.value,
                    g.student_id, g.subject_id
             FROM grades g
             JOIN students s  ON g.student_id = s.id
             JOIN subjects sub ON g.subject_id = sub.id
             ORDER BY s.name, sub.name"
        )->fetchAll();
    }

    public function getById(int $id): array {
        $stmt = $this->conn->prepare(
            "SELECT g.*, s.name AS student_name, sub.name AS subject_name
             FROM grades g
             JOIN students s  ON g.student_id = s.id
             JOIN subjects sub ON g.subject_id = sub.id
             WHERE g.id=?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: [];
    }

    public function insert(array $data): void {
        $v = (int)$data['value'];
        if ($v < 1 || $v > 5) throw new Exception("A jegy értéke 1–5 közötti egész szám lehet.");
        $this->conn->prepare("INSERT INTO grades (student_id, subject_id, value) VALUES (?,?,?)")
            ->execute([(int)$data['student_id'], (int)$data['subject_id'], $v]);
    }

    public function update(int $id, array $data): void {
        $v = (int)$data['value'];
        if ($v < 1 || $v > 5) throw new Exception("A jegy értéke 1–5 közötti egész szám lehet.");
        $this->conn->prepare("UPDATE grades SET student_id=?, subject_id=?, value=? WHERE id=?")
            ->execute([(int)$data['student_id'], (int)$data['subject_id'], $v, $id]);
    }

    

    public function getStudentAverage(int $studentId): ?float {
        $stmt = $this->conn->prepare("SELECT AVG(value) AS avg FROM grades WHERE student_id=?");
        $stmt->execute([$studentId]);
        $r = $stmt->fetch();
        return $r['avg'] !== null ? round((float)$r['avg'], 2) : null;
    }

    public function getStudentSubjectAverages(int $studentId): array {
        $stmt = $this->conn->prepare(
            "SELECT sub.name AS subject, ROUND(AVG(g.value),2) AS avg, COUNT(g.id) AS cnt
             FROM grades g JOIN subjects sub ON g.subject_id = sub.id
             WHERE g.student_id=?
             GROUP BY g.subject_id, sub.name ORDER BY sub.name"
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    public function getStudentGrades(int $studentId): array {
        $stmt = $this->conn->prepare(
            "SELECT sub.name AS subject, g.value
             FROM grades g JOIN subjects sub ON g.subject_id = sub.id
             WHERE g.student_id=? ORDER BY sub.name, g.id"
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    public function getClassAverage(int $classId): ?float {
        $stmt = $this->conn->prepare(
            "SELECT AVG(g.value) AS avg FROM grades g
             JOIN students s ON g.student_id = s.id
             WHERE s.class_id=?"
        );
        $stmt->execute([$classId]);
        $r = $stmt->fetch();
        return $r['avg'] !== null ? round((float)$r['avg'], 2) : null;
    }

    public function getClassSubjectAverages(int $classId): array {
        $stmt = $this->conn->prepare(
            "SELECT sub.name AS subject, ROUND(AVG(g.value),2) AS avg, COUNT(g.id) AS cnt
             FROM grades g
             JOIN students s  ON g.student_id = s.id
             JOIN subjects sub ON g.subject_id = sub.id
             WHERE s.class_id=?
             GROUP BY g.subject_id, sub.name ORDER BY sub.name"
        );
        $stmt->execute([$classId]);
        return $stmt->fetchAll();
    }

    public function getColumns(): array {
        return [
            'id'           => 'ID',
            'student_name' => 'Diák',
            'subject_name' => 'Tantárgy',
            'value'        => 'Jegy',
        ];
    }

    public function getFormFields(): array {
        return [
            ['name' => 'student_id', 'label' => 'Diák',        'type' => 'select', 'key' => 'student'],
            ['name' => 'subject_id', 'label' => 'Tantárgy',    'type' => 'select', 'key' => 'subject'],
            ['name' => 'value',      'label' => 'Jegy (1–5)',  'type' => 'number', 'placeholder' => '1-5'],
        ];
    }

    public function getSelectOptions(): array {
        $studentRows = $this->conn->query(
            "SELECT s.id, CONCAT(s.name,' (',c.grade,c.letter,')') AS label
             FROM students s JOIN classes c ON s.class_id=c.id ORDER BY s.name"
        )->fetchAll();
        $subjectRows = $this->conn->query("SELECT id, name AS label FROM subjects ORDER BY name")->fetchAll();
        $sOpts = []; foreach ($studentRows as $r) $sOpts[$r['id']] = $r['label'];
        $subOpts = []; foreach ($subjectRows as $r) $subOpts[$r['id']] = $r['label'];
        return ['student' => $sOpts, 'subject' => $subOpts];
    }
}
