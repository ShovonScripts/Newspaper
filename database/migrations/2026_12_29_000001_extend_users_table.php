<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name_bn', 120)->nullable()->after('name');
            $table->string('slug', 140)->unique()->after('name_bn');
            $table->enum('role', ['super_admin', 'editor', 'sub_editor', 'reporter'])
                ->default('reporter')
                ->index()
                ->after('password');
            $table->string('designation_bn', 120)->nullable()->after('role');
            $table->text('bio')->nullable()->after('designation_bn');
            $table->string('avatar_path', 255)->nullable()->after('bio');
            $table->boolean('is_active')->default(true)->after('avatar_path');
            $table->softDeletes()->after('updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'name_bn',
                'slug',
                'role',
                'designation_bn',
                'bio',
                'avatar_path',
                'is_active',
            ]);
        });
    }
};
