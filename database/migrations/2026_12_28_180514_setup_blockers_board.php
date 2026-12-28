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
        // Replace an empty table left by an earlier attempt
        if (Schema::hasTable('blockers') && ! Schema::hasColumn('blockers', 'status')) {
            Schema::drop('blockers');
        }

        if (! Schema::hasTable('blockers')) {
            Schema::create('blockers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('text', 500);
                $table->string('status')->default('open');
                $table->date('due_date')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
