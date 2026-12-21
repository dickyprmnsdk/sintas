<?php

use App\Enums\Role;
use App\Enums\SyncStatus;
use App\Jobs\SyncSevimaData;
use App\Models\Student;
use App\Models\SyncRun;
use App\Services\Sevima\SevimaClient;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;

test('only administrators can open or trigger the SEVIMA sync', function () {
    $sekprodi = userWithRole(Role::Sekprodi);

    $this->actingAs($sekprodi)->get(route('admin.sync.index'))->assertForbidden();
    $this->actingAs($sekprodi)->post(route('admin.sync.store'))->assertForbidden();

    $this->assertDatabaseCount('sync_runs', 0);
});

test('triggering a sync queues a run for the signed in administrator', function () {
    Queue::fake();
    $admin = userWithRole(Role::Admin);

    $this->actingAs($admin)
        ->from(route('admin.sync.index'))
        ->post(route('admin.sync.store'))
        ->assertRedirect(route('admin.sync.index'))
        ->assertInertiaFlash('toast.message', 'toast.syncQueued');

    $syncRun = SyncRun::sole();

    expect($syncRun->status)->toBe(SyncStatus::Queued)
        ->and($syncRun->triggered_by)->toBe($admin->id)
        ->and($syncRun->is_demo)->toBeTrue();

    Queue::assertPushed(SyncSevimaData::class, fn (SyncSevimaData $job) => $job->syncRun->is($syncRun));
});

test('a second sync is refused while one is still queued or running', function () {
    Queue::fake();
    SyncRun::create(['status' => SyncStatus::Running]);

    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.sync.store'))
        ->assertInertiaFlash('toast.message', 'toast.syncAlreadyRunning');

    $this->assertDatabaseCount('sync_runs', 1);
    Queue::assertNothingPushed();
});

test('the queued job imports the demo data and records the result', function () {
    $this->actingAs(userWithRole(Role::Admin))->post(route('admin.sync.store'));

    expect(SyncRun::sole()->status)->toBe(SyncStatus::Succeeded)
        ->and(Student::count())->toBe(48);

    $this->get(route('admin.sync.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/sync/index')
            ->where('hasActiveRun', false)
            ->where('syncRuns.data.0.status', 'succeeded'));
});

test('a sync that keeps failing is marked failed without touching existing data', function () {
    $student = Student::factory()->create();
    $this->app->instance(SevimaClient::class, new class implements SevimaClient
    {
        public function isDemo(): bool
        {
            return true;
        }

        public function studyPrograms(): iterable
        {
            throw new RuntimeException('SEVIMA tidak dapat dihubungi');
        }

        public function lecturers(): iterable
        {
            return [];
        }

        public function students(): iterable
        {
            return [];
        }

        public function academicRecords(): iterable
        {
            return [];
        }
    });

    $syncRun = SyncRun::create(['status' => SyncStatus::Queued]);
    $job = new SyncSevimaData($syncRun);

    expect(fn () => $this->app->call([$job, 'handle']))->toThrow(RuntimeException::class);
    $job->failed(new RuntimeException('SEVIMA tidak dapat dihubungi'));

    expect($syncRun->refresh()->status)->toBe(SyncStatus::Failed)
        ->and($syncRun->error_message)->toBe('SEVIMA tidak dapat dihubungi')
        ->and($student->refresh()->exists)->toBeTrue();
});
