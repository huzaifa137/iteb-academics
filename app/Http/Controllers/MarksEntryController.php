<?php

namespace App\Http\Controllers;

use App\Models\House;
use App\Services\MarkingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Per-question marks entry (year → school → level → subject → students).
 */
class MarksEntryController extends Controller
{
    public function index()
    {
        $userId = MarkingService::userId();

        $papers = MarkingService::entryPapers($userId)->map(fn($p) => [
            'year' => (int) $p->year,
            'level' => $p->category,
            'subject_id' => (int) $p->subject_id,
            'name' => $p->md_name,
            'name_ar' => $p->md_name_ar,
            'code' => $p->md_code,
            'questions' => (int) $p->question_count,
        ])->values();

        $schools = House::select('Number', 'House')->orderBy('Number')->get()
            ->map(fn($h) => ['number' => $h->Number, 'name' => $h->House])->values();

        return view('marking.entry', [
            'papers' => $papers,
            'schools' => $schools,
            'isAdmin' => MarkingService::isAdmin(),
        ]);
    }

    public function students(Request $request): JsonResponse
    {
        $data = $request->validate([
            'year' => 'required|integer',
            'school' => 'required|string|max:30',
            'level' => 'required|in:TH,ID',
            'subject_id' => 'required|integer',
        ]);

        $userId = MarkingService::userId();
        $subjectId = (int) $data['subject_id'];

        if (!MarkingService::canEnter($userId, (int) $data['year'], $data['level'], $subjectId)) {
            return response()->json(['message' => 'You are not assigned to this paper.'], 403);
        }

        $setting = MarkingService::setting((int) $data['year'], $data['level'], $subjectId);
        if (!$setting) {
            return response()->json(['message' => 'The administrator has not set up this paper yet.'], 422);
        }

        $ids = MarkingService::studentIds((int) $data['year'], $data['level'], $data['school']);
        $marks = MarkingService::questionMarks($ids, $subjectId);
        $cases = MarkingService::isAdmin() ? MarkingService::caseMap($ids) : [];
        $count = (int) $setting->question_count;

        $students = [];
        foreach ($ids as $id) {
            $m = $marks[$id] ?? [];
            $case = $cases[$id] ?? null;
            $students[] = [
                'id' => $id,
                'marks' => (object) $m,
                'entered' => count($m),
                'total' => round(array_sum($m), 2),
                'complete' => MarkingService::isCompleteForQuestionNumbers($setting->sections, array_map('intval', array_keys($m))),
                'cheated' => $case === 'all' || (is_array($case) && in_array($subjectId, $case, true)),
            ];
        }

        return response()->json([
            'setting' => [
                'question_count' => $count,
                'expected_count' => (int) $setting->expected_count,
                'sections' => $setting->sections,
                'max' => $setting->max,
                'paper_total' => (float) $setting->paper_total,
            ],
            'students' => $students,
        ]);
    }

    public function save(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_id' => 'required|string|max:60',
            'subject_id' => 'required|integer',
            'question_no' => 'required|integer|min:1|max:99',
            'value' => 'nullable',
        ]);

        try {
            $summary = MarkingService::saveQuestion(
                $data['student_id'],
                (int) $data['subject_id'],
                (int) $data['question_no'],
                $data['value'] ?? null,
                MarkingService::userId()
            );
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'summary' => $summary]);
    }

    public function fillZero(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_id' => 'required|string|max:60',
            'subject_id' => 'required|integer',
        ]);

        try {
            $summary = MarkingService::fillBlanksWithZero($data['student_id'], (int) $data['subject_id'], MarkingService::userId());
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'summary' => $summary]);
    }
}
