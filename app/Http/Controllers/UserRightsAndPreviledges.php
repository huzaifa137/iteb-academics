<?php

namespace App\Http\Controllers;

use DB;
use App\Models\User;
use App\Models\Teacher;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserRightsAndPreviledges extends Controller
{

    public function setup()
    {

        $teachers = Teacher::where('school_id', Session('LoggedSchool'))->get();
        $classRecord = [];

        return view('UserRights.all-school-users', compact(['teachers', 'classRecord']));
    }

    public function allRoles()
    {
        $roles = Role::orderBy('name')->get();

        return view('UserRights.create-role', compact(['roles']));
    }

    public function storeRole(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
        ]);

        Role::create([
            'name' => $validated['name'],
            'scope' => 'system',
        ]);

        return response()->json(['success' => true, 'message' => 'Role created successfully.']);
    }

    public function storeMultiplePermissions(Request $request)
    {
        $data = $request->validate([
            'role_id' => 'required|integer|exists:roles,id',
            'permissions' => 'present|array',
            'permissions.*.feature' => 'required|string|max:255',
        ]);

        $roleId = (int) $data['role_id'];
        $selected = [];
        $allowedActions = ['add', 'view', 'edit', 'delete'];

        foreach ($data['permissions'] as $item) {
            $parts = explode('_', $item['feature'], 2);
            $action = $parts[0] ?? '';
            $moduleKey = $parts[1] ?? '';

            if (
                !in_array($action, $allowedActions, true)
                || !array_key_exists($moduleKey, config('role_rights.modules', []))
            ) {
                return response()->json(['message' => 'Invalid permission selected.'], 422);
            }

            $selected[] = [
                'feature' => $item['feature'],
                'name' => $moduleKey,
            ];
        }

        DB::transaction(function () use ($roleId, $selected) {
            DB::table('permissions')
                ->where('role_id', $roleId)
                ->where('scope', 'system')
                ->update([
                    'is_marked' => false,
                    'updated_at' => now(),
                ]);

            foreach ($selected as $permission) {
                $where = [
                    'feature' => $permission['feature'],
                    'name' => $permission['name'],
                    'scope' => 'system',
                    'role_id' => $roleId,
                ];
                $existing = DB::table('permissions')->where($where)->first();

                if ($existing) {
                    DB::table('permissions')->where('id', $existing->id)->update([
                        'is_marked' => true,
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('permissions')->insert($where + [
                        'is_marked' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        return response()->json(['success' => true, 'message' => 'Permissions saved successfully.']);
    }

    public function assignPermissions()
    {
        $roles = Role::with('users')->orderBy('name', 'asc')->get();
        $permissions = collect(config('role_rights.modules', []))
            ->map(fn($label, $key) => (object) ['key' => $key, 'label' => $label])
            ->values();
        $users = User::where('user_role', 'admin')
            ->orderBy('name')
            ->get();

        $permissionsByRole = DB::table('permissions')
            ->select('role_id', 'feature', 'is_marked')
            ->where('scope', 'system')
            ->whereNotNull('role_id')
            ->get()
            ->groupBy('role_id');

        return view('UserRights.assign-permissions', compact('permissions', 'roles', 'permissionsByRole', 'users'));
    }

    public function editRole($id)
    {
        $role = Role::findOrFail($id);
        return response()->json($role);
    }

    public function updateRole(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
        ]);

        $role->update([
            'name' => $validated['name'],
            'scope' => 'system',
        ]);

        return response()->json(['success' => true, 'message' => 'Role updated successfully.']);
    }

    public function deleteRole($id)
    {
        Role::findOrFail($id)->delete();

        return response()->json(['success' => true]);
    }

    public function assignUserToRole(Request $request)
    {
        $user = User::find($request->user_id);
        $role = Role::find($request->role_id);

        if ($user && $role) {

            $existingAssignment = DB::table('role_user_school')
                ->where('user_id', $user->id)
                ->where('role_id', $role->id)
                ->first();

            if ($existingAssignment) {
                return response()->json([
                    'success' => false,
                    'message' => 'User already has this role.'
                ]);
            }

            DB::table('role_user_school')->insert([
                'user_id' => $user->id,
                'role_id' => $role->id,
            ]);

            return response()->json([
                'success' => true,
                'user' => $user,
            ]);
        }

        return response()->json(['success' => false, 'message' => 'User or Role not found'], 400);
    }

    public function removeUserFromRole(Request $request)
    {
        $user = User::find($request->user_id);
        $role = Role::find($request->role_id);

        if ($user && $role) {
            $user->roles()->detach($role->id);

            return response()->json(['success' => true]);
        }
        return response()->json(['success' => false, 'message' => 'Failed to remove user from role.'], 400);
    }

    public function addUsers()
    {
        $users = User::where('user_role', 'admin')->orderBy('name')->get();
        $roles = Role::all();

        return view('users.all-users', compact(['users', 'roles']));
    }

    public function storeNewUser(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:255|unique:users,username',
            'firstname' => 'required|string|max:255',
            'phonenumber' => 'required|string|max:20',
            'gender' => 'nullable|in:male,female',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => [
                'required',
                'string',
                'min:6',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*?&#]/',
                'confirmed',
            ],
            'password_confirmation' => 'required|string',
            'roles' => 'required|array|min:1',
            'roles.*' => 'required|integer|distinct|exists:roles,id',
        ]);

        $roleIds = $validated['roles'];
        $userData = [
            'name' => $validated['firstname'],
            'username' => $validated['username'],
            'firstname' => $validated['firstname'],
            'phonenumber' => $validated['phonenumber'],
            'gender' => $validated['gender'] ?? null,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'must_change_password' => true,
            'user_role' => 'admin',
            'profile_id' => null,
            'is_active' => true,
        ];

        DB::transaction(function () use ($userData, $roleIds) {
            $user = User::create($userData);
            $user->roles()->sync($roleIds);
        });

        return response()->json(['message' => 'User added successfully']);
    }

    public function updateUserInformation(Request $request)
    {
        $user = User::findOrFail($request->input('user_id'));

        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'firstname' => 'required|string|max:255',
            'phonenumber' => 'required|string|max:20',
            'gender' => 'nullable|in:male,female',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'roles' => 'required|array|min:1',
            'roles.*' => 'required|integer|distinct|exists:roles,id',
            'password' => [
                'nullable',
                'string',
                'min:6',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*?&#]/',
                'confirmed',
            ],
            'password_confirmation' => 'nullable|required_with:password|string',
        ]);

        DB::transaction(function () use ($validated, $user) {
            $user->name = $validated['firstname'];
            $user->username = $validated['username'];
            $user->firstname = $validated['firstname'];
            $user->phonenumber = $validated['phonenumber'];
            $user->gender = $validated['gender'] ?? null;
            $user->email = $validated['email'];

            if (!empty($validated['password'])) {
                $user->password = Hash::make($validated['password']);
                $user->must_change_password = true;
            }

            $user->save();
            $user->roles()->sync($validated['roles']);
        });

        return response()->json(['message' => 'User information updated successfully']);
    }

    public function deleteUser(User $userId)
    {
        try {

            $userId->delete();

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Delete failed'], 500);
        }
    }

    public function getUserDetails($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        return response()->json($user);
    }

    public function changeStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:0,1'
        ]);

        $user = User::findOrFail($id);
        $user->is_active = (bool) $request->status;
        $user->save();

        return response()->json(['message' => 'Status updated successfully.']);
    }

    public function addUserToRole(Request $request)
    {

        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role_id' => 'required|exists:roles,id',
        ]);

        $user = User::findOrFail($request->user_id);

        $userId = $request->user_id;
        $roleId = $request->role_id;

        $exists = DB::table('role_user_school')
            ->where('user_id', $userId)
            ->where('role_id', $roleId)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'User is already assigned to this role.'], 409);
        }

        $currentRoles = $user->roles()->pluck('roles.id')->toArray();

        if (!in_array($request->role_id, $currentRoles)) {
            $currentRoles[] = $request->role_id;
            $user->roles()->sync($currentRoles);
        }

        return response()->json(['message' => 'User added to role successfully']);
    }

    public function deleteUserFromRole(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'role_id' => 'required|exists:roles,id',
        ]);

        $user = User::findOrFail($request->user_id);

        $currentRoles = $user->roles()->pluck('roles.id')->toArray();
        $updatedRoles = array_filter($currentRoles, fn($id) => $id != $request->role_id);

        $user->roles()->sync($updatedRoles);

        return response()->json(['message' => 'User removed from role successfully']);
    }



}
