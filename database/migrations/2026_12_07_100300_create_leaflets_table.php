<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per year: the last sequence number issued for reference numbers.
        Schema::create('reference_sequences', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('leaflets', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('reference_number', 60)->unique();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->foreignId('leaflet_category_id')->constrained('leaflet_categories')->restrictOnDelete();
            $table->string('faculty', 150)->nullable();
            $table->string('department', 150)->nullable()->index();
            $table->string('issuing_office', 150);
            $table->date('issue_date')->index();
            $table->date('expiry_date')->nullable()->index();

            $table->string('document_path');
            $table->string('document_original_name');
            $table->string('document_mime', 100);
            $table->unsignedBigInteger('document_size');
            $table->char('document_hash', 64);
            $table->unsignedInteger('document_version')->default(1);
            $table->boolean('document_is_public')->default(false);

            $table->string('status', 20)->default('draft')->index();
            $table->text('review_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('revocation_reason')->nullable();

            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'expiry_date']);
            $table->index('created_at');
        });

        Schema::create('leaflet_qr_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leaflet_id')->constrained()->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->text('token_encrypted');
            $table->unsignedInteger('version')->default(1);
            $table->char('document_hash', 64);
            $table->boolean('is_current')->default(true);
            $table->timestamp('invalidated_at')->nullable();
            $table->string('invalidation_reason', 255)->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['leaflet_id', 'is_current']);
        });

        Schema::create('leaflet_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('leaflet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40)->index();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leaflet_approvals');
        Schema::dropIfExists('leaflet_qr_codes');
        Schema::dropIfExists('leaflets');
        Schema::dropIfExists('reference_sequences');
    }
};
