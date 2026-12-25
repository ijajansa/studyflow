<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** Dashboard appearance — manager, owner and superadmin each pick their own theme. */
class AppearanceController extends Controller
{
    public const THEMES = [
        'deep-green' => 'Deep Green + Cream (default)',
        'indigo-amber' => 'Indigo + Amber',
        'terracotta' => 'Terracotta + Sand',
        'teal-coral' => 'Teal + Coral',
        'royal-purple' => 'Royal Purple + Gold',
        'midnight-blue' => 'Midnight Blue + Sky',
        'rose-maroon' => 'Rose Maroon + Peach',
    ];

    public function index(Request $request)
    {
        return Inertia::render('panel/appearance', [
            'themes' => collect(self::THEMES)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values(),
            'current' => $request->user()->theme ?? 'deep-green',
            'role' => $request->user()->role,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['theme' => 'required|in:' . implode(',', array_keys(self::THEMES))]);
        $request->user()->forceFill(['theme' => $data['theme']])->save();
        AuditLog::log('appearance.change', 'Dashboard theme changed to ' . self::THEMES[$data['theme']],
            $request->user()->branch_id, 'User', $request->user()->id);
        return back()->with('success', 'Appearance applied — ' . self::THEMES[$data['theme']] . ' is now your dashboard theme.');
    }

    public function reset(Request $request)
    {
        $request->user()->forceFill(['theme' => 'deep-green'])->save();
        return back()->with('success', 'Appearance reset to Deep Green + Cream.');
    }
}
