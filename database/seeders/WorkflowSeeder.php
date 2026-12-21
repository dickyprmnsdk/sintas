<?php

namespace Database\Seeders;

use App\Enums\ApprovalType;
use App\Models\User;
use App\Models\Workflow;
use Illuminate\Database\Seeder;

/**
 * Example approval flows for Manajemen Langkah, so the administrator menu
 * shows how steps, approval types, and approvers fit together. They are
 * demo data: the administrator can edit, deactivate, or delete them.
 */
class WorkflowSeeder extends Seeder
{
    /**
     * @var list<array{name: string, subject: string, is_active: bool, steps: list<array{name: string, approval_type: ApprovalType, approvers: list<string>}>}>
     */
    private const WORKFLOWS = [
        [
            'name' => 'Persetujuan Judul S1 Manajemen',
            'subject' => 'title-submission',
            'is_active' => true,
            'steps' => [
                ['name' => 'Pemeriksaan Sekprodi', 'approval_type' => ApprovalType::Any, 'approvers' => ['sekprodi@sintesa.test']],
                ['name' => 'Keputusan Kaprodi', 'approval_type' => ApprovalType::Any, 'approvers' => ['kaprodi@sintesa.test']],
            ],
        ],
        [
            'name' => 'Persetujuan Judul D3 Keuangan dan Perbankan',
            'subject' => 'title-submission',
            'is_active' => true,
            'steps' => [
                ['name' => 'Pemeriksaan Sekprodi', 'approval_type' => ApprovalType::Any, 'approvers' => ['sekprodi.d3@sintesa.test']],
                ['name' => 'Keputusan Kaprodi', 'approval_type' => ApprovalType::Any, 'approvers' => ['kaprodi.d3@sintesa.test']],
            ],
        ],
        [
            'name' => 'Persetujuan Judul Lewat Rapat Prodi (contoh)',
            'subject' => 'title-submission',
            'is_active' => false,
            'steps' => [
                ['name' => 'Telaah Sekprodi', 'approval_type' => ApprovalType::Any, 'approvers' => ['sekprodi@sintesa.test', 'sekprodi.d3@sintesa.test']],
                ['name' => 'Rapat Kaprodi', 'approval_type' => ApprovalType::All, 'approvers' => ['kaprodi@sintesa.test', 'kaprodi.d3@sintesa.test']],
            ],
        ],
    ];

    /**
     * Create the example flows; flows that already exist by name are left as they are.
     */
    public function run(): void
    {
        foreach (self::WORKFLOWS as $definition) {
            if (Workflow::query()->where('name', $definition['name'])->exists()) {
                continue;
            }

            $workflow = Workflow::query()->create([
                'name' => $definition['name'],
                'subject' => $definition['subject'],
                'is_active' => $definition['is_active'],
            ]);

            foreach ($definition['steps'] as $index => $step) {
                $workflow->steps()->create([
                    'name' => $step['name'],
                    'order' => $index + 1,
                    'approval_type' => $step['approval_type'],
                ])->approvers()->sync(User::query()->whereIn('email', $step['approvers'])->pluck('id'));
            }
        }
    }
}
