<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Course;

/** Admin › Courses (degree programs). Same pattern as every admin CRUD page. */
final class CourseController extends Controller
{
    private Course $courses;

    public function __construct(\App\Core\Request $request, \App\Core\Auth $auth)
    {
        parent::__construct($request, $auth);
        $this->courses = new Course();
    }

    public function index(): Response
    {
        return $this->page(null);
    }

    public function edit(int $id): Response
    {
        $row = $this->courses->find($id);
        return $row ? $this->page($row) : $this->notFound('Course not found');
    }

    private function page(?array $editRow): Response
    {
        return $this->view('admin/courses/index', ['editRow' => $editRow, 'courses' => $this->courses->allWithCounts()], 'Courses', 'courses');
    }

    public function store(): Response
    {
        $code = strtoupper($this->request->string('course_code'));
        $name = $this->request->string('course_name');
        if ($code === '' || $name === '') {
            return $this->redirectWithInput('admin/courses', 'Course code and name are required.');
        }
        if ($this->courses->codeTaken($code)) {
            return $this->redirectWithInput('admin/courses', 'That course code already exists.');
        }
        $this->courses->create(['course_code' => mb_substr($code, 0, 20), 'course_name' => mb_substr($name, 0, 150)]);
        $this->log('create_course', "Added course $code");
        return $this->redirectWith('admin/courses', 'Course added.');
    }

    public function update(int $id): Response
    {
        if (!$this->courses->find($id)) {
            return $this->notFound('Course not found');
        }
        $code = strtoupper($this->request->string('course_code'));
        $name = $this->request->string('course_name');
        if ($code === '' || $name === '') {
            return $this->redirectWithInput("admin/courses/$id/edit", 'Course code and name are required.');
        }
        if ($this->courses->codeTaken($code, $id)) {
            return $this->redirectWithInput("admin/courses/$id/edit", 'That course code already exists.');
        }
        $this->courses->update($id, ['course_code' => mb_substr($code, 0, 20), 'course_name' => mb_substr($name, 0, 150)]);
        $this->log('update_course', "Updated course $code");
        return $this->redirectWith('admin/courses', 'Course updated.');
    }

    public function destroy(int $id): Response
    {
        $row = $this->courses->find($id);
        if (!$row) {
            return $this->notFound('Course not found');
        }
        if ($this->courses->hasStudents($id)) {
            return $this->redirectWith('admin/courses', 'Cannot delete: students are enrolled in this course.', 'error');
        }
        $this->courses->delete($id);
        $this->log('delete_course', 'Deleted course ' . $row['course_code']);
        return $this->redirectWith('admin/courses', 'Course deleted.');
    }
}
