<?php

namespace Tests\Feature;

use App\Http\Controllers\MarkingCenterController;
use App\Services\MarkingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MarkingSetupWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['constants.options.ThanawiPapers' => 1]);

        Schema::create('master_datas', function (Blueprint $table) {
            $table->increments('md_id');
            $table->unsignedInteger('md_master_code_id');
            $table->string('md_code');
            $table->string('md_name');
            $table->string('md_description')->nullable();
        });
        Schema::create('paper_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('category', 4);
            $table->unsignedInteger('subject_id');
            $table->unsignedTinyInteger('question_count');
            $table->unsignedTinyInteger('expected_count')->nullable();
            $table->json('question_max');
            $table->json('sections')->nullable();
            $table->decimal('paper_total', 6, 2);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->unique(['year', 'category', 'subject_id']);
        });
        Schema::create('question_marks', function (Blueprint $table) {
            $table->id();
            $table->string('student_id');
            $table->unsignedInteger('subject_id');
            $table->unsignedTinyInteger('question_no');
            $table->decimal('mark', 6, 2);
            $table->unsignedSmallInteger('year');
            $table->string('category', 4);
            $table->string('school_number');
            $table->unsignedBigInteger('entered_by')->nullable();
            $table->timestamps();
        });
        Schema::create('students_basic', function (Blueprint $table) {
            $table->string('Student_ID')->primary();
            $table->string('Student_Name')->nullable();
        });
        Schema::create('class_allocation', function (Blueprint $table) {
            $table->string('Student_ID');
        });
        Schema::create('malpractice_cases', function (Blueprint $table) {
            $table->id();
            $table->string('student_id');
            $table->string('status');
            $table->string('scope')->nullable();
            $table->json('subject_ids')->nullable();
        });
        Schema::create('marks', function (Blueprint $table) {
            $table->id();
            $table->string('student_id');
            $table->unsignedInteger('subject_id');
            $table->decimal('mark', 6, 2);
            $table->unsignedSmallInteger('year');
            $table->string('category');
            $table->string('school_number');
            $table->decimal('original_mark', 6, 2)->nullable();
            $table->boolean('is_cancelled')->default(false);
            $table->timestamps();
            $table->unique(['student_id', 'subject_id']);
        });
        Schema::create('marker_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedSmallInteger('year');
            $table->string('category', 4);
            $table->unsignedInteger('subject_id');
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->timestamps();
        });
        Schema::create('mark_entry_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action', 40);
            $table->string('student_id')->nullable();
            $table->unsignedInteger('subject_id')->nullable();
            $table->unsignedTinyInteger('question_no')->nullable();
            $table->decimal('old_value', 6, 2)->nullable();
            $table->decimal('new_value', 6, 2)->nullable();
            $table->string('note', 255)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('scope');
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('firstname')->nullable();
            $table->string('username');
        });
        Schema::create('role_user_school', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('school_id')->nullable();
        });
    }

    protected function tearDown(): void
    {
        foreach ([
            'role_user_school', 'users', 'roles', 'marks', 'malpractice_cases', 'class_allocation',
            'students_basic', 'mark_entry_logs', 'marker_assignments', 'question_marks', 'paper_settings', 'master_datas',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_selected_marks_entrant_assignment_is_persisted(): void
    {
        DB::table('roles')->insert(['id' => 1, 'name' => 'Marks Entrant', 'scope' => 'system']);
        DB::table('users')->insert(['id' => 12, 'name' => 'Entrant', 'username' => 'entrant']);
        DB::table('role_user_school')->insert(['user_id' => 12, 'role_id' => 1]);
        DB::table('master_datas')->insert([
            ['md_id' => 5, 'md_master_code_id' => 1, 'md_code' => 'TH-01', 'md_name' => 'Assigned subject'],
            ['md_id' => 6, 'md_master_code_id' => 1, 'md_code' => 'TH-02', 'md_name' => 'Unassigned subject'],
        ]);
        foreach ([5, 6] as $subjectId) {
            DB::table('paper_settings')->insert([
                'year' => 2026,
                'category' => 'TH',
                'subject_id' => $subjectId,
                'question_count' => 1,
                'question_max' => json_encode([100]),
                'paper_total' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $response = (new MarkingCenterController)->assignSave(Request::create('/marking/setup/assign', 'POST', [
            'year' => 2026,
            'level' => 'TH',
            'subject_id' => 5,
            'user_ids' => [12],
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(1, DB::table('marker_assignments')->where('user_id', 12)->where('subject_id', 5)->count());
        $this->assertSame(1, $response->getData(true)['count']);

        session()->put('LoggedStudent', 12);
        $this->assertSame([5], MarkingService::entryPapers(12)->pluck('subject_id')->map(fn ($id) => (int) $id)->all());
        $this->assertTrue(MarkingService::canEnter(12, 2026, 'TH', 5));
        $this->assertFalse(MarkingService::canEnter(12, 2026, 'TH', 6));
    }

    public function test_apply_layout_to_all_subjects_updates_the_configured_level(): void
    {
        DB::table('master_datas')->insert([
            ['md_id' => 5, 'md_master_code_id' => 1, 'md_code' => 'TH-01', 'md_name' => 'Subject One'],
            ['md_id' => 6, 'md_master_code_id' => 1, 'md_code' => 'TH-02', 'md_name' => 'Subject Two'],
        ]);

        $response = (new MarkingCenterController)->applySetupToAllSubjects(Request::create('/marking/setup/apply-all', 'POST', [
            'year' => 2026,
            'level' => 'TH',
            'subject_id' => 5,
            'paper_total' => 20,
            'question_max' => [10, 10],
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(2, DB::table('paper_settings')->where('year', 2026)->count());
        $this->assertSame(2, $response->getData(true)['count']);
    }

    public function test_section_layout_saves_available_and_expected_question_counts(): void
    {
        DB::table('master_datas')->insert([
            'md_id' => 5,
            'md_master_code_id' => 1,
            'md_code' => 'TH-01',
            'md_name' => 'Sectioned subject',
        ]);

        $response = (new MarkingCenterController)->setupSave(Request::create('/marking/setup/save', 'POST', [
            'year' => 2026,
            'level' => 'TH',
            'subject_id' => 5,
            'paper_total' => 100,
            'sections' => [
                ['name' => 'Recitation', 'question_count' => 7, 'answer_count' => 3, 'mark_per_question' => 10],
                ['name' => 'Rules', 'question_count' => 10, 'answer_count' => 7, 'mark_per_question' => 10],
            ],
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $setting = DB::table('paper_settings')->where('subject_id', 5)->first();
        $this->assertSame(17, (int) $setting->question_count);
        $this->assertSame(10, (int) $setting->expected_count);
        $max = json_decode($setting->question_max, true);
        $this->assertCount(17, $max);
        $this->assertSame([10.0, 10.0, 10.0], array_map('floatval', array_slice($max, 0, 3)));
        $this->assertSame(array_fill(0, 10, 10.0), array_map('floatval', array_slice($max, 7)));
        $this->assertSame('Rules', json_decode($setting->sections, true)[1]['name']);
        $normalized = MarkingService::setting(2026, 'TH', 5);
        $this->assertSame(10, $normalized->expected_count);
        $this->assertSame(8, $normalized->sections[1]['start_question']);
    }

    public function test_section_question_limit_completion_and_zero_fill_are_enforced(): void
    {
        $studentId = '12-034-TH-01-2026';
        DB::table('students_basic')->insert(['Student_ID' => $studentId, 'Student_Name' => 'Section test']);
        DB::table('marker_assignments')->insert([
            'user_id' => 21,
            'year' => 2026,
            'category' => 'TH',
            'subject_id' => 5,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('paper_settings')->insert([
            'year' => 2026,
            'category' => 'TH',
            'subject_id' => 5,
            'question_count' => 5,
            'expected_count' => 3,
            'question_max' => json_encode([10, 10, 10, 10, 10]),
            'sections' => json_encode([
                ['name' => 'Recitation', 'question_count' => 3, 'answer_count' => 2, 'mark_per_question' => 10],
                ['name' => 'Rules', 'question_count' => 2, 'answer_count' => 1, 'mark_per_question' => 10],
            ]),
            'paper_total' => 30,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        session()->put('LoggedStudent', 21);
        MarkingService::saveQuestion($studentId, 5, 1, 0, 21);
        MarkingService::saveQuestion($studentId, 5, 2, 8, 21);
        try {
            MarkingService::saveQuestion($studentId, 5, 3, 10, 21);
            $this->fail('A third answer should not be accepted in a section configured for two.');
        } catch (\DomainException $exception) {
            $this->assertStringContainsString('Only 2 question(s)', $exception->getMessage());
        }
        MarkingService::saveQuestion($studentId, 5, 4, 10, 21);
        $summary = MarkingService::paperSummary($studentId, 5);
        $this->assertTrue($summary['complete']);
        $this->assertSame(3, $summary['expected_count']);
        $this->assertSame([1, 2, 4], array_keys($summary['marks']));
        $this->assertEquals(60, DB::table('marks')->where('student_id', $studentId)->value('mark'));

        $secondStudentId = '12-034-TH-02-2026';
        DB::table('students_basic')->insert(['Student_ID' => $secondStudentId, 'Student_Name' => 'Zero fill test']);
        $filled = MarkingService::fillBlanksWithZero($secondStudentId, 5, 21);
        $this->assertTrue($filled['complete']);
        $this->assertSame([1, 2, 4], array_keys($filled['marks']));
        $this->assertSame(3, DB::table('question_marks')->where('student_id', $secondStudentId)->count());
    }

    public function test_apply_layout_rejects_existing_marks_that_exceed_the_new_limits(): void
    {
        DB::table('master_datas')->insert([
            ['md_id' => 5, 'md_master_code_id' => 1, 'md_code' => 'TH-01', 'md_name' => 'Subject One'],
        ]);
        DB::table('question_marks')->insert([
            'student_id' => '12-034-TH-01-2026',
            'subject_id' => 5,
            'question_no' => 3,
            'mark' => 1,
            'year' => 2026,
            'category' => 'TH',
            'school_number' => '12-034',
        ]);

        $response = (new MarkingCenterController)->applySetupToAllSubjects(Request::create('/marking/setup/apply-all', 'POST', [
            'year' => 2026,
            'level' => 'TH',
            'subject_id' => 5,
            'paper_total' => 20,
            'question_max' => [10, 10],
        ]));

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame(0, DB::table('paper_settings')->count());
    }
}
