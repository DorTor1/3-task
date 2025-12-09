<?php

namespace App\Http\Controllers;

use Illuminate\Support\Arr;
use App\Http\Requests\OsdrFilterRequest;

class OsdrController extends Controller
{
    public function index(OsdrFilterRequest $request)
    {
        $filters = $request->validated();
        $limit = $filters['limit'] ?? 20;
        $base  = getenv('RUST_BASE') ?: 'http://rust_iss:3000';

        $json  = @file_get_contents($base.'/osdr/list?limit='.$limit);
        $data  = $json ? json_decode($json, true) : ['items' => []];
        $items = $data['items'] ?? [];

        $items = $this->flattenOsdr($items); // ключевая строка

        // по заголовку / dataset_id
        if (!empty($filters['q'])) {
            $needle = mb_strtolower($filters['q']);
            $items = array_values(array_filter($items, function($row) use ($needle) {
                $hay = mb_strtolower(($row['title'] ?? '') . ' ' . ($row['dataset_id'] ?? ''));
                return str_contains($hay, $needle);
            }));
        }

        // сортировка
        $sort = $filters['sort'] ?? 'inserted_at';
        $dir  = strtolower($filters['dir'] ?? 'desc');
        usort($items, function($a, $b) use ($sort, $dir) {
            $av = Arr::get($a, $sort, '');
            $bv = Arr::get($b, $sort, '');
            return $dir === 'asc' ? $av <=> $bv : $bv <=> $av;
        });

        // ограничение для UI
        $items = array_slice($items, 0, min(200, $limit));

        return view('osdr', [
            'items' => $items,
            'src'   => $base.'/osdr/list?limit='.$limit,
            'filters' => $filters,
        ]);
    }

    /** Преобразует данные вида {"OSD-1": {...}, "OSD-2": {...}} в плоский список */
    private function flattenOsdr(array $items): array
    {
        $out = [];
        foreach ($items as $row) {
            $raw = $row['raw'] ?? [];
            if (is_array($raw) && $this->looksOsdrDict($raw)) {
                foreach ($raw as $k => $v) {
                    if (!is_array($v)) continue;
                    $rest = $v['REST_URL'] ?? $v['rest_url'] ?? $v['rest'] ?? null;
                    $title = $v['title'] ?? $v['name'] ?? null;
                    if (!$title && is_string($rest)) {
                        // запасной вариант: последний сегмент URL как подпись
                        $title = basename(rtrim($rest, '/'));
                    }
                    $out[] = [
                        'id'          => $row['id'],
                        'dataset_id'  => $k,
                        'title'       => $title,
                        'status'      => $row['status'] ?? null,
                        'updated_at'  => $row['updated_at'] ?? null,
                        'inserted_at' => $row['inserted_at'] ?? null,
                        'rest_url'    => $rest,
                        'raw'         => $v,
                    ];
                }
            } else {
                // обычная строка — просто прокинем REST_URL если найдётся
                $row['rest_url'] = is_array($raw) ? ($raw['REST_URL'] ?? $raw['rest_url'] ?? null) : null;
                $out[] = $row;
            }
        }
        return $out;
    }

    private function looksOsdrDict(array $raw): bool
    {
        // словарь ключей "OSD-xxx" ИЛИ значения содержат REST_URL
        foreach ($raw as $k => $v) {
            if (is_string($k) && str_starts_with($k, 'OSD-')) return true;
            if (is_array($v) && (isset($v['REST_URL']) || isset($v['rest_url']))) return true;
        }
        return false;
    }
}
