<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContactLookupController extends Controller
{
    private function cfg(): array
    {
        // Change these 3 env vars once and you're done:
        $table = env('CONTACTS_TABLE', 'contact');
        $pk    = env('CONTACTS_PK', 'id');
        $fn    = env('CONTACTS_FIRST', 'first_name');
        $ln    = env('CONTACTS_LAST', 'last_name');

        return compact('table', 'pk', 'fn', 'ln');
    }

    // GET /api/lookup/contacts?q=...
    public function index(Request $request)
    {
        $q = trim((string)$request->query('q', ''));
        $limit = max(1, min(50, (int)$request->query('limit', 25)));

        ['table' => $table, 'pk' => $pk, 'fn' => $fn, 'ln' => $ln] = $this->cfg();

        $qb = DB::table($table)
            ->selectRaw("$pk as id, $fn as first_name, $ln as last_name");

        if ($q !== '') {
            $like = "%{$q}%";
            $qb->where(function ($w) use ($fn, $ln, $like) {
                $w->where($fn, 'like', $like)
                    ->orWhere($ln, 'like', $like)
                    ->orWhere(DB::raw("CONCAT($fn,' ',$ln)"), 'like', $like);
            });
        }

        return response()->json(
            $qb->orderBy($fn)->orderBy($ln)->limit($limit)->get()
        );
    }

    // GET /api/lookup/contacts/{id}
    public function show($id)
    {
        ['table' => $table, 'pk' => $pk, 'fn' => $fn, 'ln' => $ln] = $this->cfg();

        $row = DB::table($table)
            ->selectRaw("$pk as id, $fn as first_name, $ln as last_name")
            ->where($pk, (int)$id)
            ->first();

        if (!$row) {
            return response()->json(['message' => 'Not found'], 404);
        }

        return response()->json($row);
    }
}
