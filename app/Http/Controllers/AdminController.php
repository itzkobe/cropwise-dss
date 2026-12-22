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

    /** Validation shared by create and update. Economic fields are optional until real data is entered. */
    private function cropRules(?Crop $crop = null): array
    {
        return [
            'name' => ['required', 'string', 'max:40', \Illuminate\Validation\Rule::unique('crops', 'name')->ignore($crop?->id)],
            'family' => 'required|string|max:40',
            'role' => 'required|string|max:40',
            'tag' => 'required|string|max:40',
            'icon' => 'nullable|string|max:8',
            'short' => 'required|string|max:255',
            'note' => 'nullable|string|max:2000',
            'depth' => 'required|in:shallow,medium,deep',
            'seed_per_ha' => 'nullable|numeric|min:0|max:9999999',
            'seed_unit' => 'required|in:kg,seeds,cuttings,tubers,seedlings',
            'seed_price_per_unit' => 'nullable|numeric|min:0|max:1000000',
            'yield_t_per_ha' => 'nullable|numeric|min:0|max:1000',
            'farm_price_per_kg' => 'nullable|numeric|min:0|max:100000',
            'cycle_days' => 'nullable|integer|min:1|max:1000',
            'n_demand_kg_ha' => 'nullable|numeric|min:0|max:1000',
            'p_demand_kg_ha' => 'nullable|numeric|min:0|max:1000',
            'k_demand_kg_ha' => 'nullable|numeric|min:0|max:1000',
            'other_costs_per_ha' => 'nullable|numeric|min:0|max:10000000',
            'data_source' => 'nullable|string|max:200',
            'data_updated_on' => 'nullable|date|before_or_equal:today',
            'is_legume' => 'sometimes|boolean',
            'is_heavy' => 'sometimes|boolean',
        ];
    }

    public function updateCrop(Request $request, Crop $crop)
    {
        $data = $request->validate($this->cropRules($crop));
        $data['icon'] = $data['icon'] ?? '🌱';
        $data['is_legume'] = $request->boolean('is_legume');
        $data['is_heavy'] = $request->boolean('is_heavy');
        $crop->update($data);
        AuditLog::record('Crop updated: '.$crop->name);

        return redirect()->route('admin.crops.show', $crop)->with('status', 'Crop details saved.');
    }

    public function storeCrop(Request $request)
    {
        $d = $request->validate($this->cropRules(), ['name.unique' => 'That crop is already in the dictionary.']);
        $d['icon'] = ($d['icon'] ?? '') === '' ? '🌱' : $d['icon'];
        $d['is_legume'] = $request->boolean('is_legume');
        $d['is_heavy'] = $request->boolean('is_heavy');

        Crop::create($d);
        AuditLog::record('Crop added: ' . $d['name']);

        return redirect()->route('admin.crops.show', Crop::where('name', $d['name'])->first())
            ->with('status', '"' . $d['name'] . '" added. Enter its yield, prices and nutrient demand to see its profit estimate.');
    }

    public function destroyCrop(Crop $crop)
    {
        if (Crop::count() <= 2) {
            return back()->with('status', 'Keep at least two crops so the optimizer can build a plan.');
        }
        if (\App\Models\Plot::where('previous_crop', $crop->name)->exists()) {
            return back()->with('status', $crop->name . ' is still the previous crop on some farm plots. Those farmers need to change it first.');
        }

        $crop->delete();
        AuditLog::record('Crop removed: ' . $crop->name);

        return redirect()->route('admin.crops')->with('status', $crop->name . ' removed.');
    }

    // ---------- Input prices (fertilizer) ----------
    public function inputPrices()
    {
        return view('admin.input-prices', ['prices' => \App\Models\InputPrice::orderBy('id')->get()]);
    }

    public function updateInputPrice(Request $request, \App\Models\InputPrice $price)
    {
        $d = $request->validate([
            'price_per_kg' => 'nullable|numeric|min:0|max:1000000',
            'source' => 'nullable|string|max:200|required_with:price_per_kg',
            'effective_on' => 'nullable|date|before_or_equal:today|required_with:price_per_kg',
        ], [
            'source.required_with' => 'Add where this price came from, for example a supplier list or a DA price bulletin.',
            'effective_on.required_with' => 'Add the date this price applies from.',
        ]);
        $price->update($d);
        AuditLog::record('Input price updated: ' . $price->label);

        return back()->with('status', 'Input price saved.');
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
        // The planner only reads the built-in rules, so a custom rule would do nothing.
        return back()->withErrors(['slug' => 'Custom rules are not supported yet. The planner uses the three built-in rules: family, legume and depth.']);
    }

    public function editRule(EngineRule $rule)
    {
        return view('admin.rules-form', compact('rule'));
    }

    public function updateRule(Request $request, EngineRule $rule)
    {
        $data = $request->validate([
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
        if (in_array($rule->slug, EngineRule::BUILT_IN, true)) {
            return back()->withErrors(['rule' => 'Built-in rules can be switched off but not deleted.']);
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
