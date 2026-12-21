<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * GPA and predicate recorded when a graduation decree is issued, so the
     * decree does not change when later SEVIMA data arrives.
     */
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->decimal('graduation_gpa', 3, 2)->nullable()->after('graduation_decision_id');
            $table->string('graduation_predicate', 30)->nullable()->after('graduation_gpa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn(['graduation_gpa', 'graduation_predicate']);
        });
    }
};
