<?php

use App\Actions\Thesis\AssignSupervisors;
use App\Enums\Role;
use App\Models\AcademicPeriod;
use App\Models\AuditLog;
use App\Models\Lecturer;
use App\Models\Student;
use App\Models\Thesis;
use App\Models\User;
use App\Notifications\ActivityNotification;

test('accounts are bulk deleted except administrators, yourself, and linked accounts', function () {
    $admin = userWithRole(Role::Admin);
    $otherAdmin = userWithRole(Role::Admin);
    $staff = userWithRole(Role::Sekprodi);
    $studentUser = userWithRole(Role::Mahasiswa);
    Student::factory()->for($studentUser)->create();

    foreach ([$admin, $otherAdmin, $studentUser] as $blocked) {
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy-many'), ['ids' => [$staff->id, $blocked->id]])
            ->assertSessionHasErrors('ids');
    }

    expect(User::whereKey($staff->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy-many'), ['ids' => [$staff->id]])
        ->assertSessionHasNoErrors();

    expect(User::whereKey($staff->id)->exists())->toBeFalse()
        ->and(AuditLog::where('action', 'user.deleted')->sole()->subject_label)->toBe($staff->name);
});

test('lecturers with supervision history are kept', function () {
    $admin = userWithRole(Role::Admin);
    $unused = Lecturer::factory()->create();
    $supervisor = Lecturer::factory()->create();
    $thesis = Thesis::factory()->withApprovedTitle()->create();
    app(AssignSupervisors::class)->handle($thesis, $admin, [1 => $supervisor->id], null);

    $this->actingAs($admin)
        ->delete(route('admin.lecturers.destroy-many'), ['ids' => [$unused->id, $supervisor->id]])
        ->assertSessionHasErrors('ids');

    $this->actingAs($admin)
        ->delete(route('admin.lecturers.destroy-many'), ['ids' => [$unused->id]])
        ->assertSessionHasNoErrors();

    expect(Lecturer::whereKey($unused->id)->exists())->toBeFalse()
        ->and(Lecturer::whereKey($supervisor->id)->exists())->toBeTrue();
});

test('the active academic period cannot be deleted', function () {
    $admin = userWithRole(Role::Admin);
    $active = AcademicPeriod::factory()->create(['is_active' => true]);
    $old = AcademicPeriod::factory()->create(['is_active' => false]);

    $this->actingAs($admin)
        ->delete(route('admin.academic-periods.destroy-many'), ['ids' => [$active->id, $old->id]])
        ->assertSessionHasErrors('ids');

    $this->actingAs($admin)
        ->delete(route('admin.academic-periods.destroy-many'), ['ids' => [$old->id]])
        ->assertSessionHasNoErrors();

    expect(AcademicPeriod::pluck('id')->all())->toBe([$active->id]);
});

test('users delete only their own notifications', function () {
    $owner = userWithRole(Role::Dosen);
    $other = userWithRole(Role::Dosen);
    $owner->notify(new ActivityNotification('supervisionAssigned', ['position' => 1, 'student' => 'Ayu']));
    $other->notify(new ActivityNotification('supervisionAssigned', ['position' => 2, 'student' => 'Bima']));

    $this->actingAs($owner)
        ->delete(route('notifications.destroy-many'), ['ids' => [
            $owner->notifications()->value('id'),
            $other->notifications()->value('id'),
        ]])
        ->assertSessionHasNoErrors();

    expect($owner->notifications()->count())->toBe(0)
        ->and($other->notifications()->count())->toBe(1);
});

test('bulk deletes need the delete permission', function () {
    $sekprodi = userWithRole(Role::Sekprodi);

    $this->actingAs($sekprodi)
        ->delete(route('admin.users.destroy-many'), ['ids' => [$sekprodi->id]])
        ->assertForbidden();
    $this->actingAs($sekprodi)
        ->delete(route('admin.lecturers.destroy-many'), ['ids' => [Lecturer::factory()->create()->id]])
        ->assertForbidden();
});
