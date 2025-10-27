<?php

namespace App\Http\Controllers;

use App\Models\User;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;
use App\Models\Enrollments;
use App\Models\Parents;

use Carbon\Carbon;

class DashboardsController extends Controller
{
    public function index(Request $request)
    {
        $total_parents = User::where([["profile", 1], ["is_deleted", 0]])->count();
        $total_students = User::where([["profile", 2], ["is_deleted", 0]])->count();

        $isNewFilter = $request->query('is_new', 'All');
        $schoolYearFilter = $request->query('school_year_id', 'All');
        $gradeLevelFilter = $request->query('grade_level', 'All');

        // Count enrollments per month (without filtering, initial load)
        $enrollments = Enrollments::selectRaw('MONTH(created_at) as month, COUNT(*) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        $months = [
            1 => 'January',
            2 => 'February',
            3 => 'March',
            4 => 'April',
            5 => 'May',
            6 => 'June',
            7 => 'July',
            8 => 'August',
            9 => 'September',
            10 => 'October',
            11 => 'November',
            12 => 'December'
        ];

        $labels = [];
        $data = [];
        foreach ($enrollments as $monthNum => $total) {
            $labels[] = $months[$monthNum];
            $data[] = $total;
        }

        $schoolYears = \App\Models\SchoolYears::orderBy('name')->get();

        return view('dashboards', [
            'total_parents' => $total_parents,
            'total_students' => $total_students,
            'labels' => $labels,
            'data' => $data,
            'schoolYears' => $schoolYears,
            'selectedIsNew' => $isNewFilter,
            'selectedSchoolYear' => $schoolYearFilter,
            'selectedGradeLevel' => $gradeLevelFilter,
            'gradeLevels' => $this->GRADE_LEVELS // Pass the base controller property
        ]);
    }


    public function getEnrollments(Request $request)
    {
        $isNewFilter = $request->get('is_new', 'All');
        $schoolYearFilter = $request->get('school_year_id', 'All');
        $gradeLevelFilter = $request->get('grade_level', 'All');

        // Base enrollment query
        $enrollmentsQuery = Enrollments::query();

        if ($isNewFilter !== 'All') {
            $enrollmentsQuery->where('is_new', $isNewFilter);
        }
        if ($schoolYearFilter !== 'All') {
            $enrollmentsQuery->where('school_year_id', $schoolYearFilter);
        }
        if ($gradeLevelFilter !== 'All') {
            $enrollmentsQuery->where('grade_level', $gradeLevelFilter);
        }

        // Enrollments per month (for bar chart)
        $enrollments = (clone $enrollmentsQuery)
            ->selectRaw('MONTH(created_at) as month, COUNT(*) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        $months = [
            1 => 'January',
            2 => 'February',
            3 => 'March',
            4 => 'April',
            5 => 'May',
            6 => 'June',
            7 => 'July',
            8 => 'August',
            9 => 'September',
            10 => 'October',
            11 => 'November',
            12 => 'December'
        ];

        $labels = [];
        $data = [];
        foreach ($enrollments as $monthNum => $total) {
            $labels[] = $months[$monthNum];
            $data[] = $total;
        }

        // Total students
        $total_students = User::where('profile', 2)->where('is_deleted', 0)->count();

        // Total parents
        $total_parents = Parents::join('student_infos', 'student_infos.parent_user_id', '=', 'parent_infos.user_id')
            ->join('users', 'users.id', '=', 'student_infos.user_id')
            ->join('enrollments', 'enrollments.student_id', '=', 'users.id')
            ->when($schoolYearFilter !== 'All', fn($q) => $q->where('enrollments.school_year_id', $schoolYearFilter))
            ->when($gradeLevelFilter !== 'All', fn($q) => $q->where('enrollments.grade_level', $gradeLevelFilter))
            ->distinct('parent_infos.user_id')
            ->count('parent_infos.user_id');

        $total_enrolled = (clone $enrollmentsQuery)->count();

        // New vs Re-Enrollees
        $newReEnrollCounts = Enrollments::query()
            ->when($schoolYearFilter !== 'All', fn($q) => $q->where('school_year_id', $schoolYearFilter))
            ->when($gradeLevelFilter !== 'All', fn($q) => $q->where('grade_level', $gradeLevelFilter))
            ->selectRaw('is_new, COUNT(*) as total')
            ->groupBy('is_new')
            ->pluck('total', 'is_new');

        $enrolled_students_count = Enrollments::query()
            ->when($schoolYearFilter !== 'All', fn($q) => $q->where('school_year_id', $schoolYearFilter))
            ->when($gradeLevelFilter !== 'All', fn($q) => $q->where('grade_level', $gradeLevelFilter))
            ->distinct('student_id')  // <--- important
            ->count('student_id');
        $notEnrolledCount = $total_students - $enrolled_students_count;

        return response()->json([
            'labels' => $labels,
            'data' => $data,
            'total_students' => $total_students,
            'total_parents' => $total_parents,
            'total_enrolled' => $total_enrolled,
            'new_re_counts' => [
                'New Enrollees' => $newReEnrollCounts[1] ?? 0,
                'Re-Enrollees' => $newReEnrollCounts[0] ?? 0,
                'Not Enrolled' => $notEnrolledCount,
            ]
        ]);
    }

