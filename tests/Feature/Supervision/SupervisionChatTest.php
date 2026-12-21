<?php

use App\Actions\Thesis\AssignSupervisors;
use App\Enums\MessageType;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Lecturer;
use App\Models\Message;
use App\Models\StageApproval;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('assigning supervisors opens one private conversation per supervisor', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'conversation1' => $conversation1, 'conversation2' => $conversation2] = supervisedThesis();

    expect($conversation1->id)->not->toBe($conversation2->id)
        ->and($conversation1->participants()->pluck('user_id')->sort()->values()->all())
        ->toBe(collect([$student->id, $supervisor1->id])->sort()->values()->all());
});

test('a student sees both conversations and each supervisor only their own', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'conversation1' => $conversation1, 'conversation2' => $conversation2] = supervisedThesis();

    $this->actingAs($student)
        ->get(route('mahasiswa.supervision.show'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('supervision/chat')
            ->has('conversations', 2)
            ->where('selected.can.upload_draft', true)
            ->where('selected.can.supervise', false));

    $this->actingAs($supervisor1)
        ->get(route('dosen.conversations.index', ['conversation' => $conversation2->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('conversations', 1)
            ->where('selected.id', $conversation1->id)
            ->where('selected.can.supervise', true));
});

test('a supervisor cannot post in the other supervisor conversation', function () {
    ['supervisor1' => $supervisor1, 'conversation2' => $conversation2] = supervisedThesis();

    $this->actingAs($supervisor1)
        ->post(route('supervision.messages.store', $conversation2), ['body' => 'Halo'])
        ->assertForbidden();

    expect($conversation2->messages()->count())->toBe(0);
});

test('messages are stored, can reply, and count as unread for the other side', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'conversation1' => $conversation1] = supervisedThesis();

    $this->actingAs($student)
        ->post(route('supervision.messages.store', $conversation1), ['body' => 'Selamat pagi, Pak.'])
        ->assertSessionHasNoErrors();

    $first = Message::sole();

    $this->actingAs($supervisor1)
        ->post(route('supervision.messages.store', $conversation1), ['body' => 'Silakan kirim bab 1.', 'reply_to_id' => $first->id])
        ->assertSessionHasNoErrors();

    expect(Message::latest('id')->first()->reply_to_id)->toBe($first->id);

    $this->actingAs($student)
        ->get(route('dosen.conversations.index'))
        ->assertForbidden();

    $this->actingAs($supervisor1)
        ->get(route('dosen.conversations.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('selected.messages', 2)
            ->where('selected.messages.1.reply_to.id', $first->id)
            ->where('selected.messages.1.is_mine', true));
});

test('an empty message is rejected', function () {
    ['student' => $student, 'conversation1' => $conversation1] = supervisedThesis();

    $this->actingAs($student)
        ->post(route('supervision.messages.store', $conversation1), ['body' => '   '])
        ->assertSessionHasErrors('body');
});

test('attachments are private and only allowed file types are accepted', function () {
    Storage::fake('local');
    ['student' => $student, 'supervisor1' => $supervisor1, 'supervisor2' => $supervisor2, 'conversation1' => $conversation1] = supervisedThesis();

    $this->actingAs($student)
        ->post(route('supervision.messages.store', $conversation1), ['attachment' => UploadedFile::fake()->create('virus.exe', 10)])
        ->assertSessionHasErrors('attachment');

    $this->actingAs($student)
        ->post(route('supervision.messages.store', $conversation1), ['attachment' => UploadedFile::fake()->create('kuesioner.pdf', 100, 'application/pdf')])
        ->assertSessionHasNoErrors();

    $message = Message::sole();

    expect($message->type)->toBe(MessageType::File);
    Storage::disk('local')->assertExists($message->attachment_path);

    $this->actingAs($supervisor1)->get(route('supervision.files.attachment', $message))->assertOk();
    $this->actingAs($supervisor2)->get(route('supervision.files.attachment', $message))->assertForbidden();
});

test('typing ACC in the chat does not approve any stage', function () {
    ['supervisor1' => $supervisor1, 'conversation1' => $conversation1] = supervisedThesis();

    $this->actingAs($supervisor1)
        ->post(route('supervision.messages.store', $conversation1), ['body' => 'ACC'])
        ->assertSessionHasNoErrors();

    expect(StageApproval::count())->toBe(0);
});

test('a replaced supervisor loses access while the student keeps a read-only history', function () {
    ['student' => $student, 'supervisor1' => $supervisor1, 'supervisor2' => $supervisor2, 'thesis' => $thesis, 'conversation1' => $conversation1] = supervisedThesis();
    $replacement = Lecturer::factory()->create(['user_id' => userWithRole(Role::Dosen)->id]);

    app(AssignSupervisors::class)->handle(
        $thesis,
        $student,
        [1 => $replacement->id, 2 => $supervisor2->lecturer->id],
        'Tugas belajar',
    );

    $this->actingAs($supervisor1)
        ->post(route('supervision.messages.store', $conversation1), ['body' => 'Masih bisa?'])
        ->assertForbidden();

    $this->actingAs($student)
        ->post(route('supervision.messages.store', $conversation1), ['body' => 'Pesan ke pembimbing lama'])
        ->assertForbidden();

    $this->actingAs($student)
        ->get(route('mahasiswa.supervision.show', ['conversation' => $conversation1->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('conversations', 3)
            ->where('selected.id', $conversation1->id)
            ->where('selected.is_active', false)
            ->where('selected.can.send', false));
});

test('the sender deletes their own message and its attachment, but not someone else’s', function () {
    Storage::fake('local');
    ['student' => $student, 'supervisor1' => $supervisor1, 'conversation1' => $conversation1] = supervisedThesis();

    $this->actingAs($student)->post(route('supervision.messages.store', $conversation1), [
        'body' => 'Ini lampiran kuesioner',
        'attachment' => UploadedFile::fake()->create('kuesioner.pdf', 100, 'application/pdf'),
    ]);
    $message = $conversation1->messages()->sole();

    $this->actingAs($student)
        ->get(route('mahasiswa.supervision.show', ['conversation' => $conversation1->id]))
        ->assertInertia(fn (Assert $page) => $page->where('selected.messages.0.can_delete', true));

    $this->actingAs($supervisor1)
        ->delete(route('supervision.messages.destroy', [$conversation1, $message]))
        ->assertForbidden();

    $this->actingAs($student)
        ->delete(route('supervision.messages.destroy', [$conversation1, $message]))
        ->assertRedirect();

    expect(Message::find($message->id))->toBeNull()
        ->and(Storage::disk('local')->exists($message->attachment_path))->toBeFalse()
        ->and(AuditLog::where('action', 'message.deleted')->sole()->properties)->toBe(['type' => 'file', 'had_attachment' => true]);
});

test('draft uploads and formal approvals cannot be deleted from the chat', function () {
    ['student' => $student, 'conversation1' => $conversation1] = supervisedThesis();
    $draft = $conversation1->messages()->create(['sender_id' => $student->id, 'type' => MessageType::Draft, 'body' => 'Bab 1']);

    $this->actingAs($student)
        ->delete(route('supervision.messages.destroy', [$conversation1, $draft]))
        ->assertForbidden();

    expect(Message::find($draft->id))->not->toBeNull();
});
