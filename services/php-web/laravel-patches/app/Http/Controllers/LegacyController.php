<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use App\Http\Requests\LegacyFilterRequest;

class LegacyController extends Controller
{
    public function index(LegacyFilterRequest $request)
    {
        $filters = $request->validated();
        $rows = $this->query($filters);

        return view('legacy', [
            'items'   => $rows,
            'filters' => $filters,
        ]);
    }

    public function api(LegacyFilterRequest $request)
    {
        $filters = $request->validated();
        $rows = $this->query($filters);
        return response()->json([
            'count' => count($rows),
            'items' => $rows,
        ]);
    }

    private function query(array $filters): array
    {
        $q = DB::table('telemetry_legacy');

        if (!empty($filters['from'])) {
            $q->where('recorded_at', '>=', $filters['from']);
        }
        if (!empty($filters['to'])) {
            $q->where('recorded_at', '<=', $filters['to']);
        }
        if (!empty($filters['q'])) {
            $needle = '%' . $filters['q'] . '%';
            $q->whereRaw('source_file ILIKE ?', [$needle]);
        }

        $sort = $filters['sort'] ?? 'recorded_at';
        $dir  = $filters['dir']  ?? 'desc';
        $q->orderBy($sort, $dir)->limit(200);

        return $q->get()->map(fn($r) => (array)$r)->all();
    }
}

