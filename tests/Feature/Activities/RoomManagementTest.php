<?php

use App\Enums\Role;
use App\Models\Room;
use Inertia\Testing\AssertableInertia as Assert;

test('the sekprodi manages rooms and online meeting links', function () {
    $sekprodi = userWithRole(Role::Sekprodi);

    $this->actingAs($sekprodi)
        ->post(route('prodi.rooms.store'), ['name' => 'Ruang Seminar 2', 'capacity' => 30, 'meeting_url' => 'https://meet.example.test/abc', 'is_active' => '1'])
        ->assertSessionHasNoErrors();

    $room = Room::sole();

    $this->actingAs($sekprodi)
        ->get(route('prodi.rooms.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('prodi/rooms/index')
            ->where('rooms.data.0.name', 'Ruang Seminar 2')
            ->where('rooms.data.0.capacity', 30));

    $this->actingAs($sekprodi)
        ->post(route('prodi.rooms.store'), ['name' => 'Ruang Seminar 2', 'meeting_url' => 'bukan-url'])
        ->assertSessionHasErrors(['name', 'meeting_url']);

    $this->actingAs($sekprodi)
        ->delete(route('prodi.rooms.destroy-many'), ['ids' => [$room->id]])
        ->assertSessionHasNoErrors();

    expect(Room::count())->toBe(0);
});

test('roles without the rooms feature cannot manage rooms', function () {
    $this->actingAs(userWithRole(Role::Kaprodi))
        ->post(route('prodi.rooms.store'), ['name' => 'Ruang X'])
        ->assertForbidden();
});
