<?php
namespace App\Http\Middleware;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();
        return array_merge(parent::share($request), [
            'auth' => ['user' => $user ? [
                'id' => $user->id, 'name' => $user->name, 'email' => $user->email,
                'role' => $user->role, 'phone' => $user->phone, 'branch_id' => $user->branch_id, 'theme' => $user->theme ?? 'deep-green',
            ] : null],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'temp_password' => fn () => $request->session()->get('temp_password'),
                'admission_success' => fn () => $request->session()->get('admission_success'),
                'renewal_success' => fn () => $request->session()->get('renewal_success'),
                'razorpay_checkout' => fn () => $request->session()->get('razorpay_checkout'),
            ],
            'unread_notifications' => fn () => $user ? $user->unreadNotifications()->count() : 0,
            'ziggy' => fn () => array_merge((new Ziggy)->toArray(), ['location' => $request->url()]),
        ]);
    }
}
