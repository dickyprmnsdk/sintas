<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A submission now carries several alternative titles; the Kaprodi approves
 * one of them. Existing single-title submissions become option 1.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('title_submission_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_submission_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('title');
            $table->text('summary');
            $table->timestamps();

            $table->unique(['title_submission_id', 'position']);
        });

        Schema::table('title_submissions', function (Blueprint $table) {
            $table->foreignId('selected_option_id')->nullable()->after('status')
                ->constrained('title_submission_options')->nullOnDelete();
        });

        DB::table('title_submissions')->orderBy('id')->each(function (object $submission): void {
            $optionId = DB::table('title_submission_options')->insertGetId([
                'title_submission_id' => $submission->id,
                'position' => 1,
                'title' => $submission->title,
                'summary' => $submission->summary,
                'created_at' => $submission->created_at,
                'updated_at' => $submission->updated_at,
            ]);

            if ($submission->status === 'approved') {
                DB::table('title_submissions')->where('id', $submission->id)->update(['selected_option_id' => $optionId]);
            }
        });

        Schema::table('title_submissions', function (Blueprint $table) {
            $table->dropColumn(['title', 'summary']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('title_submissions', function (Blueprint $table) {
            $table->string('title')->default('');
            $table->text('summary')->nullable();
        });

        DB::table('title_submission_options')->orderBy('id')->each(function (object $option): void {
            $submission = DB::table('title_submissions')->where('id', $option->title_submission_id)->first();
            $keep = $submission->selected_option_id === null
                ? (int) $option->position === 1
                : (int) $submission->selected_option_id === (int) $option->id;

            if ($keep) {
                DB::table('title_submissions')->where('id', $option->title_submission_id)->update([
                    'title' => $option->title,
                    'summary' => $option->summary,
                ]);
            }
        });

        Schema::table('title_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('selected_option_id');
        });

        Schema::dropIfExists('title_submission_options');
    }
};
