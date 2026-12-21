<?php

namespace App\Policies;

use App\Models\DocumentVersion;
use App\Models\StageApproval;
use App\Models\User;

/**
 * Drafts belong to the thesis, not to one chat: the student and both current
 * supervisors may download every version (K13).
 */
class DocumentVersionPolicy
{
    public function download(User $user, DocumentVersion $documentVersion): bool
    {
        $thesis = $documentVersion->document->thesis;

        if ($thesis->student->user_id === $user->id) {
            return true;
        }

        return $thesis->activeSupervisorAssignments()
            ->whereHas('lecturer', fn ($query) => $query->where('user_id', $user->id))
            ->exists();
    }

    /**
     * The student may withdraw a draft sent by mistake: only their own newest
     * version of a document, on their active thesis, before any supervisor
     * has reviewed or approved it. Other version numbers never change; the
     * next upload simply reuses the freed number.
     */
    public function delete(User $user, DocumentVersion $documentVersion): bool
    {
        $thesis = $documentVersion->document->thesis;

        return $documentVersion->uploaded_by === $user->id
            && $thesis->student->user_id === $user->id
            && $thesis->active_student_id !== null
            && ! $documentVersion->document->versions()->where('version', '>', $documentVersion->version)->exists()
            && ! $documentVersion->reviews()->exists()
            && ! StageApproval::query()->where('document_version_id', $documentVersion->id)->exists();
    }
}
