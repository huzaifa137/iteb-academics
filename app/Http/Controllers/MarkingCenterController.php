<?php

namespace App\Http\Controllers;

use App\Services\MarkingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Administrator side of the marking center: tracking dashboard, paper set-up
 * and marker assignments, malpractice (cheating) cases and borderline rules.
 */
class MarkingCenterController extends Controller
{
    private function years(): array
    {
        $years = MarkingService::studentYears();

        return $years ?: [(int) date('Y')];
    }

    private function pickYear(Request $r): int
    {
        $years = $this->years();
        $y = (int) $r->query('year', $years[0]);
        return in_array($y, $years, true) ? $y : $years[0];
    }

    private function pickLevel(Request $r, bool $allowAll = false): string
    {
        $l = $r->query('level', $allowAll ? 'all' : 'TH');
        return in_array($l, $allowAll ? ['all', 'TH', 'ID'] : ['TH', 'ID'], true) ? $l : ($allowAll ? 'all' : 'TH');
    }

    /* ---------------------------- Tracking ---------------------------- */

    public function tracking(Request $request)
    {
        $year = $this->pickYear($request);
        $level = $this->pickLevel($request, true);

        return view('marking.tracking', [
            'years' => $this->years(),
            'payload' => MarkingService::tracking($year, $level),
            'dataUrl' => route('marking.tracking.data'),
            'firstName' => explode(' ', trim((string) DB::table('users')->where('id', MarkingService::userId())->value('name')))[0] ?: 'Administrator',
        ]);
    }

    public function trackingData(Request $request): JsonResponse
    {
        try {
            return response()->json(MarkingService::tracking($this->pickYear($request), $this->pickLevel($request, true)));
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Unable to load tracking data.'], 500);
        }
    }

    public function trackingMissingMarks(Request $request): JsonResponse
    {
        $request->validate([
            'page' => 'sometimes|integer|min:1',
            'year' => 'sometimes|integer',
            'level' => 'sometimes|in:all,TH,ID',
        ]);

        try {
            return response()->json(MarkingService::missingMarks(
                $this->pickYear($request),
                $this->pickLevel($request, true),
                (int) $request->query('page', 1),
                5
            ));
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Unable to load students with missing marks.'], 500);
        }
    }

    /* ----------------------- Paper set-up & markers ------------------- */

    public function setup(Request $request)
    {
        $year = $this->pickYear($request);
        $level = $this->pickLevel($request);

        $settings = DB::table('paper_settings')->where('year', $year)->where('category', $level)->get()->keyBy('subject_id');
        $assign = DB::table('marker_assignments')->where('year', $year)->where('category', $level)->get()->groupBy('subject_id');
        $entered = DB::table('question_marks')->where('year', $year)->where('category', $level)
            ->select('subject_id', DB::raw('COUNT(*) as n'))->groupBy('subject_id')->pluck('n', 'subject_id');

        $papers = MarkingService::papers($level)->map(function ($p) use ($settings, $assign, $entered) {
            $s = $settings->get($p->md_id);
            $max = $s ? array_map('floatval', json_decode($s->question_max, true) ?: []) : [];
            $sections = $s ? (json_decode($s->sections ?? 'null', true) ?: []) : [];
            if ($s && !$sections) {
                foreach ($max as $index => $mark) {
                    $lastIndex = count($sections) - 1;
                    if ($lastIndex >= 0 && abs($sections[$lastIndex]['mark_per_question'] - $mark) < 0.005) {
                        $sections[$lastIndex]['question_count']++;
                        $sections[$lastIndex]['answer_count']++;
                        $sections[$lastIndex]['name'] = 'Questions ' . $sections[$lastIndex]['start_question'] . '-' . ($index + 1);
                        continue;
                    }
                    $sections[] = [
                        'name' => 'Question ' . ($index + 1),
                        'question_count' => 1,
                        'answer_count' => 1,
                        'mark_per_question' => $mark,
                        'start_question' => $index + 1,
                    ];
                }
            }
            return [
                'subject_id' => (int) $p->md_id,
                'code' => $p->md_code,
                'name' => $p->md_name,
                'name_ar' => $p->md_description,
                'configured' => (bool) $s,
                'question_count' => $s ? (int) $s->question_count : 0,
                'max' => $max,
                'paper_total' => $s ? (float) $s->paper_total : 100,
                'sections' => $sections,
                'users' => $assign->get($p->md_id, collect())->pluck('user_id')->map(fn($v) => (int) $v)->values(),
                'has_marks' => ((int) ($entered[$p->md_id] ?? 0)) > 0,
            ];
        })->values();

        $users = MarkingService::marksEntrants()->values();

        return view('marking.setup', [
            'years' => $this->years(), 'year' => $year, 'level' => $level,
            'papers' => $papers, 'users' => $users,
        ]);
    }

