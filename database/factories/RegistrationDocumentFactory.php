<?php

namespace Database\Factories;

use App\Models\DocumentType;
use App\Models\Registration;
use App\Models\RegistrationDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistrationDocument>
 */
class RegistrationDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'document_type_id' => DocumentType::factory(),
            'file_path' => 'registrations/contoh.pdf',
            'original_name' => 'contoh.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ];
    }
}
