<?php
require_once __DIR__ . '/../models/ClassModel.php';
require_once __DIR__ . '/../views/ClassView.php';

class ClassController {
    private ClassModel $model;

    public function __construct() {
        $this->model = new ClassModel();
    }

    public function index(): void {
        $classes = $this->model->getAll();
        renderClassList($classes);
    }
}
