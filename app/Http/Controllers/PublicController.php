<?php
namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\TimingSlot;
use App\Services\MembershipService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicController extends Controller
{
    private function branchCard(Branch $b): array
    {
        $monthly = $b->prices->where('duration', 'month')->min('price');
        return [
            'id' => $b->id, 'name' => $b->name, 'slug' => $b->slug, 'city' => $b->city,
            'area' => $b->area, 'address' => $b->address, 'phone' => $b->phone,
            'photo_url' => $b->photo_url, 'facilities' => $b->facilities,
            'seat_count' => $b->active_seats_count ?? $b->activeSeats()->count(),
            'starting_monthly' => $monthly,
            'admission_fee' => $b->admission_fee, 'locker_deposit' => $b->locker_deposit,
            'opening_note' => $b->opening_note,
        ];
    }

    public function home(Request $request)
    {
        $branches = Branch::where('is_active', true)->with('prices')
            ->withCount(['activeSeats'])->orderByDesc('id')->limit(6)->get()
            ->map(fn ($b) => $this->branchCard($b));
        return Inertia::render('public/home', [
            'branches' => $branches,
            'cities' => Branch::where('is_active', true)->distinct()->orderBy('city')->pluck('city'),
            'slots' => TimingSlot::where('is_standard', true)->where('is_active', true)->orderBy('sort_order')->get(),
            'stats' => [
                'branches' => Branch::where('is_active', true)->count(),
                'seats' => \App\Models\Seat::where('status', 'active')
                    ->whereHas('branch', fn ($q) => $q->where('is_active', true))->count(),
                'cities' => Branch::where('is_active', true)->distinct()->count('city'),
            ],
        ]);
    }

    public function branches(Request $request)
    {
        $q = Branch::where('is_active', true)->with('prices')->withCount(['activeSeats']);
        if ($request->filled('search')) {
            $s = '%' . $request->search . '%';
            $q->where(fn ($w) => $w->where('name', 'like', $s)->orWhere('area', 'like', $s)->orWhere('city', 'like', $s));
        }
        if ($request->filled('city')) $q->where('city', $request->city);
        $branches = $q->orderByDesc('id')->paginate(9)->withQueryString()
            ->through(fn ($b) => $this->branchCard($b));
        return Inertia::render('public/branches', [
            'branches' => $branches,
            'cities' => Branch::where('is_active', true)->distinct()->orderBy('city')->pluck('city'),
            'filters' => $request->only(['search', 'city']),
        ]);
    }

    /** Slot × day/week/month plan rows for one branch (branch page + pricing page). */
    private function planRows(Branch $branch)
    {
        $slots = TimingSlot::where('is_active', true)
            ->where(fn ($q) => $q->where('is_standard', true)->orWhere('branch_id', $branch->id)
                ->orWhere(fn ($w) => $w->where('owner_id', $branch->owner_id)->whereNull('branch_id')))
            ->orderBy('sort_order')->orderByDesc('id')->get();
        $prices = $branch->prices()->get()->groupBy('timing_slot_id');
        return $slots->map(fn ($slot) => [
            'slot' => $slot,
            'day' => $prices->get($slot->id)?->firstWhere('duration', 'day')?->price,
            'week' => $prices->get($slot->id)?->firstWhere('duration', 'week')?->price,
            'month' => $prices->get($slot->id)?->firstWhere('duration', 'month')?->price,
            // Live availability for a monthly plan starting tomorrow.
            'seats_available' => MembershipService::availableCount($branch, $slot,
                today()->addDay(), MembershipService::endDate(today()->addDay(), 'month')),
        ])->values();
    }

    /** Dedicated customer Plans & Pricing page: every branch, slot and duration. */
    public function plansPricing(Request $request)
    {
        $q = Branch::where('is_active', true)->with('prices')->withCount(['activeSeats']);
        if ($request->filled('city')) $q->where('city', $request->city);
        $branches = $q->orderByDesc('id')->get()->map(fn ($b) => array_merge($this->branchCard($b), [
            'plans' => $this->planRows($b),
        ]));
        return Inertia::render('public/plans-pricing', [
            'branches' => $branches,
            'cities' => Branch::where('is_active', true)->distinct()->orderBy('city')->pluck('city'),
            'filters' => $request->only(['city']),
        ]);
    }

    public function branch(string $slug)
    {
        $branch = Branch::where('slug', $slug)->where('is_active', true)->withCount(['activeSeats'])->firstOrFail();
        $planRows = $this->planRows($branch);
        return Inertia::render('public/branch', [
            'branch' => array_merge($this->branchCard($branch->load('prices')), [
                'description' => $branch->description,
                'premium_seats' => $branch->activeSeats()->where('seat_type', 'premium')->count(),
                'standard_seats' => $branch->activeSeats()->where('seat_type', 'standard')->count(),
            ]),
            'plans' => $planRows,
        ]);
    }

    /** SEO city landing: /study-library/pune */
    public function city(string $city)
    {
        $branches = Branch::where('is_active', true)->with('prices')->withCount(['activeSeats'])
            ->whereRaw('LOWER(city) = ?', [strtolower(str_replace('-', ' ', $city))])
            ->orderByDesc('id')->get();
        abort_if($branches->isEmpty(), 404);
        return Inertia::render('public/city', [
            'city' => $branches->first()->city,
            'branches' => $branches->map(fn ($b) => $this->branchCard($b)),
            'cities' => Branch::where('is_active', true)->distinct()->orderBy('city')->pluck('city'),
            'slots' => TimingSlot::where('is_standard', true)->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function sitemap()
    {
        $urls = [url('/'), url('/branches'), url('/plans-pricing')];
        foreach (Branch::where('is_active', true)->get() as $b) {
            $urls[] = url('/branches/' . $b->slug);
            $urls[] = url('/study-library/' . \Illuminate\Support\Str::slug($b->city));
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (array_unique($urls) as $u) {
            $xml .= '  <url><loc>' . e($u) . '</loc><changefreq>weekly</changefreq></url>' . "\n";
        }
        return response($xml . '</urlset>', 200, ['Content-Type' => 'application/xml']);
    }
}
