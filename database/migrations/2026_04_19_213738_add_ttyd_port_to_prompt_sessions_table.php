<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prompt_sessions', function (Blueprint $table) {
            $table->unsignedSmallInteger('ttyd_port')->nullable()->after('cli_state');
        });
    }

    public function down(): void
    {
        Schema::table('prompt_sessions', function (Blueprint $table) {
            $table->dropColumn('ttyd_port');
        });
    }
};
