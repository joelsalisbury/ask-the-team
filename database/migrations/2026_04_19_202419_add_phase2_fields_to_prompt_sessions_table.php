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
            $table->string('run_user')->nullable()->after('tmux_session');
            $table->string('current_model')->nullable()->after('run_user');
            $table->string('current_mode')->nullable()->after('current_model');
            $table->string('cli_state')->nullable()->after('current_mode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('prompt_sessions', function (Blueprint $table) {
            $table->dropColumn(['run_user', 'current_model', 'current_mode', 'cli_state']);
        });
    }
};
