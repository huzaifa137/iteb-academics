<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('school_portal_settings')) {
            Schema::create('school_portal_settings', function (Blueprint $table) {
                $table->id();
                $table->string('mode', 20)->default('open');
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });
        }

        if (!DB::table('school_portal_settings')->where('id', 1)->exists()) {
            DB::table('school_portal_settings')->insert([
                'id' => 1,
                'mode' => 'open',
                'updated_by' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (
            Schema::hasTable('student_registrations')
            && !Schema::hasColumn('student_registrations', 'school_confirmed_at')
        ) {
            Schema::table('student_registrations', function (Blueprint $table) {
                $table->timestamp('school_confirmed_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (
            Schema::hasTable('student_registrations')
            && Schema::hasColumn('student_registrations', 'school_confirmed_at')
        ) {
            Schema::table('student_registrations', function (Blueprint $table) {
                $table->dropColumn('school_confirmed_at');
            });
        }

        Schema::dropIfExists('school_portal_settings');
    }
};
