<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('original_format');
            $table->json('layout')->nullable();
            $table->timestamps();
        });

        Schema::create('process_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('process_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('source');
            $table->string('original_filename')->nullable();
            $table->longText('content');
            $table->string('checksum');
            $table->text('change_note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('process_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('process_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('seq');
            $table->longText('content');
            $table->boolean('is_valid');
            $table->string('origin');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['process_id', 'seq']);
        });

        Schema::table('processes', function (Blueprint $table) {
            $table->foreignId('current_version_id')->nullable()->constrained('process_versions')->nullOnDelete();
            $table->foreignId('working_revision_id')->nullable()->constrained('process_revisions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('processes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_version_id');
            $table->dropConstrainedForeignId('working_revision_id');
        });

        Schema::dropIfExists('process_revisions');
        Schema::dropIfExists('process_versions');
        Schema::dropIfExists('processes');
    }
};