    public function setupSave(Request $request): JsonResponse
    {
        $data = $this->validatedPaperLayout($request);
        $layout = $data['layout'];

        $over = $this->countMarksExceedingLimits(
            (int) $data['year'],
            $data['level'],
            [(int) $data['subject_id']],
            $layout['max'],
            $layout['sections']
        );
        if ($over > 0) {
            return response()->json(['message' => "{$over} existing student paper(s) have marks that exceed the proposed question limits or section answer counts. Resolve those marks before changing this layout."], 422);
        }

        DB::table('paper_settings')->updateOrInsert(
            ['year' => $data['year'], 'category' => $data['level'], 'subject_id' => $data['subject_id']],
            ['question_count' => $layout['question_count'], 'expected_count' => $layout['expected_count'],
                'question_max' => json_encode($layout['max']), 'sections' => json_encode($layout['sections']),
                'paper_total' => $layout['paper_total'],
                'created_by' => MarkingService::userId(), 'updated_at' => now(), 'created_at' => now()]
        );

        MarkingService::refreshWholePaper((int) $data['year'], $data['level'], (int) $data['subject_id']);
        MarkingService::log('setup', null, (int) $data['subject_id'], null, null, $layout['question_count'],
            'Questions: ' . $layout['question_count'] . ', expected: ' . $layout['expected_count'] . ', total ' . $layout['paper_total']);

        return response()->json([
            'ok' => true,
            'question_count' => $layout['question_count'],
            'expected_count' => $layout['expected_count'],
            'paper_total' => $layout['paper_total'],
            'sections' => $layout['sections'],
        ]);
    }

