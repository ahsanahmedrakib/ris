<?php

namespace App\Http\Controllers\Website;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Support\IdCard;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function idCard(Student $student): View
    {
        $this->authorize('printIdCard', $student);

        $student->load(['user', 'classRoom']);

        return IdCard::render($student);
    }

    public function profile(Student $student): View
    {
        $this->authorize('view', $student);

        $student->load(['user', 'classRoom', 'bus']);

        return view('student.profile', compact('student'));
    }
}
