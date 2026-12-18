<?php

namespace Tests\Feature;

use App\Helpers\PermissionHelper;
use App\Http\Controllers\TeacherController;
use App\Http\Controllers\UserRightsAndPreviledges;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RolePermissionWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('scope');
            $table->timestamps();
        });
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('feature');
            $table->string('name');
            $table->unsignedBigInteger('role_id')->nullable();
            $table->string('scope');
            $table->boolean('is_marked')->default(false);
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('firstname')->nullable();
            $table->string('phonenumber', 20)->nullable();
            $table->string('gender')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('user_role');
            $table->unsignedBigInteger('profile_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(false);
            $table->boolean('is_super_admin')->default(false);
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });
        Schema::create('role_user_school', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('school_id')->nullable();
            $table->timestamps();
        });
        Schema::create('password_reset_tables', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('token');
            $table->integer('link_status')->default(0);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('password_reset_tables');
        Schema::dropIfExists('role_user_school');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');

        parent::tearDown();
    }

    public function test_role_rights_are_loaded_from_system_modules_and_saved_without_feature_assignment(): void
    {
        $role = Role::create(['name' => 'Marker', 'scope' => 'system']);
        $controller = new UserRightsAndPreviledges();

        $page = $controller->assignPermissions();
        $this->assertSame('UserRights.assign-permissions', $page->name());
        $this->assertSame(
            array_values(config('role_rights.modules')),
            $page->getData()['permissions']->pluck('label')->all()
        );

        $saved = $controller->storeMultiplePermissions(Request::create('/', 'POST', [
            'role_id' => $role->id,
            'permissions' => [
                ['feature' => 'add_schools'],
                ['feature' => 'view_schools'],
            ],
        ]));
        $this->assertSame(200, $saved->getStatusCode());
        $this->assertSame(2, DB::table('permissions')->where('role_id', $role->id)->where('is_marked', true)->count());

        $user = User::create([
            'name' => 'Marks Clerk',
            'username' => 'marks.clerk',
            'email' => 'marks.clerk@example.test',
            'password' => 'hashed-password',
            'user_role' => 'admin',
        ]);
        DB::table('role_user_school')->insert([
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);
        $this->assertTrue(PermissionHelper::userHasSpecificPermission($user->id, 'view_schools', 'schools', 'System'));
        $this->assertTrue(PermissionHelper::userPermissionSectionAccess($user->id, 'schools', 'System'));

        $cleared = $controller->storeMultiplePermissions(Request::create('/', 'POST', [
            'role_id' => $role->id,
            'permissions' => [],
        ]));
        $this->assertSame(200, $cleared->getStatusCode());
        $this->assertSame(0, DB::table('permissions')->where('role_id', $role->id)->where('is_marked', true)->count());
    }

    public function test_new_roles_are_always_system_roles(): void
    {
        $response = (new UserRightsAndPreviledges())->storeRole(Request::create('/', 'POST', [
            'name' => 'National Marker',
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertDatabaseHas('roles', [
            'name' => 'National Marker',
            'scope' => 'system',
        ]);
    }

    public function test_new_user_is_assigned_the_selected_role(): void
    {
        $role = Role::create(['name' => 'Marks Clerk', 'scope' => 'system']);
        $response = (new UserRightsAndPreviledges())->storeNewUser(Request::create('/', 'POST', [
            'username' => 'marks.clerk',
            'firstname' => 'Marks',
            'phonenumber' => '+123456789',
            'gender' => 'female',
            'email' => 'marks.clerk@example.test',
            'password' => 'TempPass1!',
            'password_confirmation' => 'TempPass1!',
            'roles' => [$role->id],
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $user = User::where('username', 'marks.clerk')->firstOrFail();
        $this->assertTrue($user->roles()->where('roles.id', $role->id)->exists());
        $this->assertNotEmpty($user->password);
        $this->assertSame('Marks', $user->name);
        $this->assertSame('admin', $user->user_role);
        $this->assertNull($user->profile_id);
        $this->assertSame('+123456789', $user->phonenumber);
        $this->assertTrue(Hash::check('TempPass1!', $user->password));
        $this->assertTrue($user->must_change_password);
    }

    public function test_new_user_must_change_temporary_password_before_accessing_system(): void
    {
        $role = Role::create(['name' => 'Marks Entrant', 'scope' => 'system']);
        $user = User::create([
            'name' => 'New Administrator',
            'username' => 'new.admin',
            'email' => 'new.admin@example.test',
            'password' => Hash::make('TempPass1!'),
            'user_role' => 'admin',
            'must_change_password' => true,
        ]);
        DB::table('role_user_school')->insert([
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);
        DB::table('permissions')->insert([
            'feature' => 'view_marks_entry',
            'name' => 'marks_entry',
            'role_id' => $role->id,
            'scope' => 'system',
            'is_marked' => true,
        ]);

        $login = $this->postJson(route('auth-user-check'), [
            'username' => 'new.admin',
            'password' => 'TempPass1!',
            'role' => 'admin',
        ]);

        $login->assertOk()
            ->assertJsonPath('redirect', route('users.first-login-password'));

        $this->withSession([
            'LoggedStudent' => $user->id,
            'LoggedUserRole' => 'admin',
        ])->get(route('users.first-login-password'))
            ->assertOk()
            ->assertSee('Change your password');

        $this->withSession([
            'LoggedStudent' => $user->id,
            'LoggedUserRole' => 'admin',
        ])->get('/user-rights-and-previledges/add-users')
            ->assertRedirect(route('users.first-login-password'));

        $this->withSession([
            'LoggedStudent' => $user->id,
            'LoggedUserRole' => 'admin',
        ])->get('/marking/tracking')
            ->assertRedirect(route('users.first-login-password'));

        $this->withSession([
            'LoggedStudent' => $user->id,
            'LoggedUserRole' => 'admin',
        ])->post(route('users.first-login-password.store'), [
            'password' => 'TempPass1!',
            'password_confirmation' => 'TempPass1!',
        ])->assertSessionHasErrors('password');

        $this->withSession([
            'LoggedStudent' => $user->id,
            'LoggedUserRole' => 'admin',
        ])->post(route('users.first-login-password.store'), [
            'password' => 'NewPass2@',
            'password_confirmation' => 'NewPass2@',
        ])->assertRedirect('/marks-entry');

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('NewPass2@', $user->password));
    }

    public function test_marks_entrant_only_sees_and_accesses_assigned_module(): void
    {
        $role = Role::create(['name' => 'Marks Entrant', 'scope' => 'system']);
        $user = User::create([
            'name' => 'Marks Clerk',
            'username' => 'marks.clerk',
            'email' => 'marks.clerk@example.test',
            'password' => Hash::make('TempPass1!'),
            'user_role' => 'admin',
        ]);
        DB::table('role_user_school')->insert([
            'user_id' => $user->id,
            'role_id' => $role->id,
        ]);
        DB::table('permissions')->insert([
            'feature' => 'view_marks_entry',
            'name' => 'marks_entry',
            'role_id' => $role->id,
            'scope' => 'system',
            'is_marked' => true,
        ]);

        $this->assertSame(['marks_entry'], PermissionHelper::accessibleSystemModules($user->id));
        $this->assertSame('/marks-entry', PermissionHelper::landingPath($user->id));
        $this->assertTrue(PermissionHelper::canAccessRequest(
            $user->id,
            Request::create('/marks-entry', 'GET')
        ));
        $this->assertFalse(PermissionHelper::canAccessRequest(
            $user->id,
            Request::create('/marking/tracking', 'GET')
        ));

        $this->postJson(route('auth-user-check'), [
            'username' => 'marks.clerk',
            'password' => 'TempPass1!',
            'role' => 'admin',
        ])->assertOk()->assertJsonPath('redirect', '/marks-entry');

        $this->withSession([
            'LoggedStudent' => $user->id,
            'LoggedUserRole' => 'admin',
        ])->view('layouts-side-bar.side-menu')
            ->assertSee(config('role_rights.modules.marks_entry'))
            ->assertDontSee(config('role_rights.modules.marking_center'))
            ->assertDontSee(config('role_rights.modules.schools'));

        $this->withSession([
            'LoggedStudent' => $user->id,
            'LoggedUserRole' => 'admin',
        ])->get('/marking/tracking')->assertForbidden();
    }

    public function test_super_admin_can_access_every_system_module_without_role_assignments(): void
    {
        $user = User::create([
            'name' => 'System Administrator',
            'username' => 'system.admin',
            'email' => 'system.admin@example.test',
            'password' => Hash::make('TempPass1!'),
            'user_role' => 'admin',
            'is_super_admin' => true,
        ]);

        $this->assertSame(
            array_keys(config('role_rights.modules')),
            PermissionHelper::accessibleSystemModules($user->id)
        );
        $this->assertTrue(PermissionHelper::canAccessRequest(
            $user->id,
            Request::create('/marking/tracking', 'GET')
        ));
    }

    public function test_user_edit_loads_profile_and_roles_and_only_changes_password_when_provided(): void
    {
        $previousRole = Role::create(['name' => 'Previous Role', 'scope' => 'system']);
        $updatedRole = Role::create(['name' => 'Updated Role', 'scope' => 'system']);
        $user = User::create([
            'name' => 'Original Name',
            'username' => 'original.user',
            'firstname' => 'Original Name',
            'phonenumber' => '+123456789',
            'gender' => 'male',
            'email' => 'original.user@example.test',
            'password' => Hash::make('CurrentPass1!'),
            'user_role' => 'admin',
        ]);
        $user->roles()->attach($previousRole->id);

        $page = (new TeacherController())->updateteacherProfile($user->id);
        $this->assertSame('users.update-user-info', $page->name());
        $this->assertSame([$previousRole->id], $page->getData()['userRoles']);
        $this->assertSame(
            [$previousRole->id, $updatedRole->id],
            $page->getData()['roles']->pluck('id')->all()
        );

        $response = (new UserRightsAndPreviledges())->updateUserInformation(Request::create('/', 'POST', [
            'user_id' => $user->id,
            'username' => 'updated.user',
            'firstname' => 'Updated Name',
            'phonenumber' => '+987654321',
            'gender' => 'female',
            'email' => 'updated.user@example.test',
            'roles' => [$updatedRole->id],
            'password' => '',
            'password_confirmation' => '',
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $user->refresh();
        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('+987654321', $user->phonenumber);
        $this->assertSame('female', $user->gender);
        $this->assertTrue(Hash::check('CurrentPass1!', $user->password));
        $this->assertFalse($user->must_change_password);
        $this->assertTrue($user->roles()->where('roles.id', $updatedRole->id)->exists());

        (new UserRightsAndPreviledges())->updateUserInformation(Request::create('/', 'POST', [
            'user_id' => $user->id,
            'username' => 'updated.user',
            'firstname' => 'Updated Name',
            'phonenumber' => '+987654321',
            'gender' => 'female',
            'email' => 'updated.user@example.test',
            'roles' => [$updatedRole->id],
            'password' => 'Replacement2@',
            'password_confirmation' => 'Replacement2@',
        ]));

        $user->refresh();
        $this->assertTrue(Hash::check('Replacement2@', $user->password));
        $this->assertTrue($user->must_change_password);
    }
}
