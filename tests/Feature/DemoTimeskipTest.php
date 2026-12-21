<?php

use App\Models\Schedule;

test('the demo timeskip moves a published schedule into the past and refuses a draft', function () {
    $schedule = Schedule::factory()->create(['starts_at' => now()->addDays(4), 'ends_at' => now()->addDays(4)->addHours(2), 'published_at' => now()]);
    $nim = $schedule->registration->thesis->student->nim;

    $this->artisan('demo:timeskip', ['nim' => $nim])->assertSuccessful();

    expect($schedule->fresh()->starts_at->isPast())->toBeTrue();

    $schedule->update(['published_at' => null, 'starts_at' => now()->addDays(4)]);

    $this->artisan('demo:timeskip', ['nim' => $nim])->assertFailed();
    $this->artisan('demo:timeskip', ['nim' => '0000000000'])->assertFailed();
    $this->artisan('demo:timeskip')->assertSuccessful();
});
