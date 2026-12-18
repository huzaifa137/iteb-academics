<?php

namespace Tests\Unit;

use App\Services\MarkingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MarkingServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('class_allocation');
        Schema::dropIfExists('students_basic');
        Schema::dropIfExists('role_user_school');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');
        Schema::dropIfExists('master_datas');

        Schema::create('class_allocation', function (Blueprint $table) {
            $table->string('Student_ID');
        });
        Schema::create('students_basic', function (Blueprint $table) {
            $table->string('Student_ID')->primary();
            $table->string('Student_Name')->nullable();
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
        Schema::create('master_datas', function (Blueprint $table) {
            $table->increments('md_id');
            $table->unsignedInteger('md_master_code_id');
            $table->string('md_code');
            $table->string('md_name');
            $table->string('md_description')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('class_allocation');
        Schema::dropIfExists('students_basic');
        Schema::dropIfExists('role_user_school');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');
        Schema::dropIfExists('master_datas');

        parent::tearDown();
    }

    public function test_student_list_includes_students_from_both_student_tables(): void
    {
        DB::table('class_allocation')->insert([
            ['Student_ID' => '12-034-TH-001-2026'],
            ['Student_ID' => '12-034-ID-001-2026'],
        ]);
        DB::table('students_basic')->insert([
            ['Student_ID' => '12-034-ID-002-2026', 'Student_Name' => 'Newly approved'],
            ['Student_ID' => '98-765-ID-001-2026', 'Student_Name' => 'Different school'],
        ]);

        $this->assertSame(
            ['12-034-ID-001-2026', '12-034-ID-002-2026'],
            MarkingService::studentIds(2026, 'ID', '12-034')
        );
        $this->assertTrue(MarkingService::studentExists('12-034-ID-002-2026'));
    }

    public function test_papers_include_the_arabic_subject_name(): void
    {
        DB::table('master_datas')->insert([
            'md_master_code_id' => config('constants.options.IdaadPapers'),
            'md_code' => 'AR-002',
            'md_name' => 'Arabic Literature',
            'md_description' => 'الأدب العربي',
        ]);

        $this->assertSame('الأدب العربي', MarkingService::papers('ID')->first()->md_description);
    }

    public function test_marks_entrant_list_uses_only_users_assigned_the_system_marks_entrant_role(): void
    {
        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'Marks Entrant', 'scope' => 'system'],
            ['id' => 2, 'name' => 'Administrator', 'scope' => 'system'],
            ['id' => 3, 'name' => 'Marks Entrant', 'scope' => 'school'],
        ]);
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Assigned Entrant', 'firstname' => null, 'username' => 'entrant'],
            ['id' => 2, 'name' => 'Administrator', 'firstname' => null, 'username' => 'admin'],
            ['id' => 3, 'name' => 'School Entrant', 'firstname' => null, 'username' => 'school-entrant'],
            ['id' => 4, 'name' => null, 'firstname' => 'Given Name', 'username' => 'named-entrant'],
        ]);
        DB::table('role_user_school')->insert([
            ['user_id' => 1, 'role_id' => 1],
            ['user_id' => 2, 'role_id' => 2],
            ['user_id' => 3, 'role_id' => 3],
            ['user_id' => 4, 'role_id' => 1],
        ]);

        $entrants = MarkingService::marksEntrants();

        $this->assertSame([
            ['id' => 1, 'name' => 'Assigned Entrant'],
            ['id' => 4, 'name' => 'Given Name'],
        ], $entrants->map(fn($user) => [
            'id' => $user->id,
            'name' => $user->name,
        ])->all());
    }

    public function test_section_completion_requires_the_expected_count_in_each_section(): void
    {
        $sections = [
            ['name' => 'Recitation', 'start_question' => 1, 'end_question' => 3, 'answer_count' => 2],
            ['name' => 'Rules', 'start_question' => 4, 'end_question' => 6, 'answer_count' => 2],
        ];

        $this->assertFalse(MarkingService::isCompleteForQuestionNumbers($sections, [1, 2, 4]));
        $this->assertTrue(MarkingService::isCompleteForQuestionNumbers($sections, [1, 3, 4, 6]));
        $this->assertSame(
            [['name' => 'Recitation', 'entered' => 2, 'expected' => 2, 'complete' => true], ['name' => 'Rules', 'entered' => 1, 'expected' => 2, 'complete' => false]],
            MarkingService::sectionsProgress($sections, [1, 3, 4])
        );
    }

    public function test_tracking_summary_counts_unique_students_not_each_student_paper(): void
    {
        $settings = collect([
            (object) ['subject_id' => 5, 'question_count' => 3, 'expected_count' => 2],
            (object) ['subject_id' => 6, 'question_count' => 2, 'expected_count' => 2],
        ]);
        $perPaper = collect([
            5 => collect([
                (object) ['student_id' => 'student-a', 'c' => 2],
                (object) ['student_id' => 'student-b', 'c' => 2],
            ]),
            6 => collect([
                (object) ['student_id' => 'student-a', 'c' => 2],
                (object) ['student_id' => 'student-b', 'c' => 1],
            ]),
        ]);

        $this->assertSame([
            'expected' => 3,
            'done' => 1,
            'partial' => 1,
            'pending' => 1,
            'pct' => 33.3,
        ], MarkingService::studentProgressCounts(
            ['student-a', 'student-b', 'student-c'],
            $settings,
            $perPaper
        ));
    }
}
