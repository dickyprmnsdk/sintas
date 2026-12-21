<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('Indonesian is the default language', function () {
    $this->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));

    $this->post(route('login.store'), ['login' => '', 'password' => ''])
        ->assertSessionHasErrors(['login' => 'Kolom email/NIM/NIP wajib diisi.']);
});

test('the locale cookie switches the interface and server messages to English', function () {
    $this->withUnencryptedCookie('locale', 'en')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));

    $this->withUnencryptedCookie('locale', 'en')
        ->post(route('login.store'), ['login' => '', 'password' => ''])
        ->assertSessionHasErrors(['login' => 'The email/student ID/staff ID field is required.']);
});

test('an unsupported locale cookie falls back to Indonesian', function () {
    $this->withUnencryptedCookie('locale', 'fr')
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'id'));
});

test('signed in users can open the language settings page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('language.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/language'));
});
