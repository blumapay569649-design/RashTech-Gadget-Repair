<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Postgres rejects raw binary inserts through PDO, so the photo is
        // stored as base64 text instead. No photo was saved yet, so the
        // column can be replaced safely.
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_data');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->text('avatar_data')->nullable()->after('avatar_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('avatar_data');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->binary('avatar_data')->nullable()->after('avatar_path');
        });
    }
};
