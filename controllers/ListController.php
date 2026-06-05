<?php
require_once __DIR__ . '/../models/YearModel.php';
require_once __DIR__ . '/../models/ClassModel.php';
require_once __DIR__ . '/../models/StudentModel.php';
require_once __DIR__ . '/../models/GradeModel.php';
require_once __DIR__ . '/../views/ListsView.php';

class ListController {

    public function handle(string $action): void {
        match($action) {
            'students'       => $this->showStudents(),
            'student_detail' => $this->showStudentDetail(),
            default          => $this->index(),
        };
    }

    private function index(): void {
        $years = (new YearModel())->getAll();
        renderListsIndex($years);
    }

    private function showStudents(): void {
        $year    = $_GET['year']     ?? '';
        $classId = (int)($_GET['class_id'] ?? 0);

        $classModel   = new ClassModel();
        $studentModel = new StudentModel();
        $gradeModel   = new GradeModel();

        $years    = (new YearModel())->getAll();
        $classes  = $year    ? $classModel->getByYear($year)        : [];
        $students = $classId ? $studentModel->getByClass($classId)  : [];

        $classAvg      = null;
        $classSubjAvgs = [];
        $studentAvgs   = [];

        if ($classId) {
            $classAvg      = $gradeModel->getClassAverage($classId);
            $classSubjAvgs = $gradeModel->getClassSubjectAverages($classId);
            foreach ($students as $s) {
                $studentAvgs[$s['id']] = $gradeModel->getStudentAverage($s['id']);
            }
        }

        $selectedYear  = $year    ? ['nev' => $year]               : null;
        $selectedClass = $classId ? $classModel->getById($classId) : null;

        renderListsStudents(
            $years, $classes, $students,
            $year, $classId,
            $classAvg, $classSubjAvgs, $studentAvgs,
            $selectedYear, $selectedClass
        );
    }

    private function showStudentDetail(): void {
        $studentId  = (int)($_GET['student_id'] ?? 0);
        $gradeModel = new GradeModel();

        $student      = (new StudentModel())->getById($studentId);
        $avg          = $gradeModel->getStudentAverage($studentId);
        $subjAvgs     = $gradeModel->getStudentSubjectAverages($studentId);
        $gradeDetails = $gradeModel->getStudentGrades($studentId);

        renderListsStudentDetail($student, $avg, $subjAvgs, $gradeDetails);
    }
}
