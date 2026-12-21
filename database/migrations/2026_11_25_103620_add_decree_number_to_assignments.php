<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Number of the decree (SK) that appointed a supervisor or examiner.
     */
    public function up(): void
    {
        foreach (['supervisor_assignments', 'examiner_assignments'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('decree_number', 100)->nullable()->after('assigned_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['supervisor_assignments', 'examiner_assignments'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('decree_number');
            });
        }
    }
};