    public function getEnrollmentsBarChart(Request $request)
    {
        $isNewFilter = $request->get('is_new', 'All');
        $schoolYearFilter = $request->get('school_year_id', 'All');
        $gradeLevelFilter = $request->get('grade_level', 'All');

        $enrollmentsQuery = Enrollments::query();

        if ($isNewFilter !== 'All') {
            $enrollmentsQuery->where('is_new', $isNewFilter);
        }
        if ($schoolYearFilter !== 'All') {
            $enrollmentsQuery->where('school_year_id', $schoolYearFilter);
        }
        if ($gradeLevelFilter !== 'All') {
            $enrollmentsQuery->where('grade_level', $gradeLevelFilter);
        }

        // Enrollments per month (bar chart data)
        $enrollments = (clone $enrollmentsQuery)
            ->selectRaw('MONTH(created_at) as month, COUNT(*) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month');

        $months = [
            1 => 'January',
            2 => 'February',
            3 => 'March',
            4 => 'April',
            5 => 'May',
            6 => 'June',
            7 => 'July',
            8 => 'August',
            9 => 'September',
            10 => 'October',
            11 => 'November',
            12 => 'December'
        ];

        $labels = [];
        $data = [];
        foreach ($enrollments as $monthNum => $total) {
            $labels[] = $months[$monthNum];
            $data[] = $total;
        }

        // Total students (with filters)
        $total_students = User::query()
            ->where('profile', 2)
            ->where('is_deleted', 0)
            ->when($isNewFilter !== 'All', function ($q) use ($isNewFilter) {
                $q->whereHas('enrollments', fn($e) => $e->where('is_new', $isNewFilter));
            })
            ->when($schoolYearFilter !== 'All', function ($q) use ($schoolYearFilter) {
                $q->whereHas('enrollments', fn($e) => $e->where('school_year_id', $schoolYearFilter));
            })
            ->when($gradeLevelFilter !== 'All', function ($q) use ($gradeLevelFilter) {
                $q->whereHas('enrollments', fn($e) => $e->where('grade_level', $gradeLevelFilter));
            })
            ->count();


        $total_parents = Parents::join('student_infos', 'student_infos.parent_user_id', '=', 'parent_infos.user_id')
            ->join('users', 'users.id', '=', 'student_infos.user_id')
            ->join('enrollments', 'enrollments.student_id', '=', 'users.id')
            ->when($isNewFilter !== 'All', fn($q) => $q->where('enrollments.is_new', $isNewFilter))
            ->when($schoolYearFilter !== 'All', fn($q) => $q->where('enrollments.school_year_id', $schoolYearFilter))
            ->when($gradeLevelFilter !== 'All', fn($q) => $q->where('enrollments.grade_level', $gradeLevelFilter))
            ->distinct('parent_infos.user_id')
            ->count('parent_infos.user_id');

        $total_enrolled = (clone $enrollmentsQuery)->count();

        return response()->json([
            'labels' => $labels,
            'data' => $data,
            'total_students' => $total_students,
            'total_parents' => $total_parents,
            'total_enrolled' => $total_enrolled,
        ]);
    }



