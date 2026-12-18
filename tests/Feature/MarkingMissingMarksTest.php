<?php

namespace Tests\Feature;

use App\Services\MarkingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MarkingMissingMarksTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('class_allocation', function (Blueprint $table) {
            $table->string('Student_ID');
        });
        Schema::create('students_basic', function (Blueprint $table) {
            $table->string('Student_ID')->primary();
            $table->string('Student_Name')->nullable();
        });
        Schema::create('paper_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('category', 4);
            $table->unsignedInteger('subject_id');
            $table->unsignedTinyInteger('question_count');
            $table->unsignedTinyInteger('expected_count')->nullable();
        });
        Schema::create('question_marks', function (Blueprint $table) {
            $table->id();
            $table->string('student_id');
            $table->unsignedInteger('subject_id');
            $table->unsignedTinyInteger('question_no');
            $table->decimal('mark', 6, 2);
            $table->unsignedSmallInteger('year');
            $table->string('category', 4);
        });
        Schema::create('master_datas', function (Blueprint $table) {
            $table->increments('md_id');
            $table->string('md_name');
        });
        Schema::create('houses', function (Blueprint $table) {
            $table->id();
            $table->string('Number');
            $table->string('House');
        });
    }

    protected function tearDown(): void
    {
        foreach (['houses', 'master_datas', 'question_marks', 'paper_settings', 'students_basic', 'class_allocation'] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_missing_marks_are_returned_in_pages_of_five_with_school_and_subject_details(): void
    {
        DB::table('houses')->insert(['Number' => '10-001', 'House' => 'Example School']);
        DB::table('master_datas')->insert(['md_id' => 5, 'md_name' => 'Arabic']);
        DB::table('master_datas')->insert(['md_id' => 6, 'md_name' => 'Zoology']);
        DB::table('paper_settings')->insert([
            ['year' => 2026, 'category' => 'TH', 'subject_id' => 5, 'question_count' => 3],
            ['year' => 2026, 'category' => 'TH', 'subject_id' => 6, 'question_count' => 1],
        ]);

        for ($number = 1; $number <= 7; $number++) {
            $studentId = sprintf('10-001-TH-%02d-2026', $number);
            DB::table('class_allocation')->insert(['Student_ID' => $studentId]);
            DB::table('question_marks')->insert([
                'student_id' => $studentId,
                'subject_id' => 5,
                'question_no' => 1,
                'mark' => 8,
                'year' => 2026,
                'category' => 'TH',
            ]);
            if ($number > 1) {
                DB::table('question_marks')->insert([
                    'student_id' => $studentId,
                    'subject_id' => 6,
                    'question_no' => 1,
                    'mark' => 8,
                    'year' => 2026,
                    'category' => 'TH',
                ]);
            }
        }

        $completeStudent = '10-001-TH-08-2026';
        DB::table('students_basic')->insert(['Student_ID' => $completeStudent, 'Student_Name' => 'Complete Student']);
        DB::table('class_allocation')->insert(['Student_ID' => $completeStudent]);
        DB::table('question_marks')->insert([
            ['student_id' => $completeStudent, 'subject_id' => 5, 'question_no' => 1, 'mark' => 8, 'year' => 2026, 'category' => 'TH'],
            ['student_id' => $completeStudent, 'subject_id' => 5, 'question_no' => 2, 'mark' => 9, 'year' => 2026, 'category' => 'TH'],
            ['student_id' => $completeStudent, 'subject_id' => 5, 'question_no' => 3, 'mark' => 10, 'year' => 2026, 'category' => 'TH'],
            ['student_id' => $completeStudent, 'subject_id' => 6, 'question_no' => 1, 'mark' => 8, 'year' => 2026, 'category' => 'TH'],
        ]);

        $firstPage = MarkingService::missingMarks(2026, 'TH', 1);
        $secondPage = MarkingService::missingMarks(2026, 'TH', 2);

        $this->assertSame(8, $firstPage['pagination']['total']);
        $this->assertSame(7, $firstPage['pagination']['affected_students']);
        $this->assertSame(5, count($firstPage['data']));
        $this->assertSame(3, count($secondPage['data']));
        $this->assertSame(2, $firstPage['data'][0]['missing_questions']);
        $this->assertSame('Example School', $firstPage['data'][0]['school_name']);
        $this->assertSame('Arabic', $firstPage['data'][0]['subject']);
        $this->assertNotContains($completeStudent, array_column($firstPage['data'], 'student_id'));
    }
}
