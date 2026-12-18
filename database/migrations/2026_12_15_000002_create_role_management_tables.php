<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('feature');
            $table->string('name');
            $table->unsignedBigInteger('role_id')->nullable();
            $table->enum('scope', ['system', 'school']);
            $table->boolean('is_marked')->default(false);
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('permission_id');
            $table->string('permission_scope');
            $table->unsignedBigInteger('role_id')->nullable();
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
            $table->timestamps();
            $table->integer('link_status')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tables');
        Schema::dropIfExists('role_user_school');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
    }
};
