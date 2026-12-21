<?php

namespace App\Http\Controllers\Prodi;

use App\Enums\RequirementStage;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Prodi\StoreRequirementRuleRequest;
use App\Models\RequirementRuleVersion;
use App\Models\StudyProgram;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RequirementRuleController extends Controller
{
    /**
     * Show the current rule of every stage for each program the Sekprodi manages.
     */
    public function index(Request $request): Response
    {
        $programIds = $request->user()->programScopes()
            ->where('role', Role::Sekprodi)
            ->pluck('study_program_id');

        $studyPrograms = StudyProgram::query()
            ->whereKey($programIds)
            ->orderBy('level')
            ->orderBy('name')
            ->get()
            ->map(fn (StudyProgram $studyProgram): array => [
                'id' => $studyProgram->id,
                'name' => $studyProgram->level->value.' '.$studyProgram->name,
                'graduation_credits' => $studyProgram->level->graduationCredits(),
                'rules' => collect(RequirementStage::cases())
                    ->mapWithKeys(fn (RequirementStage $stage): array => [$stage->value => $this->present(RequirementRuleVersion::current($studyProgram->id, $stage))])
                    ->all(),
            ]);

        return Inertia::render('prodi/requirement-rules/index', [
            'studyPrograms' => $studyPrograms,
        ]);
    }

    /**
     * Save the rule as a new version; earlier versions stay unchanged.
     */
    public function store(StoreRequirementRuleRequest $request, StudyProgram $studyProgram, AuditLogger $audit): RedirectResponse
    {
        $stage = RequirementStage::from($request->validated('stage'));
        $values = $request->safe()->except('stage');

        DB::transaction(function () use ($request, $studyProgram, $audit, $stage, $values): void {
            $latestVersion = RequirementRuleVersion::query()
                ->where('study_program_id', $studyProgram->id)
                ->where('stage', $stage)
                ->lockForUpdate()
                ->max('version');

            $rule = RequirementRuleVersion::create([
                ...$values,
                'study_program_id' => $studyProgram->id,
                'stage' => $stage,
                'version' => ((int) $latestVersion) + 1,
                'created_by' => $request->user()->id,
            ]);

            $audit->record('requirement_rule.versioned', $rule, "{$studyProgram->level->value} {$studyProgram->name} · v{$rule->version}", [
                'stage' => $rule->stage->value,
                ...$values,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.requirementRuleSaved']);

        return back();
    }

    /**
     * @return array{version: int, min_gpa: string|null, min_credits: int|null, max_d_grades: int|null, max_e_grades: int|null, requires_financial_clearance: bool, requires_active_status: bool, max_data_age_days: int, created_by: string|null, created_at: string|null}|null
     */
    private function present(?RequirementRuleVersion $rule): ?array
    {
        if ($rule === null) {
            return null;
        }

        $rule->load('creator:id,name');

        return [
            'version' => $rule->version,
            'min_gpa' => $rule->min_gpa,
            'min_credits' => $rule->min_credits,
            'max_d_grades' => $rule->max_d_grades,
            'max_e_grades' => $rule->max_e_grades,
            'requires_financial_clearance' => $rule->requires_financial_clearance,
            'requires_active_status' => $rule->requires_active_status,
            'max_data_age_days' => $rule->max_data_age_days,
            'created_by' => $rule->creator?->name,
            'created_at' => $rule->created_at?->toIso8601String(),
        ];
    }
}
