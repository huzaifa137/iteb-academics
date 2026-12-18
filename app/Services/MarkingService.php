<?php

namespace App\Services;

use App\Models\Grading;
use App\Models\Mark;
use App\Models\MasterData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Marking Center logic: per-question entry, paper totals, malpractice (cheating)
 * cases, borderline adjustments and the numbers behind the tracking dashboard.
 *
 * Student IDs look like  SCHOOL-NNN-TH-01-2026  (school = first two parts,
 * level = TH / ID, year = last part) — same convention as the rest of the system.
 */
class MarkingService
{
    /* ------------------------------------------------------------------ */
    /*  Identity helpers                                                  */
    /* ------------------------------------------------------------------ */

    /**
     * Who counts as the system administrator for the marking center.
     * In this system System Administrators sign in with session key LoggedStudent (users.user_role = 1).
     * A marks entrant is also a staff user, so the line is drawn by assignment: anybody who has been
     * assigned papers to enter is treated as a marks entrant, everybody else is an administrator.
     * Put user ids in MARKING_ADMIN_IDS (.env, comma separated) to force someone to always be an administrator.
     */
    public static function isAdmin(): bool
    {
        static $cache = [];

        $id = self::userId();
        if (!$id || !session()->has('LoggedStudent')) {
            return false;
        }
        if (!array_key_exists($id, $cache)) {
            $forced = array_filter(array_map('intval', explode(',', (string) env('MARKING_ADMIN_IDS', ''))));
            $cache[$id] = in_array($id, $forced, true)
                || !DB::table('marker_assignments')->where('user_id', $id)->exists();
        }
        return $cache[$id];
    }

    public static function userId(): ?int
    {
        $id = session('LoggedStudent') ?? session('LoggedAdmin');
        return $id ? (int) $id : null;
    }

    public static function parseStudentId(string $studentId): array
    {
        $p = explode('-', $studentId);
        $year = (int) array_pop($p);

        return [
            'school' => implode('-', array_slice($p, 0, 2)),
            'category_full' => implode('-', array_slice($p, 2)),   // e.g. TH-01 (what the marks table stores)
            'level' => $p[2] ?? '',                                // TH | ID
            'year' => $year,
        ];
    }

    public static function levelName(string $level): string
    {
        return $level === 'TH' ? 'Thanawi' : 'Idaad';
    }

    /** Grading level letter used by the grading table: Thanawi = A, Idaad = O. */
    public static function gradingLevel(string $level): string
    {
        return $level === 'TH' ? 'A' : 'O';
    }

    public static function papers(string $level): Collection
    {
        $code = $level === 'TH'
            ? config('constants.options.ThanawiPapers')
            : config('constants.options.IdaadPapers');

        return MasterData::where('md_master_code_id', $code)->orderBy('md_code')
            ->get(['md_id', 'md_code', 'md_name', 'md_description']);
    }

    public static function paperIds(string $level): array
    {
        return self::papers($level)->pluck('md_id')->map(fn($v) => (int) $v)->all();
    }

    public static function studentYears(): array
    {
        $years = collect();

        foreach (['class_allocation', 'students_basic'] as $table) {
            $years = $years->merge(
                DB::table($table)
                    ->selectRaw('DISTINCT SUBSTRING_INDEX(Student_ID, "-", -1) as y')
                    ->whereRaw('Student_ID REGEXP ".*-[0-9]{4}$"')
                    ->pluck('y')
            );
        }

        return $years->map(fn($year) => (int) $year)->unique()->sortDesc()->values()->all();
    }

    public static function log(string $action, ?string $studentId = null, ?int $subjectId = null, ?int $q = null, $old = null, $new = null, ?string $note = null): void
    {
        DB::table('mark_entry_logs')->insert([
            'user_id' => self::userId(),
            'action' => $action,
            'student_id' => $studentId,
            'subject_id' => $subjectId,
            'question_no' => $q,
            'old_value' => $old,
            'new_value' => $new,
            'note' => $note ? mb_substr($note, 0, 250) : null,
            'ip' => request()->ip(),
            'created_at' => now(),
        ]);
    }

    /* ------------------------------------------------------------------ */
    /*  Paper set-up & assignments                                        */
    /* ------------------------------------------------------------------ */

    public static function setting(int $year, string $level, int $subjectId): ?object
    {
        $row = DB::table('paper_settings')
            ->where('year', $year)->where('category', $level)->where('subject_id', $subjectId)->first();

        if (!$row) {
            return null;
        }
        $row->max = array_map('floatval', json_decode($row->question_max, true) ?: []);
        $row->sections = self::normaliseSections($row->sections ?? null, (int) $row->question_count, $row->max);
        $row->expected_count = array_sum(array_column($row->sections, 'answer_count'));
        return $row;
    }

    private static function normaliseSections(?string $json, int $questionCount, array $max): array
    {
        $stored = $json ? json_decode($json, true) : null;
        if (!is_array($stored) || !$stored) {
            $uniform = !$max || count(array_unique(array_map(fn($mark) => round((float) $mark, 2), $max))) === 1;
            return [[
                'name' => 'Questions',
                'question_count' => $questionCount,
                'answer_count' => $questionCount,
                'mark_per_question' => $uniform ? (float) ($max[0] ?? 0) : null,
                'start_question' => 1,
                'end_question' => $questionCount,
            ]];
        }

        $sections = [];
        $nextQuestion = 1;
        foreach ($stored as $section) {
            $count = (int) ($section['question_count'] ?? 0);
            $answers = (int) ($section['answer_count'] ?? $count);
            if ($count < 1 || $answers < 1 || $answers > $count) {
                continue;
            }

            $sections[] = [
                'name' => (string) ($section['name'] ?? 'Section'),
                'question_count' => $count,
                'answer_count' => $answers,
                'mark_per_question' => isset($section['mark_per_question']) ? (float) $section['mark_per_question'] : null,
                'start_question' => $nextQuestion,
                'end_question' => $nextQuestion + $count - 1,
            ];
            $nextQuestion += $count;
        }

        return $sections ?: self::normaliseSections(null, $questionCount, $max);
    }

    public static function sectionForQuestion(array $sections, int $questionNo): ?array
    {
        foreach ($sections as $section) {
            if ($questionNo >= $section['start_question'] && $questionNo <= $section['end_question']) {
                return $section;
            }
        }

        return null;
    }

