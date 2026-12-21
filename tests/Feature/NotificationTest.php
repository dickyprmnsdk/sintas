<?php

use App\Actions\Thesis\AssignSupervisors;
use App\Enums\Role;
use App\Models\Lecturer;
use App\Models\StudyProgram;
use App\Models\Thesis;
use App\Models\TitleSubmission;
use App\Models\User;
use App\Notifications\ActivityNotification;
use Inertia\Testing\AssertableInertia as Assert;

test('submitting titles notifies the kaprodi of the program', function () {
    $student = studentAccount();
    $kaprodi = kaprodiFor($student->student->study_program_id);
    $otherKaprodi = kaprodiFor(StudyProgram::factory()->create()->id);

    $this->actingAs($student)->post(route('mahasiswa.title.store'), [
        'titles' => array_map(fn (string $title): array => [
            'title' => $title,
            'summary' => str_repeat('Penelitian ini mengkaji topik yang diusulkan. ', 3),
        ], [
            'Pengaruh Literasi Keuangan terhadap Keputusan Investasi Mahasiswa',
            'Analisis Kinerja Keuangan Bank Umum Syariah di Indonesia',
            'Strategi Pemasaran Digital UMKM Batik di Kabupaten Bogor',
        ]),
    ])->assertSessionHasNoErrors();

    expect($kaprodi->notifications()->sole()->data)->toBe([
        'message' => 'titleSubmitted',
        'params' => ['student' => $student->student->name],
        'url' => '/prodi/title-submissions',
    ])->and($otherKaprodi->notifications()->count())->toBe(0);
});

test('the student hears about the title decision and the assigned supervisors', function () {
    $submission = TitleSubmission::factory()->create();
    $thesis = $submission->thesis;
    $studentUser = User::factory()->create();
    $thesis->student->update(['user_id' => $studentUser->id]);
    $kaprodi = kaprodiFor($thesis->study_program_id);

    $this->actingAs($kaprodi)->post(route('prodi.title-submissions.decide', $submission), [
        'decision' => 'approved',
        'option_id' => $submission->options[0]->id,
    ]);

    $lecturerUser = userWithRole(Role::Dosen);
    $lecturer = Lecturer::factory()->create(['user_id' => $lecturerUser->id, 'name' => 'Dr. Lina Marlina']);

    app(AssignSupervisors::class)->handle(Thesis::find($thesis->id), $kaprodi, [1 => $lecturer->id], null);

    expect($studentUser->notifications()->oldest()->pluck('data')->pluck('message')->all())
        ->toEqualCanonicalizing(['titleDecided.approved', 'supervisorAssigned'])
        ->and($lecturerUser->notifications()->sole()->data['params'])
        ->toBe(['position' => 1, 'student' => $thesis->student->name]);
});

test('users only see and open their own notifications', function () {
    $owner = userWithRole(Role::Mahasiswa);
    $stranger = userWithRole(Role::Mahasiswa);
    $owner->notify(new ActivityNotification('supervisorAssigned', ['position' => 1, 'lecturer' => 'Dr. Lina'], '/mahasiswa/title'));
    $notification = $owner->notifications()->sole();

    $this->actingAs($stranger)
        ->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page->has('notifications.data', 0));

    $this->actingAs($stranger)
        ->post(route('notifications.read', $notification->id))
        ->assertNotFound();

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unreadNotifications', 1)
            ->where('recentNotifications.0.message', 'supervisorAssigned')
            ->where('recentNotifications.0.params.lecturer', 'Dr. Lina'));

    $this->actingAs($stranger)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('recentNotifications', []));

    $this->actingAs($owner)
        ->post(route('notifications.read', $notification->id))
        ->assertRedirect('/mahasiswa/title');

    expect($notification->fresh()->read_at)->not->toBeNull();
});

test('marking all as read clears the unread count', function () {
    $user = userWithRole(Role::Dosen);
    $user->notify(new ActivityNotification('supervisionAssigned', ['position' => 1, 'student' => 'Ayu']));
    $user->notify(new ActivityNotification('supervisionAssigned', ['position' => 2, 'student' => 'Bima']));

    $this->actingAs($user)->post(route('notifications.read-all'))->assertRedirect();

    expect($user->unreadNotifications()->count())->toBe(0);
});
