<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
});

test('a user uploads a photo that replaces the SIAKAD Cloud photo until removed', function () {
    $user = User::factory()->create(['siakad_photo_url' => 'https://siakad.example.test/foto/1.jpg']);

    expect($user->avatar)->toBe('https://siakad.example.test/foto/1.jpg');

    $this->actingAs($user)
        ->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('saya.jpg', 300, 300)])
        ->assertSessionHasNoErrors();

    $user->refresh();
    Storage::disk('local')->assertExists($user->avatar_path);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.avatar', $user->avatar)
            ->where('photo.has_upload', true)
            ->missing('auth.user.avatar_path'));

    expect($user->avatar)->toStartWith('/users/'.$user->id.'/photo');

    $this->actingAs(User::factory()->create())
        ->get($user->avatar)
        ->assertOk();

    $path = $user->avatar_path;

    $this->actingAs($user)
        ->delete(route('profile.photo.destroy'))
        ->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing($path);
    expect($user->refresh()->avatar)->toBe('https://siakad.example.test/foto/1.jpg');
});

test('only small enough images are accepted and guests cannot see photos', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')])
        ->assertSessionHasErrors('photo');

    $this->actingAs($user)
        ->post(route('profile.photo.update'), ['photo' => UploadedFile::fake()->image('besar.jpg', 300, 300)->size(3000)])
        ->assertSessionHasErrors('photo');

    expect($user->refresh()->avatar_path)->toBeNull();

    auth()->logout();

    $this->get(route('profile.photo.show', $user))->assertRedirect(route('login'));
});
