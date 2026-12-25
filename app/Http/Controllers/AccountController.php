<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class AccountController extends Controller
{
    /** Student frontend account — students have no backend panel. */
    public function profile(Request $request)
    {
        return Inertia::render('account/profile', [
            'profile' => $request->user()->only(['name', 'email', 'phone', 'exam', 'address', 'id_proof_type', 'created_at']),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:20',
            'exam' => 'nullable|string|max:60',
            'address' => 'nullable|string|max:255',
            'id_proof_type' => 'nullable|string|max:40',
            'id_proof' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:4096',
        ]);
        if ($request->hasFile('id_proof')) {
            $data['id_proof_path'] = $request->file('id_proof')->store('id-proofs', 'public');
        }
        unset($data['id_proof']);
        $request->user()->update($data);
        return back()->with('success', 'Profile updated.');
    }
}
