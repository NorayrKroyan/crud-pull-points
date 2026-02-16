<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PullPoint;
use Illuminate\Http\Request;

class PullPointController extends Controller
{
    public function index(Request $request)
    {
        $showDeleted = (int)$request->query('show_deleted', 0);
        $q = trim((string)$request->query('q', ''));
        $perPage = max(1, min(100, (int)$request->query('per_page', 25)));

        $qb = PullPoint::query();

        if (!$showDeleted) {
            $qb->where('is_deleted', 0);
        }

        if ($q !== '') {
            $qb->where(function ($w) use ($q) {
                $w->where('pp_job', 'like', "%{$q}%")
                    ->orWhere('instructions', 'like', "%{$q}%");
            });
        }

        $qb->orderByDesc('id_pull_point');

        return response()->json($qb->paginate($perPage));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $data['is_deleted'] = 0;
        $data['date_created'] = time();
        $data['date_modified'] = time();

        $pp = PullPoint::create($data);

        return response()->json($pp);
    }

    public function update(Request $request, $id)
    {
        $pp = PullPoint::findOrFail($id);

        $data = $this->validated($request);
        $data['date_modified'] = time();

        $pp->fill($data)->save();

        return response()->json($pp);
    }

    public function destroy($id)
    {
        $pp = PullPoint::findOrFail($id);

        $pp->is_deleted = 1;
        $pp->date_modified = time();
        $pp->save();

        return response()->json(['ok' => true]);
    }

    public function restore($id)
    {
        $pp = PullPoint::findOrFail($id);

        $pp->is_deleted = 0;
        $pp->date_modified = time();
        $pp->save();

        return response()->json(['ok' => true]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'pp_job' => ['nullable', 'string', 'max:255'],
            'pp_latitude' => ['nullable', 'numeric'],
            'pp_longitude' => ['nullable', 'numeric'],
            'instructions' => ['nullable', 'string'],

            'primary_contact_id' => ['nullable', 'integer'],
            'secondary_contact_id' => ['nullable', 'integer'],
        ]);

        // Never store 0 — convert to null
        foreach (['primary_contact_id', 'secondary_contact_id'] as $k) {
            if (array_key_exists($k, $data)) {
                $v = $data[$k];
                if ($v === 0 || $v === '0' || $v === '' || $v === false) $data[$k] = null;
                if ($data[$k] !== null) $data[$k] = (int) $data[$k];
            }
        }

        // normalize lat/lng (optional but clean)
        foreach (['pp_latitude', 'pp_longitude'] as $k) {
            if (array_key_exists($k, $data)) {
                if ($data[$k] === '' || $data[$k] === null) $data[$k] = null;
                else $data[$k] = (float) $data[$k];
            }
        }

        return $data;
    }
}
