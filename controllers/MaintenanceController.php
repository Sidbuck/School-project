<?php
require_once __DIR__ . '/../Install.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../models/ClassModel.php';
require_once __DIR__ . '/../models/SubjectModel.php';
require_once __DIR__ . '/../models/StudentModel.php';
require_once __DIR__ . '/../models/GradeModel.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../views/MaintenanceView.php';

class MaintenanceController {

    /** Az osszes karbantarthato tabla. A 'users' csak adminnak lathato/erheto el. */
    private array $tables = ['classes', 'subjects', 'students', 'grades', 'users'];

    private array $labels = [
        'classes'  => 'Osztalyok',
        'subjects' => 'Tantargyak',
        'students' => 'Diakok',
        'grades'   => 'Jegyek',
        'users'    => 'Felhasznalok',
    ];

    public function handle(string $action, string $sub): void {
        // A users tabla mindegyik muveletehez admin jog kell.
        if ($sub === 'users' && !Auth::canManageUsers()) {
            header('Location: index.php?page=karbantartas&msg=forbidden'); exit;
        }

        match($action) {
            'install' => $this->doInstall(),
            'list'    => $this->listTable($sub),
            'add'     => $this->addRecord($sub),
            'edit'    => $this->editRecord($sub),
            'delete'  => $this->deleteRecord($sub),
            default   => $this->index(),
        };
    }

    /** A bejelentkezett felhasznalo szamara latszo tabla-cimkek. */
    private function visibleLabels(): array {
        $labels = $this->labels;
        if (!Auth::canManageUsers()) {
            unset($labels['users']);
        }
        return $labels;
    }

    private function index(): void {
        renderMaintenanceIndex($this->visibleLabels(), Auth::role(), Auth::canManageUsers());
    }

    private function doInstall(): void {
        // Adatgeneralas csak adminnak
        Auth::requireAdmin();
        renderMaintenanceInstall((new Install())->run(), $this->visibleLabels());
    }

    private function model(string $table): ?BaseModel {
        return match($table) {
            'classes'  => new ClassModel(),
            'subjects' => new SubjectModel(),
            'students' => new StudentModel(),
            'grades'   => new GradeModel(),
            'users'    => new UserModel(),
            default    => null,
        };
    }

    private function listTable(string $table): void {
        if (!in_array($table, $this->tables, true)) { $this->index(); return; }
        $m = $this->model($table);
        renderMaintenanceList(
            $table,
            $this->labels[$table],
            $m->getAll(),
            $m->getColumns(),
            $this->visibleLabels(),
            Auth::canWrite(),               // szerkesztheti-e
            $this->canWriteTable($table)    // ezt a konkret tablat
        );
    }

    private function addRecord(string $table): void {
        if (!in_array($table, $this->tables, true)) { $this->index(); return; }
        if (!$this->canWriteTable($table)) {
            header('Location: index.php?page=karbantartas&action=list&sub=' . $table . '&msg=forbidden'); exit;
        }
        $m = $this->model($table); $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $m->insert($_POST);
                header("Location: index.php?page=karbantartas&action=list&sub=$table&msg=added"); exit;
            } catch (Exception $e) { $error = $e->getMessage(); }
        }
        renderMaintenanceForm('add', $table, $this->labels[$table], [], $m->getFormFields(), $m->getSelectOptions(), $error, $this->visibleLabels());
    }

    private function editRecord(string $table): void {
        if (!in_array($table, $this->tables, true)) { $this->index(); return; }
        if (!$this->canWriteTable($table)) {
            header('Location: index.php?page=karbantartas&action=list&sub=' . $table . '&msg=forbidden'); exit;
        }
        $m = $this->model($table); $id = (int)($_GET['id'] ?? 0); $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $m->update($id, $_POST);
                // Ha a sajat profilunkat modositottuk, frissitsuk a session-t.
                if ($table === 'users' && $id === Auth::id()) {
                    Auth::refresh($m->getById($id));
                }
                header("Location: index.php?page=karbantartas&action=list&sub=$table&msg=edited"); exit;
            } catch (Exception $e) { $error = $e->getMessage(); }
        }
        renderMaintenanceForm('edit', $table, $this->labels[$table], $m->getById($id), $m->getFormFields(), $m->getSelectOptions(), $error, $this->visibleLabels());
    }

    private function deleteRecord(string $table): void {
        if (!in_array($table, $this->tables, true)) { $this->index(); return; }
        if (!$this->canWriteTable($table)) {
            header('Location: index.php?page=karbantartas&action=list&sub=' . $table . '&msg=forbidden'); exit;
        }
        $m = $this->model($table); $id = (int)($_GET['id'] ?? 0); $error = null;

        // Ne torolhesse magat
        if ($table === 'users' && $id === Auth::id()) {
            $error = 'Sajat fiokjat nem torolheti.';
        }

        if (!$error && $_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $m->delete($id);
                header("Location: index.php?page=karbantartas&action=list&sub=$table&msg=deleted"); exit;
            } catch (Exception $e) { $error = $e->getMessage(); }
        }
        renderMaintenanceDelete($table, $this->labels[$table], $m->getById($id), $id, $error, $this->visibleLabels());
    }

    /**
     * Egy adott tablara van-e modositasi joga az aktualis felhasznalonak?
     *   - users:  csak admin
     *   - egyeb:  admin vagy editor
     *   - user:   semmi
     */
    private function canWriteTable(string $table): bool {
        if ($table === 'users') return Auth::canManageUsers();
        return Auth::canWrite();
    }
}
