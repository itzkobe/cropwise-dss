<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\Plot;
use App\Models\User;
use App\Services\RotationPlanner;
use Illuminate\Http\Request;

class FarmerController extends Controller
{
    public function dashboard(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $plots = $user->plots()->orderBy('id')->get();
        $area = (float) $plots->sum('area');
        $first = $plots->first();
        $prev = $first?->previous_crop ?: 'Corn';
        $soil = $first?->soil ?: 'Moderate';
        $index = $user->soilIndex();

        [$tone, $headline, $advice] = match (true) {
            ! $area => ['gray', 'No plots yet', 'Add your first plot to see your soil health.'],
            $index >= 75 => ['green', 'Your soil is healthy', 'Keep rotating your crops to keep it this way.'],
            $index >= 55 => ['amber', 'Your soil is okay, but it needs care', 'Start with a legume crop (like mung beans) to help put nitrogen back.'],
            default => ['red', 'Your soil is tired', 'Start with a legume crop, and follow your soil test results before adding fertilizer.'],
        };

        // Only build a plan from the farmer's real plots. With no plots there is nothing to base one on.
        $seasons = $plots->isNotEmpty() ? RotationPlanner::plan($prev, $soil, $area) : [];
        $savings = RotationPlanner::savings($area);
        $clamp = fn ($v) => max(5, min(100, $v));

        $mapPlots = $plots->filter->hasLocation()->map(fn ($p) => [
            'name' => $p->name, 'area' => (float) $p->area, 'soil' => $p->soil,
            'lat' => $p->latitude, 'lng' => $p->longitude, 'url' => route('farmer.plots.show', $p),
        ])->values();

        return view('farmer.dashboard', [
            'mapPlots' => $mapPlots,
            'mapCenter' => \App\Models\Plot::DEFAULT_CENTER,
            'plots'    => $plots,
            'area'     => $area,
            'index'    => $index,
            'tone'     => $tone,
            'headline' => $headline,
            'advice'   => $advice,
            'seasons'  => $seasons,
            'savings'  => $savings,
            'planUrl'  => $plots->isNotEmpty() ? route('farmer.optimizer', ['area' => $area, 'previous' => $prev, 'soil' => $soil]) : route('farmer.plots'),
            'charts'   => [
                'index'     => $index,
                'tone'      => $tone,
                'nutrients' => ['labels' => ['Nitrogen (N)', 'Phosphorus (P)', 'Potassium (K)'], 'values' => [$clamp($index - 13), $clamp($index + 7), $clamp($index - 18)]],
                'plots'     => ['labels' => $plots->pluck('name')->all(), 'values' => $plots->pluck('area')->map(fn ($v) => (float) $v)->all(), 'soil' => $plots->pluck('soil')->all()],
                'income'    => [
                    'labels' => collect($seasons)->map(fn ($s, $i) => ['Season ' . ($i + 1), $s['name']])->all(),
                    'values' => collect($seasons)->pluck('rev_total')->map(fn ($v) => (int) round($v))->all(),
                ],
                'cost'      => ['labels' => ['Usual way', 'Crop rotation'], 'values' => [$savings['conv'], $savings['rot']]],
            ],
        ]);
    }

    public function plots(Request $request)
    {
        $plots = $request->user()->plots()
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->q.'%'))
            ->when($request->filled('soil'), fn ($q) => $q->where('soil', $request->soil))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('farmer.plots', ['plots' => $plots, 'crops' => Crop::orderBy('name')->get()]);
    }

    public function storePlot(Request $request)
    {
        $d = $request->validate([
            'name'          => 'required|string|max:60',
            'area'          => 'required|numeric|min:0.01|max:1000',
            'soil'          => 'required|in:Good,Moderate,Depleted',
            'previous_crop' => 'required|string|max:60',
            'latitude'      => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude'     => 'nullable|required_with:latitude|numeric|between:-180,180',
        ]);

        $request->user()->plots()->create([
            'name' => $d['name'], 'area' => round((float) $d['area'], 2), 'soil' => $d['soil'], 'previous_crop' => $d['previous_crop'],
            'latitude' => $d['latitude'] ?? null, 'longitude' => $d['longitude'] ?? null,
        ]);
        AuditLog::record('Farm plot added: ' . $d['name']);

        return redirect()->route('farmer.plots')->with('status', 'Plot "' . $d['name'] . '" added.');
    }

    public function showPlot(Request $request, Plot $plot)
    {
        abort_unless($plot->user_id === $request->user()->id, 404);

        return view('farmer.plot-show', compact('plot'));
    }

    public function editPlot(Request $request, Plot $plot)
    {
        abort_unless($plot->user_id === $request->user()->id, 404);

        return view('farmer.plot-edit', ['plot' => $plot, 'crops' => Crop::orderBy('name')->get()]);
    }

    public function updatePlot(Request $request, Plot $plot)
    {
        abort_unless($plot->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'area' => 'required|numeric|min:0.01|max:1000',
            'soil' => 'required|in:Good,Moderate,Depleted',
            'previous_crop' => 'required|string|max:60',
            'latitude'      => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude'     => 'nullable|required_with:latitude|numeric|between:-180,180',
        ]);
        $data['area'] = round((float) $data['area'], 2);
        $data['latitude'] = $data['latitude'] ?? null;
        $data['longitude'] = $data['longitude'] ?? null;
        $plot->update($data);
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

    public function optimizer(Request $request)
    {
        if ($request->filled('area')) {
            $request->merge(['area' => str_replace(',', '.', $request->input('area'))]); // accepts "2,5"
        }

        $d = $request->validate([
            'area'     => 'nullable|numeric|min:0.1|max:1000',
            'previous' => 'nullable|string|max:60',
            'soil'     => 'nullable|in:Good,Moderate,Depleted',
        ]);

        $form = ['area' => (float) ($d['area'] ?? 2.5), 'previous' => $d['previous'] ?? 'Corn', 'soil' => $d['soil'] ?? 'Moderate'];

        if ($request->filled('area')) {
            AuditLog::record('Rotation plan generated');
        }

        return view('farmer.optimizer', [
            'form'    => $form,
            'crops'   => Crop::orderBy('name')->get(),
            'seasons' => RotationPlanner::plan($form['previous'], $form['soil'], $form['area']),
        ]);
    }

    public function reports(Request $request)
    {
        $area = (float) $request->user()->plots()->sum('area');

        return view('farmer.reports', ['area' => $area, 'savings' => RotationPlanner::savings($area)]);
    }
}