    public static function sectionsProgress(array $sections, array $questionNumbers): array
    {
        return array_map(function ($section) use ($questionNumbers) {
            $entered = count(array_filter($questionNumbers, fn($questionNo) =>
                $questionNo >= $section['start_question'] && $questionNo <= $section['end_question']
            ));

            return [
                'name' => $section['name'],
                'entered' => $entered,
                'expected' => $section['answer_count'],
                'complete' => $entered >= $section['answer_count'],
            ];
        }, $sections);
    }

    public static function isCompleteForQuestionNumbers(array $sections, array $questionNumbers): bool
    {
        foreach (self::sectionsProgress($sections, $questionNumbers) as $progress) {
            if (!$progress['complete']) {
                return false;
            }
        }

        return count($sections) > 0;
    }

    public static function canEnter(?int $userId, int $year, string $level, int $subjectId): bool
    {
        if (self::isAdmin()) {
            return true;
        }
        return $userId && DB::table('marker_assignments')
            ->where('user_id', $userId)->where('year', $year)
            ->where('category', $level)->where('subject_id', $subjectId)->exists();
    }

    public static function marksEntrants(): Collection
    {
        return DB::table('role_user_school as rus')
            ->join('roles as r', 'r.id', '=', 'rus.role_id')
            ->join('users as u', 'u.id', '=', 'rus.user_id')
            ->where('r.scope', 'system')
            ->whereRaw('LOWER(r.name) = ?', ['marks entrant'])
            ->select('u.id', DB::raw("COALESCE(NULLIF(u.name, ''), NULLIF(u.firstname, ''), u.username) as display_name"))
            ->distinct()
            ->orderBy('display_name')
            ->get()
            ->map(fn($user) => (object) [
                'id' => (int) $user->id,
                'name' => $user->display_name,
            ]);
    }

    /** Papers the current user may enter marks for (admins: every paper that has been set up). */
    public static function entryPapers(?int $userId): Collection
    {
        $q = DB::table('paper_settings as ps')
            ->join('master_datas as md', 'md.md_id', '=', 'ps.subject_id')
            ->select('ps.year', 'ps.category', 'ps.subject_id', 'ps.question_count', 'ps.paper_total', 'md.md_name', 'md.md_description as md_name_ar', 'md.md_code');

        if (!self::isAdmin()) {
            $q->join('marker_assignments as ma', function ($j) {
                $j->on('ma.subject_id', '=', 'ps.subject_id')
                    ->on('ma.year', '=', 'ps.year')
                    ->on('ma.category', '=', 'ps.category');
            })->where('ma.user_id', $userId);
        }

        return $q->orderByDesc('ps.year')->orderBy('md.md_code')->get();
    }

    /** Evenly split a paper total over n questions; the last question absorbs the rounding. */
    public static function evenSplit(int $n, float $total = 100): array
    {
        if ($n < 1) {
            return [];
        }
        $each = floor(($total / $n) * 100) / 100;
        $out = array_fill(0, $n, $each);
        $out[$n - 1] = round($total - $each * ($n - 1), 2);
        return $out;
    }

    /* ------------------------------------------------------------------ */
    /*  Students & marks for the entry screen                             */
    /* ------------------------------------------------------------------ */

    public static function studentIds(int $year, string $level, string $school = ''): array
    {
        $schoolPrefix = $school === '' ? '%' : $school;
        $pattern = "{$schoolPrefix}-{$level}-%-{$year}";
        $allocated = DB::table('class_allocation')->select('Student_ID')->where('Student_ID', 'LIKE', $pattern);
        $basic = DB::table('students_basic')->select('Student_ID')->where('Student_ID', 'LIKE', $pattern);

        return DB::query()->fromSub($allocated->union($basic), 'students')
            ->orderBy('Student_ID')->pluck('Student_ID')->all();
    }

    public static function studentExists(string $studentId): bool
    {
        return DB::table('students_basic')->where('Student_ID', $studentId)->exists()
            || DB::table('class_allocation')->where('Student_ID', $studentId)->exists();
    }

    public static function studentNames(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $out = [];
        foreach (array_chunk($ids, 1000) as $chunk) {
            $out += DB::table('students_basic')->whereIn('Student_ID', $chunk)->pluck('Student_Name', 'Student_ID')->all();
        }
        return $out;
    }

    /** [studentId => [questionNo => mark]] */
    public static function questionMarks(array $ids, int $subjectId): array
    {
        $out = [];
        foreach (array_chunk($ids, 1000) as $chunk) {
            $rows = DB::table('question_marks')->whereIn('student_id', $chunk)->where('subject_id', $subjectId)
                ->get(['student_id', 'question_no', 'mark']);
            foreach ($rows as $r) {
                $out[$r->student_id][(int) $r->question_no] = (float) $r->mark;
            }
        }
        return $out;
    }

