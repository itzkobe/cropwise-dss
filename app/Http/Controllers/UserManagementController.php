<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    private const MODULES = ['farmers', 'crops', 'rules', 'logs', 'users'];

    public function index(Request $request)
    {
        $users = User::whereIn('role', ['admin', 'super_admin', 'staff'])
            ->when($request->user()->role !== 'super_admin', fn ($q) => $q->where('role', 'staff'))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name','like','%'.$request->q.'%')->orWhere('email','like','%'.$request->q.'%')))
            ->when($request->filled('role'), fn ($q) => $q->where('role',$request->role))
            ->when($request->filled('status'), fn ($q) => $q->where('status',$request->status))
            ->orderBy('name')->paginate(12)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['managedUser' => new User(['status'=>'active','role'=>'staff']), 'modules'=>self::MODULES]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'=>'required|string|max:80',
            'email'=>'required|email|max:120|unique:users,email',
            'role'=>['required', Rule::in(['admin','staff'])],
            'status'=>['required',Rule::in(['active','suspended'])],
            'password'=>['required','confirmed',Password::min(10)->letters()->numbers()],
            'module_access'=>'array',
            'module_access.*'=>Rule::in(self::MODULES),
        ]);
        if ($request->user()->role !== 'super_admin' && $data['role'] !== 'staff') abort(403);
        $data['password'] = Hash::make($data['password']);
        $data['module_access'] = $this->grantModules($request, $data['module_access'] ?? [], []);
        $user = User::create($data);
        AuditLog::record('System account created: '.$user->email);

        return redirect()->route('admin.users')->with('status','Account created.');
    }

    public function show(User $managedUser)
    {
        abort_if($managedUser->role === 'farmer', 404);
        abort_if(in_array($managedUser->role, ['admin', 'super_admin'], true) && auth()->user()->role !== 'super_admin',403);

        return view('admin.users.show', compact('managedUser'));
    }

    public function edit(User $managedUser)
    {
        abort_if($managedUser->role === 'farmer', 404);
        abort_if(in_array($managedUser->role, ['admin', 'super_admin'], true) && auth()->user()->role !== 'super_admin',403);

        return view('admin.users.form',['managedUser'=>$managedUser,'modules'=>self::MODULES]);
    }

    public function update(Request $request, User $managedUser)
    {
        abort_if($managedUser->role === 'farmer', 404);
        abort_if(in_array($managedUser->role, ['admin', 'super_admin'], true) && auth()->user()->role !== 'super_admin',403);
        $data = $request->validate([
            'name'=>'required|string|max:80',
            'email'=>['required','email','max:120',Rule::unique('users','email')->ignore($managedUser->id)],
            'role'=>['required',Rule::in($request->user()->role === 'super_admin' ? ['admin','staff','super_admin'] : ['staff'])],
            'status'=>['required',Rule::in(['active','suspended'])],
            'password'=>['nullable','confirmed',Password::min(10)->letters()->numbers()],
            'module_access'=>'array',
            'module_access.*'=>Rule::in(self::MODULES),
        ]);
        if ($managedUser->id === $request->user()->id && $data['status'] !== 'active') abort(422,'You cannot deactivate your own account.');
        if ($managedUser->role === 'super_admin' && $data['role'] !== 'super_admin' && User::where('role','super_admin')->where('status','active')->count() <= 1) abort(422,'At least one active super administrator must remain.');

        if ($managedUser->id === $request->user()->id) {
            unset($data['module_access']); // nobody changes their own permissions
        } else {
            $data['module_access'] = $this->grantModules($request, $data['module_access'] ?? [], $managedUser->module_access ?? []);
        }

        if (!empty($data['password'])) $data['password']=Hash::make($data['password']); else unset($data['password']);
        $managedUser->update($data);
        AuditLog::record('System account updated: '.$managedUser->email);

        return redirect()->route('admin.users')->with('status','Account updated.');
    }

    public function destroy(Request $request, User $managedUser)
    {
        abort_if($managedUser->role === 'farmer', 404);
        abort_if($managedUser->id === $request->user()->id,403,'You cannot delete your own account.');
        abort_if($managedUser->role === 'super_admin' && User::where('role','super_admin')->where('status','active')->count() <= 1,422,'At least one active super administrator must remain.');
        abort_if(in_array($managedUser->role, ['admin', 'super_admin'], true) && $request->user()->role !== 'super_admin',403);
        $email=$managedUser->email;
        $managedUser->delete();
        AuditLog::record('System account deleted: '.$email);

        return redirect()->route('admin.users')->with('status','Account deleted.');
    }

    /**
     * Super admins can grant any module. Everyone else can grant only modules they hold themselves,
     * and cannot remove modules they don't hold from someone else.
     */
    private function grantModules(Request $request, array $requested, array $current): array
    {
        $requested = array_values(array_unique($requested));
        if ($request->user()->role === 'super_admin') {
            return $requested;
        }
        $mine = $request->user()->module_access ?? [];
        if (array_diff($requested, $mine)) {
            abort(403, 'You can only grant modules you have yourself.');
        }
        $untouchable = array_values(array_diff($current, $mine));

        return array_values(array_unique(array_merge($requested, $untouchable)));
    }
}
