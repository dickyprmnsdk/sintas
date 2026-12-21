<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Models\Conversation;
use App\Models\DocumentVersion;
use App\Models\SupervisorAssignment;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Permintaan ACC: the newest draft of each document of the lecturer's
 * supervised students that this lecturer has not reviewed yet.
 */
class ApprovalRequestController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();
        $lecturer = $request->user()->lecturer;

        $assignments = $lecturer === null
            ? collect()
            : SupervisorAssignment::query()
                ->active()
                ->where('lecturer_id', $lecturer->id)
                ->whereHas('thesis', fn ($query) => $query->active())
                ->get();

        $assignmentByThesis = $assignments->keyBy('thesis_id');
        $conversationByAssignment = Conversation::query()
            ->whereIn('supervisor_assignment_id', $assignments->pluck('id'))
            ->pluck('id', 'supervisor_assignment_id');

        $requests = DocumentVersion::query()
            ->whereHas('document', fn ($query) => $query->whereIn('thesis_id', $assignmentByThesis->keys()))
            ->latestOfItsDocument()
            ->unreviewedBy(array_values($assignments->map(fn (SupervisorAssignment $assignment): int => $assignment->id)->all()))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('original_name', 'like', "%{$search}%")
                ->orWhereHas('document', fn ($query) => $query->where('topic', 'like', "%{$search}%"))
                ->orWhereHas('document.thesis.student', fn ($query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('nim', 'like', "%{$search}%"))))
            ->with('document.thesis.student:id,nim,name')
            ->oldest()
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(function (DocumentVersion $version) use ($assignmentByThesis, $conversationByAssignment): array {
                $assignment = $assignmentByThesis->get($version->document->thesis_id);

                return [
                    'id' => $version->id,
                    'student' => [
                        'name' => $version->document->thesis->student->name,
                        'nim' => $version->document->thesis->student->nim,
                    ],
                    'thesis_title' => $version->document->thesis->title,
                    'stage' => $version->document->stage->value,
                    'topic' => $version->document->topic,
                    'version' => $version->version,
                    'file_name' => $version->original_name,
                    'uploaded_at' => $version->created_at?->toIso8601String(),
                    'position' => $assignment?->position,
                    'conversation_id' => $assignment === null ? null : $conversationByAssignment->get($assignment->id),
                ];
            });

        return Inertia::render('dosen/approval-requests/index', [
            'requests' => $requests,
            'filters' => $request->filters(),
            'isLinked' => $lecturer !== null,
        ]);
    }
}
