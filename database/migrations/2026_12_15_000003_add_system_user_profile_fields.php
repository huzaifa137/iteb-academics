<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'firstname')) {
                $table->string('firstname')->nullable();
            }
            if (!Schema::hasColumn('users', 'phonenumber')) {
                $table->string('phonenumber', 20)->nullable();
            }
            if (!Schema::hasColumn('users', 'gender')) {
                $table->string('gender')->nullable();
            }
            if (Schema::hasColumn('users', 'profile_id')) {
                $table->unsignedBigInteger('profile_id')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        if (
            Schema::hasColumn('users', 'profile_id')
            && !DB::table('users')->whereNull('profile_id')->exists()
        ) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('profile_id')->nullable(false)->change();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            foreach (['gender', 'phonenumber', 'firstname'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
