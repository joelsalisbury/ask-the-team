<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('prompt_sessions', function (Blueprint $table) {
            $table->string('repo_path')->nullable()->after('output');
            $table->string('tmux_session')->nullable()->after('repo_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prompt_sessions', function (Blueprint $table) {
            $table->dropColumn(['repo_path', 'tmux_session']);
        });
    }
};
