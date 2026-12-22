<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\EngineRule;
use App\Models\InputPrice;
use App\Models\Plot;
use App\Models\SoilTest;
use App\Models\User;
use App\Services\RotationPlanner;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FarmerController extends Controller
{
    private const SOIL_TEST_FIELDS = ['tested_on', 'lab_name', 'phosphorus_method', 'ph', 'organic_matter_pct', 'total_nitrogen_pct',
        'available_phosphorus_ppm', 'exchangeable_potassium_cmol', 'calcium_cmol', 'magnesium_cmol', 'sulfur_ppm', 'zinc_ppm', 'boron_ppm'];

    private const SOIL_NUMBERS = ['ph', 'organic_matter_pct', 'total_nitrogen_pct', 'available_phosphorus_ppm',
        'exchangeable_potassium_cmol', 'calcium_cmol', 'magnesium_cmol', 'sulfur_ppm', 'zinc_ppm', 'boron_ppm'];

    public function dashboard(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $plots = $user->plots()->with('soilTests')->orderBy('id')->get();
        $area = (float) $plots->sum('area');
        $index = $user->soilIndex();

        [$tone, $headline, $advice] = match (true) {
            ! $area => ['gray', 'No plots yet', 'Add your first plot to see your soil health.'],
            $index >= 75 => ['green', 'Your soil is healthy', 'Keep rotating your crops to keep it this way.'],
            $index >= 55 => ['amber', 'Your soil is okay, but it needs care', 'Start with a legume crop (like mung beans) to help put nitrogen back.'],
            default => ['red', 'Your soil is tired', 'Start with a legume crop, and follow your soil test results before adding fertilizer.'],
        };

        $plans = $plots->map(fn (Plot $p) => $this->planFor($p))->all();
        $money = RotationPlanner::combine(array_column($plans, 'summary'));

        $conditionById = collect($plans)->mapWithKeys(fn ($pl) => [$pl['plot']->id => $pl['condition']['condition']]);
        $mapPlots = $plots->filter->hasLocation()->map(fn ($p) => [
            'name' => $p->name, 'area' => (float) $p->area, 'soil' => $conditionById[$p->id] ?? $p->soil,
            'lat' => $p->latitude, 'lng' => $p->longitude, 'boundary' => $p->boundary, 'mapped' => $p->mappedArea(), 'url' => route('farmer.plots.show', $p),
        ])->values();

        return view('farmer.dashboard', [
            'plots' => $plots,
            'plans' => $plans,
            'money' => $money,
            'area' => $area,
            'index' => $index,
            'tone' => $tone,
            'headline' => $headline,
            'advice' => $advice,
            'mapPlots' => $mapPlots,
            'mapCenter' => Plot::DEFAULT_CENTER,
            'charts' => [
                'index' => $index,
                'tone' => $tone,
                'plots' => [
                    'labels' => $plots->pluck('name')->all(),
                    'values' => $plots->pluck('area')->map(fn ($v) => (float) $v)->all(),
                    'soil' => collect($plans)->pluck('condition.condition')->all(),
                ],
            ],
        ]);
    }

    public function plots(Request $request)
    {
        $plots = $request->user()->plots()->with('soilTests')
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->q.'%'))
            ->when($request->filled('soil'), fn ($q) => $q->where('soil', $request->soil))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('farmer.plots', ['plots' => $plots, 'crops' => Crop::orderBy('name')->get()]);
    }

    public function storePlot(Request $request)
    {
        $this->decodeBoundary($request);

        $d = $request->validate([
            'name'          => 'required|string|max:60',
            'area'          => 'required|numeric|min:0.01|max:1000',
            'soil'          => 'required|in:Good,Moderate,Depleted',
            'previous_crop' => ['required', 'string', 'max:60', Rule::in($this->cropNames())],
            'latitude'      => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude'     => 'nullable|required_with:latitude|numeric|between:-180,180',
            'boundary'      => 'nullable|array|min:3|max:200',
            'boundary.*'    => 'array|size:2',
            'boundary.*.0'  => 'required|numeric|between:-90,90',
            'boundary.*.1'  => 'required|numeric|between:-180,180',
        ] + $this->soilTestRules(false), $this->soilTestMessages());

        $plot = $request->user()->plots()->create([
            'name' => $d['name'], 'area' => round((float) $d['area'], 2), 'soil' => $d['soil'], 'previous_crop' => $d['previous_crop'],
            'latitude' => $d['latitude'] ?? null, 'longitude' => $d['longitude'] ?? null,
            'boundary' => $d['boundary'] ?? null,
        ]);
        if ($test = $this->soilTestData($d)) {
            $plot->soilTests()->create($test);
        }
        AuditLog::record('Farm plot added: ' . $d['name']);

        return redirect()->route('farmer.plots')->with('status', 'Plot "' . $d['name'] . '" added.');
    }

    public function showPlot(Request $request, Plot $plot)
    {
        abort_unless($plot->user_id === $request->user()->id, 404);
        $plot->load('soilTests');

        return view('farmer.plot-show', ['plot' => $plot, 'condition' => $plot->soilCondition()]);
    }

    public function editPlot(Request $request, Plot $plot)
    {
        abort_unless($plot->user_id === $request->user()->id, 404);

        return view('farmer.plot-edit', ['plot' => $plot, 'crops' => Crop::orderBy('name')->get()]);
    }

    public function updatePlot(Request $request, Plot $plot)
    {
        abort_unless($plot->user_id === $request->user()->id, 404);
        $this->decodeBoundary($request);
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'area' => 'required|numeric|min:0.01|max:1000',
            'soil' => 'required|in:Good,Moderate,Depleted',
            'previous_crop' => ['required', 'string', 'max:60', Rule::in($this->cropNames())],
            'latitude'      => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude'     => 'nullable|required_with:latitude|numeric|between:-180,180',
            'boundary'      => 'nullable|array|min:3|max:200',
            'boundary.*'    => 'array|size:2',
            'boundary.*.0'  => 'required|numeric|between:-90,90',
            'boundary.*.1'  => 'required|numeric|between:-180,180',
        ] + $this->soilTestRules(false), $this->soilTestMessages());
        $test = $this->soilTestData($data);
        $data = array_diff_key($data, array_flip(self::SOIL_TEST_FIELDS));
        $data['area'] = round((float) $data['area'], 2);
        $data['latitude'] = $data['latitude'] ?? null;
        $data['longitude'] = $data['longitude'] ?? null;
        $data['boundary'] = $data['boundary'] ?? null;
        $plot->update($data);
        if ($test) {
            $plot->soilTests()->create($test);
        }
        AuditLog::record('Farm plot updated: '.$plot->name);

        return redirect()->route('farmer.plots')->with('status', 'Plot details saved.');
    }

    public function destroyPlot(Request $request, Plot $plot)
    {
        abort_unless($plot->user_id === $request->user()->id, 403);
        $plot->delete();
        AuditLog::record('Farm plot removed: ' . $plot->name);

        return redirect()->route('farmer.plots')->with('status', 'Plot removed.');
    }

    public function storeSoilTest(Request $request, Plot $plot)
    {
        abort_unless($plot->user_id === $request->user()->id, 404);

        $d = $request->validate($this->soilTestRules(true), $this->soilTestMessages());

        $entered = $this->soilTestData($d);
        if (! $entered) {
            return back()->withErrors(['ph' => 'Enter at least one measured value from the lab report.'])->withInput();
        }

        $plot->soilTests()->create($entered);
        AuditLog::record('Soil test added: ' . $plot->name . ' (' . $d['tested_on'] . ')');

        return back()->with('status', 'Soil test saved. The plan for this plot has been updated.');
    }

    public function destroySoilTest(Request $request, Plot $plot, SoilTest $test)
    {
        abort_unless($plot->user_id === $request->user()->id && $test->plot_id === $plot->id, 404);
        $test->delete();
        AuditLog::record('Soil test removed: ' . $plot->name . ' (' . $test->tested_on->format('Y-m-d') . ')');

        return back()->with('status', 'Soil test removed.');
    }

    public function optimizer(Request $request)
    {
        if ($request->filled('area')) {
            $request->merge(['area' => str_replace(',', '.', $request->input('area'))]); // accepts "2,5"
        }

        $d = $request->validate([
            'area'     => 'nullable|numeric|min:0.1|max:1000',
            'previous' => ['nullable', 'string', 'max:60', Rule::in($this->cropNames())],
            'soil'     => 'nullable|in:Good,Moderate,Depleted',
        ]);

        $form = [
            'area' => (float) ($d['area'] ?? 2.5),
            'previous' => $d['previous'] ?? ($this->cropNames()[0] ?? ''),
            'soil' => $d['soil'] ?? 'Moderate',
        ];
        $crops = $this->cropMap();
        $prices = InputPrice::priceMap();
        $options = $this->options();

        // No soil test here: this is a what-if view, so fertilizer costs stay empty and say why.
        $seasons = RotationPlanner::plan($crops, $form['previous'], $form['soil'], $form['area'], [], $prices, $options);
        $names = array_column($seasons, 'name');

        if ($request->filled('area')) {
            AuditLog::record('Rotation plan generated');
        }

        return view('farmer.optimizer', [
            'form' => $form,
            'crops' => Crop::orderBy('name')->get(),
            'seasons' => $seasons,
            'summary' => RotationPlanner::summary($seasons),
            'compare' => RotationPlanner::compare($crops, $names, $form['previous'], [], $prices, $form['area'], $options),
        ]);
    }

    public function reports(Request $request)
    {
        $plots = $request->user()->plots()->with('soilTests')->orderBy('id')->get();
        $plans = $plots->map(fn (Plot $p) => $this->planFor($p))->all();

        return view('farmer.reports', [
            'area' => (float) $plots->sum('area'),
            'plans' => $plans,
            'money' => RotationPlanner::combine(array_column($plans, 'summary')),
            'comparison' => [
                'baseline' => RotationPlanner::sumOrNull(array_column(array_column($plans, 'compare'), 'baseline')),
                'plan' => RotationPlanner::sumOrNull(array_column(array_column($plans, 'compare'), 'plan')),
                'difference' => RotationPlanner::sumOrNull(array_column(array_column($plans, 'compare'), 'difference')),
            ],
        ]);
    }

    /** One plot's plan, its soil condition, its money summary, and its fertilizer comparison. */
    private function planFor(Plot $plot): array
    {
        $crops = $this->cropMap();
        $prices = InputPrice::priceMap();
        $options = $this->options();
        $condition = $plot->soilCondition();
        $prev = (string) $plot->previous_crop;
        $area = (float) $plot->area;
        $ratings = $condition['ratings'] ?? [];

        $seasons = RotationPlanner::plan($crops, $prev, $condition['condition'], $area, $ratings, $prices, $options);

        return [
            'plot' => $plot,
            'condition' => $condition,
            'seasons' => $seasons,
            'summary' => RotationPlanner::summary($seasons),
            'compare' => RotationPlanner::compare($crops, array_column($seasons, 'name'), $prev, $ratings, $prices, $area, $options),
        ];
    }

    /** Validation for the soil test fields. When $required is false the whole block is optional (used on the plot forms). */
    private function soilTestRules(bool $required): array
    {
        $any = implode(',', self::SOIL_NUMBERS);

        return [
            'tested_on' => ($required ? 'required' : 'nullable|required_with:' . $any) . '|date|before_or_equal:today',
            'lab_name' => 'nullable|string|max:80',
            'ph' => 'nullable|numeric|between:3,10',
            'organic_matter_pct' => 'nullable|numeric|between:0,100',
            'total_nitrogen_pct' => 'nullable|numeric|between:0,10',
            'available_phosphorus_ppm' => 'nullable|numeric|between:0,1000',
            'phosphorus_method' => 'nullable|required_with:available_phosphorus_ppm|in:bray1,olsen',
            'exchangeable_potassium_cmol' => 'nullable|numeric|between:0,50',
            'calcium_cmol' => 'nullable|numeric|between:0,100',
            'magnesium_cmol' => 'nullable|numeric|between:0,100',
            'sulfur_ppm' => 'nullable|numeric|between:0,1000',
            'zinc_ppm' => 'nullable|numeric|between:0,1000',
            'boron_ppm' => 'nullable|numeric|between:0,1000',
        ];
    }

    private function soilTestMessages(): array
    {
        return [
            'tested_on.required_with' => 'Enter the date of the soil test.',
            'phosphorus_method.required_with' => 'Tell us which phosphorus method your lab used (Bray-1 or Olsen).',
        ];
    }

    /** The soil test fields from validated input, or null when no measured value was entered. */
    private function soilTestData(array $validated): ?array
    {
        $test = array_intersect_key($validated, array_flip(self::SOIL_TEST_FIELDS));
        $measured = array_filter(array_intersect_key($test, array_flip(self::SOIL_NUMBERS)), fn ($v) => $v !== null && $v !== '');

        return $measured ? $test : null;
    }

    /** Turns the outline sent by the map into an array. Text that is not valid JSON is left to fail validation. */
    private function decodeBoundary(Request $request): void
    {
        $raw = $request->input('boundary');
        if (is_string($raw) && $raw !== '') {
            $request->merge(['boundary' => json_decode($raw, true) ?? $raw]);
        }
    }

    private function cropNames(): array
    {
        return Crop::orderBy('name')->pluck('name')->all();
    }

    private function cropMap(): array
    {
        return Crop::orderBy('id')->get()->mapWithKeys(fn (Crop $c) => [$c->name => $c->toPlanArray()])->all();
    }

    private function options(): array
    {
        return [
            'rules' => EngineRule::map() + ['family' => true, 'legume' => true, 'depth' => true],
            'fertilizer_factor' => config('cropwise.fertilizer_factor'),
            'legume_nitrogen_credit' => config('cropwise.legume_nitrogen_credit'),
        ];
    }
}
