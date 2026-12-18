<?php

namespace App\Http\Controllers;

use App\Services\MarkingService;
use App\Services\SchoolPortalSettings;

use App\Models\Mark;
use Illuminate\Http\Request;
use App\Models\ClassAllocation;
use App\Models\StudentBasic;
use App\Models\SubmissionDocument;
use App\Http\Controllers\Helper;
use App\Models\Grading;
use App\Models\AcademicYear;
use App\Models\MasterData;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\SchoolPassword;
use App\Models\StudentRegistration;
use App\Models\SchoolRegistrationSlot;
use App\Models\SchoolSlotHistory;
use App\Models\RegistrationPeriod;
use Illuminate\Support\Facades\Log;
use App\Models\House;
use Carbon\Carbon;
use DB;

class SchoolsController extends Controller
{

    public function schoolDashboard()
    {

        $years = StudentBasic::selectRaw('DISTINCT SUBSTRING_INDEX(Student_ID, "-", -1) as year')
            ->whereRaw('Student_ID REGEXP ".*-[0-9]{4}$"')
            ->orderBy('year', 'desc')
            ->pluck('year');

        $categories = ['TH' => 'Thanawi', 'ID' => 'Idaad'];

        $schools = ClassAllocation::select('Student_ID')
            ->get()
            ->map(function ($item) {
                $parts = explode('-', $item->Student_ID);
                return implode('-', array_slice($parts, 0, 2));
            })
            ->unique()
            ->filter()
            ->values()
            ->mapWithKeys(function ($item) {
                return [$item => Helper::schoolName($item) ?? $item];
            });


        $totalStudents = ClassAllocation::distinct('Student_ID')->count('Student_ID');
        $gradedSoFar = Mark::distinct('student_id')->count('student_id');
        $pendingGrading = $totalStudents - $gradedSoFar;

        $avgPerformance = Mark::selectRaw('AVG(total_mark) as avg_mark')
            ->fromSub(function ($query) {
                $query->selectRaw('student_id, SUM(mark) as total_mark')
                    ->from('marks')
                    ->groupBy('student_id');
            }, 'student_totals')
            ->value('avg_mark') ?? 0;


        return view('GeneralSchools.dashboard', compact(
            'years',
            'categories',
            'schools',
            'totalStudents',
            'gradedSoFar',
            'pendingGrading',
            'avgPerformance',
        ));
    }


    public function processGrading(Request $request)
    {

        $request->validate([
            'year' => 'required',
            'category' => 'required',
            'school_number' => 'nullable',
        ]);

        $year = $request->year;
        $category = $request->category;
        $schoolNumber = $request->school_number;
        $level = $request->level ?? 'A';

        // Build query for students
        $studentsQuery = ClassAllocation::select('Student_ID')
            ->where('Student_ID', 'LIKE', "%-$category-%")
            ->where('Student_ID', 'LIKE', "%-$year")
            ->distinct();

        if ($schoolNumber) {
            $studentsQuery->where('Student_ID', 'LIKE', "$schoolNumber-%");
        }

        $students = $studentsQuery->pluck('Student_ID');

        // Get subjects for this category
        $subjectIds = $this->getSubjectIdsForCategory($category);

        // Get total possible marks (each subject out of 100)
        $totalPossibleMarks = count($subjectIds) * 100;

        // Get all marks for these students and subjects
        $marks = Mark::whereIn('student_id', $students)
            ->whereIn('subject_id', $subjectIds)
            ->get()
            ->groupBy('student_id');

        // Calculate results for each student
        $results = [];
        foreach ($students as $studentId) {
            $studentMarks = $marks->get($studentId, collect());

            $totalMarks = $studentMarks->sum('mark');
            $subjectsAttempted = $studentMarks->count();

            // Calculate percentage based on total possible marks for category
            $percentage = $totalPossibleMarks > 0
                ? round(($totalMarks / $totalPossibleMarks) * 100, 2)
                : 0;

            // Get grade (D1, D2, C3, C4, F)
            $gradeModel = Grading::getGrade($percentage, 'Marks', $level);

            // Get classification (FIRST CLASS, SECOND CLASS UPPER, etc.)
            $classificationModel = Grading::getGrade($percentage, 'Points', $level);

            // Build marks details with subject names using the helper
            $marksDetails = [];
            foreach ($studentMarks as $mark) {
                $marksDetails[] = [
                    'subject_id' => $mark->subject_id,
                    'mark' => $mark->mark,
                    'subject_name' => Helper::item_md_name($mark->subject_id),
                ];
            }

            $results[$studentId] = [
                'student_id' => $studentId,
                'total_marks' => $totalMarks,
                'total_possible' => $totalPossibleMarks,
                'subjects_attempted' => $subjectsAttempted,
                'total_subjects' => count($subjectIds),
                'percentage' => $percentage,
                'grade' => $gradeModel->Grade ?? 'N/A',
                'grade_comment' => $gradeModel->Comment ?? '',
                'classification' => $classificationModel->Grade ?? 'N/A',
                'classification_comment' => $classificationModel->Comment ?? '',
                'level' => $level,
                'marks_details' => $marksDetails,
            ];
        }

        // Marking center: cheated exams, cancelled papers and borderline lifting
        $results = MarkingService::applyToResults($results, (int) $year, $category, $level, !session()->has('LoggedStudent'));

        uasort($results, function ($a, $b) {
            return $b['percentage'] <=> $a['percentage'];
        });

        $statistics = $this->calculateStatistics(MarkingService::statsPool($results), $level);

        $schoolName = $schoolNumber ? Helper::schoolName($schoolNumber) : 'All Schools';

        return view('itemGrading.grading-results', compact(
            'results',
            'year',
            'category',
            'schoolNumber',
            'schoolName',
            'statistics',
            'level',
            'totalPossibleMarks'
        ));
    }
    private function getSubjectIdsForCategory($category)
    {
        $masterCodeId = ($category == 'TH')
            ? config('constants.options.ThanawiPapers')
            : config('constants.options.IdaadPapers');

        return MasterData::where('md_master_code_id', $masterCodeId)
            ->pluck('md_id')
            ->toArray();
    }


    private function calculateStatistics($results, $level = 'A')
    {
        $count = count($results);

        if ($count == 0) {
            return [
                'count' => 0,
                'average' => 0,
                'highest' => 0,
                'lowest' => 0,
                'grade_distribution' => [],
                'class_distribution' => [],
            ];
        }

        $percentages = array_column($results, 'percentage');

        $grades = Grading::marks($level)->get();
        $gradeDistribution = [];
        foreach ($grades as $grade) {
            $gradeDistribution[$grade->Grade] = 0;
        }

        $classDistribution = [];
        $classes = Grading::points($level)->get();
        foreach ($classes as $class) {
            $classDistribution[$class->Grade] = 0;
        }

        foreach ($results as $result) {
            if (isset($gradeDistribution[$result['grade']])) {
                $gradeDistribution[$result['grade']]++;
            }
            if (isset($classDistribution[$result['classification']])) {
                $classDistribution[$result['classification']]++;
            }
        }

        return [
            'count' => $count,
            'average' => round(array_sum($percentages) / $count, 2),
            'highest' => max($percentages),
            'lowest' => min($percentages),
            'grade_distribution' => $gradeDistribution,
            'class_distribution' => $classDistribution,
        ];
    }

    public function getSchoolRanking(Request $request)
    {
        $request->validate([
            'year' => 'required',
            'category' => 'required',
            'level' => 'nullable|in:A,O'
        ]);

        $year = $request->year;
        $category = $request->category;
        $level = $request->level ?? 'A';

        // Get all students for this year and category
        $studentsQuery = ClassAllocation::select('Student_ID')
            ->where('Student_ID', 'LIKE', "%-$category-%")
            ->where('Student_ID', 'LIKE', "%-$year");

        if ($request->school_number) {
            $studentsQuery->where('Student_ID', 'LIKE', $request->school_number . '-%');
        }

        $students = $studentsQuery->pluck('Student_ID');

        // Get results for these students
        $results = StudentResult::whereIn('student_id', $students)
            ->where('year', $year)
            ->where('category', $category)
            ->where('level', $level)
            ->get();

        // Group by school and calculate statistics
        $schoolStats = [];
        foreach ($results as $result) {
            $schoolNumber = explode('-', $result->student_id)[0];

            if (!isset($schoolStats[$schoolNumber])) {
                $schoolStats[$schoolNumber] = [
                    'school_code' => $schoolNumber,
                    'school_name' => Helper::schoolName($schoolNumber) ?? "School {$schoolNumber}",
                    'total_students' => 0,
                    'total_marks' => 0,
                    'average_percentage' => 0,
                    'grades' => [],
                    'classifications' => [],
                    'students' => []
                ];
            }

            $schoolStats[$schoolNumber]['total_students']++;
            $schoolStats[$schoolNumber]['total_marks'] += $result->percentage;
            $schoolStats[$schoolNumber]['grades'][$result->grade] =
                ($schoolStats[$schoolNumber]['grades'][$result->grade] ?? 0) + 1;
            $schoolStats[$schoolNumber]['classifications'][$result->classification] =
                ($schoolStats[$schoolNumber]['classifications'][$result->classification] ?? 0) + 1;
            $schoolStats[$schoolNumber]['students'][] = [
                'id' => $result->student_id,
                'percentage' => $result->percentage,
                'grade' => $result->grade,
                'classification' => $result->classification
            ];
        }

        // Calculate averages and sort
        foreach ($schoolStats as &$stats) {
            $stats['average_percentage'] = $stats['total_students'] > 0
                ? round($stats['total_marks'] / $stats['total_students'], 2)
                : 0;

            // Calculate pass rate (percentage of students with grade >= C4 or classification not FAIL)
            $passed = 0;
            foreach ($stats['students'] as $student) {
                if (!in_array($student['classification'], ['FAIL', 'F'])) {
                    $passed++;
                }
            }
            $stats['pass_rate'] = $stats['total_students'] > 0
                ? round(($passed / $stats['total_students']) * 100, 2)
                : 0;
        }

        // Sort by average percentage descending
        usort($schoolStats, function ($a, $b) {
            return $b['average_percentage'] <=> $a['average_percentage'];
        });

        // Add rankings
        foreach ($schoolStats as $index => &$stats) {
            $stats['rank'] = $index + 1;
        }

        // Get previous year data for comparison
        $prevYearData = $this->getPreviousYearComparison($year, $category, $level, array_keys($schoolStats));

        return response()->json([
            'success' => true,
            'data' => $schoolStats,
            'previous_year' => $prevYearData,
            'summary' => [
                'total_schools' => count($schoolStats),
                'total_students' => $results->count(),
                'average_across_schools' => count($schoolStats) > 0
                    ? round(array_sum(array_column($schoolStats, 'average_percentage')) / count($schoolStats), 2)
                    : 0,
                'top_school' => $schoolStats[0]['school_name'] ?? 'N/A',
                'top_school_score' => $schoolStats[0]['average_percentage'] ?? 0
            ]
        ]);
    }