    /**
     * Save (or clear, when $value is null/'') one question's mark and refresh the paper total.
     *
     * @throws \DomainException for anything the person entering marks should be told about
     */
    public static function saveQuestion(string $studentId, int $subjectId, int $q, $value, ?int $userId): array
    {
        $p = self::parseStudentId($studentId);
        $setting = self::setting($p['year'], $p['level'], $subjectId);

        if (!$setting) {
            throw new \DomainException('The administrator has not set up this paper yet.');
        }
        if (!self::canEnter($userId, $p['year'], $p['level'], $subjectId)) {
            throw new \DomainException('You are not assigned to enter marks for this paper.');
        }
        if (!self::studentExists($studentId)) {
            throw new \DomainException('Student not found.');
        }
        if ($q < 1 || $q > (int) $setting->question_count) {
            throw new \DomainException('Invalid question number.');
        }

        $section = self::sectionForQuestion($setting->sections, $q);
        if (!$section) {
            throw new \DomainException('This question does not belong to a configured section.');
        }

        $max = (float) ($setting->max[$q - 1] ?? 0);

        DB::transaction(function () use ($studentId, $subjectId, $q, $value, $userId, $p, $max, $section) {
            DB::table('paper_settings')
                ->where('year', $p['year'])
                ->where('category', $p['level'])
                ->where('subject_id', $subjectId)
                ->lockForUpdate()
                ->first();

            $where = ['student_id' => $studentId, 'subject_id' => $subjectId, 'question_no' => $q];
            $existing = DB::table('question_marks')->where($where)->first();
            $clearedAll = false;

            if ($value === null || $value === '') {
                if (!$existing) {
                    return;
                }
                DB::table('question_marks')->where($where)->delete();
                self::log('clear', $studentId, $subjectId, $q, $existing->mark, null);
                $clearedAll = !DB::table('question_marks')->where('student_id', $studentId)->where('subject_id', $subjectId)->exists();
            } else {
                if (!is_numeric($value)) {
                    throw new \DomainException('Marks must be a number.');
                }
                $v = round((float) $value, 2);
                if ($v < 0 || $v > $max) {
                    throw new \DomainException("Question {$q} is marked out of " . rtrim(rtrim(number_format($max, 2, '.', ''), '0'), '.') . '.');
                }
                if (!$existing) {
                    $sectionMarks = DB::table('question_marks')
                        ->where('student_id', $studentId)
                        ->where('subject_id', $subjectId)
                        ->whereBetween('question_no', [$section['start_question'], $section['end_question']])
                        ->count();
                    if ($sectionMarks >= $section['answer_count']) {
                        throw new \DomainException("Only {$section['answer_count']} question(s) may be marked in {$section['name']}. Clear another question in that section first.");
                    }
                }
                if ($existing && (float) $existing->mark === $v) {
                    return; // nothing changed
                }
                DB::table('question_marks')->updateOrInsert($where, [
                    'mark' => $v,
                    'year' => $p['year'],
                    'category' => $p['level'],
                    'school_number' => $p['school'],
                    'entered_by' => $userId,
                    'updated_at' => now(),
                ] + ($existing ? [] : ['created_at' => now()]));
                self::log($existing ? 'edit' : 'entry', $studentId, $subjectId, $q, $existing->mark ?? null, $v);
            }

            self::refreshPaper($studentId, $subjectId, $clearedAll);
        });

        return self::paperSummary($studentId, $subjectId);
    }

    /** Fill only enough blank questions with zero to satisfy each section's required answer count. */
    public static function fillBlanksWithZero(string $studentId, int $subjectId, ?int $userId): array
    {
        $p = self::parseStudentId($studentId);
        $setting = self::setting($p['year'], $p['level'], $subjectId);
        if (!$setting) {
            throw new \DomainException('The administrator has not set up this paper yet.');
        }
        $have = DB::table('question_marks')->where('student_id', $studentId)->where('subject_id', $subjectId)
            ->pluck('question_no')->map(fn($v) => (int) $v)->all();
        foreach ($setting->sections as $section) {
            $sectionHave = array_values(array_filter($have, fn($questionNo) =>
                $questionNo >= $section['start_question'] && $questionNo <= $section['end_question']
            ));
            $needed = max(0, $section['answer_count'] - count($sectionHave));
            for ($questionNo = $section['start_question']; $questionNo <= $section['end_question'] && $needed > 0; $questionNo++) {
                if (!in_array($questionNo, $have, true)) {
                    self::saveQuestion($studentId, $subjectId, $questionNo, 0, $userId);
                    $have[] = $questionNo;
                    $needed--;
                }
            }
        }
        return self::paperSummary($studentId, $subjectId);
    }

    public static function paperSummary(string $studentId, int $subjectId): array
    {
        $p = self::parseStudentId($studentId);
        $setting = self::setting($p['year'], $p['level'], $subjectId);
        $rows = DB::table('question_marks')->where('student_id', $studentId)->where('subject_id', $subjectId)->get(['question_no', 'mark']);
        $count = (int) ($setting->question_count ?? 0);
        $questionNumbers = $rows->pluck('question_no')->map(fn($value) => (int) $value)->all();

        return [
            'entered' => $rows->count(),
            'question_count' => $count,
            'expected_count' => (int) ($setting->expected_count ?? $count),
            'sections' => self::sectionsProgress($setting->sections ?? [], $questionNumbers),
            'total' => round((float) $rows->sum('mark'), 2),
            'paper_total' => (float) ($setting->paper_total ?? 100),
            'complete' => self::isCompleteForQuestionNumbers($setting->sections ?? [], $questionNumbers),
            'marks' => $rows->mapWithKeys(fn($r) => [(int) $r->question_no => (float) $r->mark])->all(),
        ];
    }

    /**
     * Keep the official `marks` table (read by grading, passlips, statistics…) in step with the question marks.
     *  - a paper's official mark exists only once every section's required answers are entered;
     *  - cancelled (cheated) papers are stored as 0 with the real mark kept in original_mark.
     */
    public static function refreshPaper(string $studentId, int $subjectId, bool $clearedAll = false): void
    {
        $p = self::parseStudentId($studentId);
        $setting = self::setting($p['year'], $p['level'], $subjectId);
        $rows = DB::table('question_marks')->where('student_id', $studentId)->where('subject_id', $subjectId)->get(['question_no', 'mark']);
        $qs = $rows->pluck('mark');
        $entered = $qs->count();
        $questionNumbers = $rows->pluck('question_no')->map(fn($value) => (int) $value)->all();
        $complete = $setting && self::isCompleteForQuestionNumbers($setting->sections, $questionNumbers);
        $total = round((float) $qs->sum(), 2);
        // The official marks table is always out of 100, whatever the paper total is
        $pt = (float) ($setting->paper_total ?? 100);
        $official = ($pt > 0 && abs($pt - 100) > 0.005) ? round($total / $pt * 100, 2) : $total;
        $cancelled = in_array($subjectId, self::cancelledSubjects($studentId), true);
        $key = ['student_id' => $studentId, 'subject_id' => $subjectId];
        $base = ['year' => $p['year'], 'category' => $p['category_full'], 'school_number' => $p['school']];
        $row = Mark::where($key)->first();

        if ($entered > 0) {
            if ($cancelled) {
                Mark::updateOrCreate($key, $base + ['mark' => 0, 'original_mark' => $complete ? $official : null, 'is_cancelled' => 1]);
            } elseif ($complete) {
                Mark::updateOrCreate($key, $base + ['mark' => $official, 'original_mark' => null, 'is_cancelled' => 0]);
            } elseif ($row) {
                $row->delete();
            }
            return;
        }

        // No question marks (imported / legacy marks, or everything was cleared)
        if ($cancelled) {
            if ($row && !$row->is_cancelled) {
                $row->update(['original_mark' => $row->mark, 'mark' => 0, 'is_cancelled' => 1]);
            } elseif (!$row) {
                Mark::create($key + $base + ['mark' => 0, 'original_mark' => null, 'is_cancelled' => 1]);
            }
        } elseif ($row && $row->is_cancelled) {
            if ($row->original_mark !== null) {
                $row->update(['mark' => $row->original_mark, 'original_mark' => null, 'is_cancelled' => 0]);
            } else {
                $row->delete();
            }
        } elseif ($row && $clearedAll) {
            $row->delete();
        }
    }

