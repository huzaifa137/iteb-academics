<?php

namespace App\Helpers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PermissionHelper
{
    public static function isSuperAdmin($userId): bool
    {
        return $userId && DB::table('users')
            ->where('id', $userId)
            ->where('is_super_admin', true)
            ->exists();
    }

    public static function accessibleSystemModules($userId): array
    {
        $modules = config('role_rights.modules', []);
        $moduleKeys = array_keys($modules);

        if (!$userId || empty($moduleKeys)) {
            return [];
        }

        if (self::isSuperAdmin($userId)) {
            return $moduleKeys;
        }

        $features = [];
        foreach ($moduleKeys as $moduleKey) {
            foreach (['view', 'add', 'edit'] as $action) {
                $features[] = "{$action}_{$moduleKey}";
            }
        }

        $grantedModules = DB::table('permissions')
            ->join('role_user_school', 'permissions.role_id', '=', 'role_user_school.role_id')
            ->where('role_user_school.user_id', $userId)
            ->where('permissions.scope', 'system')
            ->where('permissions.is_marked', true)
            ->whereIn('permissions.name', $moduleKeys)
            ->whereIn('permissions.feature', $features)
            ->distinct()
            ->pluck('permissions.name')
            ->all();

        return array_values(array_filter(
            $moduleKeys,
            fn($moduleKey) => in_array($moduleKey, $grantedModules, true)
        ));
    }

    public static function landingPath($userId): ?string
    {
        $paths = [
            'dashboard' => '/student/dashboard',
            'schools' => '/all-schools',
            'students' => '/students/search',
            'timetable' => '/students/timetable',
            'academic_years' => '/academic-years',
            'users_roles' => '/user-rights-and-previledges/all-roles',
            'marks_entry' => '/marks-entry',
            'marking_center' => '/marking/tracking',
            'school_passwords' => '/school-passwords/setup',
            'passlips_certificates' => '/passlip/generate-passlips',
            'recognition_certificates' => '/school-recognition',
            'student_approvals' => '/school/admin/student-approvals',
        ];

        foreach (self::accessibleSystemModules($userId) as $moduleKey) {
            if (isset($paths[$moduleKey])) {
                return $paths[$moduleKey];
            }
        }

        return null;
    }

    public static function canAccessRequest($userId, Request $request): bool
    {
        if (self::isSuperAdmin($userId)) {
            return true;
        }

        $moduleKey = self::moduleForRequest($request);
        if (!$moduleKey) {
            return false;
        }

        return self::userHasModulePermission(
            $userId,
            $moduleKey,
            self::requiredActionsForRequest($request, $moduleKey)
        );
    }

    public static function moduleForRequest(Request $request): ?string
    {
        $path = trim($request->path(), '/');

        if (
            self::pathMatches($path, [
                'user-rights-and-previledges',
                'update-teacher-profile',
                'admin-user',
                'student-user',
                'add-teachers',
                'teachers',
                'school-teachers',
                'individual-school-teachers',
                'teacher-profile',
                'store-teachers',
            ])
        ) {
            return 'users_roles';
        }

        if (
            self::pathMatches($path, [
                'school/admin/student-approvals',
                'admin/student-approvals',
                'admin/student-registrations',
            ])
        ) {
            return 'student_approvals';
        }

        if (self::pathMatches($path, ['student/dashboard'])) {
            return 'dashboard';
        }

        if (self::pathMatches($path, ['students/timetable'])) {
            return 'timetable';
        }

        if (
            self::pathMatches($path, [
                'academic-years',
                'add-academic-year',
                'store-term-dates',
            ])
        ) {
            return 'academic_years';
        }

        if (self::pathMatches($path, ['school-passwords', 'generate-school-passwords'])) {
            return 'school_passwords';
        }

        if (self::pathMatches($path, ['passlip'])) {
            return 'passlips_certificates';
        }

        if (self::pathMatches($path, ['school-recognition'])) {
            return 'recognition_certificates';
        }

        if (self::pathMatches($path, ['marks-entry'])) {
            return 'marks_entry';
        }

        if (self::pathMatches($path, ['marking'])) {
            return 'marking_center';
        }

        if (self::pathMatches($path, ['students', 'student/profile', 'student/edit-student-profile'])) {
            return 'students';
        }

        if (
            self::pathMatches($path, [
                'create-school',
                'term-dates',
                'all-schools',
                'edit-school',
                'school-profile',
                'school-individual-profile',
                'school-options',
                'create/new/schools',
                'update-school',
                'store-school-profile',
                'school/configure',
                'school',
                'schools',
                'houses',
                'admin/school-slots',
                'admin/registration-period',
            ])
        ) {
            return 'schools';
        }

        if (
            self::pathMatches($path, [
                'specific-school-students',
                'manage-exams',
                'edit-exams',
                'upload-exams',
                'exams',
                'generate-exams-results',
                'store-created-exam',
                'import-marks',
                'create-examination',
                'exam-years',
                'exams-by-year',
                'active-exams',
                'exam',
                'grading',
                'toggle-exam-active',
                'import/thanawi-results',
                'import/idaad-results',
                'search-iteb-students',
                'class-allocation',
                'iteb',
                'exam-statistics',
            ])
        ) {
            return 'marks_entry';
        }

        return null;
    }

