<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\WorkCategory;
use App\Models\WorkType;
use Illuminate\View\View;

/**
 * The public landing page.
 *
 * Anonymous visitors receive no recommended shifts, no match percentage and no
 * personalised feed - a meaningful score cannot exist before a worker has
 * supplied skills, experience, availability, documents and preferences.
 * Nothing on this page is personalised.
 */
class HomeController extends Controller
{
    public function index(): View
    {
        return view('public.home', [
            'categories' => WorkCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'workTypes' => WorkType::where('is_active', true)->orderBy('sort_order')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
