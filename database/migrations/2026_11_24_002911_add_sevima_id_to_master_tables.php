<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The stable SEVIMA identifier used to upsert synced records. Null means the
 * record was entered manually in SINTASI.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $tables = ['study_programs', 'lecturers', 'students'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('sevima_id', 64)->nullable()->unique()->after('id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropUnique(['sevima_id']);
                $table->dropColumn('sevima_id');
            });
        }
    }
};
