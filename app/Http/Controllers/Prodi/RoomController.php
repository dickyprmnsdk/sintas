<?php

namespace App\Http\Controllers\Prodi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListingRequest;
use App\Http\Requests\Prodi\BulkDestroyRoomsRequest;
use App\Http\Requests\Prodi\StoreRoomRequest;
use App\Models\Room;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ruangan: rooms and online meeting links managed by the Sekprodi (K19).
 */
class RoomController extends Controller
{
    public function index(ListingRequest $request): Response
    {
        $search = $request->search();

        $rooms = Room::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate($request->perPage())
            ->withQueryString()
            ->through(fn (Room $room): array => [
                'id' => $room->id,
                'name' => $room->name,
                'location' => $room->location,
                'capacity' => $room->capacity,
                'meeting_url' => $room->meeting_url,
                'is_active' => $room->is_active,
            ]);

        return Inertia::render('prodi/rooms/index', [
            'rooms' => $rooms,
            'filters' => $request->filters(),
        ]);
    }

    public function store(StoreRoomRequest $request, AuditLogger $audit): RedirectResponse
    {
        $room = Room::query()->create($request->validated());

        $audit->record('room.created', $room, $room->name, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.roomCreated']);

        return back();
    }

    public function update(StoreRoomRequest $request, Room $room, AuditLogger $audit): RedirectResponse
    {
        $room->fill($request->validated());

        $changes = $audit->changesOf($room);
        $room->save();

        $audit->record('room.updated', $room, $room->name, $changes);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.roomUpdated']);

        return back();
    }

    public function destroy(Room $room, AuditLogger $audit): RedirectResponse
    {
        $this->delete($room, $audit);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.roomDeleted']);

        return back();
    }

    public function destroyMany(BulkDestroyRoomsRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(fn () => Room::query()->whereKey($request->ids())->get()
            ->each(fn (Room $room) => $this->delete($room, $audit)));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'toast.roomsDeleted']);

        return back();
    }

    private function delete(Room $room, AuditLogger $audit): void
    {
        $audit->record('room.deleted', $room, $room->name);

        $room->delete();
    }
}