    public function getStudentRanking(Request $request)
    {
        $request->validate([
            'year' => 'required',
            'category' => 'required',
            'limit' => 'nullable|integer|min:1|max:500'
        ]);

        $year = $request->year;
        $category = $request->category;
        $level = $request->level ?? 'A';
        $limit = $request->limit ?? 100;
        $schoolNumber = $request->school_number;

        // Build query
        $query = StudentResult::where('year', $year)
            ->where('category', $category)
            ->where('level', $level);

        if ($schoolNumber) {
            $query->where('school_number', $schoolNumber);
        }

        // Get top students
        $topStudents = $query->orderBy('percentage', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($item, $index) {
                $schoolNumber = explode('-', $item->student_id)[0];
                return [
                    'rank' => $index + 1,
                    'student_id' => $item->student_id,
                    'school' => Helper::schoolName($schoolNumber) ?? $schoolNumber,
                    'percentage' => $item->percentage,
                    'grade' => $item->grade,
                    'classification' => $item->classification,
                    'total_marks' => $item->total_marks
                ];
            });

        // Get bottom students
        $bottomStudents = StudentResult::where('year', $year)
            ->where('category', $category)
            ->where('level', $level)
            ->where('percentage', '>', 0)
            ->orderBy('percentage', 'asc')
            ->limit(min(50, $limit))
            ->get()
            ->map(function ($item, $index) {
                $schoolNumber = explode('-', $item->student_id)[0];
                return [
                    'rank' => $index + 1,
                    'student_id' => $item->student_id,
                    'school' => Helper::schoolName($schoolNumber) ?? $schoolNumber,
                    'percentage' => $item->percentage,
                    'grade' => $item->grade,
                    'classification' => $item->classification,
                    'total_marks' => $item->total_marks
                ];
            });

        // Get statistics
        $stats = [
            'total_students' => StudentResult::where('year', $year)
                ->where('category', $category)
                ->where('level', $level)
                ->count(),
            'average_percentage' => StudentResult::where('year', $year)
                ->where('category', $category)
                ->where('level', $level)
                ->avg('percentage'),
            'highest_score' => StudentResult::where('year', $year)
                ->where('category', $category)
                ->where('level', $level)
                ->max('percentage'),
            'lowest_score' => StudentResult::where('year', $year)
                ->where('category', $category)
                ->where('level', $level)
                ->min('percentage')
        ];

        return response()->json([
            'success' => true,
            'top_students' => $topStudents,
            'bottom_students' => $bottomStudents,
            'statistics' => $stats
        ]);
    }

    public function getSubjectAnalysis(Request $request)
    {
        $request->validate([
            'year' => 'required',
            'category' => 'required'
        ]);

        $year = $request->year;
        $category = $request->category;
        $schoolNumber = $request->school_number;

        // Get subjects for this category
        $subjectIds = $this->getSubjectIdsForCategory($category);

        // Get all students for this year/category
        $studentsQuery = ClassAllocation::select('Student_ID')
            ->where('Student_ID', 'LIKE', "%-$category-%")
            ->where('Student_ID', 'LIKE', "%-$year");

        if ($schoolNumber) {
            $studentsQuery->where('Student_ID', 'LIKE', $schoolNumber . '-%');
        }

        $students = $studentsQuery->pluck('Student_ID');

        // Get marks for all subjects
        $marks = Mark::whereIn('student_id', $students)
            ->whereIn('subject_id', $subjectIds)
            ->with('subject')
            ->get()
            ->groupBy('subject_id');

        $subjectAnalysis = [];
        foreach ($subjectIds as $subjectId) {
            $subjectMarks = $marks->get($subjectId, collect());

            if ($subjectMarks->isEmpty()) {
                continue;
            }

            $marksValues = $subjectMarks->pluck('mark')->toArray();

            $analysis = [
                'subject_id' => $subjectId,
                'subject_name' => $subjectMarks->first()->subject->md_name ?? 'Unknown',
                'total_students' => $subjectMarks->count(),
                'average_mark' => round($subjectMarks->avg('mark'), 2),
                'highest_mark' => max($marksValues),
                'lowest_mark' => min($marksValues),
                'median_mark' => $this->calculateMedian($marksValues),
                'std_deviation' => $this->calculateStdDev($marksValues),
                'pass_count' => $subjectMarks->where('mark', '>=', 50)->count(),
                'fail_count' => $subjectMarks->where('mark', '<', 50)->count(),
                'pass_rate' => round(($subjectMarks->where('mark', '>=', 50)->count() / $subjectMarks->count()) * 100, 2),
                'grade_distribution' => $this->getMarkGradeDistribution($subjectMarks->pluck('mark')->toArray())
            ];

            $subjectAnalysis[] = $analysis;
        }

        // Sort by average mark descending
        usort($subjectAnalysis, function ($a, $b) {
            return $b['average_mark'] <=> $a['average_mark'];
        });

        // Get best and worst subjects
        $bestSubjects = array_slice($subjectAnalysis, 0, 5);
        $worstSubjects = array_slice(array_reverse($subjectAnalysis), 0, 5);

        return response()->json([
            'success' => true,
            'all_subjects' => $subjectAnalysis,
            'best_subjects' => $bestSubjects,
            'worst_subjects' => $worstSubjects,
            'summary' => [
                'total_subjects' => count($subjectAnalysis),
                'overall_average' => count($subjectAnalysis) > 0
                    ? round(array_sum(array_column($subjectAnalysis, 'average_mark')) / count($subjectAnalysis), 2)
                    : 0,
                'best_subject' => $bestSubjects[0]['subject_name'] ?? 'N/A',
                'best_subject_score' => $bestSubjects[0]['average_mark'] ?? 0,
                'worst_subject' => $worstSubjects[0]['subject_name'] ?? 'N/A',
                'worst_subject_score' => $worstSubjects[0]['average_mark'] ?? 0
            ]
        ]);
    }

    public function getYearComparison(Request $request)
    {
        $request->validate([
            'category' => 'required',
            'years' => 'required|array|min:2|max:5'
        ]);

        $category = $request->category;
        $years = $request->years;
        $level = $request->level ?? 'A';
        $schoolNumber = $request->school_number;

        $comparison = [];
        $trends = [];

        foreach ($years as $year) {
            $query = StudentResult::where('year', $year)
                ->where('category', $category)
                ->where('level', $level);

            if ($schoolNumber) {
                $query->where('school_number', $schoolNumber);
            }

            $results = $query->get();

            $yearData = [
                'year' => $year,
                'total_students' => $results->count(),
                'average_percentage' => $results->avg('percentage') ?? 0,
                'highest_percentage' => $results->max('percentage') ?? 0,
                'lowest_percentage' => $results->min('percentage') ?? 0,
                'grade_distribution' => $results->groupBy('grade')->map->count(),
                'classification_distribution' => $results->groupBy('classification')->map->count(),
                'pass_rate' => $results->whereNotIn('classification', ['FAIL', 'F'])->count() / max($results->count(), 1) * 100
            ];

            $comparison[] = $yearData;
        }

        // Calculate trends
        for ($i = 1; $i < count($comparison); $i++) {
            $current = $comparison[$i];
            $previous = $comparison[$i - 1];

            $trends[] = [
                'from_year' => $previous['year'],
                'to_year' => $current['year'],
                'average_change' => round($current['average_percentage'] - $previous['average_percentage'], 2),
                'student_count_change' => $current['total_students'] - $previous['total_students'],
                'pass_rate_change' => round($current['pass_rate'] - $previous['pass_rate'], 2)
            ];
        }

        return response()->json([
            'success' => true,
            'comparison' => $comparison,
            'trends' => $trends,
            'summary' => [
                'best_year' => collect($comparison)->sortByDesc('average_percentage')->first()['year'] ?? null,
                'best_year_avg' => collect($comparison)->max('average_percentage') ?? 0,
                'worst_year' => collect($comparison)->sortBy('average_percentage')->first()['year'] ?? null,
                'worst_year_avg' => collect($comparison)->min('average_percentage') ?? 0,
                'overall_trend' => $this->calculateOverallTrend($comparison)
            ]
        ]);
    }

