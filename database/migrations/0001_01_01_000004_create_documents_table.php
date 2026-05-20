<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // Catalog slug: nda | service_agreement | freelance_contract | ...
            $table->string('doc_type');
            $table->string('title');

            // draft | generating | generated | failed
            $table->string('status')->default('draft');

            // The intake form answers — the drafting brief handed to the AI.
            $table->json('intake');

            // The AI output:
            //   { document_title, summary, clauses[], risk_flags[], assumptions[] }
            $table->json('generation')->nullable();
            $table->text('generation_error')->nullable();
            $table->timestamp('generated_at')->nullable();

            $table->timestamps();

            $table->index(['company_id', 'doc_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
