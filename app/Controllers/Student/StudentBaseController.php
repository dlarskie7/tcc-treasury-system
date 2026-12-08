<?php
declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Auth;
use App\Models\Student;

/**
 * Base for the student pages. The student is ALWAYS the logged-in user — no student id is ever read from the request,
 * so one student can never open another student's balance, receipt or clearance.
 */
abstract class StudentBaseController extends Controller
{
    protected ?array $student;

    public function __construct(Request $request, Auth $auth)
    {
        parent::__construct($request, $auth);
        $this->student = (new Student())->findByUser($auth->id());
    }

    protected function noProfile(): \App\Core\Response
    {
        return $this->notFound('Your student profile was not found. Please contact the Treasury Office.');
    }
}
