<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_sessions', function (Blueprint $table) {
            $table->string('owner_token_hash', 64)->nullable();
        });

        if (Schema::hasColumn('quiz_sessions', 'owner_id')) {
            Schema::table('quiz_sessions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('owner_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('quiz_sessions', function (Blueprint $table) {
            $table->dropColumn('owner_token_hash');
        });
    }
};