    public static function userHasModulePermission($userId, string $moduleKey, array $actions): bool
    {
        if (
            !$userId
            || !array_key_exists($moduleKey, config('role_rights.modules', []))
            || empty($actions)
        ) {
            return false;
        }

        $features = array_map(
            fn($action) => "{$action}_{$moduleKey}",
            array_intersect($actions, ['add', 'view', 'edit', 'delete'])
        );

        if (empty($features)) {
            return false;
        }

        return DB::table('permissions')
            ->join('role_user_school', 'permissions.role_id', '=', 'role_user_school.role_id')
            ->where('role_user_school.user_id', $userId)
            ->where('permissions.name', $moduleKey)
            ->where('permissions.scope', 'system')
            ->where('permissions.is_marked', true)
            ->whereIn('permissions.feature', $features)
            ->exists();
    }

    private static function requiredActionsForRequest(Request $request, string $moduleKey): array
    {
        $method = strtoupper($request->method());
        $path = strtolower(trim($request->path(), '/'));

        if ($method === 'DELETE') {
            return ['delete'];
        }

        if (in_array($method, ['PUT', 'PATCH'], true)) {
            return ['edit'];
        }

        if (in_array($method, ['GET', 'HEAD'], true)) {
            return ['view', 'add', 'edit'];
        }

        if ($method !== 'POST') {
            return [];
        }

        if ($moduleKey === 'marks_entry' && preg_match('~/(save|fill-zero)(-|/|$)~', $path)) {
            return ['add', 'edit'];
        }

        if (preg_match('~/(delete|destroy)(/|$)~', $path)) {
            return ['delete'];
        }

        if (
            str_contains($path, 'permissions/store-multiple')
            || preg_match('~/(update|toggle|revoke|remove|approve|bulk-submit|sync-photo-status|assign|copy|apply|lock|move|process|status|portal-mode)(/|$)~', $path)
        ) {
            return ['edit'];
        }

        if (preg_match('~/(fetch|get-|search|filter|options|preview|export|download|ranking|analysis|statistics|data|generate-id|details|records|report)(/|$)~', $path)) {
            return ['view', 'add', 'edit'];
        }

        if (preg_match('~/(store|create|upload|import|generate|flag|submit)(/|$)~', $path)) {
            return ['add'];
        }

        if (preg_match('~/(save|write)(/|$)~', $path)) {
            return ['add', 'edit'];
        }

        return ['add'];
    }

    private static function pathMatches(string $path, array $prefixes): bool
    {
        foreach ($prefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }

    public static function userHasSpecificPermission($userId, $permissionFeature, $permissionName, $permissionScope)
    {
        $userRoles = DB::table('role_user_school')
            ->where('user_id', $userId)
            ->pluck('role_id')
            ->toArray();

        if (empty($userRoles)) {
            return false;
        }

        $exists = DB::table('permissions')
            ->whereIn('role_id', $userRoles)
            ->where('feature', $permissionFeature)
            ->where('name', $permissionName)
            ->where('scope', strtolower($permissionScope))
            ->where('is_marked', 1)
            ->exists();

        return $exists;
    }


    public static function userHasAllPermissions($userId, $permissionName, $permissionScope)
    {
        $userRoles = DB::table('role_user_school')
            ->where('user_id', $userId)
            ->pluck('role_id')
            ->toArray();

        if (empty($userRoles)) {
            return false;
        }

        $results = DB::table('permissions')
            ->whereIn('role_id', $userRoles)
            ->where('name', $permissionName)
            ->where('scope', strtolower($permissionScope))
            ->select('role_id', 'is_marked')
            ->get();

        $groupedByRole = $results->groupBy('role_id');

        foreach ($groupedByRole as $roleId => $permissions) {
            if ($permissions->every(fn($perm) => $perm->is_marked == 1)) {
                return true;
            }
        }
        return false;
    }



    public static function userPermissionSectionAccess($userId, $permissionName, $permissionScope)
    {
        $roleIds = DB::table('role_user_school')
            ->where('user_id', $userId)
            ->pluck('role_id');

        if ($roleIds->isEmpty()) {
            return false;
        }

        return DB::table('permissions')
            ->whereIn('role_id', $roleIds)
            ->where('name', $permissionName)
            ->where('scope', strtolower($permissionScope))
            ->where('is_marked', true)
            ->exists();
    }

}
