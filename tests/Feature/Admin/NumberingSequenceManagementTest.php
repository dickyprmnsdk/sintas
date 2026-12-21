<?php

use App\Enums\Role;
use App\Enums\SequenceReset;
use App\Models\NumberingSequence;
use App\Services\Numbering\NumberGenerator;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

test('administrators set up a sequence and see the next number', function () {
    CarbonImmutable::setTestNow('2026-11-24 10:00:00');
    $admin = userWithRole(Role::Admin);

    $this->actingAs($admin)
        ->post(route('admin.sequences.store'), [
            'module' => 'SK Pembimbing',
            'prefix' => 'SK',
            'format' => '{prefix}/{year}/{roman_month}/{seq}',
            'next_number' => 7,
            'increment' => 1,
            'padding' => 3,
            'reset_type' => 'yearly',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($admin)
        ->get(route('admin.sequences.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/sequences/index')
            ->where('sequences.data.0.module', 'sk_pembimbing')
            ->where('sequences.data.0.preview', 'SK/2026/XI/007'));
});

test('a format must contain the sequence number', function () {
    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.sequences.store'), [
            'module' => 'undangan', 'prefix' => 'UND', 'format' => '{prefix}/{year}',
            'next_number' => 1, 'increment' => 1, 'padding' => 3, 'reset_type' => 'none',
        ])
        ->assertSessionHasErrors(['format' => __('validation.custom.sequence_format_needs_seq')]);
});

test('numbers are handed out in order and restart when the reset period changes', function () {
    NumberingSequence::factory()->create(['module' => 'sk_pembimbing', 'reset_type' => SequenceReset::Yearly, 'next_number' => 41]);
    $generator = app(NumberGenerator::class);

    expect($generator->next('sk_pembimbing', CarbonImmutable::parse('2026-11-24')))->toBe('SK/2026/XI/041')
        ->and($generator->next('sk_pembimbing', CarbonImmutable::parse('2026-12-01')))->toBe('SK/2026/XII/042')
        ->and($generator->next('sk_pembimbing', CarbonImmutable::parse('2027-01-03')))->toBe('SK/2027/I/001')
        ->and($generator->next('sk_pembimbing', CarbonImmutable::parse('2027-01-04')))->toBe('SK/2027/I/002');
});

test('monthly sequences restart every month and never-reset ones keep counting', function () {
    NumberingSequence::factory()->create(['module' => 'undangan', 'prefix' => 'UND', 'format' => '{prefix}-{month}-{seq}', 'reset_type' => SequenceReset::Monthly, 'padding' => 2]);
    NumberingSequence::factory()->create(['module' => 'arsip', 'prefix' => 'AR', 'format' => '{prefix}{seq}', 'reset_type' => SequenceReset::None, 'increment' => 5]);
    $generator = app(NumberGenerator::class);

    $generator->next('undangan', CarbonImmutable::parse('2026-11-30'));

    expect($generator->next('undangan', CarbonImmutable::parse('2026-12-01')))->toBe('UND-12-01')
        ->and($generator->next('arsip', CarbonImmutable::parse('2026-11-30')))->toBe('AR001')
        ->and($generator->next('arsip', CarbonImmutable::parse('2030-01-01')))->toBe('AR006');
});

test('roles without the sequences feature cannot manage sequences', function () {
    $this->actingAs(userWithRole(Role::Kaprodi))
        ->get(route('admin.sequences.index'))
        ->assertForbidden();
});
