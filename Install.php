<?php
require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/config/Config.php';
require_once __DIR__ . '/helpers/Auth.php';

class Install {
    private PDO $conn;

    private array $years   = ['2021/2022', '2022/2023', '2023/2024'];
    private array $letters = ['A', 'B', 'C', 'D', 'E'];
    private array $grades  = [9, 10, 11, 12];
    private array $subjects = [
        'Mathematics', 'Literature', 'Grammar',
        'History', 'Physics', 'Chemistry', 'Biology',
        'Computer Science', 'English', 'Physical Education'
    ];
    private array $lastNames = [
        'Smith','Johnson','Williams','Brown','Jones',
        'Garcia','Miller','Davis','Wilson','Taylor',
        'Anderson','Thomas','Jackson','White','Harris'
    ];
    private array $maleFirst = [
        'James','John','Robert','Michael','William',
        'David','Richard','Joseph','Thomas','Charles',
        'Daniel','Matthew','Anthony','Mark','Donald'
    ];
    private array $femaleFirst = [
        'Mary','Patricia','Jennifer','Linda','Barbara',
        'Elizabeth','Susan','Jessica','Sarah','Karen',
        'Lisa','Nancy','Betty','Margaret','Sandra'
    ];

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function createTables(): void {
        $stmts = [
            "CREATE TABLE IF NOT EXISTS subjects (
                id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL UNIQUE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci",

            "CREATE TABLE IF NOT EXISTS classes (
                id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                grade  TINYINT UNSIGNED NOT NULL,
                letter VARCHAR(5) NOT NULL,
                year   VARCHAR(9) NOT NULL,
                UNIQUE KEY uq_classes (year, grade, letter)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci",

            "CREATE TABLE IF NOT EXISTS students (
                id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                class_id INT UNSIGNED NOT NULL,
                name     VARCHAR(255) NOT NULL,
                FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci",

            "CREATE TABLE IF NOT EXISTS grades (
                id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                student_id INT UNSIGNED NOT NULL,
                subject_id INT UNSIGNED NOT NULL,
                value      TINYINT UNSIGNED NOT NULL,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci",

            "CREATE TABLE IF NOT EXISTS users (
                id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                email          VARCHAR(190) NOT NULL UNIQUE,
                name           VARCHAR(255) NOT NULL,
                password_hash  VARCHAR(255) NOT NULL,
                role           ENUM('admin','editor','user') NOT NULL DEFAULT 'user',
                email_verified TINYINT(1) NOT NULL DEFAULT 0,
                verify_token   VARCHAR(128) NULL,
                created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_token (verify_token)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci",
        ];
        foreach ($stmts as $s) $this->conn->exec($s);
    }

    /**
     * A felhasznalokat NEM uriti, csak az iskolai adatokat
     * (osztalyok, tantargyak, diakok, jegyek).
     */
    public function clearTables(): void {
        $this->conn->exec("SET FOREIGN_KEY_CHECKS=0");
        foreach (['grades','students','classes','subjects'] as $t) {
            $this->conn->exec("TRUNCATE TABLE `$t`");
        }
        $this->conn->exec("SET FOREIGN_KEY_CHECKS=1");
    }

    /** Letrehoz egy alapertelmezett admin felhasznalot, ha meg nincs admin. */
    public function ensureDefaultAdmin(): ?string {
        $row = $this->conn->query("SELECT COUNT(*) AS c FROM users WHERE role='admin'")->fetch();
        if ((int)$row['c'] > 0) return null;

        $email = strtolower(trim(Config::$defaultAdminEmail));
        $name  = Config::$defaultAdminName;
        $pwd   = password_hash(Config::$defaultAdminPassword, PASSWORD_DEFAULT);

        $stmt = $this->conn->prepare(
            "INSERT INTO users (email, name, password_hash, role, email_verified, verify_token, created_at)
             VALUES (?, ?, ?, 'admin', 1, NULL, NOW())
             ON DUPLICATE KEY UPDATE role='admin', email_verified=1"
        );
        $stmt->execute([$email, $name, $pwd]);

        return sprintf(
            'Alapertelmezett admin letrehozva: %s / jelszo: %s',
            $email,
            Config::$defaultAdminPassword
        );
    }

    public function seedData(): array {
        $log = [];

        $subjectIds = [];
        foreach ($this->subjects as $s) {
            $this->conn->prepare("INSERT IGNORE INTO subjects (name) VALUES (?)")->execute([$s]);
            $row = $this->conn->query("SELECT id FROM subjects WHERE name=" . $this->conn->quote($s))->fetch();
            $subjectIds[$s] = (int)$row['id'];
        }
        $log[] = count($subjectIds) . " tantargy letrehozva.";

        $classCount = $studentCount = $gradeCount = 0;

        foreach ($this->years as $year) {
            $gs = $this->grades; shuffle($gs);
            foreach (array_slice($gs, 0, rand(4, 5)) as $grade) {
                $letter = $this->letters[rand(0, 2)];
                $this->conn->prepare("INSERT IGNORE INTO classes (grade,letter,year) VALUES (?,?,?)")
                    ->execute([$grade, $letter, $year]);
                $classId = (int)$this->conn->lastInsertId();
                if (!$classId) {
                    $r = $this->conn->query("SELECT id FROM classes WHERE year=" . $this->conn->quote($year) .
                        " AND grade=$grade AND letter=" . $this->conn->quote($letter))->fetch();
                    $classId = (int)$r['id'];
                }
                $classCount++;

                for ($i = 0; $i < rand(12, 15); $i++) {
                    $female = rand(0, 1);
                    $name   = $this->lastNames[array_rand($this->lastNames)] . ' ' .
                              ($female ? $this->femaleFirst[array_rand($this->femaleFirst)]
                                       : $this->maleFirst[array_rand($this->maleFirst)]);
                    $this->conn->prepare("INSERT INTO students (class_id,name) VALUES (?,?)")
                        ->execute([$classId, $name]);
                    $studentId = (int)$this->conn->lastInsertId();
                    $studentCount++;

                    $keys = array_keys($subjectIds); shuffle($keys);
                    foreach (array_slice($keys, 0, rand(5, 8)) as $subName) {
                        for ($j = 0; $j < rand(3, 4); $j++) {
                            $this->conn->prepare("INSERT INTO grades (student_id,subject_id,value) VALUES (?,?,?)")
                                ->execute([$studentId, $subjectIds[$subName], rand(1, 5)]);
                            $gradeCount++;
                        }
                    }
                }
            }
        }

        $log[] = "$classCount osztaly letrehozva.";
        $log[] = "$studentCount diak letrehozva.";
        $log[] = "$gradeCount jegy letrehozva.";
        return $log;
    }

    public function run(): array {
        $log = [];
        try {
            $this->createTables();
            $log[] = "Tablak letrehozva/ellenorizve (beleertve a 'users' tablat is).";

            $adminMsg = $this->ensureDefaultAdmin();
            if ($adminMsg !== null) $log[] = $adminMsg;

            $this->clearTables();
            $log[] = "Iskolai adatok kiuritve (a felhasznalok megmaradtak).";

            $log = array_merge($log, $this->seedData());
            $log[] = "Adatgeneralas sikeresen befejezve!";
        } catch (Exception $e) {
            $log[] = "Hiba: " . $e->getMessage();
        }
        return $log;
    }
}
