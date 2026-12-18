<?php

namespace Tests\Feature;

use App\Services\SchoolPortalSettings;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SchoolPortalReviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('school_portal_settings', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 20)->default('open');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
        DB::table('school_portal_settings')->insert([
            'id' => 1,
            'mode' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('houses', function (Blueprint $table) {
            $table->unsignedBigInteger('ID')->primary();
            $table->string('House');
            $table->string('House_AR')->nullable();
            $table->string('Number', 6)->unique();
        });
        Schema::create('school_passwords', function (Blueprint $table) {
            $table->id();
            $table->string('school_id', 6)->unique();
            $table->string('password_plain');
            $table->string('password_hashed');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
        Schema::create('student_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('school_id');
            $table->string('category');
            $table->integer('admission_year');
            $table->string('student_id');
            $table->string('student_name');
            $table->string('student_name_ar')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('student_sex');
            $table->string('student_nationality')->nullable();
            $table->string('birth_place')->nullable();
            $table->string('birth_place_ar')->nullable();
            $table->string('class')->nullable();
            $table->string('section')->nullable();
            $table->string('house')->nullable();
            $table->string('district')->nullable();
            $table->string('district_ar')->nullable();
            $table->date('entry_date')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('school_confirmed_at')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->string('status')->default('Pending Admin Approval');
            $table->text('admin_remarks')->nullable();
            $table->timestamps();
        });
        Schema::create('students_basic', function (Blueprint $table) {
            $table->string('Student_ID')->primary();
            $table->string('Student_Name');
            $table->string('Student_Name_AR')->nullable();
            $table->date('Date_of_Birth')->nullable();
            $table->string('StudentSex')->nullable();
            $table->string('StudentsNationality')->nullable();
            $table->string('Birth_Place')->nullable();
            $table->string('Birth_Place_AR')->nullable();
            $table->string('District')->nullable();
            $table->string('District_AR')->nullable();
            $table->string('Class')->nullable();
            $table->string('Class_AR')->nullable();
            $table->string('Section')->nullable();
            $table->integer('admnyr')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('students_basic');
        Schema::dropIfExists('student_registrations');
        Schema::dropIfExists('school_passwords');
        Schema::dropIfExists('houses');
        Schema::dropIfExists('school_portal_settings');

        parent::tearDown();
    }

    public function test_closed_portal_blocks_school_login_and_existing_sessions(): void
    {
        SchoolPortalSettings::setMode(SchoolPortalSettings::MODE_CLOSED, null);

        $this->postJson(route('auth-user-check'), [
            'username' => 'IT-001',
            'password' => 'school-pass',
            'role' => 'school',
        ])->assertStatus(423)
            ->assertJsonPath(
                'errors.username.0',
                SchoolPortalSettings::CLOSED_MESSAGE
            );

        $this->withSession(['LoggedSchool' => 10])
            ->get(route('school.dashboard'))
            ->assertRedirect(route('users.login'))
            ->assertSessionHas('fail', SchoolPortalSettings::CLOSED_MESSAGE)
            ->assertSessionMissing('LoggedSchool');
    }

    public function test_open_portal_preserves_school_login_redirect(): void
    {
        $this->createSchoolAccount();

        $this->postJson(route('auth-user-check'), [
            'username' => 'IT-001',
            'password' => 'school-pass',
            'role' => 'school',
        ])->assertOk()
            ->assertJsonPath('redirect', route('school.dashboard'));
    }

    public function test_review_mode_redirects_schools_to_submissions_and_allows_confirmation(): void
    {
        $this->createSchoolAccount();
        SchoolPortalSettings::setMode(SchoolPortalSettings::MODE_REVIEW, null);
        $registrationId = $this->createRegistration();

        $this->postJson(route('auth-user-check'), [
            'username' => 'IT-001',
            'password' => 'school-pass',
            'role' => 'school',
        ])->assertOk()
            ->assertJsonPath('redirect', route('school.submitted.students'));

        $this->withSession(['LoggedSchool' => 10])
            ->get(route('school.dashboard'))
            ->assertRedirect(route('school.submitted.students'));

        $this->withSession(['LoggedSchool' => 10])
            ->get(route('school.submitted.students.data'))
            ->assertOk()
            ->assertJsonPath('registrations.0.student_id', 'IT-001-TH-001-2026');

        $this->withSession(['LoggedSchool' => 10])
            ->post(route('school.submitted.students.confirm', ['id' => $registrationId]))
            ->assertOk()
            ->assertJsonPath('message', 'The student information has been confirmed as accurate.');

        $this->assertNotNull(DB::table('student_registrations')
            ->where('id', $registrationId)
            ->value('school_confirmed_at'));
    }

    public function test_school_can_confirm_a_selected_batch_but_not_another_schools_students(): void
    {
        SchoolPortalSettings::setMode(SchoolPortalSettings::MODE_REVIEW, null);
        $firstId = $this->createRegistration();
        $secondId = $this->createRegistration(['student_id' => 'IT-001-TH-002-2026']);
        $otherSchoolId = $this->createRegistration([
            'school_id' => '11',
            'student_id' => 'IT-002-TH-001-2026',
        ]);

        $this->withSession(['LoggedSchool' => 10])
            ->postJson(route('school.submitted.students.confirm.selected'), [
                'ids' => [$firstId, $otherSchoolId],
            ])
            ->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Some selected students are no longer available for confirmation. Refresh the list and try again.'
            );

        $this->assertDatabaseHas('student_registrations', [
            'id' => $firstId,
            'school_confirmed_at' => null,
        ]);

        $this->withSession(['LoggedSchool' => 10])
            ->postJson(route('school.submitted.students.confirm.selected'), [
                'ids' => [$firstId, $secondId],
            ])
            ->assertOk()
            ->assertJsonPath('confirmed_count', 2);

        $this->assertNotNull(DB::table('student_registrations')->where('id', $firstId)->value('school_confirmed_at'));
        $this->assertNotNull(DB::table('student_registrations')->where('id', $secondId)->value('school_confirmed_at'));
        $this->assertNull(DB::table('student_registrations')->where('id', $otherSchoolId)->value('school_confirmed_at'));
    }

    public function test_review_edits_update_approved_student_record_and_require_reconfirmation(): void
    {
        $this->createRegistration([
            'status' => 'Approved',
            'is_locked' => true,
            'school_confirmed_at' => now(),
        ]);
        DB::table('students_basic')->insert([
            'Student_ID' => 'IT-001-TH-001-2026',
            'Student_Name' => 'Old Name',
            'Class' => 'Senior Six',
        ]);
        SchoolPortalSettings::setMode(SchoolPortalSettings::MODE_REVIEW, null);

        $this->withSession(['LoggedSchool' => 10])
            ->post(route('school.update.registration'), [
                'id' => 1,
                'student_id' => 'IT-001-TH-001-2026',
                'category' => 'TH',
                'admission_year' => 2026,
                'student_name' => 'Corrected Name',
                'student_name_ar' => '',
                'date_of_birth' => '2008-03-05',
                'student_sex' => 'Female',
                'student_nationality' => 'Ugandan',
                'birth_place' => 'Kampala',
                'birth_place_ar' => '',
                'class' => 'Senior Six',
                'section' => 'Day',
                'district' => 'Kampala',
                'district_ar' => '',
            ])
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Student registration updated. Review it again and confirm that the information is accurate.'
            );

        $this->assertDatabaseHas('student_registrations', [
            'id' => 1,
            'student_name' => 'Corrected Name',
            'school_confirmed_at' => null,
        ]);
        $this->assertDatabaseHas('students_basic', [
            'Student_ID' => 'IT-001-TH-001-2026',
            'Student_Name' => 'Corrected Name',
            'StudentSex' => 'Female',
            'District' => 'Kampala',
        ]);
    }

    private function createSchoolAccount(): void
    {
        DB::table('houses')->insert([
            'ID' => 10,
            'House' => 'Review Test School',
            'House_AR' => null,
            'Number' => 'IT-001',
        ]);
        DB::table('school_passwords')->insert([
            'school_id' => 'IT-001',
            'password_plain' => 'school-pass',
            'password_hashed' => Hash::make('school-pass'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createRegistration(array $overrides = []): int
    {
        return DB::table('student_registrations')->insertGetId(array_merge([
            'school_id' => '10',
            'category' => 'TH',
            'admission_year' => 2026,
            'student_id' => 'IT-001-TH-001-2026',
            'student_name' => 'Student Name',
            'student_sex' => 'Male',
            'house' => 'Review Test School',
            'submitted_at' => now(),
            'is_locked' => true,
            'status' => 'Pending Admin Approval',
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }
}
