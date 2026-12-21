<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\StudyProgram;
use App\Models\User;
use App\Models\UserProgramScope;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserProgramScope>
 */
class UserProgramScopeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'study_program_id' => StudyProgram::factory(),
            'role' => Role::Kaprodi,
        ];
    }
}