    public function applySetupToAllSubjects(Request $request): JsonResponse
    {
        $data = $this->validatedPaperLayout($request);
        $layout = $data['layout'];

        $subjectIds = MarkingService::paperIds($data['level']);
        $sourceSubjectId = (int) $data['subject_id'];
        if (!in_array($sourceSubjectId, $subjectIds, true)) {
            return response()->json(['message' => 'The selected subject does not belong to this level.'], 422);
        }

        $over = $this->countMarksExceedingLimits(
            (int) $data['year'],
            $data['level'],
            $subjectIds,
            $layout['max'],
            $layout['sections']
        );
        if ($over > 0) {
            return response()->json([
                'message' => "{$over} existing student paper(s) have marks that exceed the proposed question limits or section answer counts. No subject settings were changed.",
            ], 422);
        }

        DB::transaction(function () use ($data, $subjectIds, $sourceSubjectId, $layout) {
            foreach ($subjectIds as $subjectId) {
                DB::table('paper_settings')->updateOrInsert(
                    ['year' => $data['year'], 'category' => $data['level'], 'subject_id' => $subjectId],
                    [
                        'question_count' => $layout['question_count'],
                        'expected_count' => $layout['expected_count'],
                        'question_max' => json_encode($layout['max']),
                        'sections' => json_encode($layout['sections']),
                        'paper_total' => $layout['paper_total'],
                        'created_by' => MarkingService::userId(),
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );

                MarkingService::refreshWholePaper((int) $data['year'], $data['level'], $subjectId);
            }

            MarkingService::log(
                'setup_apply_all',
                null,
                $sourceSubjectId,
                null,
                null,
                count($subjectIds),
                'Applied question layout to all subjects'
            );
        });

        return response()->json([
            'ok' => true,
            'count' => count($subjectIds),
        ]);
    }

    private function validatedPaperLayout(Request $request): array
    {
        $data = $request->validate([
            'year' => 'required|integer',
            'level' => 'required|in:TH,ID',
            'subject_id' => 'required|integer',
            'paper_total' => 'required|numeric|min:1|max:1000',
            'sections' => 'sometimes|array|min:1|max:60',
            'sections.*.name' => 'required_with:sections|string|max:80',
            'sections.*.question_count' => 'required_with:sections|integer|min:1|max:60',
            'sections.*.answer_count' => 'required_with:sections|integer|min:1|max:60',
            'sections.*.mark_per_question' => 'required_with:sections|numeric|gt:0|max:1000',
            'question_max' => 'required_without:sections|array|min:1|max:60',
            'question_max.*' => 'required_with:question_max|numeric|gt:0|max:1000',
        ]);

        $total = round((float) $data['paper_total'], 2);
        $sections = [];
        $max = [];
        $questionCount = 0;
        $expectedCount = 0;

        if (!empty($data['sections'])) {
            foreach (array_values($data['sections']) as $section) {
                $available = (int) $section['question_count'];
                $expected = (int) $section['answer_count'];
                if ($expected > $available) {
                    throw ValidationException::withMessages([
                        'sections' => ["{$section['name']}: expected answers cannot exceed the number of available questions."],
                    ]);
                }

                $mark = round((float) $section['mark_per_question'], 2);
                if ($mark <= 0 || trim($section['name']) === '') {
                    throw ValidationException::withMessages([
                        'sections' => ['Section names and marks per question must be greater than zero.'],
                    ]);
                }
                $sections[] = [
                    'name' => trim($section['name']),
                    'question_count' => $available,
                    'answer_count' => $expected,
                    'mark_per_question' => $mark,
                ];
                $questionCount += $available;
                $expectedCount += $expected;
                array_push($max, ...array_fill(0, $available, $mark));
            }

            if ($questionCount > 60) {
                throw ValidationException::withMessages(['sections' => ['A paper cannot have more than 60 available questions across all sections.']]);
            }
            $allocatedTotal = round(array_sum(array_map(
                fn($section) => $section['answer_count'] * $section['mark_per_question'],
                $sections
            )), 2);
            if (abs($allocatedTotal - $total) > 0.005) {
                throw ValidationException::withMessages([
                    'paper_total' => ['Section marks add up to ' . $allocatedTotal . '; they must equal the paper maximum of ' . $total . '.'],
                ]);
            }
        } else {
            $max = array_map(fn($value) => round((float) $value, 2), array_values($data['question_max']));
            $questionCount = count($max);
            $expectedCount = $questionCount;
            if (abs(array_sum($max) - $total) > 0.005) {
                throw ValidationException::withMessages([
                    'question_max' => ['Question marks must add up to the paper maximum of ' . $total . '.'],
                ]);
            }
            foreach ($max as $index => $mark) {
                $lastIndex = count($sections) - 1;
                if ($lastIndex >= 0 && abs($sections[$lastIndex]['mark_per_question'] - $mark) < 0.005) {
                    $sections[$lastIndex]['question_count']++;
                    $sections[$lastIndex]['answer_count']++;
                    $sections[$lastIndex]['name'] = 'Questions ' . $sections[$lastIndex]['start_question'] . '-' . ($index + 1);
                    continue;
                }
                $sections[] = [
                    'name' => 'Question ' . ($index + 1),
                    'question_count' => 1,
                    'answer_count' => 1,
                    'mark_per_question' => $mark,
                    'start_question' => $index + 1,
                ];
            }
        }

        return [
            'year' => $data['year'],
            'level' => $data['level'],
            'subject_id' => $data['subject_id'],
            'layout' => [
                'question_count' => $questionCount,
                'expected_count' => $expectedCount,
                'max' => $max,
                'sections' => $sections,
                'paper_total' => $total,
            ],
        ];
    }

    private function countMarksExceedingLimits(int $year, string $level, array $subjectIds, array $max, array $sections): int
    {
        if (!$subjectIds) {
            return 0;
        }

        $overLimits = DB::table('question_marks')
            ->where('year', $year)
            ->where('category', $level)
            ->whereIn('subject_id', $subjectIds)
            ->where(function ($query) use ($max) {
                $query->where('question_no', '>', count($max));
                foreach ($max as $index => $limit) {
                    $query->orWhere(fn($question) => $question
                        ->where('question_no', $index + 1)
                        ->where('mark', '>', $limit));
                }
            })
            ->count();

        $overAnswers = 0;
        $startQuestion = 1;
        foreach ($sections as $section) {
            $endQuestion = $startQuestion + $section['question_count'] - 1;
            $overAnswers += DB::table('question_marks')
                ->where('year', $year)
                ->where('category', $level)
                ->whereIn('subject_id', $subjectIds)
                ->whereBetween('question_no', [$startQuestion, $endQuestion])
                ->select('student_id', 'subject_id')
                ->groupBy('student_id', 'subject_id')
                ->havingRaw('COUNT(*) > ?', [$section['answer_count']])
                ->get()
                ->count();
            $startQuestion = $endQuestion + 1;
        }

        return $overLimits + $overAnswers;
    }

    public function assignSave(Request $request): JsonResponse
    {
        $data = $request->validate([
            'year' => 'required|integer',
            'level' => 'required|in:TH,ID',
            'subject_id' => 'required|integer',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'integer',
        ]);
        $ids = array_values(array_unique($data['user_ids'] ?? []));
        $entrantIds = MarkingService::marksEntrants()->pluck('id')->all();
        if (array_diff($ids, $entrantIds)) {
            return response()->json(['message' => 'Only users assigned the Marks Entrant role can be assigned to a paper.'], 422);
        }

        $where = ['year' => $data['year'], 'category' => $data['level'], 'subject_id' => $data['subject_id']];

        DB::transaction(function () use ($ids, $where, $data) {
            DB::table('marker_assignments')->where($where)->whereNotIn('user_id', $ids ?: [0])->delete();
            foreach ($ids as $uid) {
                DB::table('marker_assignments')->updateOrInsert($where + ['user_id' => $uid], [
                    'assigned_by' => MarkingService::userId(), 'updated_at' => now(), 'created_at' => now(),
                ]);
            }
            MarkingService::log('assign', null, (int) $data['subject_id'], null, null, count($ids), count($ids) . ' marks entrant(s) assigned');
        });

        return response()->json(['ok' => true, 'count' => count($ids)]);
    }

    /** Copy last year's set-up for a level (questions + assignments are not copied, only the question layout). */
    public function copySetup(Request $request): JsonResponse
    {
        $data = $request->validate(['year' => 'required|integer', 'level' => 'required|in:TH,ID', 'from_year' => 'required|integer']);
        $n = 0;
        foreach (DB::table('paper_settings')->where('year', $data['from_year'])->where('category', $data['level'])->get() as $s) {
            $exists = DB::table('paper_settings')->where('year', $data['year'])->where('category', $data['level'])->where('subject_id', $s->subject_id)->exists();
            if (!$exists) {
                DB::table('paper_settings')->insert([
                    'year' => $data['year'], 'category' => $data['level'], 'subject_id' => $s->subject_id,
                    'question_count' => $s->question_count, 'question_max' => $s->question_max, 'paper_total' => $s->paper_total,
                    'created_by' => MarkingService::userId(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $n++;
            }
        }
        return response()->json(['ok' => true, 'copied' => $n]);
    }

    /* ---------------------------- Malpractice ------------------------- */

    public function malpractice(Request $request)
    {
        $year = $this->pickYear($request);
        $level = $this->pickLevel($request);
        $school = trim((string) $request->query('school', ''));

        $students = [];
        if ($school !== '') {
            $ids = MarkingService::studentIds($year, $level, $school);
            $cases = MarkingService::caseMap($ids);
            foreach ($ids as $id) {
                $students[] = ['id' => $id, 'case' => $cases[$id] ?? null];
            }
        }

        $active = DB::table('malpractice_cases')->where('status', 'active')->where('year', $year)->where('category', $level)
            ->orderByDesc('id')->get();
        $paperNames = MarkingService::papers($level)->pluck('md_name', 'md_id');
        $active = $active->map(function ($c) use ($paperNames) {
            $subs = $c->scope === 'all' ? ['All subjects'] : collect(json_decode($c->subject_ids ?? '[]', true))->map(fn($i) => $paperNames[$i] ?? $i)->all();
            return [
                'id' => $c->id, 'student_id' => $c->student_id,
                'school' => $c->school_number, 'scope' => $c->scope, 'subjects' => $subs, 'reason' => $c->reason,
                'withhold' => (bool) $c->withhold_documents, 'when' => \Carbon\Carbon::parse($c->created_at)->diffForHumans(),
            ];
        });

        $schools = \App\Models\House::select('Number', 'House')->orderBy('Number')->get()
            ->map(fn($h) => ['number' => $h->Number, 'name' => $h->House]);

        return view('marking.malpractice', [
            'years' => $this->years(), 'year' => $year, 'level' => $level, 'school' => $school,
            'schools' => $schools, 'students' => $students, 'cases' => $active,
            'papers' => MarkingService::papers($level)->map(fn($p) => ['id' => (int) $p->md_id, 'code' => $p->md_code, 'name' => $p->md_name])->values(),
        ]);
    }

    public function malpracticeFlag(Request $request): JsonResponse
    {
        $data = $request->validate([
            'student_ids' => 'required|array|min:1',
            'student_ids.*' => 'string|max:60',
            'scope' => 'required|in:all,subjects',
            'subject_ids' => 'required_if:scope,subjects|array',
            'subject_ids.*' => 'integer',
            'reason' => 'nullable|string|max:500',
            'withhold_documents' => 'nullable|boolean',
        ]);

        $n = MarkingService::flagStudents(
            $data['student_ids'], $data['scope'], $data['subject_ids'] ?? [],
            $data['reason'] ?? null, (bool) ($data['withhold_documents'] ?? true), MarkingService::userId()
        );

        return response()->json(['ok' => true, 'flagged' => $n]);
    }

    public function malpracticeRevoke(int $id): JsonResponse
    {
        return response()->json(['ok' => MarkingService::revokeCase($id, MarkingService::userId())]);
    }

    /* ---------------------------- Borderline -------------------------- */

    public function borderline(Request $request)
    {
        $year = $this->pickYear($request);

        $rules = DB::table('borderline_rules')->where('year', $year)->orderByDesc('id')->get();
        $adjusted = DB::table('student_results')->where('year', $year)->where('is_adjusted', 1)->orderBy('student_id')->get();
        $names = MarkingService::studentNames($adjusted->pluck('student_id')->all());

        return view('marking.borderline', [
            'years' => $this->years(), 'year' => $year, 'rules' => $rules,
            'adjusted' => $adjusted->map(fn($r) => [
                'id' => $r->student_id, 'name' => $names[$r->student_id] ?? '', 'level' => $r->category,
                'original' => (float) $r->original_percentage, 'now' => (float) $r->percentage, 'grade' => $r->grade,
            ])->values(),
        ]);
    }

    public function borderlineStore(Request $request): JsonResponse
    {
        $d = $request->validate([
            'year' => 'required|integer',
            'level' => 'nullable|in:TH,ID',
            'range_from' => 'required|numeric|min:0|max:100',
            'range_to' => 'required|numeric|min:0|max:100|gte:range_from',
            'target_percentage' => 'required|numeric|min:0|max:100',
        ]);
        $id = DB::table('borderline_rules')->insertGetId([
            'year' => $d['year'], 'category' => ($d['level'] ?? null) ?: null,
            'range_from' => $d['range_from'], 'range_to' => $d['range_to'], 'target_percentage' => $d['target_percentage'],
            'is_active' => 1, 'created_by' => MarkingService::userId(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        MarkingService::log('borderline_rule', null, null, null, null, $d['target_percentage'], "Range {$d['range_from']}–{$d['range_to']} → {$d['target_percentage']}%");
        return response()->json(['ok' => true, 'id' => $id]);
    }

    public function borderlineToggle(int $id): JsonResponse
    {
        $r = DB::table('borderline_rules')->where('id', $id)->first();
        abort_unless($r, 404);
        DB::table('borderline_rules')->where('id', $id)->update(['is_active' => $r->is_active ? 0 : 1, 'updated_at' => now()]);
        return response()->json(['ok' => true, 'is_active' => !$r->is_active]);
    }

    public function borderlineDelete(int $id): JsonResponse
    {
        DB::table('borderline_rules')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    /** Who falls inside a range right now (before anything is changed). */
    public function borderlinePreview(Request $request): JsonResponse
    {
        $d = $request->validate([
            'year' => 'required|integer', 'level' => 'nullable|in:TH,ID',
            'range_from' => 'required|numeric', 'range_to' => 'required|numeric|gte:range_from',
            'target_percentage' => 'required|numeric',
        ]);

        $rows = [];
        $levels = !empty($d['level']) ? [$d['level']] : ['TH', 'ID'];
        foreach ($levels as $lvl) {
            foreach (MarkingService::currentPercentages((int) $d['year'], $lvl) as $sid => $pct) {
                if ($pct >= $d['range_from'] && $pct <= $d['range_to'] && $pct < $d['target_percentage'] && !MarkingService::isCheatedAll($sid)) {
                    $rows[] = ['id' => $sid, 'level' => $lvl, 'pct' => $pct];
                }
            }
        }
        $names = MarkingService::studentNames(array_column($rows, 'id'));
        foreach ($rows as &$r) {
            $r['name'] = $names[$r['id']] ?? '';
        }
        usort($rows, fn($a, $b) => $b['pct'] <=> $a['pct']);

        return response()->json(['count' => count($rows), 'students' => array_slice($rows, 0, 300)]);
    }

    public function borderlineApply(Request $request): JsonResponse
    {
        $d = $request->validate(['year' => 'required|integer', 'level' => 'nullable|in:TH,ID']);
        $n = MarkingService::applyBorderlineToSavedResults((int) $d['year'], $d['level'] ?? null);
        return response()->json(['ok' => true, 'adjusted' => $n]);
    }
}
