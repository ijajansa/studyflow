<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

/** Superadmin only: library owners (vendors). */
class OwnerController extends Controller
{
    public function index(Request $request)
    {
        $q = User::where('role', 'owner')->withCount('branches');
        if ($request->filled('search')) {
            $s = '%' . $request->search . '%';
            $q->where(fn ($w) => $w->where('name', 'like', $s)->orWhere('email', 'like', $s)->orWhere('phone', 'like', $s));
        }
        return Inertia::render('panel/owners', [
            'owners' => $q->orderByDesc('id')->paginate(10)->withQueryString(),
            'filters' => $request->only('search'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160|unique:users,email',
            'phone' => 'nullable|string|max:20',
        ]);
        $temp = Str::password(10, letters: true, numbers: true, symbols: false);
        User::create([...$data, 'role' => 'owner', 'password' => $temp, 'is_active' => true]);
        return back()
            ->with('success', "Owner {$data['name']} created. Share the temporary password below — it is shown only once.")
            ->with('temp_password', $temp);
    }

    public function update(Request $request, User $owner)
    {
        abort_unless($owner->role === 'owner', 404);
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:20',
            'is_active' => 'required|boolean',
        ]);
        $owner->update($data);
        return back()->with('success', 'Owner updated.');
    }

    public function resetPassword(User $owner)
    {
        abort_unless($owner->role === 'owner', 404);
        $temp = Str::password(10, letters: true, numbers: true, symbols: false);
        $owner->update(['password' => $temp]);
        return back()
            ->with('success', "Password reset for {$owner->name}. The new temporary password is shown only once.")
            ->with('temp_password', $temp);
    }
}
