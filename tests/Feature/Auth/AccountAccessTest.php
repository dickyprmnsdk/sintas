<?php

use App\Models\User;

test('users can sign in with their NIM or NIP username', function () {
    $user = User::factory()->create(['username' => '2021010001']);

    $response = $this->post(route('login.store'), [
        'login' => '2021010001',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can sign in with their email regardless of letter case', function () {
    $user = User::factory()->create(['email' => 'mahasiswa@sintesa.test']);

    $this->post(route('login.store'), [
        'login' => 'Mahasiswa@SINTESA.test',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
});

test('an unknown username is rejected with an error on the login field', function () {
    User::factory()->create(['username' => '2021010001']);

    $response = $this->post(route('login.store'), [
        'login' => '2021019999',
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors('login');
});

test('public registration is not available', function () {
    $this->get('/register')->assertNotFound();

    $this->post('/register', [
        'name' => 'Pendaftar Liar',
        'email' => 'liar@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertDatabaseMissing('users', ['email' => 'liar@example.com']);
});

test('users with an initial password are redirected to change it', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('security.edit'));

    $this->actingAs($user)
        ->get(route('security.edit'))
        ->assertOk();
});

test('changing the initial password lifts the redirect', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->must_change_password)->toBeFalse();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});