    /** Recalculate every student's paper total after the admin changes a paper's set-up. */
    public static function refreshWholePaper(int $year, string $level, int $subjectId): void
    {
        $ids = DB::table('question_marks')->where('year', $year)->where('category', $level)
            ->where('subject_id', $subjectId)->distinct()->pluck('student_id');
        foreach ($ids as $sid) {
            self::refreshPaper($sid, $subjectId);
        }
    }

    /* ------------------------------------------------------------------ */
    /*  Malpractice (cheating)                                            */
    /* ------------------------------------------------------------------ */

    public static function activeCases(string $studentId): Collection
    {
        return DB::table('malpractice_cases')->where('student_id', $studentId)->where('status', 'active')->get();
    }

    /** Subject ids whose marks are cancelled for this student. */
    public static function cancelledSubjects(string $studentId): array
    {
        $cases = self::activeCases($studentId);
        if ($cases->isEmpty()) {
            return [];
        }
        $ids = [];
        foreach ($cases as $c) {
            if ($c->scope === 'all') {
                return self::paperIds(self::parseStudentId($studentId)['level']);
            }
            foreach (json_decode($c->subject_ids ?? '[]', true) ?: [] as $sid) {
                $ids[] = (int) $sid;
            }
        }
        return array_values(array_unique($ids));
    }

    /** Student is cheated in every subject. */
    public static function isCheatedAll(string $studentId): bool
    {
        return DB::table('malpractice_cases')->where('student_id', $studentId)->where('status', 'active')->where('scope', 'all')->exists();
    }

    /** Passlip & certificate must not be issued. */
    public static function isWithheld(string $studentId): bool
    {
        return DB::table('malpractice_cases')->where('student_id', $studentId)->where('status', 'active')
            ->where('withhold_documents', 1)->exists();
    }

    /** From a list of student ids, the ones whose documents are withheld. */
    public static function withheldAmong(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        return DB::table('malpractice_cases')->whereIn('student_id', $ids)->where('status', 'active')
            ->where('withhold_documents', 1)->pluck('student_id')->unique()->values()->all();
    }

    /** [studentId => 'all' | [subjectIds]] for a set of students (one query). */
    public static function caseMap(array $ids): array
    {
        $out = [];
        if (!$ids) {
            return $out;
        }
        foreach (array_chunk($ids, 1000) as $chunk) {
            $cases = DB::table('malpractice_cases')->whereIn('student_id', $chunk)->where('status', 'active')->get();
            foreach ($cases as $c) {
                if ($c->scope === 'all') {
                    $out[$c->student_id] = 'all';
                } elseif (($out[$c->student_id] ?? null) !== 'all') {
                    $out[$c->student_id] = array_values(array_unique(array_merge(
                        $out[$c->student_id] ?? [],
                        array_map('intval', json_decode($c->subject_ids ?? '[]', true) ?: [])
                    )));
                }
            }
        }
        return $out;
    }

    public static function flagStudents(array $studentIds, string $scope, array $subjectIds, ?string $reason, bool $withhold, ?int $userId): int
    {
        $count = 0;
        DB::transaction(function () use ($studentIds, $scope, $subjectIds, $reason, $withhold, $userId, &$count) {
            foreach (array_unique($studentIds) as $sid) {
                $p = self::parseStudentId($sid);
                $before = self::cancelledSubjects($sid);

                $data = [
                    'year' => $p['year'], 'category' => $p['level'], 'school_number' => $p['school'],
                    'scope' => $scope,
                    'subject_ids' => $scope === 'subjects' ? json_encode(array_values(array_map('intval', $subjectIds))) : null,
                    'reason' => $reason, 'withhold_documents' => $withhold ? 1 : 0,
                    'updated_at' => now(),
                ];
                $existing = DB::table('malpractice_cases')->where('student_id', $sid)->where('status', 'active')->first();
                if ($existing) {
                    DB::table('malpractice_cases')->where('id', $existing->id)->update($data);
                } else {
                    DB::table('malpractice_cases')->insert($data + [
                        'student_id' => $sid, 'status' => 'active', 'flagged_by' => $userId, 'created_at' => now(),
                    ]);
                }

                foreach (array_unique(array_merge($before, self::cancelledSubjects($sid))) as $subj) {
                    self::refreshPaper($sid, (int) $subj);
                }
                self::syncSavedResult($sid);
                self::log('cheat_flag', $sid, null, null, null, null, ($scope === 'all' ? 'All subjects' : 'Selected subjects') . ($reason ? ' — ' . $reason : ''));
                $count++;
            }
        });
        return $count;
    }

