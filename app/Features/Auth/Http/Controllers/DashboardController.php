<?php

namespace App\Features\Auth\Http\Controllers;

use App\Enums\FeeStatus;
use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\ClassRoom;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Notice;
use App\Models\ScholarshipRegistration;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function adminDashboard(Request $request): View
    {
        $feesCollected = FeePayment::sum('amount');
        $feesPending = FeeInvoice::whereIn('status', [FeeStatus::Pending, FeeStatus::Partial, FeeStatus::Overdue])->sum('amount');

        $activeStudents = Student::where('is_active', true)->count();
        $newStudentsThisMonth = Student::where('is_active', true)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $activeTeachers = User::where('role', 'teacher')->where('is_active', true)->count();
        $newTeachersThisMonth = User::where('role', 'teacher')->where('is_active', true)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $totalClasses = ClassRoom::count();

        $stats = [
            'total_students' => $activeStudents,
            'student_growth' => $this->growthPercent($activeStudents, $newStudentsThisMonth),
            'total_teachers' => $activeTeachers,
            'teacher_growth' => $this->growthPercent($activeTeachers, $newTeachersThisMonth),
            'total_classes' => $totalClasses,
            'students_per_class' => $totalClasses > 0 ? round($activeStudents / $totalClasses, 1) : 0,
            'total_staff' => Staff::count(),
            'total_notices' => Notice::where('is_active', true)->count(),
            'fees_collected' => $feesCollected,
            'fees_pending' => $feesPending,
            'fees_total' => $feesCollected + $feesPending,
            'pending_admissions' => Student::where('is_active', false)->count(),
            'recent_notices' => Notice::orderByDesc('published_at')->take(5)->get(),
            'recent_admissions' => Student::with('classRoom')->latest()->take(5)->get(),
            'admission_total' => Admission::count(),
            'admission_pending' => Admission::where('status', 'pending')->count(),
            'admission_approved' => Admission::where('status', 'approved')->count(),
            'admission_rejected' => Admission::where('status', 'rejected')->count(),
            'scholarship_total' => ScholarshipRegistration::count(),
            'scholarship_pending' => ScholarshipRegistration::where('status', 'pending')->count(),
            'scholarship_approved' => ScholarshipRegistration::where('status', 'approved')->count(),
            'scholarship_rejected' => ScholarshipRegistration::where('status', 'rejected')->count(),
        ];

        return view('admin.dashboard', compact('stats'));
    }

    /**
     * Percentage change of a total after adding this month's new records.
     */
    private function growthPercent(int $total, int $added): float
    {
        $previous = $total - $added;

        if ($previous <= 0) {
            return $added > 0 ? 100.0 : 0.0;
        }

        return round(($added / $previous) * 100, 1);
    }

    public function parentDashboard(Request $request): View
    {
        $user = $request->user();
        $children = $user->parentStudents()->with('classRoom')->get();

        $stats = [
            'total_children' => $children->count(),
            'total_notices' => Notice::where('is_active', true)->count(),
        ];

        $notices = Notice::where('is_active', true)
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->take(5)
            ->get();

        return view('parent.dashboard', compact('children', 'stats', 'notices'));
    }
}
