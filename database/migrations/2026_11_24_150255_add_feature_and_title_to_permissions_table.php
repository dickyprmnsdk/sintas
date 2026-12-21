<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permissions move to the `{action}-{feature}` convention. `feature` groups
 * them under a menu and `title` is the checkbox label on the role form.
 *
 * The old task permissions (such as `users.manage`) are removed; the roles
 * and permissions seeder then creates the new ones and gives the built-in
 * roles their defaults.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $legacyPermissions = [
        'users.manage', 'master-data.manage', 'integration.manage', 'audit.view',
        'eligibility.view-own', 'title.submit', 'supervision.participate',
        'title.decide', 'supervisor.assign', 'examiner.assign', 'progress.monitor',
        'activity-period.manage', 'registration.verify', 'schedule.manage',
        'yudisium.manage', 'room.manage', 'requirement-rule.manage',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->string('feature', 100)->nullable()->after('guard_name')->index();
            $table->string('title', 100)->nullable()->after('feature');
        });

        DB::table('permissions')->whereIn('name', $this->legacyPermissions)->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->dropIndex(['feature']);
            $table->dropColumn(['feature', 'title']);
        });
    }
};
