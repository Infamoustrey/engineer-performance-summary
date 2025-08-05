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
        Schema::create('contributor_statistics', function (Blueprint $table) {
            $table->id();
            $table->string('repository');
            $table->string('contributor');
            $table->integer('commits')->default(0);
            $table->integer('additions')->default(0);
            $table->integer('deletions')->default(0);
            $table->integer('total_changes')->default(0);
            $table->timestamp('last_updated')->useCurrent();
            $table->timestamps();
            
            // Index for efficient queries
            $table->index(['repository', 'contributor']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contributor_statistics');
    }
};
