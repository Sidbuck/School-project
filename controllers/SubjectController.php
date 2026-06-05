<?php
require_once __DIR__ . '/../models/SubjectModel.php';
require_once __DIR__ . '/../views/SubjectView.php';

class SubjectController {
    private SubjectModel $model;

    public function __construct() {
        $this->model = new SubjectModel();
    }

    public function index(): void {
        $subjects = $this->model->getAll();
        renderSubjectList($subjects);
    }
}
