<?php
require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/../helpers/Auth.php';

class UserModel extends BaseModel {
    protected string $table = 'users';

    
    public function getAll(): array {
        return $this->conn->query(
            "SELECT id, email, name, role, email_verified, created_at
             FROM users ORDER BY email"
        )->fetchAll();
    }

    public function getById(int $id): array {
        $stmt = $this->conn->prepare(
            "SELECT id, email, name, role, email_verified, created_at
             FROM users WHERE id=?"
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: [];
    }

    public function findByEmail(string $email): array {
        $stmt = $this->conn->prepare(
            "SELECT * FROM users WHERE email=? LIMIT 1"
        );
        $stmt->execute([strtolower(trim($email))]);
        return $stmt->fetch() ?: [];
    }

    public function findByToken(string $token): array {
        $stmt = $this->conn->prepare(
            "SELECT * FROM users WHERE verify_token=? LIMIT 1"
        );
        $stmt->execute([$token]);
        return $stmt->fetch() ?: [];
    }

   
    public function insert(array $data): void {
        $email = strtolower(trim($data['email'] ?? ''));
        $name  = trim($data['name'] ?? '');
        $role  = $data['role'] ?? Auth::ROLE_USER;
        $pwd   = (string)($data['password'] ?? '');

        $this->validate($email, $name, $role, $pwd, true);
        if ($this->findByEmail($email)) {
            throw new Exception('Ez az e-mail cim mar foglalt.');
        }

        $stmt = $this->conn->prepare(
            "INSERT INTO users (email, name, password_hash, role, email_verified, verify_token, created_at)
             VALUES (?, ?, ?, ?, 1, NULL, NOW())"
        );
        $stmt->execute([
            $email,
            $name,
            password_hash($pwd, PASSWORD_DEFAULT),
            $role,
        ]);
    }

    public function update(int $id, array $data): void {
        $current = $this->getById($id);
        if (!$current) throw new Exception('A felhasznalo nem talalhato.');

        $email = strtolower(trim($data['email'] ?? $current['email']));
        $name  = trim($data['name']  ?? $current['name']);
        $role  = $data['role']  ?? $current['role'];
        $pwd   = (string)($data['password'] ?? '');

        $this->validate($email, $name, $role, $pwd, false);

        
        $existing = $this->findByEmail($email);
        if ($existing && (int)$existing['id'] !== $id) {
            throw new Exception('Ez az e-mail cim mar foglalt.');
        }

        if ($pwd !== '') {
            $stmt = $this->conn->prepare(
                "UPDATE users SET email=?, name=?, role=?, password_hash=? WHERE id=?"
            );
            $stmt->execute([
                $email, $name, $role, password_hash($pwd, PASSWORD_DEFAULT), $id,
            ]);
        } else {
            $stmt = $this->conn->prepare(
                "UPDATE users SET email=?, name=?, role=? WHERE id=?"
            );
            $stmt->execute([$email, $name, $role, $id]);
        }
    }

   
    public function register(string $email, string $name, string $password): array {
        $email = strtolower(trim($email));
        $name  = trim($name);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Ervenyes e-mail cimet adjon meg.');
        }
        if (strlen($password) < 6) {
            throw new Exception('A jelszo legalabb 6 karakter legyen.');
        }
        if ($name === '') $name = strtok($email, '@');

        if ($this->findByEmail($email)) {
            throw new Exception('Ez az e-mail cim mar regisztralva van.');
        }

        $token = bin2hex(random_bytes(32));
        $stmt  = $this->conn->prepare(
            "INSERT INTO users (email, name, password_hash, role, email_verified, verify_token, created_at)
             VALUES (?, ?, ?, ?, 0, ?, NOW())"
        );
        $stmt->execute([
            $email,
            $name,
            password_hash($password, PASSWORD_DEFAULT),
            Auth::ROLE_USER,
            $token,
        ]);
        return [
            'id'    => (int)$this->conn->lastInsertId(),
            'email' => $email,
            'name'  => $name,
            'token' => $token,
        ];
    }

    public function verifyByToken(string $token): array {
        $row = $this->findByToken($token);
        if (!$row) throw new Exception('Ervenytelen vagy lejart megerosito link.');
        if ((int)$row['email_verified'] === 1) {
            return $row; 
        }
        $stmt = $this->conn->prepare(
            "UPDATE users SET email_verified=1, verify_token=NULL WHERE id=?"
        );
        $stmt->execute([(int)$row['id']]);
        return $this->getById((int)$row['id']);
    }

    public function checkLogin(string $email, string $password): array {
        $row = $this->findByEmail($email);
        if (!$row) {
            throw new Exception('Hibas e-mail cim vagy jelszo.');
        }
        if (!password_verify($password, $row['password_hash'])) {
            throw new Exception('Hibas e-mail cim vagy jelszo.');
        }
        if ((int)$row['email_verified'] !== 1) {
            throw new Exception('A fiok meg nincs megerositve. Kattintson az e-mailben kuldott linkre.');
        }
        return $row;
    }

   
    public function updateProfile(int $id, string $name, string $password = ''): void {
        $name = trim($name);
        if ($name === '') throw new Exception('A nev nem lehet ures.');
        if ($password !== '' && strlen($password) < 6) {
            throw new Exception('A jelszo legalabb 6 karakter legyen.');
        }
        if ($password !== '') {
            $stmt = $this->conn->prepare("UPDATE users SET name=?, password_hash=? WHERE id=?");
            $stmt->execute([$name, password_hash($password, PASSWORD_DEFAULT), $id]);
        } else {
            $stmt = $this->conn->prepare("UPDATE users SET name=? WHERE id=?");
            $stmt->execute([$name, $id]);
        }
    }

   
    public function getColumns(): array {
        return [
            'id'             => 'ID',
            'email'          => 'E-mail',
            'name'           => 'Nev',
            'role'           => 'Szerepkor',
            'email_verified' => 'Megerositve',
            'created_at'     => 'Regisztralt',
        ];
    }

    public function getFormFields(): array {
        return [
            ['name' => 'email',    'label' => 'E-mail cim',                       'type' => 'text',     'placeholder' => 'pelda@iskola.hu'],
            ['name' => 'name',     'label' => 'Nev',                              'type' => 'text',     'placeholder' => 'Teljes nev'],
            ['name' => 'role',     'label' => 'Szerepkor',                        'type' => 'select',   'key' => 'role'],
            ['name' => 'password', 'label' => 'Jelszo (ures = valtoztatlan)',     'type' => 'password', 'placeholder' => 'Uj jelszo'],
        ];
    }

    public function getSelectOptions(): array {
        $opts = [];
        foreach (Auth::$allRoles as $r) $opts[$r] = $r;
        return ['role' => $opts];
    }

    
    private function validate(string $email, string $name, string $role, string $pwd, bool $isNew): void {
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Ervenyes e-mail cimet adjon meg.');
        }
        if ($name === '') {
            throw new Exception('A nev nem lehet ures.');
        }
        if (!in_array($role, Auth::$allRoles, true)) {
            throw new Exception('Ervenytelen szerepkor.');
        }
        if ($isNew) {
            if (strlen($pwd) < 6) throw new Exception('A jelszo legalabb 6 karakter legyen.');
        } else {
            if ($pwd !== '' && strlen($pwd) < 6) {
                throw new Exception('A jelszo legalabb 6 karakter legyen (vagy hagyja uresen).');
            }
        }
    }
}
