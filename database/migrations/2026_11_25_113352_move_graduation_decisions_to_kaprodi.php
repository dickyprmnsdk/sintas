<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Contracts\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * SK Kelulusan is issued by the Kaprodi (Pedoman Akademik Pasal 79, the
 * Ketua's decree, assigned to the Kaprodi for now). The Sekprodi keeps
 * read access. Installations whose roles do not exist yet are left alone;
 * the roles seeder gives new roles these defaults.
 */
return new class extends Migration
{
    /** @var list<string> */
    private const KAPRODI_GAINS = ['r-graduations', 'r-graduation-decisions', 'c-graduation-decisions', 'u-graduation-decisions', 'd-graduation-decisions'];

    /** @var list<string> */
    private const SEKPRODI_LOSES = ['c-graduation-decisions', 'u-graduation-decisions', 'd-graduation-decisions'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->role('kaprodi')?->givePermissionTo($this->existing(self::KAPRODI_GAINS));
        $this->role('sekprodi')?->revokePermissionTo($this->existing(self::SEKPRODI_LOSES));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->role('sekprodi')?->givePermissionTo($this->existing(self::SEKPRODI_LOSES));
        $this->role('kaprodi')?->revokePermissionTo($this->existing(self::KAPRODI_GAINS));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function role(string $name): ?Role
    {
        $roleClass = app(PermissionRegistrar::class)->getRoleClass();

        return $roleClass::query()->where('name', $name)->where('guard_name', 'web')->first();
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private function existing(array $names): array
    {
        $permissionClass = app(PermissionRegistrar::class)->getPermissionClass();

        return $permissionClass::query()->whereIn('name', $names)->where('guard_name', 'web')->pluck('name')->all();
    }
};