    public function generateResultsPDF(Request $request)
    {
        try {
            $year = $request->year;
            $category = $request->category;
            $schoolNumber = $request->school_number;
            $level = $request->level;
            $schoolName = $request->school_name;
            $results = json_decode($request->results_data, true);

            // Calculate statistics for PDF
            $statistics = $this->calculateStatisticsTotal(array_filter($results, fn($r) => empty($r['cheated'])));

            // Prepare data for PDF view
            $data = [
                'year' => $year,
                'category' => $category,
                'schoolNumber' => $schoolNumber,
                'level' => $level,
                'schoolName' => $schoolName,
                'results' => $results,
                'statistics' => $statistics,
                'generated_date' => now()->format('F d, Y H:i:s'),
                'total_students' => count($results)
            ];

            // Load the PDF view
            $pdf = Pdf::loadView('itemGrading.pdf.grading-results', $data);

            // Set paper size and orientation
            $pdf->setPaper('A4', 'landscape');

            // Generate filename
            $filename = "Grading_Results_{$schoolName}_{$category}_{$year}_" . now()->format('Y-m-d') . ".pdf";

            // Download the PDF
            return $pdf->download($filename);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    private function calculateStatisticsTotal($results)
    {
        $count = count($results);
        $percentages = array_column($results, 'percentage');
        $totalPercentage = array_sum($percentages);

        // Grade distribution
        $gradeDistribution = [
            'A' => 0,
            'B' => 0,
            'C' => 0,
            'D' => 0,
            'F' => 0
        ];

        // Classification distribution
        $classDistribution = [
            'FIRST CLASS' => 0,
            'SECOND CLASS UPPER' => 0,
            'SECOND CLASS LOWER' => 0,
            'THIRD CLASS' => 0,
            'FAIL' => 0
        ];

        foreach ($results as $result) {
            $percentage = $result['percentage'];
            $classification = $result['classification'] ?? 'FAIL';

            // Grade distribution
            if ($percentage >= 80)
                $gradeDistribution['A']++;
            elseif ($percentage >= 70)
                $gradeDistribution['B']++;
            elseif ($percentage >= 60)
                $gradeDistribution['C']++;
            elseif ($percentage >= 50)
                $gradeDistribution['D']++;
            else
                $gradeDistribution['F']++;

            // Classification distribution
            if (isset($classDistribution[$classification])) {
                $classDistribution[$classification]++;
            }
        }

        return [
            'count' => $count,
            'average' => $count > 0 ? round($totalPercentage / $count, 2) : 0,
            'highest' => $count > 0 ? max($percentages) : 0,
            'lowest' => $count > 0 ? min($percentages) : 0,
            'grade_distribution' => $gradeDistribution,
            'class_distribution' => $classDistribution
        ];
    }

    public function exportAllPasswordsPDF(Request $request)
    {

        try {
            // Fetch all passwords with school information
            $passwords = SchoolPassword::with('school')
                ->orderBy('school_id')
                ->get()
                ->map(function ($item, $index) {
                    return [
                        'sr_no' => $index + 1,
                        'id' => $item->id,
                        'school_id' => $item->school_id,
                        'school_name' => $item->school
                            ? $item->school->House
                            : 'N/A',
                        'password_plain' => $item->password_plain,
                        'created_at' => $item->created_at ? $item->created_at->format('Y-m-d') : 'N/A',
                    ];
                });

            if ($passwords->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No passwords found to export'
                ], 404);
            }

            $data = [
                'passwords' => $passwords,
                'total_records' => count($passwords),
                'export_date' => now()->format('Y-m-d H:i:s'),
                'exported_by' => auth()->user()->name ?? 'System',
                'title' => 'School Passwords Export',
                'company_name' => 'ITEB ACADEMICS'
            ];

            // Clean any output buffers
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            // Generate PDF
            $pdf = Pdf::loadView('itemGrading.pdf.school-passwords', $data);
            $pdf->setPaper('A4', 'landscape');

            // Set options for better compatibility
            $pdf->setOptions([
                'defaultFont' => 'sans-serif',
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false
            ]);

            $filename = 'school_passwords_' . date('Y-m-d_His') . '.pdf';

            // Return with proper headers
            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Content-Length' => strlen($pdf->output()),
                'Cache-Control' => 'private, max-age=0, must-revalidate',
                'Pragma' => 'public'
            ]);

        } catch (\Exception $e) {
            Log::error('PDF Export Error: ' . $e->getMessage());
            Log::error('PDF Export Trace: ' . $e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Failed to generate PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    // Method for school to view registration form
    public function schoolStudentRegistration()
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return redirect()->route('School.login')->with('error', 'Please login first');
        }

        $school = House::find($schoolId);

        if (!$school) {
            return redirect()->back()->with('error', 'School not found');
        }

        // Get years from academic_years table using the Helper function
        $years = Helper::academicYears();

        // Get the active year or latest year as default
        $activeYear = AcademicYear::where('status', 'Active')->first();
        $currentYear = $activeYear ? $activeYear->year_en : date('Y');

        // Generate the next student ID for this school
        $lastNumber = DB::table('students_basic')
            ->where('Student_ID', 'LIKE', $school->Number . '-%-%-' . $currentYear)
            ->selectRaw("
            MAX(
                CAST(
                    SUBSTRING_INDEX(
                        SUBSTRING_INDEX(Student_ID, '-', 4),
                        '-', 
                        -1
                    ) AS UNSIGNED
                )
            ) as max_number
        ")
            ->value('max_number');

        $newNumber = str_pad(($lastNumber ?? 0) + 1, 3, '0', STR_PAD_LEFT);

        return view('School.register-student', compact('school', 'years', 'currentYear', 'newNumber'));
    }

    // Method to generate student ID for school registration
    public function generateSchoolStudentID(Request $request)
    {
        $schoolId = session('LoggedSchool');
        $category = $request->category;
        $year = $request->year;

        if (!$schoolId || !$category || !$year) {
            return response()->json(['student_id' => ''], 200);
        }

        $school = DB::table('houses')->where('ID', $schoolId)->first();
        if (!$school) {
            return response()->json(['student_id' => ''], 200);
        }

        $schoolNumber = $school->Number;

        // Check both main table and registrations table for last number
        $lastMainNumber = DB::table('students_basic')
            ->where('Student_ID', 'LIKE', $schoolNumber . '-' . $category . '-%-' . $year)
            ->selectRaw("
            MAX(
                CAST(
                    SUBSTRING_INDEX(
                        SUBSTRING_INDEX(Student_ID, '-', 4),
                        '-', 
                        -1
                    ) AS UNSIGNED
                )
            ) as max_number
        ")
            ->value('max_number');

        $lastRegNumber = DB::table('student_registrations')
            ->where('student_id', 'LIKE', $schoolNumber . '-' . $category . '-%-' . $year)
            ->where('admission_year', $year)
            ->selectRaw("
            MAX(
                CAST(
                    SUBSTRING_INDEX(
                        SUBSTRING_INDEX(student_id, '-', 4),
                        '-', 
                        -1
                    ) AS UNSIGNED
                )
            ) as max_number
        ")
            ->value('max_number');

        $lastNumber = max($lastMainNumber ?? 0, $lastRegNumber ?? 0);
        $newNumber = str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);

        $newStudentID = $schoolNumber . '-' . $category . '-' . $newNumber . '-' . $year;

        return response()->json(['student_id' => $newStudentID]);
    }

    // Method to store school registration
// Method to store school registration
    public function storeSchoolRegistration(Request $request)
    {
        $schoolId = session('LoggedSchool');
        if (!$schoolId) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // 1. Determine active year for slot/period checks
        $activeYear = AcademicYear::where('status', 'Active')->first();
        $checkYear = $activeYear ? $activeYear->year_en : date('Y');

        $existingSlot = SchoolRegistrationSlot::where('school_id', $schoolId)
            ->where('admission_year', $checkYear)
            ->first();

        // 2. Registration period check: global OR per-school override
        $globalOpen = RegistrationPeriod::globallyOpen();

        // Per-school flag: true = open override, false = explicitly closed for this school
        $schoolExplicitlyClosed = $existingSlot && $existingSlot->registration_open === false;
        $schoolExplicitlyOpen = $existingSlot && $existingSlot->registration_open === true;

        // Block if: global is closed AND school has no open override
        // Also block if: school is explicitly closed regardless of global status

        if ($schoolExplicitlyClosed) {
            return response()->json([
                'message' => 'Registration has been closed for your school by the admin.'
            ], 403);
        }

        if (!$globalOpen && !$schoolExplicitlyOpen) {
            return response()->json([
                'message' => 'Registration is currently closed globally. Contact the admin.'
            ], 403);
        }

        $validated = $request->validate([
            'category' => 'required|string|max:10',
            'admission_year' => 'required|integer',
            'student_id' => 'required|string|max:25|unique:student_registrations,student_id|unique:students_basic,Student_ID',
            'student_name' => 'required|string|max:100',
            'student_name_ar' => 'nullable|string|max:45',
            'date_of_birth' => 'nullable|date',
            'student_sex' => 'required|string|in:Male,Female',
            'student_nationality' => 'nullable|string|max:45',
            'birth_place' => 'nullable|string|max:100',
            'birth_place_ar' => 'nullable|string|max:100',
            'class' => 'nullable|string|max:45',
            'section' => 'nullable|string|max:45',
            'district' => 'nullable|string|max:45',
            'district_ar' => 'nullable|string|max:45',
        ]);

        // 3. Slot allocation check
        $slot = SchoolRegistrationSlot::where('school_id', $schoolId)
            ->where('admission_year', $validated['admission_year'])
            ->first();

        if (!$slot || $slot->slots_allocated <= 0) {
            return response()->json([
                'message' => 'No registration slots have been allocated for your school for ' . $validated['admission_year'] . '. Please contact the admin.'
            ], 403);
        }

        $slot->syncUsed();

        if ($slot->slotsRemaining() <= 0) {
            return response()->json([
                'message' => 'All ' . $slot->slots_allocated . ' allocated slots have been used. Contact the admin to request more.'
            ], 403);
        }

        $school = House::find($schoolId);

        try {
            $registration = StudentRegistration::create([
                'school_id' => $schoolId,
                'category' => $validated['category'],
                'admission_year' => $validated['admission_year'],
                'student_id' => $validated['student_id'],
                'student_name' => $validated['student_name'],
                'student_name_ar' => $validated['student_name_ar'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'student_sex' => $validated['student_sex'],
                'student_nationality' => $validated['student_nationality'] ?? null,
                'birth_place' => $validated['birth_place'] ?? null,
                'birth_place_ar' => $validated['birth_place_ar'] ?? null,
                'class' => $validated['class'] ?? null,
                'section' => $validated['section'] ?? null,
                'house' => $school ? $school->House : null,
                'district' => $validated['district'] ?? null,
                'district_ar' => $validated['district_ar'] ?? null,
                'entry_date' => now(),
                'status' => 'Pending Photo Submission',
                'is_locked' => false,
            ]);

            $slot->slots_used += 1;
            $slot->save();

            return response()->json([
                'message' => 'Student registered successfully!',
                'registration_id' => $registration->id,
                'student_id' => $registration->student_id,
                'slots_remaining' => $slot->slotsRemaining(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    // Method to get recent registrations for the logged-in school
    public function getRecentRegistrations()
    {
        $schoolId = session('LoggedSchool');
        if (!$schoolId) {
            return response()->json(['registrations' => [], 'slot' => null], 200);
        }

        // Repair statuses of students whose photo is on disk but still show "Pending Photo"
        $this->syncSchoolPhotoStatuses($schoolId);

        // Get all registrations for this school
        $registrations = StudentRegistration::where('school_id', $schoolId)
            ->orderBy('created_at', 'desc')
            ->get();

        // Tell the page whether the photo file really exists, and give it a version number
        // (file modified time) so a replaced / deleted photo is never shown from a stale browser cache.
        $registrations->each(function ($r) {
            $file = public_path('assets/student_photos/' . basename((string) $r->student_id) . '.jpg');
            $has = $this->registrationPhotoExists($r->student_id);
            $r->setAttribute('has_photo', $has);
            $r->setAttribute('photo_v', $has ? (int) @filemtime($file) : 0);
        });

        // Slot info for the active year
        $activeYear = AcademicYear::where('status', 'Active')->first();
        $year = $activeYear ? $activeYear->year_en : date('Y');
        $slot = SchoolRegistrationSlot::where('school_id', $schoolId)
            ->where('admission_year', $year)
            ->first();

        $slotInfo = $slot ? [
            'slots_allocated' => $slot->slots_allocated,
            'slots_used' => $slot->slots_used,
            'slots_remaining' => $slot->slotsRemaining(),
            'registration_open' => $slot->registration_open,
        ] : null;

        // Check if global registration period is open
        $periodOpen = RegistrationPeriod::globallyOpen();

        return response()->json([
            'registrations' => $registrations,
            'slot' => $slotInfo,
            'global_open' => $periodOpen,
        ]);
    }

    public function deleteRegistration(Request $request)
    {
        $request->validate([
            'student_id' => 'required'
        ]);

        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // A school may only delete its OWN registrations, and never a locked (submitted) one.
        $deleted = StudentRegistration::where('student_id', $request->student_id)
            ->where('school_id', (string) $schoolId)
            ->first();

        if (!$deleted) {
            return response()->json([
                'message' => 'Student not found'
            ], 404);
        }

        if ($deleted->is_locked) {
            return response()->json([
                'message' => 'This student record is locked after submission. Contact admin to make changes.'
            ], 403);
        }

        $deleted->delete();

        return response()->json([
            'message' => 'Student deleted successfully',
            'student_id' => $request->student_id
        ]);
    }

    public function getRegistration(Request $request)
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $registration = StudentRegistration::where('id', $request->id)
            ->where('student_id', $request->student_id)
            ->where('school_id', $schoolId)
            ->first();

        if (
            $registration
            && SchoolPortalSettings::isReviewOnly()
            && !in_array($registration->status, ['Pending Admin Approval', 'Approved', 'Returned'], true)
        ) {
            $registration = null;
        }

        if (!$registration) {
            return response()->json(['message' => 'Registration not found'], 404);
        }

        return response()->json(['registration' => $registration]);
    }

    public function updateRegistration(Request $request)
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validated = $request->validate([
            'id' => 'required|integer',
            'student_id' => 'required|string|max:25',
            'category' => 'required|string|max:10',
            'admission_year' => 'required|integer',
            'student_name' => 'required|string|max:100',
            'student_name_ar' => 'nullable|string|max:45',
            'date_of_birth' => 'nullable|date',
            'student_sex' => 'required|string|in:Male,Female',
            'student_nationality' => 'nullable|string|max:45',
            'birth_place' => 'nullable|string|max:100',
            'birth_place_ar' => 'nullable|string|max:100',
            'class' => 'nullable|string|max:45',
            'section' => 'nullable|string|max:45',
            'district' => 'nullable|string|max:45',
            'district_ar' => 'nullable|string|max:45',
        ]);

        $registration = StudentRegistration::where('id', $validated['id'])
            ->where('school_id', $schoolId)
            ->first();
        if (!$registration) {
            return response()->json(['message' => 'Registration not found'], 404);
        }

        $reviewMode = SchoolPortalSettings::isReviewOnly();
        if (
            $reviewMode
            && !in_array($registration->status, ['Pending Admin Approval', 'Approved', 'Returned'], true)
        ) {
            return response()->json(['message' => 'Only submitted students can be edited during review.'], 403);
        }

        if (!$reviewMode && $registration->is_locked) {
            return response()->json([
                'message' => 'This student record is locked after submission. Contact admin to make changes.'
            ], 403);
        }

        if (
            $reviewMode
            && (
                $validated['category'] !== $registration->category
                || (int) $validated['admission_year'] !== (int) $registration->admission_year
            )
        ) {
            return response()->json([
                'message' => 'Category and admission year are tied to the student registration number and cannot be changed here.',
            ], 422);
        }

        $approved = $registration->status === 'Approved';
        if (
            $approved
            && !DB::table('students_basic')->where('Student_ID', $registration->student_id)->exists()
        ) {
            return response()->json([
                'message' => 'The approved student record is missing from the central student register. Contact the administrator.',
            ], 409);
        }

        DB::transaction(function () use ($registration, $validated, $reviewMode, $approved) {
            $registration->update([
                'category' => $reviewMode ? $registration->category : $validated['category'],
                'admission_year' => $reviewMode ? $registration->admission_year : $validated['admission_year'],
                'student_name' => $validated['student_name'],
                'student_name_ar' => $validated['student_name_ar'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'student_sex' => $validated['student_sex'],
                'student_nationality' => $validated['student_nationality'] ?? null,
                'birth_place' => $validated['birth_place'] ?? null,
                'birth_place_ar' => $validated['birth_place_ar'] ?? null,
                'class' => $validated['class'] ?? null,
                'section' => $validated['section'] ?? null,
                'district' => $validated['district'] ?? null,
                'district_ar' => $validated['district_ar'] ?? null,
                'school_confirmed_at' => null,
            ]);

            if ($approved) {
                $this->syncApprovedStudentRecord($registration);
            }
        });

        return response()->json([
            'message' => 'Student registration updated. Review it again and confirm that the information is accurate.'
        ]);
    }

    private function syncApprovedStudentRecord(StudentRegistration $registration): void
    {
        $isIdaad = $registration->category === 'ID';

        DB::table('students_basic')
            ->where('Student_ID', $registration->student_id)
            ->update([
                'Student_Name' => $registration->student_name,
                'Student_Name_AR' => $registration->student_name_ar,
                'Date_of_Birth' => $registration->date_of_birth,
                'StudentSex' => $registration->student_sex,
                'StudentsNationality' => $registration->student_nationality,
                'Birth_Place' => $registration->birth_place,
                'Birth_Place_AR' => $registration->birth_place_ar,
                'District' => $registration->district,
                'District_AR' => $registration->district_ar,
                'Class' => $isIdaad ? 'Senior Four' : 'Senior Six',
                'Class_AR' => $isIdaad ? 'الإعدادية' : 'الثانوي',
                'Section' => $registration->section ?? 'Day',
                'admnyr' => $registration->admission_year,
            ]);
    }

    public function uploadRegistrationPhoto(Request $request)
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $request->validate([
            'student_id' => 'required|string',
            'photo' => 'required|image|mimes:jpeg,jpg,png|max:2048',
        ]);

        $registration = StudentRegistration::where('student_id', $request->student_id)
            ->where('school_id', $schoolId)
            ->first();

        if (!$registration) {
            return response()->json(['message' => 'Registration not found'], 404);
        }

        // Submitted / approved records are locked: the photo must not change behind the admin's back.
        if ($registration->is_locked) {
            return response()->json([
                'message' => 'This student record is locked after submission. Contact admin to unlock it before changing the photo.'
            ], 403);
        }

        $path = public_path('assets/student_photos');

        if (!file_exists($path)) {
            mkdir($path, 0755, true);
        }

        $oldImage = $path . '/' . $request->student_id . '.jpg';
        if (\Illuminate\Support\Facades\File::exists($oldImage)) {
            \Illuminate\Support\Facades\File::delete($oldImage);
        }

        $request->file('photo')->move($path, $request->student_id . '.jpg');

        // Update status since photo is now available
        $registration->status = 'Attached Image, Pending Submission';
        $registration->save();

        return response()->json([
            'message' => 'Photo uploaded successfully',
            'status' => $registration->status,
        ]);
    }

    public function removeRegistrationPhoto(Request $request)
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $request->validate(['student_id' => 'required|string']);

        $registration = StudentRegistration::where('student_id', $request->student_id)
            ->where('school_id', $schoolId)
            ->first();

        if (!$registration) {
            return response()->json(['message' => 'Registration not found'], 404);
        }

        // ROOT CAUSE GUARD: this endpoint used to work on locked (submitted / approved) students,
        // deleting the photo file and resetting the status while is_locked stayed true.
        if ($registration->is_locked) {
            return response()->json([
                'message' => 'This student record is locked after submission. Contact admin to unlock it before removing the photo.'
            ], 403);
        }

        $image = public_path('assets/student_photos/' . $request->student_id . '.jpg');
        if (\Illuminate\Support\Facades\File::exists($image)) {
            \Illuminate\Support\Facades\File::delete($image);
        }

        $registration->status = 'Pending Photo Submission';
        $registration->save();

        return response()->json(['message' => 'Photo removed successfully']);
    }

    // Add these methods to your SchoolsController.php file, before the closing brace of the class

    public function step3Students(Request $request)
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return response()->json(['students' => [], 'debug' => 'no session'], 200);
        }

        $this->syncSchoolPhotoStatuses($schoolId);

        $year = (int) $request->year;
        $category = trim($request->category);

        $students = StudentRegistration::where('school_id', (string) $schoolId)
            ->whereIn('status', [
                'Attached Image, Pending Submission',
                'Returned'
            ])
            ->where('admission_year', $year)
            ->where('category', $category)
            ->get();

        return response()->json([
            'students' => $students,
            'debug' => [
                'school_id' => (string) $schoolId,
                'year' => $year,
                'category' => $category,
                'count' => $students->count(),
            ]
        ]);
    }


    public function step3Submit(Request $request)
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $ids = json_decode($request->ids, true);
        $ids = is_array($ids) ? array_values(array_unique(array_filter(array_map('intval', $ids)))) : [];

        if (empty($ids)) {
            return response()->json(['message' => 'No students selected.'], 422);
        }

        // Only this school's students that are really ready to be sent.
        $eligible = StudentRegistration::whereIn('id', $ids)
            ->where('school_id', (string) $schoolId)
            ->whereIn('status', [
                'Attached Image, Pending Submission',
                'Returned'
            ])
            ->get();

        // SAFETY NET: the photo file on disk is the source of truth. A student whose photo is
        // not on the server is never sent to admin (the status alone can be stale).
        $ready = $eligible->filter(fn($r) => $this->registrationPhotoExists($r->student_id));
        $noPhoto = $eligible->reject(fn($r) => $this->registrationPhotoExists($r->student_id));

        if ($noPhoto->isNotEmpty()) {
            StudentRegistration::whereIn('id', $noPhoto->pluck('id')->all())
                ->where('status', 'Attached Image, Pending Submission')
                ->update(['status' => 'Pending Photo Submission', 'is_locked' => false]);
        }

        if ($ready->isEmpty()) {
            return response()->json([
                'message' => 'No student could be submitted: the photo is missing for '
                    . $noPhoto->pluck('student_id')->take(10)->implode(', ')
                    . '. Please attach the photo again.',
            ], 422);
        }

        $readyIds = $ready->pluck('id')->all();
        $submissionDocument = null;

        if ($request->hasFile('document')) {
            $file = $request->file('document');
            $originalName = $file->getClientOriginalName();
            $fileSize = $file->getSize();
            $fileType = $file->getMimeType();
            $extension = $file->getClientOriginalExtension();

            // Generate unique filename
            $fileName = 'submission_' . time() . '_' . uniqid() . '.' . $extension;

            // Store file
            $file->move(public_path('submission_docs'), $fileName);

            // Save document record
            $submissionDocument = SubmissionDocument::create([
                'submission_batch_id' => null,
                'file_name' => $originalName,
                'file_path' => 'submission_docs/' . $fileName,
                'file_type' => $fileType,
                'file_size' => $fileSize,
                'student_ids' => json_encode($readyIds),
                'school_id' => $schoolId,
            ]);
        }

        // Update student statuses and lock records
        StudentRegistration::whereIn('id', $readyIds)
            ->where('school_id', (string) $schoolId)
            ->whereIn('status', [
                'Attached Image, Pending Submission',
                'Returned'
            ])
            ->update([
                'status' => 'Pending Admin Approval',
                'is_locked' => true,
                'submitted_at' => now(),
                'submission_document_id' => $submissionDocument ? $submissionDocument->id : null
            ]);

        $message = count($readyIds) . ' student(s) submitted for admin approval successfully.';
        if ($noPhoto->isNotEmpty()) {
            $message .= ' ' . $noPhoto->count() . ' skipped because the photo is missing ('
                . $noPhoto->pluck('student_id')->take(10)->implode(', ') . ').';
        }

        return response()->json([
            'message' => $message,
            'document' => $submissionDocument,
            'skipped_no_photo' => $noPhoto->pluck('student_id')->values(),
        ]);
    }


    // Method to show the school's own submitted students (read-only — no re-registration)
    public function schoolSubmittedStudents()
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return redirect()->route('School.login')->with('error', 'Please login first');
        }

        $school = House::find($schoolId);

        if (!$school) {
            return redirect()->back()->with('error', 'School not found');
        }

        $years = Helper::academicYears();
        $schoolReviewMode = SchoolPortalSettings::isReviewOnly();

        return view('School.submitted-students', compact('school', 'years', 'schoolReviewMode'));
    }

    // Method to fetch (as JSON) the students this school has already submitted to admin
    public function getSubmittedStudents(Request $request)
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return response()->json(['registrations' => []], 200);
        }

        // NOTE: submitted_at was added in a later migration with no backfill, so
        // registrations submitted before that migration ran have submitted_at = NULL.
        // We key off status (the real signal of "already submitted") instead of
        // requiring submitted_at, so those existing/legacy records still show up.
        $query = StudentRegistration::where('school_id', $schoolId)
            ->whereIn('status', ['Pending Admin Approval', 'Approved', 'Returned']);

        if ($request->filled('year')) {
            $query->where('admission_year', $request->year);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $registrations = $query
            ->orderByRaw('COALESCE(submitted_at, created_at) desc')
            ->get();

        // Students from past years (e.g. 2025) were never registered through this
        // portal, so they only exist in the main students database - the same
        // source the admin "All Students" page reads. Show this school's students
        // from there too (as read-only "Approved" rows), skipping anyone already
        // listed above. They count as Approved, so hide them when filtering for
        // Pending or Returned.
        $legacy = collect();
        $schoolReviewMode = SchoolPortalSettings::isReviewOnly();
        $school = $schoolReviewMode ? null : House::find($schoolId);

        if ($school && (!$request->filled('status') || $request->status === 'Approved')) {
            $legacyQuery = StudentBasic::where('House', $school->House)
                ->whereNotIn('Student_ID', $registrations->pluck('student_id')->all());

            if ($request->filled('year')) {
                $legacyQuery->where('Student_ID', 'LIKE', '%-' . $request->year);
            }

            if ($request->filled('category')) {
                $legacyQuery->where('Student_ID', 'LIKE', $request->category === 'ID' ? '%-ID-%' : '%-TH-%');
            }

            $legacy = $legacyQuery->orderBy('Student_ID', 'desc')->get()->map(function ($s) {
                return [
                    'id' => null,
                    'legacy' => true,
                    'student_id' => $s->Student_ID,
                    'student_name' => $s->Student_Name,
                    'student_name_ar' => $s->Student_Name_AR,
                    'category' => str_contains($s->Student_ID, '-TH-') ? 'TH' : 'ID',
                    'class' => $s->Class,
                    'section' => $s->Section,
                    'admission_year' => $s->admnyr,
                    'student_sex' => $s->StudentSex,
                    'date_of_birth' => $s->Date_of_Birth,
                    'student_nationality' => $s->StudentsNationality,
                    'birth_place' => $s->Birth_Place,
                    'district' => $s->District,
                    'status' => 'Approved',
                    'submitted_at' => null,
                ];
            });
        }

        return response()->json([
            'registrations' => $registrations->toBase()->concat($legacy)->values(),
        ]);
    }

    public function confirmSubmittedStudent($id)
    {
        if (!SchoolPortalSettings::isReviewOnly()) {
            return response()->json(['message' => 'The school review window is not open.'], 423);
        }

        $schoolId = session('LoggedSchool');
        $registration = StudentRegistration::where('id', $id)
            ->where('school_id', $schoolId)
            ->whereIn('status', ['Pending Admin Approval', 'Approved', 'Returned'])
            ->first();

        if (!$registration) {
            return response()->json(['message' => 'Submitted student record not found.'], 404);
        }

        if (!$registration->school_confirmed_at) {
            $registration->school_confirmed_at = now();
            $registration->save();
        }

        return response()->json([
            'message' => 'The student information has been confirmed as accurate.',
            'school_confirmed_at' => $registration->school_confirmed_at,
        ]);
    }

    public function confirmSelectedSubmittedStudents(Request $request)
    {
        if (!SchoolPortalSettings::isReviewOnly()) {
            return response()->json(['message' => 'The school review window is not open.'], 423);
        }

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer|distinct',
        ]);
        $schoolId = session('LoggedSchool');
        $studentIds = $validated['ids'];
        $eligibleStatuses = ['Pending Admin Approval', 'Approved', 'Returned'];

        $eligibleCount = StudentRegistration::where('school_id', $schoolId)
            ->whereIn('id', $studentIds)
            ->whereIn('status', $eligibleStatuses)
            ->count();

        if ($eligibleCount !== count($studentIds)) {
            return response()->json([
                'message' => 'Some selected students are no longer available for confirmation. Refresh the list and try again.',
            ], 422);
        }

        $confirmedCount = StudentRegistration::where('school_id', $schoolId)
            ->whereIn('id', $studentIds)
            ->whereIn('status', $eligibleStatuses)
            ->whereNull('school_confirmed_at')
            ->update(['school_confirmed_at' => now()]);

        return response()->json([
            'message' => $confirmedCount > 0
                ? "{$confirmedCount} student(s) confirmed as accurate."
                : 'The selected students were already confirmed.',
            'confirmed_count' => $confirmedCount,
        ]);
    }

    // Download the school's own student list (any year, incl. past years) as a PDF.
    // This delegates to the admin "All Students" export so the PDF is identical,
    // but house_id is always forced to the logged-in school so a school can never
    // export another school's students.
    public function exportSchoolStudentsPDF(Request $request)
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return redirect()->route('School.login')->with('error', 'Please login first');
        }

        if (!House::find($schoolId)) {
            return redirect()->back()->with('error', 'School not found');
        }

        $request->validate([
            'year' => 'nullable|digits:4',
            'type' => 'nullable|in:idaad,thanawi',
        ]);

        $request->merge(['house_id' => $schoolId]);

        return app(StudentController::class)->exportAllStudentsPDF($request);
    }

    // Method to download a PDF information sheet for one submitted student
    public function downloadSubmittedStudentPDF($id)
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return redirect()->route('School.login')->with('error', 'Please login first');
        }

        $registration = StudentRegistration::where('id', $id)
            ->where('school_id', $schoolId)
            ->whereIn('status', ['Pending Admin Approval', 'Approved', 'Returned'])
            ->first();

        if (!$registration) {
            return response()->json(['message' => 'Submitted registration not found'], 404);
        }

        $school = House::find($schoolId);

        return $this->buildSubmittedStudentsPdf(collect([$registration]), $school, $registration->student_id . '.pdf');
    }

    // Method to download a single PDF containing several selected submitted students
    public function downloadSubmittedStudentsPDF(Request $request)
    {
        $schoolId = session('LoggedSchool');

        if (!$schoolId) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $ids = json_decode($request->ids, true);

        if (empty($ids)) {
            return response()->json(['message' => 'No students selected.'], 422);
        }

        $registrations = StudentRegistration::whereIn('id', $ids)
            ->where('school_id', $schoolId)
            ->whereIn('status', ['Pending Admin Approval', 'Approved', 'Returned'])
            ->orderBy('student_name')
            ->get();

        if ($registrations->isEmpty()) {
            return response()->json(['message' => 'No matching submitted students found.'], 404);
        }

        $school = House::find($schoolId);

        return $this->buildSubmittedStudentsPdf($registrations, $school, 'submitted_students_' . date('Y-m-d_His') . '.pdf');
    }

    // Shared PDF builder used by the single and bulk submitted-student downloads above
    private function buildSubmittedStudentsPdf($registrations, $school, $filename)
    {
        try {
            $data = [
                'students' => $registrations,
                'school' => $school,
                'generated_at' => now()->format('d-m-Y H:i'),
            ];

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $pdf = Pdf::loadView('School.pdf.submitted-students', $data);
            $pdf->setPaper('A4', 'portrait');
            $pdf->setOptions([
                'defaultFont' => 'sans-serif',
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false,
            ]);

            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Content-Length' => strlen($pdf->output()),
                'Cache-Control' => 'private, max-age=0, must-revalidate',
                'Pragma' => 'public',
            ]);
        } catch (\Exception $e) {
            Log::error('Submitted Students PDF Error: ' . $e->getMessage());

            return response()->json([
                'message' => 'Failed to generate PDF: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function adminStudentApprovals()
    {
        // One grouped query for every school/year that has registrations (replaces ~6 queries per school).
        $regStats = StudentRegistration::selectRaw(
            "school_id, admission_year, COUNT(*) AS total_registered, " .
            "SUM(CASE WHEN status = 'Pending Admin Approval' THEN 1 ELSE 0 END) AS pending_count, " .
            "SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) AS approved_count, " .
            "SUM(CASE WHEN status = 'Returned' THEN 1 ELSE 0 END) AS returned_count, " .
            "SUM(CASE WHEN status = 'Pending Photo Submission' THEN 1 ELSE 0 END) AS no_photo_count, " .
            "SUM(CASE WHEN status = 'Attached Image, Pending Submission' THEN 1 ELSE 0 END) AS unsubmitted_count, " .
            "MAX(updated_at) AS latest_submission, MIN(student_id) AS first_student_id"
        )
            ->groupBy('school_id', 'admission_year')
            ->get()
            ->keyBy(fn($r) => $r->school_id . '_' . $r->admission_year);

        // Every slot allocation, including schools that were given slots but have not registered anyone yet.
        $slotRows = SchoolRegistrationSlot::all()
            ->keyBy(fn($r) => $r->school_id . '_' . $r->admission_year);

        $keys = $regStats->keys()->merge($slotRows->keys())->unique();

        $schoolIds = $regStats->pluck('school_id')->merge($slotRows->pluck('school_id'))->unique()->values();
        $houses = House::whereIn('ID', $schoolIds)->get()->keyBy('ID');

        $schools = [];

        foreach ($keys as $key) {
            $reg = $regStats->get($key);
            $slot = $slotRows->get($key);

            $sid = $reg ? $reg->school_id : $slot->school_id;
            $year = $reg ? $reg->admission_year : $slot->admission_year;
            $house = $houses->get($sid);

            // Prefix used by the detail page (student_id LIKE 'IT-081-%').
            // With registrations it comes from the real student ids; otherwise from the school number.
            $parts = $reg && $reg->first_student_id ? explode('-', $reg->first_student_id) : [];
            if (count($parts) >= 2) {
                $prefix = $parts[0] . '-' . $parts[1];
            } else {
                $prefix = ($house && $house->Number) ? $house->Number : (string) $sid;
            }

            $schools[] = [
                'prefix' => $prefix,
                'school_id' => $sid,
                'admission_year' => $year,
                'school_name' => $house->House ?? $prefix,
                'pending_count' => $reg ? (int) $reg->pending_count : 0,
                'approved_count' => $reg ? (int) $reg->approved_count : 0,
                'returned_count' => $reg ? (int) $reg->returned_count : 0,
                // still with the school: no photo yet / photo attached but not sent to admin
                'no_photo_count' => $reg ? (int) $reg->no_photo_count : 0,
                'unsubmitted_count' => $reg ? (int) $reg->unsubmitted_count : 0,
                'total_registered' => $reg ? (int) $reg->total_registered : 0,
                'slots_allocated' => $slot ? $slot->slots_allocated : 0,
                'slots_used' => $slot ? $slot->slots_used : 0,
                'slots_remaining' => $slot ? $slot->slotsRemaining() : 0,
                'school_reg_open' => $slot ? $slot->registration_open : false,
                'latest_submission' => $reg ? $reg->latest_submission : null,
            ];
        }

        usort($schools, fn($a, $b) => [$b['pending_count'], $a['school_name'], $b['admission_year']]
            <=> [$a['pending_count'], $b['school_name'], $a['admission_year']]);

        $globalPeriod = RegistrationPeriod::active();
        $globalOpen = RegistrationPeriod::globallyOpen();
        $activeYear = AcademicYear::where('status', 'Active')->first();
        $allSchools = House::orderBy('House')->get();
        $schoolPortalMode = SchoolPortalSettings::mode();

        // All periods (any status) so records never "disappear" once closed - admin can always
        // see and re-activate a previous year/period from this list.
        $allPeriods = RegistrationPeriod::orderByDesc('admission_year')->orderByDesc('created_at')->get();

        
        return view('School.admin-approvals', compact(
            'schools',
            'globalPeriod',
            'globalOpen',
            'activeYear',
            'allSchools',
            'allPeriods',
            'schoolPortalMode'
        ));
    }

    public function updateSchoolPortalMode(Request $request)
    {
        $validated = $request->validate([
            'mode' => 'required|in:open,review,closed',
        ]);

        SchoolPortalSettings::setMode(
            $validated['mode'],
            session('LoggedStudent') ? (int) session('LoggedStudent') : null
        );

        $messages = [
            'open' => 'The full school portal is open.',
            'review' => 'Schools can now review, update, and confirm submitted student information.',
            'closed' => 'The school portal is now closed. Schools will see the marking-period closure notice until the examination results are released.',
        ];

        return redirect()->route('admin.student.approvals')->with('success', $messages[$validated['mode']]);
    }

    public function adminSchoolApprovalDetail($schoolPrefix)
    {
        $registrations = StudentRegistration::where('student_id', 'LIKE', $schoolPrefix . '-%')
            ->orderBy('student_id')
            ->get();

        $schoolId = $registrations->first()->school_id ?? null;

        // A school can hold slots without any registration yet: resolve it from its school number.
        if (!$schoolId) {
            $schoolId = House::where('Number', $schoolPrefix)->value('ID');
        }

        $schoolName = $schoolId ? (Helper::schoolNameByID($schoolId) ?? $schoolPrefix) : $schoolPrefix;

        $slot = $schoolId
            ? SchoolRegistrationSlot::where('school_id', $schoolId)->orderByDesc('admission_year')->first()
            : null;

        // Students whose photo file is not on the server (shown as a warning in the admin table).
        $missingPhotos = $registrations
            ->filter(fn($r) => !$this->registrationPhotoExists($r->student_id))
            ->pluck('student_id')
            ->values()
            ->all();

        return view('School.admin-approval-detail', compact('registrations', 'schoolPrefix', 'schoolName', 'slot', 'missingPhotos'));
    }

    public function adminUpdateApprovalStatus(Request $request)
    {
        $request->validate([
            'ids' => 'required|string',
            'action' => 'required|in:Approved,Rejected',
        ]);

        $ids = json_decode($request->ids, true);
        $action = $request->action;

        if (empty($ids)) {
            return response()->json(['message' => 'No students selected.'], 422);
        }

        $registrations = StudentRegistration::whereIn('id', $ids)
            ->where('status', 'Pending Admin Approval')
            ->get();

        if ($registrations->isEmpty()) {
            return response()->json(['message' => 'No matching records found.'], 404);
        }

        $approved = 0;
        $rejected = 0;
        $errors = [];

        foreach ($registrations as $reg) {
            if ($action === 'Approved') {
                try {
                    DB::transaction(function () use ($reg) {
                        $this->approveRegistrationRecord($reg);
                    });
                    $approved++;
                } catch (\Throwable $e) {
                    Log::error('Approve failed for ' . $reg->student_id . ': ' . $e->getMessage());
                    $errors[] = $reg->student_id . ': ' . $this->approvalFailureReason($e);
                }

            } else {
                $reg->status = 'Returned';
                $reg->is_locked = false;
                $reg->save();
                $rejected++;
            }
        }

        return response()->json([
            'message' => "$approved approved, $rejected returned.",
            'errors' => $errors,
            'approved' => $approved,
            'rejected' => $rejected,
        ]);
    }


    /**
     * Approve a single pending registration: copy it into students_basic
     * and mark the registration as Approved. Shared by the per-class
     * "Approve Selected" action and the global "Approve all Pending" action.
     */
    private function approveRegistrationRecord(StudentRegistration $reg): void
    {
        // Never approve a student whose photo is not on the server.
        if (!$this->registrationPhotoExists($reg->student_id)) {
            throw new \RuntimeException('Photo missing on the server - unlock the student so the school can re-attach it.');
        }

        // Remove existing record first so we always re-insert the latest approved data
        DB::table('students_basic')->where('Student_ID', $reg->student_id)->delete();

        $category = $reg->category;
        $class = $category === 'ID' ? 'Senior Four' : 'Senior Six';
        $classAR = $category === 'ID' ? 'الإعدادية' : 'الثانوي';

        DB::table('students_basic')->insert([
            'Student_ID' => $reg->student_id,
            'Student_Name' => $reg->student_name,
            'Student_Name_AR' => $reg->student_name_ar,
            'Date_of_Birth' => $reg->date_of_birth,
            'StudentSex' => $reg->student_sex,
            'StudentsNationality' => $reg->student_nationality,
            'House' => $reg->house,
            'admnyr' => $reg->admission_year,
            'EntryDate' => now(),
            'Section' => $reg->section ?? 'Day',
            'Class' => $class,
            'Class_AR' => $classAR,
            'state' => 'Active',
            'Birth_Place' => $reg->birth_place,
            'Birth_Place_AR' => $reg->birth_place_ar,
            'District' => $reg->district,
            'District_AR' => $reg->district_ar,
        ]);

        $reg->status = 'Approved';
        $reg->save();
    }

    /**
     * Short, human-readable reason an approval failed (e.g. the database's
     * "Data too long for column 'House'" instead of a generic message).
     */
    private function approvalFailureReason(\Throwable $e): string
    {
        $reason = ($e instanceof \Illuminate\Database\QueryException && isset($e->errorInfo[2]))
            ? $e->errorInfo[2]
            : $e->getMessage();

        return \Illuminate\Support\Str::limit(trim($reason), 160);
    }

    /**
     * Approve every registration still "Pending Admin Approval", across all schools.
     */
    public function adminApproveAllPending()
    {
        $approved = 0;
        $errors = [];

        StudentRegistration::where('status', 'Pending Admin Approval')
            ->orderBy('id')
            ->chunkById(200, function ($registrations) use (&$approved, &$errors) {
                foreach ($registrations as $reg) {
                    try {
                        DB::transaction(function () use ($reg) {
                            $this->approveRegistrationRecord($reg);
                        });
                        $approved++;
                    } catch (\Throwable $e) {
                        Log::error('Approve all pending failed for ' . $reg->student_id . ': ' . $e->getMessage());
                        $errors[] = $reg->student_id . ': ' . $this->approvalFailureReason($e);
                    }
                }
            });

        if ($approved === 0 && empty($errors)) {
            return response()->json(['message' => 'There are no pending students to approve.'], 404);
        }

        return response()->json([
            'message' => "$approved student(s) approved across all schools.",
            'approved' => $approved,
            'failed' => count($errors),
            'errors' => $errors,
        ]);
    }

    // =========================================================
    // PHOTO <-> STATUS SYNC
    // =========================================================

    /**
     * True when a real (non-empty) photo file exists for the given student ID.
     * The photo file on disk is the source of truth for "photo attached".
     */
    private function registrationPhotoExists(?string $studentId): bool
    {
        if (!$studentId) {
            return false;
        }

        $file = public_path('assets/student_photos/' . basename($studentId) . '.jpg');

        return is_file($file) && filesize($file) > 0;
    }

    /**
     * Self-heal for ONE school: any registration still marked "Pending Photo Submission"
     * whose photo is actually on disk is moved to "Attached Image, Pending Submission".
     *
     * Runs whenever the school opens its student list / Step 3, so photos that reached the
     * server by any route (passlip uploader, FTP copy, older code) never show "Pending Photo"
     * for a student who really has a photo. One-way only: it never removes or downgrades anything,
     * and never touches submitted / approved / returned records.
     */
    private function syncSchoolPhotoStatuses($schoolId): int
    {
        if (!$schoolId) {
            return 0;
        }

        try {
            $ids = [];

            StudentRegistration::where('school_id', (string) $schoolId)
                ->where('status', 'Pending Photo Submission')
                ->select('id', 'student_id')
                ->orderBy('id')
                ->chunkById(500, function ($rows) use (&$ids) {
                    foreach ($rows as $row) {
                        if ($this->registrationPhotoExists($row->student_id)) {
                            $ids[] = $row->id;
                        }
                    }
                });

            $fixed = 0;
            foreach (array_chunk($ids, 500) as $chunk) {
                $fixed += StudentRegistration::whereIn('id', $chunk)
                    ->where('status', 'Pending Photo Submission')
                    ->update(['status' => 'Attached Image, Pending Submission']);
            }

            if ($fixed > 0) {
                Log::info('School photo status auto-sync', ['school_id' => (string) $schoolId, 'fixed' => $fixed]);
            }

            return $fixed;
        } catch (\Throwable $e) {
            // Never let a repair problem break the school's page.
            Log::warning('School photo status auto-sync failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Repair registrations whose photo is on disk but whose status never moved on.
     *
     *   Pending Photo Submission  + photo on disk  ->  Attached Image, Pending Submission
     *
     * Optionally (revert_missing=1) the opposite as well:
     *
     *   Attached Image, Pending Submission + NO photo on disk -> Pending Photo Submission
     *
     * Safe by default: without run=1 nothing is written, the endpoint only reports
     * what it WOULD change. Never touches submitted / approved / returned records.
     *
     * Optional filters: school_id, admission_year
     *
     *   GET  /school/admin/student-approvals/sync-photo-status             (preview)
     *   GET  /school/admin/student-approvals/sync-photo-status?run=1       (apply)
     *   GET  /school/admin/student-approvals/sync-photo-status?run=1&revert_missing=1
     */
    public function adminSyncPhotoStatuses(Request $request)
    {
        $apply = $request->boolean('run');
        $revert = $request->boolean('revert_missing');

        $toAttach = [];   // registration id => student_id
        $toRevert = [];

        StudentRegistration::query()
            ->when($request->filled('school_id'), fn($q) => $q->where('school_id', (string) $request->school_id))
            ->when($request->filled('admission_year'), fn($q) => $q->where('admission_year', (int) $request->admission_year))
            ->whereIn('status', ['Pending Photo Submission', 'Attached Image, Pending Submission'])
            ->select('id', 'student_id', 'status')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use (&$toAttach, &$toRevert) {
                foreach ($rows as $row) {
                    $hasPhoto = $this->registrationPhotoExists($row->student_id);

                    if ($row->status === 'Pending Photo Submission' && $hasPhoto) {
                        $toAttach[$row->id] = $row->student_id;
                    } elseif ($row->status === 'Attached Image, Pending Submission' && !$hasPhoto) {
                        $toRevert[$row->id] = $row->student_id;
                    }
                }
            });

        $attached = 0;
        $reverted = 0;

        if ($apply) {
            foreach (array_chunk(array_keys($toAttach), 500) as $ids) {
                $attached += StudentRegistration::whereIn('id', $ids)
                    ->where('status', 'Pending Photo Submission')
                    ->update(['status' => 'Attached Image, Pending Submission']);
            }

            if ($revert) {
                foreach (array_chunk(array_keys($toRevert), 500) as $ids) {
                    $reverted += StudentRegistration::whereIn('id', $ids)
                        ->where('status', 'Attached Image, Pending Submission')
                        ->update(['status' => 'Pending Photo Submission', 'is_locked' => false]);
                }
            }

            Log::info('Photo status sync applied', [
                'by' => session('LoggedStudent'),
                'attached' => $attached,
                'reverted' => $reverted,
            ]);
        }

        return response()->json([
            'mode' => $apply ? 'applied' : 'preview (nothing changed - add ?run=1 to apply)',
            'photo_found_status_stuck' => count($toAttach),
            'status_updated' => $attached,
            'attached_but_photo_missing' => count($toRevert),
            'reverted_to_pending_photo' => $reverted,
            'sample_stuck_student_ids' => array_slice(array_values($toAttach), 0, 50),
            'sample_missing_photo_student_ids' => array_slice(array_values($toRevert), 0, 50),
        ]);
    }

    // =========================================================
    // BULK SUBMIT TO ADMIN (for schools that never pressed "Submit")
    // =========================================================

    /** The minimum the school registration form itself insists on. */
    private const BULK_SUBMIT_CORE_FIELDS = [
        'student_id' => 'Student ID',
        'student_name' => 'Name',
        'student_sex' => 'Sex',
        'category' => 'Category',
        'admission_year' => 'Admission year',
    ];

    /** Extra details expected on a "complete" record (used unless strict=0). */
    private const BULK_SUBMIT_PROFILE_FIELDS = [
        'date_of_birth' => 'Date of birth',
        'student_nationality' => 'Nationality',
        'birth_place' => 'Place of birth',
        'district' => 'District',
    ];

    /**
     * Push every registration that is READY (details filled + photo on disk) into the
     * normal approval queue, exactly as if the school had pressed Submit in step 3:
     *
     *   status -> Pending Admin Approval, is_locked -> true, submitted_at -> now
     *
     * Registrations that are not ready are skipped and reported with the reason.
     * Returned (rejected by admin) and already submitted/approved records are never touched.
     *
     * Without run=1 it only PREVIEWS (nothing is written).
     *
     * Optional filters: school_id, admission_year, category (ID|SC...), strict=0
     *
     *   GET  /school/admin/student-approvals/bulk-submit            (preview)
     *   GET  /school/admin/student-approvals/bulk-submit?run=1      (do it)
     *   POST /school/admin/student-approvals/bulk-submit  run=1     (used by the UI button)
     */
    public function adminBulkSubmitReady(Request $request)
    {
        $apply = $request->boolean('run');
        $strict = $request->has('strict') ? $request->boolean('strict') : true;

        $required = self::BULK_SUBMIT_CORE_FIELDS + ($strict ? self::BULK_SUBMIT_PROFILE_FIELDS : []);

        $readyIds = [];
        $schools = [];          // school_id => counters
        $skipped = [];          // detail rows for admin to chase (capped below)
        $totals = ['scanned' => 0, 'ready' => 0, 'incomplete' => 0, 'no_photo' => 0, 'no_students_schools' => 0];
        $readyBySchoolYear = [];   // school_id => [admission_year => ready count]

        StudentRegistration::query()
            ->when($request->filled('school_id'), fn($q) => $q->where('school_id', (string) $request->school_id))
            ->when($request->filled('admission_year'), fn($q) => $q->where('admission_year', (int) $request->admission_year))
            ->when($request->filled('category'), fn($q) => $q->where('category', trim($request->category)))
            ->whereIn('status', ['Pending Photo Submission', 'Attached Image, Pending Submission'])
            ->orderBy('id')
            ->chunkById(500, function ($rows) use (&$readyIds, &$schools, &$skipped, &$totals, &$readyBySchoolYear, $required) {
                foreach ($rows as $reg) {
                    $totals['scanned']++;

                    $sid = (string) $reg->school_id;
                    if (!isset($schools[$sid])) {
                        $schools[$sid] = [
                            'school_id' => $sid,
                            'school_name' => Helper::schoolNameByID($sid) ?? $sid,
                            'ready' => 0,
                            'incomplete' => 0,
                            'no_photo' => 0,
                        ];
                    }

                    $missing = [];
                    foreach ($required as $field => $label) {
                        if (trim((string) $reg->{$field}) === '') {
                            $missing[] = $label;
                        }
                    }

                    if ($missing) {
                        $schools[$sid]['incomplete']++;
                        $totals['incomplete']++;
                        $skipped[] = [
                            'student_id' => $reg->student_id,
                            'name' => $reg->student_name,
                            'school' => $schools[$sid]['school_name'],
                            'reason' => 'Missing: ' . implode(', ', $missing),
                        ];
                        continue;
                    }

                    if (!$this->registrationPhotoExists($reg->student_id)) {
                        $schools[$sid]['no_photo']++;
                        $totals['no_photo']++;
                        $skipped[] = [
                            'student_id' => $reg->student_id,
                            'name' => $reg->student_name,
                            'school' => $schools[$sid]['school_name'],
                            'reason' => 'No photo attached',
                        ];
                        continue;
                    }

                    $schools[$sid]['ready']++;
                    $totals['ready']++;
                    $readyIds[] = $reg->id;
                    $yr = (int) $reg->admission_year;
                    $readyBySchoolYear[$sid][$yr] = ($readyBySchoolYear[$sid][$yr] ?? 0) + 1;
                }
            });

        $submitted = 0;

        if ($apply && $readyIds) {
            DB::transaction(function () use ($readyIds, &$submitted) {
                foreach (array_chunk($readyIds, 500) as $ids) {
                    // The status guard keeps this safe if a school submits at the same moment.
                    $submitted += StudentRegistration::whereIn('id', $ids)
                        ->whereIn('status', ['Pending Photo Submission', 'Attached Image, Pending Submission'])
                        ->update([
                            'status' => 'Pending Admin Approval',
                            'is_locked' => true,
                            'submitted_at' => now(),
                            'submission_document_id' => null,
                        ]);
                }
            });

            Log::info('Bulk submit to admin applied', [
                'by' => session('LoggedStudent'),
                'submitted' => $submitted,
                'filters' => $request->only(['school_id', 'admission_year', 'category', 'strict']),
            ]);
        }

        // ── Slot overview: "students / (slots)" per school for the slot year ─────────
        // students = already sent to admin (pending approval / approved / returned) + ready right now.
        // Schools that were given slots but have NO students at all are flagged (shown red in the UI),
        // including schools that never registered anyone and so are not in the scan above.
        $slotYear = $request->filled('admission_year')
            ? (int) $request->admission_year
            : (int) (AcademicYear::where('status', 'Active')->value('year_en')
                ?: SchoolRegistrationSlot::max('admission_year'));

        $slotRows = SchoolRegistrationSlot::where('admission_year', $slotYear)
            ->where('slots_allocated', '>', 0)
            ->when($request->filled('school_id'), fn($q) => $q->where('school_id', (string) $request->school_id))
            ->get()
            ->keyBy(fn($r) => (string) $r->school_id);

        $sentBySchool = StudentRegistration::where('admission_year', $slotYear)
            ->whereIn('status', ['Pending Admin Approval', 'Approved', 'Returned'])
            ->when($request->filled('school_id'), fn($q) => $q->where('school_id', (string) $request->school_id))
            ->selectRaw('school_id, COUNT(*) as c')
            ->groupBy('school_id')
            ->pluck('c', 'school_id');

        foreach ($slotRows as $sid => $slotRow) {
            if (!isset($schools[$sid])) {
                $schools[$sid] = [
                    'school_id' => $sid,
                    'school_name' => Helper::schoolNameByID($sid) ?? $sid,
                    'ready' => 0,
                    'incomplete' => 0,
                    'no_photo' => 0,
                ];
            }
        }

        foreach ($schools as $sid => $row) {
            $slots = isset($slotRows[$sid]) ? (int) $slotRows[$sid]->slots_allocated : null;
            $sent = (int) ($sentBySchool[$sid] ?? 0);
            $readyYear = (int) ($readyBySchoolYear[$sid][$slotYear] ?? 0);
            $students = $sent + $readyYear;

            $schools[$sid]['slots'] = $slots;
            $schools[$sid]['sent'] = $sent;
            $schools[$sid]['students'] = $students;
            $schools[$sid]['no_students'] = $slots !== null && $students === 0;

            if ($schools[$sid]['no_students']) {
                $totals['no_students_schools']++;
            }
        }

        // Red (slots but no students) first, then most ready first, then by name.
        $schools = collect($schools)
            ->sortBy([
                fn($a, $b) => (int) $b['no_students'] <=> (int) $a['no_students'],
                fn($a, $b) => $b['ready'] <=> $a['ready'],
                fn($a, $b) => strcmp((string) $a['school_name'], (string) $b['school_name']),
            ])
            ->values()
            ->all();

        return response()->json([
            'mode' => $apply ? 'applied' : 'preview',
            'message' => $apply
                ? "$submitted student(s) submitted for admin approval."
                : "{$totals['ready']} student(s) are ready to be submitted.",
            'totals' => $totals,
            'slot_year' => $slotYear,
            'submitted' => $submitted,
            'schools' => $schools,
            'skipped_total' => count($skipped),
            'skipped' => array_slice($skipped, 0, 100),
        ]);
    }

    // =========================================================
    // EXPORT "READY" STUDENTS TO PDF
    // =========================================================

    /**
     * Download a PDF of exactly what "Submit Ready Students" would send to the approval queue
     * (details filled + photo on disk), grouped per school, followed by the students that would
     * be left with their schools and the reason. READ-ONLY: nothing is changed in the database.
     *
     * Same optional filters as adminBulkSubmitReady: school_id, admission_year, category, strict=0
     *
     *   GET /school/admin/student-approvals/export-ready-pdf
     */
    public function adminExportReadyStudentsPDF(Request $request)
    {
        @set_time_limit(300);
        @ini_set('memory_limit', '1024M');

        try {
            $strict = $request->has('strict') ? $request->boolean('strict') : true;
            $required = self::BULK_SUBMIT_CORE_FIELDS + ($strict ? self::BULK_SUBMIT_PROFILE_FIELDS : []);

            $schoolNames = [];
            $schools = [];      // school_id => summary counters
            $ready = [];        // school_id => [student rows]
            $notReady = [];     // student rows that will stay with their school
            $readyBySchoolYear = [];
            $totals = ['scanned' => 0, 'ready' => 0, 'incomplete' => 0, 'no_photo' => 0];

            $nameOf = function ($sid) use (&$schoolNames) {
                return $schoolNames[$sid] ??= (Helper::schoolNameByID($sid) ?: $sid);
            };

            StudentRegistration::query()
                ->select([
                    'id', 'school_id', 'category', 'admission_year', 'student_id', 'student_name',
                    'student_sex', 'date_of_birth', 'student_nationality', 'birth_place',
                    'district', 'class', 'section', 'status',
                ])
                ->when($request->filled('school_id'), fn($q) => $q->where('school_id', (string) $request->school_id))
                ->when($request->filled('admission_year'), fn($q) => $q->where('admission_year', (int) $request->admission_year))
                ->when($request->filled('category'), fn($q) => $q->where('category', trim($request->category)))
                ->whereIn('status', ['Pending Photo Submission', 'Attached Image, Pending Submission'])
                ->chunkById(500, function ($rows) use (&$schools, &$ready, &$notReady, &$totals, &$readyBySchoolYear, $required, $nameOf) {
                    foreach ($rows as $reg) {
                        $totals['scanned']++;
                        $sid = (string) $reg->school_id;

                        $schools[$sid] ??= [
                            'school_id' => $sid,
                            'school_name' => $nameOf($sid),
                            'ready' => 0, 'incomplete' => 0, 'no_photo' => 0,
                        ];

                        $row = [
                            'student_id' => $reg->student_id,
                            'name' => $reg->student_name,
                            'sex' => $reg->student_sex,
                            'category' => $reg->category === 'ID' ? 'Idaad' : 'Thanawi',
                            'dob' => $reg->date_of_birth ? $reg->date_of_birth->format('d/m/Y') : null,
                            'nationality' => $reg->student_nationality,
                            'birth_place' => $reg->birth_place,
                            'district' => $reg->district,
                            'class' => $reg->class,
                            'section' => $reg->section,
                            'year' => $reg->admission_year,
                        ];

                        $missing = [];
                        foreach ($required as $field => $label) {
                            if (trim((string) $reg->{$field}) === '') {
                                $missing[] = $label;
                            }
                        }

                        if ($missing) {
                            $schools[$sid]['incomplete']++;
                            $totals['incomplete']++;
                            $notReady[] = $row + ['school' => $schools[$sid]['school_name'], 'reason' => 'Missing: ' . implode(', ', $missing)];
                            continue;
                        }

                        if (!$this->registrationPhotoExists($reg->student_id)) {
                            $schools[$sid]['no_photo']++;
                            $totals['no_photo']++;
                            $notReady[] = $row + ['school' => $schools[$sid]['school_name'], 'reason' => 'No photo attached'];
                            continue;
                        }

                        $schools[$sid]['ready']++;
                        $totals['ready']++;
                        $yr = (int) $reg->admission_year;
                        $readyBySchoolYear[$sid][$yr] = ($readyBySchoolYear[$sid][$yr] ?? 0) + 1;
                    }
                });

            // ── Slot overview (same numbers as the Submit Ready Students preview) ────────
            $slotYear = $request->filled('admission_year')
                ? (int) $request->admission_year
                : (int) (AcademicYear::where('status', 'Active')->value('year_en')
                    ?: SchoolRegistrationSlot::max('admission_year'));

            $slotRows = SchoolRegistrationSlot::where('admission_year', $slotYear)
                ->where('slots_allocated', '>', 0)
                ->when($request->filled('school_id'), fn($q) => $q->where('school_id', (string) $request->school_id))
                ->get()
                ->keyBy(fn($r) => (string) $r->school_id);

            $sentBySchool = StudentRegistration::where('admission_year', $slotYear)
                ->whereIn('status', ['Pending Admin Approval', 'Approved', 'Returned'])
                ->when($request->filled('school_id'), fn($q) => $q->where('school_id', (string) $request->school_id))
                ->selectRaw('school_id, COUNT(*) as c')
                ->groupBy('school_id')
                ->pluck('c', 'school_id');

            foreach ($slotRows as $sid => $slotRow) {
                $schools[$sid] ??= [
                    'school_id' => (string) $sid,
                    'school_name' => $nameOf((string) $sid),
                    'ready' => 0, 'incomplete' => 0, 'no_photo' => 0,
                ];
            }

            foreach ($schools as $sid => $row) {
                $slots = isset($slotRows[$sid]) ? (int) $slotRows[$sid]->slots_allocated : null;
                $sent = (int) ($sentBySchool[$sid] ?? 0);
                $students = $sent + (int) ($readyBySchoolYear[$sid][$slotYear] ?? 0);

                $schools[$sid]['slots'] = $slots;
                $schools[$sid]['students'] = $students;
                $schools[$sid]['no_students'] = $slots !== null && $students === 0;
            }

            // ── Ordering: schools A-Z, students A-Z inside each school ────────────────────
            // Only schools that still have students needing attention (incomplete details / no photo)
            $schools = collect($schools)
                ->filter(fn($s) => ((int) $s['incomplete'] > 0) || ((int) $s['no_photo'] > 0))
                ->sortBy(fn($s) => mb_strtolower((string) $s['school_name']))
                ->values()
                ->all();

            foreach ($ready as $sid => $list) {
                usort($list, fn($a, $b) => strcasecmp((string) $a['name'], (string) $b['name']));
                $ready[$sid] = $list;
            }

            usort($notReady, fn($a, $b) => strcasecmp((string) $a['school'], (string) $b['school'])
                ?: strcasecmp((string) $a['name'], (string) $b['name']));

            $filters = array_filter([
                'School' => $request->filled('school_id') ? $nameOf((string) $request->school_id) : null,
                'Admission year' => $request->filled('admission_year') ? (int) $request->admission_year : null,
                'Category' => $request->filled('category') ? ($request->category === 'ID' ? 'Idaad' : 'Thanawi') : null,
            ]);

            $data = [
                'schools' => $schools,
                'ready' => $ready,
                'notReady' => $notReady,
                'totals' => $totals,
                'slotYear' => $slotYear,
                'strict' => $strict,
                'filters' => $filters,
                'generated_at' => now()->format('d-m-Y H:i'),
            ];

            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            $pdf = Pdf::loadView('School.pdf.ready-students', $data);
            $pdf->setPaper('A4', 'landscape');
            $pdf->setOptions([
                'defaultFont' => 'sans-serif',
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => false,
                'isJavascriptEnabled' => false,
            ]);

            $output = $pdf->output();

            return response($output, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="ready_students_' . date('Y-m-d_His') . '.pdf"',
                'Content-Length' => strlen($output),
                'Cache-Control' => 'private, max-age=0, must-revalidate',
                'Pragma' => 'public',
            ]);
        } catch (\Throwable $e) {
            Log::error('Ready Students PDF Error: ' . $e->getMessage());

            return response()->json([
                'message' => 'Failed to generate PDF: ' . $e->getMessage(),
            ], 500);
        }
    }

    // =========================================================
    // SLOT MANAGEMENT METHODS
    // =========================================================

    public function adminSearchSchoolsForSlots(Request $request)
    {
        $q = trim($request->input('q', ''));

        $schools = House::when($q, function ($query) use ($q) {
            $query->where('House', 'LIKE', "%{$q}%")
                ->orWhere('Number', 'LIKE', "%{$q}%");
        })
            ->orderBy('House')
            ->limit(25)
            ->get(['ID', 'House', 'Number', 'Location']);

        $activeYear = AcademicYear::where('status', 'Active')->first();
        $year = $activeYear ? (int) $activeYear->year_en : (int) date('Y');

        $schools = $schools->map(function ($school) use ($year) {
            $slot = SchoolRegistrationSlot::where('school_id', $school->ID)
                ->where('admission_year', $year)
                ->first();

            $school->slot = $slot ? [
                'id' => $slot->id,
                'slots_allocated' => $slot->slots_allocated,
                'slots_used' => $slot->slots_used,
                'slots_remaining' => $slot->slotsRemaining(),
                'registration_open' => (bool) $slot->registration_open,
            ] : null;

            return $school;
        });

        return response()->json(['schools' => $schools, 'year' => $year]);
    }

    public function adminAssignSlots(Request $request)
    {
        $request->validate([
            'school_id' => 'required',
            'admission_year' => 'required|integer',
            'slots' => 'required|integer|min:1|max:1000',
            'reason' => 'nullable|string|max:255',
        ]);

        $adminId = session('LoggedAdmin') ?? session('LoggedStudent');

        $slot = SchoolRegistrationSlot::firstOrCreate(
            ['school_id' => $request->school_id, 'admission_year' => (int) $request->admission_year],
            ['slots_allocated' => 0, 'slots_used' => 0, 'registration_open' => true, 'allocated_by' => $adminId]
        );

        $slot->syncUsed();
        $slot->slots_allocated += (int) $request->slots;
        $slot->registration_open = true;
        $slot->allocated_by = $adminId;
        $slot->save();

        SchoolSlotHistory::create([
            'school_id' => $request->school_id,
            'admission_year' => (int) $request->admission_year,
            'slots_added' => (int) $request->slots,
            'total_after' => $slot->slots_allocated,
            'reason' => $request->reason,
            'added_by' => $adminId,
        ]);

        return response()->json([
            'message' => $request->slots . ' slot(s) added successfully.',
            'slots_allocated' => $slot->slots_allocated,
            'slots_used' => $slot->slots_used,
            'slots_remaining' => $slot->slotsRemaining(),
        ]);
    }

    public function adminEditSlots(Request $request)
    {
        $request->validate([
            'school_id' => 'required',
            'admission_year' => 'required|integer',
            'slots_allocated' => 'required|integer|min:0|max:5000',
            'reason' => 'nullable|string|max:255',
        ]);

        $adminId = session('LoggedAdmin') ?? session('LoggedStudent');

        $slot = SchoolRegistrationSlot::firstOrCreate(
            ['school_id' => $request->school_id, 'admission_year' => (int) $request->admission_year],
            ['slots_allocated' => 0, 'slots_used' => 0, 'registration_open' => true, 'allocated_by' => $adminId]
        );

        $slot->syncUsed();

        $newTotal = (int) $request->slots_allocated;

        if ($newTotal < $slot->slots_used) {
            return response()->json([
                'message' => "Cannot set allocation below the {$slot->slots_used} slot(s) already used by this school.",
            ], 422);
        }

        $diff = $newTotal - $slot->slots_allocated;

        if ($diff === 0) {
            return response()->json([
                'message' => 'No change - allocation is already ' . $newTotal . '.',
                'slots_allocated' => $slot->slots_allocated,
                'slots_used' => $slot->slots_used,
                'slots_remaining' => $slot->slotsRemaining(),
            ]);
        }

        $slot->slots_allocated = $newTotal;
        $slot->allocated_by = $adminId;
        $slot->save();

        SchoolSlotHistory::create([
            'school_id' => $request->school_id,
            'admission_year' => (int) $request->admission_year,
            'slots_added' => $diff,
            'total_after' => $slot->slots_allocated,
            'reason' => $request->reason ?: 'Manual edit of allocation',
            'added_by' => $adminId,
        ]);

        return response()->json([
            'message' => 'Slot allocation updated to ' . $newTotal . ' successfully.',
            'slots_allocated' => $slot->slots_allocated,
            'slots_used' => $slot->slots_used,
            'slots_remaining' => $slot->slotsRemaining(),
        ]);
    }

    public function adminToggleSchoolRegistration(Request $request)
    {
        $request->validate([
            'school_id' => 'required',
            'admission_year' => 'required|integer',
            'open' => 'required|boolean',
        ]);

        $slot = SchoolRegistrationSlot::firstOrCreate(
            ['school_id' => $request->school_id, 'admission_year' => (int) $request->admission_year],
            ['slots_allocated' => 0, 'slots_used' => 0, 'registration_open' => false]
        );

        $slot->registration_open = (bool) $request->open;
        $slot->save();

        $status = $slot->registration_open ? 'opened' : 'closed';

        return response()->json([
            'message' => "Registration {$status} for this school.",
            'registration_open' => $slot->registration_open,
        ]);
    }

    public function adminSlotHistory(Request $request)
    {
        $request->validate([
            'school_id' => 'required',
            'admission_year' => 'required|integer',
        ]);

        $history = SchoolSlotHistory::where('school_id', $request->school_id)
            ->where('admission_year', (int) $request->admission_year)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['history' => $history]);
    }

    // =========================================================
    // GLOBAL REGISTRATION PERIOD METHODS
    // =========================================================

    public function adminSaveRegistrationPeriod(Request $request)
    {
        $request->validate([
            'name' => 'nullable|string|max:100',
            'admission_year' => 'required|integer',
            'opens_at' => 'nullable|date',
            'closes_at' => 'nullable|date',
            'is_active' => 'required|boolean',
        ]);

        $adminId = session('LoggedAdmin') ?? session('LoggedStudent');

        try {
            if ($request->is_active) {
                RegistrationPeriod::where('status', RegistrationPeriod::STATUS_ACTIVE)
                    ->update(['status' => RegistrationPeriod::STATUS_CLOSED, 'is_active' => false]);
            }

            $period = RegistrationPeriod::create([
                'name' => $request->name,
                'admission_year' => (int) $request->admission_year,
                'opens_at' => $request->opens_at ?: null,
                'closes_at' => $request->closes_at ?: null,
                'is_active' => (bool) $request->is_active,
                'status' => $request->is_active ? RegistrationPeriod::STATUS_ACTIVE : RegistrationPeriod::STATUS_CLOSED,
                'created_by' => $adminId,
            ]);

            return response()->json([
                'message' => 'Registration period saved' . ($request->is_active ? ' and activated.' : '.'),
                'period' => $period,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Database error: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function adminUpdateRegistrationPeriod(Request $request, $id)
    {
        $request->validate([
            'name' => 'nullable|string|max:100',
            'admission_year' => 'nullable|integer',
            'opens_at' => 'nullable|date',
            'closes_at' => 'nullable|date',
            'is_active' => 'required|boolean',
        ]);

        $period = RegistrationPeriod::findOrFail($id);

        if ($request->is_active && !$period->is_active) {
            RegistrationPeriod::where('status', RegistrationPeriod::STATUS_ACTIVE)
                ->update(['status' => RegistrationPeriod::STATUS_CLOSED, 'is_active' => false]);
        }

        $period->update([
            'name' => $request->name ?: $period->name,
            'admission_year' => $request->admission_year ?: $period->admission_year,
            'opens_at' => $request->opens_at ?: null,
            'closes_at' => $request->closes_at ?: null,
            'is_active' => (bool) $request->is_active,
            'status' => $request->is_active ? RegistrationPeriod::STATUS_ACTIVE : RegistrationPeriod::STATUS_CLOSED,
        ]);

        return response()->json(['message' => 'Period updated.', 'period' => $period]);
    }

    /**
     * Change a period's status without ever deleting it, so it always stays visible
     * in "All Registration Periods" and can be re-activated later.
     * Accepts: active | closed | archived
     */
    public function adminSetRegistrationPeriodStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:active,closed,archived',
        ]);

        $period = RegistrationPeriod::findOrFail($id);

        switch ($request->status) {
            case RegistrationPeriod::STATUS_ACTIVE:
                $period->activate();
                $message = 'Registration period activated. Any other active period was automatically closed.';
                break;
            case RegistrationPeriod::STATUS_ARCHIVED:
                $period->archive();
                $message = 'Registration period archived.';
                break;
            default:
                $period->close();
                $message = 'Registration period closed. It stays in the list and can be re-activated any time.';
                break;
        }

        return response()->json(['message' => $message, 'period' => $period->fresh()]);
    }

    public function adminDeleteRegistrationPeriod($id)
    {
        $period = RegistrationPeriod::findOrFail($id);

        if ($period->status === RegistrationPeriod::STATUS_ACTIVE) {
            return response()->json([
                'message' => 'This period is currently active. Close it first before deleting.',
            ], 422);
        }

        $period->delete();
        return response()->json(['message' => 'Period permanently deleted.']);
    }

    // Admin: Toggle lock status on a single student registration
    public function adminToggleStudentLock(Request $request)
    {
        $request->validate([
            'id' => 'required|integer',
            'lock' => 'required|boolean',
        ]);

        $reg = StudentRegistration::findOrFail($request->id);
        $hasPhoto = $this->registrationPhotoExists($reg->student_id);

        // The admin decides: a student may be locked even without a photo (the admin page warns
        // about it first). It is never a dead end because Unlock is always available on that page.
        $reg->is_locked = (bool) $request->lock;

        if (!$reg->is_locked) {
            // Unlocking: put the status back in step with what is really on disk so the
            // school can edit / attach the photo and resubmit.
            if ($reg->status === 'Pending Admin Approval') {
                $reg->status = $hasPhoto ? 'Attached Image, Pending Submission' : 'Pending Photo Submission';
                $reg->submitted_at = null;
            } elseif ($reg->status === 'Attached Image, Pending Submission' && !$hasPhoto) {
                $reg->status = 'Pending Photo Submission';
            } elseif ($reg->status === 'Pending Photo Submission' && $hasPhoto) {
                $reg->status = 'Attached Image, Pending Submission';
            }
        }

        $reg->save();

        return response()->json([
            'message' => $reg->is_locked ? 'Student locked.' : 'Student unlocked — school can now edit and resubmit.',
            'is_locked' => $reg->is_locked,
            'status' => $reg->status,
        ]);
    }
}