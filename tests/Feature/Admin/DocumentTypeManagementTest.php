<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\DocumentType;
use Inertia\Testing\AssertableInertia as Assert;

test('administrators add, edit, list, and delete document types', function () {
    $admin = userWithRole(Role::Admin);

    $this->actingAs($admin)
        ->post(route('admin.documents.store'), ['name' => '  Transkrip   Nilai ', 'description' => 'Transkrip resmi.', 'is_active' => '1'])
        ->assertSessionHasNoErrors();

    $documentType = DocumentType::sole();

    expect($documentType->name)->toBe('Transkrip Nilai');

    $this->actingAs($admin)
        ->put(route('admin.documents.update', $documentType), ['name' => 'Transkrip Nilai', 'is_active' => '0'])
        ->assertSessionHasNoErrors();

    expect($documentType->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->get(route('admin.documents.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/document-types/index')
            ->where('documentTypes.data.0.name', 'Transkrip Nilai')
            ->where('documentTypes.data.0.is_active', false));

    $this->actingAs($admin)
        ->delete(route('admin.documents.destroy-many'), ['ids' => [$documentType->id]])
        ->assertSessionHasNoErrors();

    expect(DocumentType::count())->toBe(0)
        ->and(AuditLog::where('action', 'like', 'document_type.%')->orderBy('id')->pluck('action')->all())
        ->toBe(['document_type.created', 'document_type.updated', 'document_type.deleted']);
});

test('document type names are unique', function () {
    $existing = DocumentType::factory()->create(['name' => 'Bebas Pustaka']);

    $this->actingAs(userWithRole(Role::Admin))
        ->post(route('admin.documents.store'), ['name' => 'Bebas Pustaka'])
        ->assertSessionHasErrors('name');

    expect(DocumentType::count())->toBe(1)
        ->and($existing->fresh())->not->toBeNull();
});

test('roles without the documents feature cannot manage document types', function () {
    $documentType = DocumentType::factory()->create();

    $this->actingAs(userWithRole(Role::Sekprodi))
        ->delete(route('admin.documents.destroy', $documentType))
        ->assertForbidden();
});
