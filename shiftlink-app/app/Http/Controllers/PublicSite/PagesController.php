<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\WorkCategory;
use App\Models\WorkType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class PagesController extends Controller
{
    public function hireWorkers(): View
    {
        return view('public.hire-workers', [
            'categories' => WorkCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'workTypes' => WorkType::where('is_active', true)->orderBy('sort_order')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function howItWorks(): View
    {
        return view('public.how-it-works', [
            'weights' => config('shiftlink.matching.weights'),
            'workTypes' => WorkType::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function industries(): View
    {
        return view('public.industries', [
            'categories' => WorkCategory::query()
                ->where('is_active', true)
                ->with(['skills' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
                ->withCount(['staffingRequests as open_count' => fn (Builder $q) => $q->publiclyVisible()])
                ->orderBy('sort_order')
                ->get()
                ->each(fn (WorkCategory $c) => $c->setRelation('typicalWorkTypes', $this->typicalWorkTypes($c))),
            'workTypes' => WorkType::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    /**
     * The work types employers have actually used in this category. Falls back
     * to the full approved list when the category has no published history.
     */
    private function typicalWorkTypes(WorkCategory $category)
    {
        return WorkType::query()
            ->whereHas('staffingRequests', fn (Builder $q) => $q
                ->publiclyVisible()
                ->where('work_category_id', $category->id))
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Pricing shows the approved conceptual tiers only. No commercial rate has
     * been approved, so no figure is displayed and none is invented here.
     */
    public function pricing(): View
    {
        return view('public.pricing');
    }

    public function help(): View
    {
        return view('public.help', [
            'weights' => config('shiftlink.matching.weights'),
        ]);
    }

    public function getStarted(): View
    {
        if (auth()->check()) {
            return view('public.get-started');
        }

        return view('public.get-started');
    }
}
