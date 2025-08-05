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
        Schema::table('contributor_statistics', function (Blueprint $table) {
            $table->integer('merged_prs')->default(0)->after('total_changes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contributor_statistics', function (Blueprint $table) {
            $table->dropColumn('merged_prs');
        });
    }
};