    public static function revokeCase(int $caseId, ?int $userId): bool
    {
        $case = DB::table('malpractice_cases')->where('id', $caseId)->where('status', 'active')->first();
        if (!$case) {
            return false;
        }
        DB::transaction(function () use ($case, $userId) {
            $before = self::cancelledSubjects($case->student_id);
            DB::table('malpractice_cases')->where('id', $case->id)->update([
                'status' => 'revoked', 'revoked_by' => $userId, 'revoked_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($before as $subj) {
                self::refreshPaper($case->student_id, (int) $subj);
            }
            self::syncSavedResult($case->student_id);
            self::log('cheat_revoke', $case->student_id);
        });
        return true;
    }

    /**
     * Keep an already-saved grading result in step with the malpractice cases.
     *  - cheated in every subject  -> the saved result becomes CHEATED (0%, nothing to print);
     *  - case revoked / narrowed    -> the saved result is removed so the next grading run recreates it.
     */
    public static function syncSavedResult(string $studentId): void
    {
        $p = self::parseStudentId($studentId);
        $row = DB::table('student_results')->where('student_id', $studentId)->where('year', $p['year'])->first();
        if (!$row) {
            return;
        }
        if (self::isCheatedAll($studentId)) {
            DB::table('student_results')->where('id', $row->id)->update([
                'original_percentage' => $row->is_adjusted ? $row->original_percentage : $row->percentage,
                'total_marks' => 0, 'percentage' => 0, 'grade' => 'CHEATED', 'classification' => 'CHEATED',
                'is_cheated' => 1, 'is_adjusted' => 0, 'adjustment_rule_id' => null, 'updated_at' => now(),
            ]);
        } else {
            DB::table('student_results')->where('id', $row->id)->delete();
        }
    }

    /** [studentId => adjusted percentage] for students that a borderline rule lifted. */
    public static function adjustedMap(array $ids): array
    {
        $out = [];
        foreach (array_chunk($ids, 1000) as $chunk) {
            $out += DB::table('student_results')->whereIn('student_id', $chunk)->where('is_adjusted', 1)
                ->pluck('percentage', 'student_id')->map(fn($v) => (float) $v)->all();
        }
        return $out;
    }

    /**
     * Post-process the result list built by the grading screens.
     *  - cheated students get CHEATED instead of a grade, cancelled papers are flagged;
     *  - school portal ($forSchool): cancelled marks are replaced by a "Cheated" label and nothing else leaks;
     *  - active borderline rules lift students who fall inside a range (administrator side shows who was lifted).
     *
     * @param array  $results  [studentId => result array] as built by processGrading()
     * @param string $category TH | ID
     * @param string $level    grading level letter (A | O)
     */
    public static function applyToResults(array $results, int $year, string $category, string $level, bool $forSchool = false): array
    {
        if (!$results) {
            return $results;
        }
        $ids = array_keys($results);
        $cases = self::caseMap($ids);
        $withheld = array_flip(self::withheldAmong($ids));
        $rules = self::borderlineRules($year, $category);

        $originals = [];
        if (!$forSchool && $cases) {
            foreach (array_chunk(array_keys($cases), 1000) as $chunk) {
                foreach (DB::table('marks')->whereIn('student_id', $chunk)->where('is_cancelled', 1)->get(['student_id', 'subject_id', 'original_mark']) as $m) {
                    $originals[$m->student_id][(int) $m->subject_id] = $m->original_mark;
                }
            }
        }

        foreach ($results as $sid => &$r) {
            $case = $cases[$sid] ?? null;
            $all = $case === 'all';
            $r['cheated'] = $all;
            $r['cheated_partial'] = is_array($case);
            $r['withheld'] = isset($withheld[$sid]);
            $r['adjusted'] = false;

            foreach ($r['marks_details'] ?? [] as $i => $d) {
                $cancelled = $all || (is_array($case) && in_array((int) $d['subject_id'], $case, true));
                $r['marks_details'][$i]['cancelled'] = $cancelled;
                if ($cancelled) {
                    if ($forSchool) {
                        $r['marks_details'][$i]['mark'] = null;
                        $r['marks_details'][$i]['label'] = 'Cheated';
                    } else {
                        $r['marks_details'][$i]['original_mark'] = $originals[$sid][(int) $d['subject_id']] ?? null;
                    }
                }
            }

            if ($all) {
                $r['total_marks'] = 0;
                $r['percentage'] = 0;
                $r['grade'] = 'CHEATED';
                $r['grade_comment'] = 'Examination malpractice';
                $r['classification'] = 'CHEATED';
                $r['classification_comment'] = 'Examination malpractice';
                continue;
            }
            if ($case !== null) {
                continue; // partly cheated students are never lifted by a borderline rule
            }

            $m = self::matchBorderline((float) $r['percentage'], $rules);
            if ($m['adjusted']) {
                $grade = Grading::getGrade($m['percentage'], 'Marks', $level);
                $class = Grading::getGrade($m['percentage'], 'Points', $level);
                if (!$forSchool) {
                    $r['adjusted'] = true;
                    $r['original_percentage'] = $m['original'];
                    $r['adjustment_rule_id'] = $m['rule_id'];
                }
                $r['percentage'] = $m['percentage'];
                $r['grade'] = $grade->Grade ?? $r['grade'];
                $r['grade_comment'] = $grade->Comment ?? $r['grade_comment'];
                $r['classification'] = $class->Grade ?? $r['classification'];
                $r['classification_comment'] = $class->Comment ?? $r['classification_comment'];
            }
        }
        unset($r);

        return $results;
    }

    /** Results that should count in averages / grade distributions (cheated students are left out). */
    public static function statsPool(array $results): array
    {
        return array_filter($results, fn($r) => empty($r['cheated']));
    }

    /* ------------------------------------------------------------------ */
    /*  Borderline adjustment                                             */
    /* ------------------------------------------------------------------ */

    public static function borderlineRules(int $year, string $level): Collection
    {
        return DB::table('borderline_rules')->where('is_active', 1)->where('year', $year)
            ->where(fn($q) => $q->whereNull('category')->orWhere('category', $level))
            ->orderByDesc('target_percentage')->get();
    }

    /** @return array{percentage:float,adjusted:bool,original:?float,rule_id:?int} */
    public static function matchBorderline(float $pct, Collection $rules): array
    {
        foreach ($rules as $r) {
            if ($pct >= (float) $r->range_from && $pct <= (float) $r->range_to && $pct < (float) $r->target_percentage) {
                return ['percentage' => (float) $r->target_percentage, 'adjusted' => true, 'original' => $pct, 'rule_id' => (int) $r->id];
            }
        }
        return ['percentage' => $pct, 'adjusted' => false, 'original' => null, 'rule_id' => null];
    }

    /** Adjusted percentage saved for a student (null when the student was not adjusted). */
    public static function adjustedPercentage(string $studentId): ?float
    {
        $p = self::parseStudentId($studentId);
        $row = DB::table('student_results')->where('student_id', $studentId)->where('year', $p['year'])
            ->where('is_adjusted', 1)->first();
        return $row ? (float) $row->percentage : null;
    }

    /** Current percentage of every student who has marks, for a year and level: [studentId => pct]. */
    public static function currentPercentages(int $year, string $level): array
    {
        $paperIds = self::paperIds($level);
        $possible = count($paperIds) * 100;
        if ($possible === 0) {
            return [];
        }
        $rows = DB::table('marks')->where('year', $year)->where('category', 'LIKE', "{$level}-%")
            ->whereIn('subject_id', $paperIds)->select('student_id', DB::raw('SUM(mark) as total'))->groupBy('student_id')->get();

        $out = [];
        foreach ($rows as $r) {
            $out[$r->student_id] = round(((float) $r->total / $possible) * 100, 2);
        }
        return $out;
    }

    /** Lift saved results that fall inside active rules. Returns how many students were adjusted. */
    public static function applyBorderlineToSavedResults(int $year, ?string $level = null): int
    {
        $n = 0;
        foreach (($level ? [$level] : ['TH', 'ID']) as $lvl) {
            $rules = self::borderlineRules($year, $lvl);
            if ($rules->isEmpty()) {
                continue;
            }
            $results = DB::table('student_results')->where('year', $year)->where('category', $lvl)
                ->where('is_adjusted', 0)->where('is_cheated', 0)->get();
            foreach ($results as $r) {
                if (self::isCheatedAll($r->student_id)) {
                    continue;
                }
                $m = self::matchBorderline((float) $r->percentage, $rules);
                if (!$m['adjusted']) {
                    continue;
                }
                $glevel = $r->level ?: self::gradingLevel($lvl);
                $grade = Grading::getGrade($m['percentage'], 'Marks', $glevel);
                $class = Grading::getGrade($m['percentage'], 'Points', $glevel);
                DB::table('student_results')->where('id', $r->id)->update([
                    'original_percentage' => $r->percentage,
                    'percentage' => $m['percentage'],
                    'grade' => $grade->Grade ?? $r->grade,
                    'classification' => $class->Grade ?? $r->classification,
                    'is_adjusted' => 1,
                    'adjustment_rule_id' => $m['rule_id'],
                    'updated_at' => now(),
                ]);
                self::log('borderline', $r->student_id, null, null, $r->percentage, $m['percentage']);
                $n++;
            }
        }
        return $n;
    }

    /* ------------------------------------------------------------------ */
    /*  Tracking dashboard                                                */
    /* ------------------------------------------------------------------ */

    public static function studentProgressCounts(array $studentIds, Collection $settings, Collection $perPaper): array
    {
        $progress = array_fill_keys($studentIds, ['started' => false, 'completed_papers' => 0]);

        foreach ($settings as $setting) {
            $required = (int) ($setting->expected_count ?? $setting->question_count);
            foreach ($perPaper->get($setting->subject_id, collect()) as $row) {
                if (!isset($progress[$row->student_id])) {
                    continue;
                }

                $progress[$row->student_id]['started'] = true;
                if ((int) $row->c >= $required) {
                    $progress[$row->student_id]['completed_papers']++;
                }
            }
        }

        $done = $partial = 0;
        foreach ($progress as $student) {
            if (!$student['started']) {
                continue;
            }
            if ($settings->isNotEmpty() && $student['completed_papers'] >= $settings->count()) {
                $done++;
            } else {
                $partial++;
            }
        }

        $expected = count($progress);
        return [
            'expected' => $expected,
            'done' => $done,
            'partial' => $partial,
            'pending' => max(0, $expected - $done - $partial),
            'pct' => $expected ? round($done / $expected * 100, 1) : 0,
        ];
    }

    public static function tracking(int $year, string $level = 'all'): array
    {
        $levels = $level === 'all' ? ['TH', 'ID'] : [$level];
        $today = now()->startOfDay();

        $papers = [];          // per configured paper
        $schools = [];         // schoolNo => [expected, done, partial]
        $expectedStudents = $doneStudents = $partialStudents = 0;
        $unconfigured = 0;

        foreach ($levels as $lvl) {
            $students = self::studentIds($year, $lvl);
            $studentCount = count($students);

            $perSchool = [];
            foreach ($students as $sid) {
                $sch = self::parseStudentId($sid)['school'];
                $perSchool[$sch] = ($perSchool[$sch] ?? 0) + 1;
            }

            $settings = DB::table('paper_settings as ps')->join('master_datas as md', 'md.md_id', '=', 'ps.subject_id')
                ->where('ps.year', $year)->where('ps.category', $lvl)
                ->get(['ps.subject_id', 'ps.question_count', 'ps.expected_count', 'ps.paper_total', 'md.md_name', 'md.md_code']);
            $unconfigured += max(0, count(self::paperIds($lvl)) - $settings->count());

            // entered / complete by paper
            $perPaper = DB::table('question_marks')->where('year', $year)->where('category', $lvl)
                ->select('student_id', 'subject_id', DB::raw('COUNT(*) as c'), DB::raw('MAX(updated_at) as last_at'), DB::raw('COUNT(DISTINCT entered_by) as markers'))
                ->groupBy('student_id', 'subject_id')->get()->groupBy('subject_id');

            $assigned = DB::table('marker_assignments')->where('year', $year)->where('category', $lvl)
                ->select('subject_id', DB::raw('COUNT(*) as n'))->groupBy('subject_id')->pluck('n', 'subject_id');

            $studentCounts = self::studentProgressCounts($students, $settings, $perPaper);
            $expectedStudents += $studentCounts['expected'];
            $doneStudents += $studentCounts['done'];
            $partialStudents += $studentCounts['partial'];

            // school progress (same query grouped by school)
            foreach ($settings as $s) {
                $rows = $perPaper->get($s->subject_id, collect());
                $expectedCount = (int) ($s->expected_count ?? $s->question_count);
                $done = $rows->filter(fn($r) => $r->c >= $expectedCount)->count();
                $part = $rows->count() - $done;
                $papers[] = [
                    'level' => $lvl,
                    'level_name' => self::levelName($lvl),
                    'subject_id' => (int) $s->subject_id,
                    'name' => $s->md_name,
                    'code' => $s->md_code,
                    'questions' => $expectedCount,
                    'students' => $studentCount,
                    'done' => $done,
                    'partial' => $part,
                    'pending' => max(0, $studentCount - $done - $part),
                    'pct' => $studentCount ? round($done / $studentCount * 100, 1) : 0,
                    'markers_assigned' => (int) ($assigned[$s->subject_id] ?? 0),
                    'last_at' => $rows->max('last_at'),
                ];

                foreach ($rows as $r) {
                    $sch = self::parseStudentId($r->student_id)['school'];
                    $schools[$sch]['done'] = ($schools[$sch]['done'] ?? 0) + ($r->c >= $expectedCount ? 1 : 0);
                }
                foreach ($perSchool as $sch => $cnt) {
                    $schools[$sch]['expected'] = ($schools[$sch]['expected'] ?? 0) + $cnt;
                    $schools[$sch]['done'] = $schools[$sch]['done'] ?? 0;
                }
            }
        }

        $schoolRows = [];
        foreach ($schools as $no => $s) {
            $exp = $s['expected'] ?? 0;
            $schoolRows[] = [
                'school' => $no,
                'name' => \App\Http\Controllers\Helper::schoolName($no) ?: $no,
                'expected' => $exp,
                'done' => $s['done'] ?? 0,
                'pct' => $exp ? round(($s['done'] ?? 0) / $exp * 100, 1) : 0,
            ];
        }
        usort($schoolRows, fn($a, $b) => $b['pct'] <=> $a['pct']);

        // ---- markers ----
        $logBase = DB::table('mark_entry_logs')->whereIn('action', ['entry', 'edit']);
        $entriesToday = (clone $logBase)->where('created_at', '>=', $today)->count();
        $entriesHour = (clone $logBase)->where('created_at', '>=', now()->subHour())->count();

        $markerIds = DB::table('marker_assignments')->where('year', $year)->pluck('user_id')
            ->merge(DB::table('question_marks')->where('year', $year)->whereNotNull('entered_by')->distinct()->pluck('entered_by'))
            ->unique()->values()->all();

        $markerRows = DB::table('users')
            ->leftJoin('mark_entry_logs as l', function ($j) {
                $j->on('l.user_id', '=', 'users.id')->whereIn('l.action', ['entry', 'edit', 'clear']);
            })
            ->whereIn('users.id', $markerIds)
            ->groupBy('users.id', 'users.name')
            ->select('users.id', 'users.name',
                DB::raw("SUM(CASE WHEN l.created_at >= '" . $today->toDateTimeString() . "' AND l.action IN ('entry','edit') THEN 1 ELSE 0 END) as today"),
                DB::raw("SUM(CASE WHEN l.action IN ('entry','edit') THEN 1 ELSE 0 END) as total"),
                DB::raw('MAX(l.created_at) as last_at'))
            ->orderByDesc('today')->get();

        $assignedCounts = DB::table('marker_assignments')->where('year', $year)->select('user_id', DB::raw('COUNT(*) as n'))->groupBy('user_id')->pluck('n', 'user_id');
        $markers = $markerRows->map(function ($m) use ($assignedCounts) {
            $last = $m->last_at ? \Carbon\Carbon::parse($m->last_at) : null;
            return [
                'id' => $m->id, 'name' => $m->name,
                'today' => (int) $m->today, 'total' => (int) $m->total,
                'papers' => (int) ($assignedCounts[$m->id] ?? 0),
                'last_at' => $last?->toIso8601String(),
                'last_human' => $last?->diffForHumans(),
                'online' => $last ? $last->gt(now()->subMinutes(10)) : false,
            ];
        })->values();

        // ---- hourly activity (last 24h) ----
        $hourly = DB::table('mark_entry_logs')->whereIn('action', ['entry', 'edit'])
            ->where('created_at', '>=', now()->subHours(23)->startOfHour())
            ->select(DB::raw("DATE_FORMAT(created_at, '%Y-%m-%d %H:00') as h"), DB::raw('COUNT(*) as n'))
            ->groupBy('h')->pluck('n', 'h');
        $hours = [];
        for ($i = 23; $i >= 0; $i--) {
            $k = now()->subHours($i)->format('Y-m-d H:00');
            $hours[] = ['label' => now()->subHours($i)->format('H:00'), 'n' => (int) ($hourly[$k] ?? 0)];
        }

        // ---- performance ----
        $performance = [];
        $distribution = array_fill(0, 10, 0);
        $top = $bottom = [];
        foreach ($levels as $lvl) {
            $ids = self::paperIds($lvl);
            $set = DB::table('paper_settings')->where('year', $year)->where('category', $lvl)->pluck('paper_total', 'subject_id');
            $marks = DB::table('marks as m')->join('master_datas as md', 'md.md_id', '=', 'm.subject_id')
                ->where('m.year', $year)->where('m.category', 'LIKE', "{$lvl}-%")->whereIn('m.subject_id', $ids)->where('m.is_cancelled', 0)
                ->select('m.subject_id', 'md.md_name', DB::raw('COUNT(*) as n'), DB::raw('AVG(m.mark) as avg'),
                    DB::raw('MAX(m.mark) as hi'), DB::raw('MIN(m.mark) as lo'),
                    DB::raw('SUM(CASE WHEN m.mark >= 50 THEN 1 ELSE 0 END) as pass'))
                ->groupBy('m.subject_id', 'md.md_name')->get();
            foreach ($marks as $m) {
                $performance[] = [
                    'level' => $lvl, 'name' => $m->md_name, 'n' => (int) $m->n,
                    'avg' => round((float) $m->avg, 1), 'high' => (float) $m->hi, 'low' => (float) $m->lo,
                    'pass_rate' => $m->n ? round($m->pass / $m->n * 100, 1) : 0,
                ];
            }

            $bins = DB::table('marks')->where('year', $year)->where('category', 'LIKE', "{$lvl}-%")->whereIn('subject_id', $ids)
                ->select(DB::raw('LEAST(FLOOR(mark / 10), 9) as b'), DB::raw('COUNT(*) as n'))->groupBy('b')->pluck('n', 'b');
            foreach ($bins as $b => $n) {
                $distribution[(int) $b] += (int) $n;
            }

            $pcts = collect(self::currentPercentages($year, $lvl));
            $paperCount = count($ids);
            if ($paperCount) {
                $complete = DB::table('marks')->where('year', $year)->where('category', 'LIKE', "{$lvl}-%")->whereIn('subject_id', $ids)
                    ->select('student_id')->groupBy('student_id')->havingRaw('COUNT(*) = ?', [$paperCount])->pluck('student_id')->flip();
                $ranked = $pcts->filter(fn($v, $k) => isset($complete[$k]))->sortDesc();
                $names = self::studentNames($ranked->keys()->take(5)->merge($ranked->keys()->reverse()->take(5))->all());
                foreach ($ranked->take(5) as $sid => $pct) {
                    $top[] = ['id' => $sid, 'name' => $names[$sid] ?? '', 'level' => $lvl, 'pct' => $pct];
                }
                foreach ($ranked->reverse()->take(5) as $sid => $pct) {
                    $bottom[] = ['id' => $sid, 'name' => $names[$sid] ?? '', 'level' => $lvl, 'pct' => $pct];
                }
            }
        }
        usort($top, fn($a, $b) => $b['pct'] <=> $a['pct']);
        usort($bottom, fn($a, $b) => $a['pct'] <=> $b['pct']);

        // ---- integrity ----
        $cases = DB::table('malpractice_cases')->where('year', $year)->where('status', 'active')
            ->when($level !== 'all', fn($q) => $q->where('category', $level))
            ->selectRaw("COUNT(*) as total, SUM(scope = 'all') as all_scope, SUM(scope = 'subjects') as subj")->first();
        $adjusted = DB::table('student_results')->where('year', $year)->where('is_adjusted', 1)
            ->when($level !== 'all', fn($q) => $q->where('category', $level))->count();
        $rules = DB::table('borderline_rules')->where('year', $year)->where('is_active', 1)->count();

        // ---- activity feed ----
        $feed = DB::table('mark_entry_logs as l')->leftJoin('users as u', 'u.id', '=', 'l.user_id')
            ->leftJoin('master_datas as md', 'md.md_id', '=', 'l.subject_id')
            ->orderByDesc('l.id')->limit(40)
            ->get(['l.action', 'l.student_id', 'l.question_no', 'l.old_value', 'l.new_value', 'l.note', 'l.created_at', 'u.name as user', 'md.md_name as paper']);
        $feedNames = self::studentNames($feed->pluck('student_id')->filter()->unique()->all());
        $feed = $feed->map(fn($f) => [
            'action' => $f->action, 'user' => $f->user ?: 'System', 'student' => $f->student_id,
            'student_name' => $feedNames[$f->student_id] ?? null, 'paper' => $f->paper, 'q' => $f->question_no,
            'old' => $f->old_value, 'new' => $f->new_value, 'note' => $f->note,
            'at' => \Carbon\Carbon::parse($f->created_at)->diffForHumans(),
        ]);

        return [
            'generated_at' => now()->toIso8601String(),
            'filters' => ['year' => $year, 'level' => $level],
            'kpis' => [
                'expected' => $expectedStudents, 'done' => $doneStudents, 'partial' => $partialStudents,
                'pending' => max(0, $expectedStudents - $doneStudents - $partialStudents),
                'pct' => $expectedStudents ? round($doneStudents / $expectedStudents * 100, 1) : 0,
                'entries_today' => $entriesToday, 'entries_hour' => $entriesHour,
                'markers_online' => $markers->where('online', true)->count(),
                'markers_total' => $markers->count(),
                'papers_configured' => count($papers), 'papers_unconfigured' => $unconfigured,
                'cheated' => (int) ($cases->total ?? 0), 'cheated_all' => (int) ($cases->all_scope ?? 0),
                'adjusted' => $adjusted, 'rules' => $rules,
            ],
            'papers' => $papers,
            'schools' => $schoolRows,
            'markers' => $markers,
            'hours' => $hours,
            'performance' => $performance,
            'distribution' => $distribution,
            'top' => array_slice($top, 0, 5),
            'bottom' => array_slice($bottom, 0, 5),
            'feed' => $feed,
        ];
    }

    /**
     * Return a page of configured student papers that still have unentered questions.
     */
    public static function missingMarks(int $year, string $level, int $page = 1, int $perPage = 5): array
    {
        $levels = $level === 'all' ? ['TH', 'ID'] : [$level];
        $missingByLevel = [];

        foreach ($levels as $currentLevel) {
            $allocated = DB::table('class_allocation')
                ->select('Student_ID')
                ->where('Student_ID', 'like', "%-{$currentLevel}-%-{$year}");
            $basic = DB::table('students_basic')
                ->select('Student_ID')
                ->where('Student_ID', 'like', "%-{$currentLevel}-%-{$year}");
            $students = $allocated->union($basic);

            $entered = DB::table('question_marks')
                ->where('year', $year)
                ->where('category', $currentLevel)
                ->select('student_id', 'subject_id', DB::raw('COUNT(*) as marks_entered'))
                ->groupBy('student_id', 'subject_id');

            $missingByLevel[] = DB::query()
                ->fromSub($students, 'students')
                ->join('paper_settings as ps', function ($join) use ($year, $currentLevel) {
                    $join->where('ps.year', $year)
                        ->where('ps.category', $currentLevel);
                })
                ->join('master_datas as md', 'md.md_id', '=', 'ps.subject_id')
                ->leftJoinSub($entered, 'qm', function ($join) {
                    $join->on('qm.student_id', '=', 'students.Student_ID')
                        ->on('qm.subject_id', '=', 'ps.subject_id');
                })
                ->whereRaw('COALESCE(qm.marks_entered, 0) < COALESCE(ps.expected_count, ps.question_count)')
                ->select([
                    'students.Student_ID as student_id',
                    'ps.year',
                    'ps.category as level',
                    'ps.subject_id',
                    'ps.question_count',
                    DB::raw('COALESCE(ps.expected_count, ps.question_count) as expected_count'),
                    'md.md_name as subject',
                    DB::raw('COALESCE(qm.marks_entered, 0) as marks_entered'),
                ]);
        }

        $missing = array_shift($missingByLevel);
        foreach ($missingByLevel as $levelQuery) {
            $missing->unionAll($levelQuery);
        }

        $base = DB::query()->fromSub($missing, 'missing');
        $total = (clone $base)->count();
        $affectedStudents = (clone $base)->distinct()->count('student_id');
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $lastPage);
        $rows = $base->orderBy('student_id')
            ->orderBy('subject')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        $schoolNames = [];
        $data = $rows->map(function ($row) use (&$schoolNames) {
            $schoolNumber = self::parseStudentId($row->student_id)['school'];
            if (!array_key_exists($schoolNumber, $schoolNames)) {
                $schoolNames[$schoolNumber] = \App\Http\Controllers\Helper::schoolName($schoolNumber) ?: $schoolNumber;
            }

            return [
                'student_id' => $row->student_id,
                'school_number' => $schoolNumber,
                'school_name' => $schoolNames[$schoolNumber],
                'subject_id' => (int) $row->subject_id,
                'subject' => $row->subject,
                'year' => (int) $row->year,
                'level' => $row->level,
                'missing_questions' => max(0, (int) $row->expected_count - (int) $row->marks_entered),
            ];
        })->values()->all();

        return [
            'data' => $data,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'affected_students' => $affectedStudents,
                'last_page' => $lastPage,
            ],
        ];
    }
}
