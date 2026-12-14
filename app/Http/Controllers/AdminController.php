<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\EngineRule;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $farmers = User::farmers()->withSum('plots', 'area')->get();
        $hour = now()->hour;
        $statusCounts = $farmers->countBy('status');

        $months = collect(range(5, 0))->map(fn ($i) => now()->subMonths($i)->startOfMonth());
        $byMonth = $farmers->groupBy(fn ($u) => $u->created_at->format('Y-m'));

        $communities = $farmers->groupBy(fn ($u) => $u->community ?: 'Unassigned')->map(fn ($g) => [
            'farmers' => $g->count(),
            'ha'      => round((float) $g->sum('plots_sum_area'), 1),
            'active'  => $g->where('status', 'active')->count(),
        ])->sortKeys();

        $soil = Plot::all()->countBy('soil');

        return view('admin.dashboard', [
            'greeting'    => $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening'),
            'total'       => $farmers->count(),
            'thisMonth'   => $farmers->where('created_at', '>=', now()->startOfMonth())->count(),
            'land'        => round((float) $farmers->sum('plots_sum_area'), 1),
            'plans'       => AuditLog::where('event', 'Rotation plan generated')->count(),
            'needsReview' => $farmers->whereIn('status', ['pending', 'review'])->count(),
            'queue'       => $farmers->whereIn('status', ['pending', 'review'])->sortByDesc('created_at')->take(5),
            'recent'      => AuditLog::latest()->latest('id')->take(5)->get(),
            'communities' => $communities,
            'species'     => Crop::count(),
            'engine'      => in_array(true, EngineRule::map(), true),
            'charts'      => [
                'months'    => ['labels' => $months->map(fn ($m) => $m->format('M'))->all(), 'values' => $months->map(fn ($m) => $byMonth->get($m->format('Y-m'), collect())->count())->all()],
                'status'    => ['labels' => array_values(User::STATUSES), 'values' => collect(User::STATUSES)->map(fn ($l, $k) => (int) ($statusCounts[$k] ?? 0))->values()->all()],
                'community' => ['labels' => $communities->keys()->all(), 'values' => $communities->pluck('farmers')->all(), 'ha' => $communities->pluck('ha')->all()],
                'soil'      => ['labels' => ['Good', 'Moderate', 'Depleted'], 'values' => [(int) ($soil['Good'] ?? 0), (int) ($soil['Moderate'] ?? 0), (int) ($soil['Depleted'] ?? 0)]],
            ],
        ]);
    }

    // ---------- Crop dictionary ----------
    public function crops(Request $request)
    {
        $crops = Crop::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%'.$request->q.'%')->orWhere('family', 'like', '%'.$request->q.'%')))
            ->when($request->filled('family'), fn ($q) => $q->where('family', $request->family))
            ->orderBy($request->input('sort') === 'name' ? 'name' : 'id')
            ->paginate(10)->withQueryString();

        return view('admin.crops', ['crops' => $crops, 'families' => Crop::query()->distinct()->orderBy('family')->pluck('family')]);
    }

    public function showCrop(Crop $crop)
    {
        return view('admin.crops-show', compact('crop'));
    }

    public function editCrop(Crop $crop)
    {
        return view('admin.crops-form', compact('crop'));
    }

    public function updateCrop(Request $request, Crop $crop)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40', \Illuminate\Validation\Rule::unique('crops', 'name')->ignore($crop->id)],
            'family' => 'required|string|max:40',
            'role' => 'required|string|max:40',
            'icon' => 'nullable|string|max:8',
            'tag' => 'required|string|max:40',
            'short' => 'required|string|max:255',
            'note' => 'nullable|string|max:2000',
            'depth' => 'required|in:shallow,medium,deep',
            'seed_per_ha' => 'required|numeric|min:0|max:9999999',
            'revenue_per_ha' => 'required|integer|min:0|max:100000000',
            'is_legume' => 'sometimes|boolean',
            'is_heavy' => 'sometimes|boolean',
        ]);
        $data['is_legume'] = $request->boolean('is_legume');
        $data['is_heavy'] = $request->boolean('is_heavy');
        $crop->update($data);
        AuditLog::record('Crop updated: '.$crop->name);

        return redirect()->route('admin.crops.show', $crop)->with('status', 'Crop details saved.');
    }

    public function storeCrop(Request $request)
    {
        $d = $request->validate([
            'name' => 'required|string|max:40|unique:crops,name',
            'family' => 'required|string|max:40',
            'role' => 'required|string|max:40',
            'tag' => 'required|string|max:40',
            'short' => 'required|string|max:255',
            'note' => 'nullable|string|max:2000',
            'depth' => 'required|in:shallow,medium,deep',
            'seed_per_ha' => 'required|numeric|min:0|max:9999999',
            'revenue_per_ha' => 'required|integer|min:0|max:100000000',
            'icon' => 'nullable|string|max:8',
            'is_legume' => 'sometimes|boolean',
            'is_heavy' => 'sometimes|boolean',
        ], ['name.unique' => 'That crop is already in the dictionary.']);
        $d['icon'] = $d['icon'] ?? '🌱';
        if ($d['icon'] === '') $d['icon'] = '🌱';
        $d['is_legume'] = $request->boolean('is_legume');
        $d['is_heavy'] = $request->boolean('is_heavy');

        Crop::create($d);
        AuditLog::record('Crop added: ' . $d['name']);

        return redirect()->route('admin.crops')->with('status', '"' . $d['name'] . '" added to the dictionary.');
    }

    public function destroyCrop(Crop $crop)
    {
        if (Crop::count() <= 2) {
            return back()->with('status', 'Keep at least two crops so the optimizer can build a plan.');
        }

        $crop->delete();
        AuditLog::record('Crop removed: ' . $crop->name);

        return redirect()->route('admin.crops')->with('status', $crop->name . ' removed.');
    }

    // ---------- Engine rules ----------
    public function rules()
    {
        return view('admin.rules', ['rules' => EngineRule::orderBy('id')->get()]);
    }

    public function showRule(EngineRule $rule)
    {
        return view('admin.rules-show', compact('rule'));
    }

    public function storeRule(Request $request)
    {
        $data = $request->validate([
            'slug' => ['required', 'alpha_dash', 'max:30', \Illuminate\Validation\Rule::unique('engine_rules', 'slug')],
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'enabled' => 'sometimes|boolean',
        ]);
        $data['enabled'] = $request->boolean('enabled');
        $rule = EngineRule::create($data);
        AuditLog::record('Engine rule created: '.$rule->slug);

        return redirect()->route('admin.rules')->with('status','Engine rule created.');
    }

    public function editRule(EngineRule $rule)
    {
        return view('admin.rules-form', compact('rule'));
    }

    public function updateRule(Request $request, EngineRule $rule)
    {
        $data = $request->validate([
            'slug' => ['required','alpha_dash','max:30', \Illuminate\Validation\Rule::unique('engine_rules','slug')->ignore($rule->id)],
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'enabled' => 'sometimes|boolean',
        ]);
        $data['enabled'] = $request->boolean('enabled');
        $rule->update($data);
        AuditLog::record('Engine rule updated: '.$rule->slug);

        return redirect()->route('admin.rules')->with('status','Engine rule updated.');
    }

    public function destroyRule(EngineRule $rule)
    {
        if (EngineRule::count() <= 1) {
            return back()->withErrors(['rule' => 'At least one optimizer rule must remain.']);
        }
        $slug = $rule->slug;
        $rule->delete();
        AuditLog::record('Engine rule deleted: '.$slug);

        return redirect()->route('admin.rules')->with('status','Engine rule deleted.');
    }

    public function toggleRule(EngineRule $rule)
    {
        $rule->update(['enabled' => ! $rule->enabled]);
        AuditLog::record('Engine rule toggled: '.$rule->slug);

        return back()->with('status', 'Rule activation updated.');
    }

    // ---------- Audit logs ----------
    private function logQuery(Request $r)
    {
        return AuditLog::query()
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->input('status')))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('event', 'like', '%' . $r->input('q') . '%')->orWhere('actor', 'like', '%' . $r->input('q') . '%')))
            ->latest()->latest('id');
    }

    public function logs(Request $request)
    {
        return view('admin.logs', ['logs' => $this->logQuery($request)->paginate(10)->withQueryString()]);
    }

    public function exportLogs(Request $request)
    {
        $rows = $this->logQuery($request)->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel opens it correctly
            fputcsv($out, ['Date', 'Event', 'Actor', 'Status'], ',', '"', '\\');
            foreach ($rows as $l) {
                fputcsv($out, [$l->created_at->format('Y-m-d H:i'), $l->event, $l->actor, $l->status], ',', '"', '\\');
            }
            fclose($out);
        }, 'audit-logs-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
