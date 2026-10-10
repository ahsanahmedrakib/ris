<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rows created from the "সকল শ্রেণি" option share one group key so the
     * admin table can show the whole batch as a single row and update every
     * class in one submission.
     */
    public function up(): void
    {
        Schema::table('fee_structures', function (Blueprint $table) {
            $table->string('group_key', 40)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('fee_structures', function (Blueprint $table) {
            $table->dropColumn('group_key');
        });
    }
};
