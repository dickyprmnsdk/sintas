<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Models\Student;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    /**
     * List students synced from SEVIMA with their latest academic data.
     */
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $students = Student::query()
            ->with(['studyProgram:id,code,name,level', 'latestAcademicSnapshot'])
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('nim', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhereHas('studyProgram', fn ($query) => $query->where('name', 'like', "%{$search}%"))))
            ->orderBy('nim')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(function (Student $student): array {
                $snapshot = $student->latestAcademicSnapshot;

                return [
                    'id' => $student->id,
                    'nim' => $student->nim,
                    'name' => $student->name,
                    'study_program' => $student->studyProgram->level->value.' '.$student->studyProgram->name,
                    'entry_year' => $student->entry_year,
                    'has_account' => $student->user_id !== null,
                    'is_synced' => $student->sevima_id !== null,
                    'snapshot' => $snapshot === null ? null : [
                        'gpa' => $snapshot->gpa,
                        'credits_earned' => $snapshot->credits_earned,
                        'academic_status' => $snapshot->academic_status,
                        'financial_status' => $snapshot->financial_status?->value,
                        'synced_at' => $snapshot->synced_at->toIso8601String(),
                    ],
                ];
            });

        return Inertia::render('admin/students/index', [
            'students' => $students,
            'filters' => $request->filters(),
        ]);
    }
}
