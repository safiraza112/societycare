<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_id', 30)->unique();

            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('house_no', 30)->nullable();

            $table->string('title', 160);
            $table->text('description');
            $table->string('priority', 20)->default('medium')->index();
            $table->string('status', 20)->default('pending')->index();

            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('resolution_remarks')->nullable();

            // Duplicate / repeat report linkage
            $table->foreignId('parent_complaint_id')->nullable()->constrained('complaints')->nullOnDelete();
            $table->boolean('is_duplicate')->default(false)->index();

            $table->unsignedSmallInteger('reopened_count')->default(0);

            $table->timestamps();
            $table->softDeletes();

            // Duplicate detection lookups
            $table->index(['user_id', 'category_id', 'status']);
            $table->index(['location_id', 'house_no', 'category_id', 'status'], 'complaints_unit_category_status_idx');
            $table->index(['assigned_to', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