    public function getEnrollmentsPieChart(Request $request)
    {
        $isNewFilter = $request->get('is_new', 'All');
        $schoolYearFilter = $request->get('school_year_id', 'All');
        $gradeLevelFilter = $request->get('grade_level', 'All');

        // Total students (for not enrolled calculation)
        $totalStudents = User::query()
            ->where('profile', 2)
            ->where('is_deleted', 0)
            ->when($isNewFilter !== 'All', function ($q) use ($isNewFilter) {
                $q->whereHas('enrollments', fn($e) => $e->where('is_new', $isNewFilter));
            })
            ->when($schoolYearFilter !== 'All', function ($q) use ($schoolYearFilter) {
                $q->whereHas('enrollments', fn($e) => $e->where('school_year_id', $schoolYearFilter));
            })
            ->when($gradeLevelFilter !== 'All', function ($q) use ($gradeLevelFilter) {
                $q->whereHas('enrollments', fn($e) => $e->where('grade_level', $gradeLevelFilter));
            })
            ->count();

        // Enrollments grouped by is_new
        $enrollmentsQuery = Enrollments::query()
            ->when($isNewFilter !== 'All', fn($q) => $q->where('is_new', $isNewFilter))
            ->when($schoolYearFilter !== 'All', fn($q) => $q->where('school_year_id', $schoolYearFilter))
            ->when($gradeLevelFilter !== 'All', fn($q) => $q->where('grade_level', $gradeLevelFilter));

        $newReEnrollCounts = (clone $enrollmentsQuery)
            ->selectRaw('is_new, COUNT(*) as total')
            ->groupBy('is_new')
            ->pluck('total', 'is_new');

        $new = $newReEnrollCounts[1] ?? 0;
        $re = $newReEnrollCounts[0] ?? 0;
        $totalEnrolled = $new + $re;

        $notEnrolled = max($totalStudents - $totalEnrolled, 0);

        return response()->json([
            'labels' => ['New Enrollees', 'Re-Enrollees', 'Not Enrolled'],
            'data' => [$new, $re, $notEnrolled],
        ]);
    }


    public function getPaymentStatus(Request $request)
    {
        $isNewFilter = $request->get('is_new', 'All');
        $schoolYearFilter = $request->get('school_year_id', 'All');
        $gradeLevelFilter = $request->get('grade_level', 'All');

        $feesQuery = \App\Models\EnrollmentFees::query()
            ->where('is_deleted', 0)
            ->whereHas('enrollment', function ($q) use ($isNewFilter, $schoolYearFilter, $gradeLevelFilter) {
                if ($isNewFilter !== 'All') $q->where('is_new', $isNewFilter);
                if ($schoolYearFilter !== 'All') $q->where('school_year_id', $schoolYearFilter);
                if ($gradeLevelFilter !== 'All') $q->where('grade_level', $gradeLevelFilter);
            });

        $paid = 0;
        $unpaid = 0;
        $totalPayments = 0;

        $fees = $feesQuery->with('payments')->get();

        foreach ($fees as $fee) {
            $totalPaidForFee = $fee->payments->sum('amount');
            $totalPayments += $totalPaidForFee;
            if ($totalPaidForFee >= $fee->amount) {
                $paid++;
            } else {
                $unpaid++;
            }
        }

        return response()->json([
            'labels' => ['Paid', 'Not Paid'],
            'data' => [$paid, $unpaid],
            'total_payments' => $totalPayments,
        ]);
    }

    public function getGradeLevelBarChart(Request $request)
    {
        $schoolYearFilter = $request->get('school_year_id', 'All');

        $enrollmentsQuery = Enrollments::query()
            ->when($schoolYearFilter !== 'All', fn($q) => $q->where('school_year_id', $schoolYearFilter));

        $gradeLevelCounts = (clone $enrollmentsQuery)
            ->selectRaw('grade_level, COUNT(*) as total')
            ->groupBy('grade_level')
            ->pluck('total', 'grade_level');

        $labels = [];
        $data = [];
        foreach ($this->GRADE_LEVELS as $key => $name) {
            $labels[] = $name;
            $data[] = $gradeLevelCounts[$key] ?? 0;
        }

        return response()->json([
            'labels' => $labels,
            'data' => $data,
        ]);
    }
}