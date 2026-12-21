<?php

namespace App\Http\Controllers\Prodi;

use App\Actions\Thesis\CloseThesisForNewTitle;
use App\Http\Controllers\Controller;
use App\Http\Requests\Prodi\CloseThesisRequest;
use App\Models\Thesis;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Ganti Judul: the Kaprodi closes a thesis whose supervision period and
 * extension have run out, so the student submits a new title.
 */
class TitleChangeController extends Controller
{
    public function store(CloseThesisRequest $request, Thesis $thesis, CloseThesisForNewTitle $close): RedirectResponse
    {
        $close->handle($thesis, $request->user(), $request->validated('reason'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.titleChangeRequired']);

        return back();
    }
}
