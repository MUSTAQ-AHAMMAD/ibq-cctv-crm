<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Detection;
use App\Models\Violation;
use Illuminate\Http\Request;

/** Backs the Ctrl+K palette. Every query goes through the org-scoped models, so results never leave the user's scope. */
class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = ltrim(trim((string) $request->query('q')), '#');
        if (mb_strlen($q) < 2 || mb_strlen($q) > 60) {
            return response()->json([]);
        }
        $like = '%'.addcslashes($q, '%_\\').'%';
        $out = [];

        foreach (Violation::where('ref', 'like', $like)->orWhere('description', 'like', $like)->orderByDesc('id')->limit(5)->get() as $v) {
            $out[] = ['kind' => t('مخالفة', 'Violation'), 'title' => $v->ref, 'sub' => \Illuminate\Support\Str::limit((string) $v->description, 60), 'url' => route('violations.show', $v)];
        }
        foreach (Branch::visibleTo($request->user())->where(fn ($b) => $b->where('code', 'like', $like)->orWhere('name_en', 'like', $like)->orWhere('name_ar', 'like', $like)->orWhere('city_en', 'like', $like)->orWhere('city_ar', 'like', $like))->limit(5)->get() as $b) {
            $out[] = ['kind' => t('فرع', 'Branch'), 'title' => $b->label, 'sub' => $b->code, 'url' => route('branches.show', $b->id)];
        }
        if ($request->user()->hasRole('monitor', 'reviewer', 'manager', 'admin')) {
            foreach (Detection::where(fn ($d) => $d->where('external_id', 'like', $like)->orWhere('title', 'like', $like))->orderByDesc('id')->limit(5)->get() as $d) {
                $out[] = ['kind' => t('رصد آلي', 'CCTV'), 'title' => $d->title, 'sub' => '#'.$d->external_id, 'url' => route('triage.show', $d)];
            }
        }

        return response()->json($out);
    }
}
