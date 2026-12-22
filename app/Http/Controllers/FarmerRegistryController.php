<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FarmerRegistryController extends Controller
{
    private function query(Request $r)
    {
        $q = User::farmers()->withCount('plots')->withSum('plots', 'area')
            ->when($r->filled('q'), function ($q) use ($r) {
                $like = '%' . $r->input('q') . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('community', 'like', $like));
            })
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->input('status')))
            ->when($r->filled('community'), fn ($q) => $q->where('community', $r->input('community')));

        return match ($r->input('sort')) {
            'newest' => $q->orderByDesc('created_at'),
            'area'   => $q->orderByDesc('plots_sum_area'),
            default  => $q->orderBy('name'),
        };
    }

    private function communities()
    {
        return User::farmers()->whereNotNull('community')->distinct()->orderBy('community')->pluck('community');
    }

    private function rules(?User $farmer = null): array
    {
        return [
            'name'      => 'required|string|max:80',
            'email'     => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($farmer?->id)],
            'phone'     => 'required|string|max:30',
            'community' => 'required|string|max:60',
            'address'   => 'nullable|string|max:200',
            'status'    => 'required|in:' . implode(',', array_keys(User::STATUSES)),
        ];
    }

    private function farmer(User $farmer): User
    {
        abort_unless($farmer->role === 'farmer', 404);

        return $farmer;
    }

    /** An account can be active only when the farmer's government ID has been verified. */
    private function activationBlocked(string $status, ?string $idStatus): bool
    {
        return $status === 'active' && $idStatus !== 'verified';
    }

    private const ID_REQUIRED = 'Verify a government ID before this account can be active. Set the status to Pending until the ID is checked.';

    public function index(Request $request)
    {
        return view('admin.farmers.index', [
            'farmers'     => $this->query($request)->paginate(8)->withQueryString(),
            'counts'      => User::farmers()->get()->countBy('status'),
            'total'       => User::farmers()->count(),
            'communities' => $this->communities(),
        ]);
    }

    public function create()
    {
        return view('admin.farmers.form', ['farmer' => new User(['status' => 'pending']), 'communities' => $this->communities()]);
    }

    public function store(Request $request)
    {
        $d = $request->validate($this->rules());
        if ($this->activationBlocked($d['status'], null)) {
            return back()->withInput()->withErrors(['status' => self::ID_REQUIRED]);
        }

        $temp = Str::random(10);
        $farmer = User::create($d + ['role' => 'farmer', 'password' => $temp]);
        AuditLog::record('Farmer added: ' . $farmer->name);

        return redirect()->route('admin.farmers.show', $farmer)->with('status', 'Farmer added.')->with('temp_password', $temp);
    }

    public function show(User $farmer)
    {
        $this->farmer($farmer)->load('plots');

        return view('admin.farmers.show', [
            'farmer'   => $farmer,
            'index'    => $farmer->soilIndex(),
            'activity' => AuditLog::where('user_id', $farmer->id)->latest()->take(6)->get(),
        ]);
    }

    public function edit(User $farmer)
    {
        return view('admin.farmers.form', ['farmer' => $this->farmer($farmer), 'communities' => $this->communities()]);
    }

    public function update(Request $request, User $farmer)
    {
        $this->farmer($farmer);
        $d = $request->validate($this->rules($farmer));
        if ($this->activationBlocked($d['status'], $farmer->government_id_status)) {
            return back()->withInput()->withErrors(['status' => self::ID_REQUIRED]);
        }

        $farmer->update($d);
        AuditLog::record('Farmer details updated: ' . $farmer->name);

        return redirect()->route('admin.farmers.show', $farmer)->with('status', 'Farmer details saved.');
    }

    public function status(Request $request, User $farmer)
    {
        $d = $request->validate(['status' => 'required|in:' . implode(',', array_keys(User::STATUSES))]);
        $this->farmer($farmer);

        if ($this->activationBlocked($d['status'], $farmer->government_id_status)) {
            return back()->withErrors(['status' => self::ID_REQUIRED]);
        }

        $farmer->update(['status' => $d['status']]);

        $event = ['active' => 'Farmer approved', 'suspended' => 'Farmer suspended', 'review' => 'Farmer flagged for review', 'pending' => 'Farmer set to pending'][$d['status']];
        AuditLog::record($event . ': ' . $farmer->name);

        return back()->with('status', $event . '.');
    }

    public function viewId(User $farmer)
    {
        $this->farmer($farmer);
        abort_unless($farmer->government_id_path && Storage::exists($farmer->government_id_path), 404, 'No government ID on file.');
        AuditLog::record('Government ID viewed: ' . $farmer->name);

        return Storage::response($farmer->government_id_path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function reviewId(Request $request, User $farmer)
    {
        $this->farmer($farmer);
        abort_unless($farmer->government_id_path, 404, 'No government ID on file.');
        $d = $request->validate([
            'decision' => 'required|in:verified,rejected',
            'reason'   => 'required_if:decision,rejected|nullable|string|max:300',
        ], ['reason.required_if' => 'Please give a reason so the farmer knows what to fix.']);

        $farmer->update([
            'government_id_status' => $d['decision'],
            'government_id_rejection_reason' => $d['decision'] === 'rejected' ? $d['reason'] : null,
            'government_id_reviewed_at' => now(),
            'government_id_reviewed_by' => $request->user()->id,
        ]);
        AuditLog::record('Government ID ' . $d['decision'] . ': ' . $farmer->name);

        return back()->with('status', 'Government ID marked as ' . $d['decision'] . '.');
    }

    public function destroy(User $farmer)
    {
        $name = $this->farmer($farmer)->name;
        if ($farmer->government_id_path) {
            Storage::delete($farmer->government_id_path);
        }
        $farmer->delete();
        AuditLog::record('Farmer deleted: ' . $name);

        return redirect()->route('admin.farmers')->with('status', $name . ' was deleted.');
    }

    public function export(Request $request)
    {
        $rows = $this->query($request)->get();
        AuditLog::record('Farmer registry exported');

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Name', 'Email', 'Phone', 'Community', 'Address', 'Status', 'Plots', 'Farm area (ha)', 'Registered'], ',', '"', '\\');
            foreach ($rows as $f) {
                fputcsv($out, [$f->name, $f->email, $f->phone, $f->community, $f->address, $f->status_label, $f->plots_count, number_format((float) $f->plots_sum_area, 2, '.', ''), $f->created_at->format('Y-m-d')], ',', '"', '\\');
            }
            fclose($out);
        }, 'farmer-registry-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
