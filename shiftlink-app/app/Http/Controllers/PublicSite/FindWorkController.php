<?php

namespace App\Http\Controllers\PublicSite;

use App\Enums\PayBasis;
use App\Http\Controllers\Controller;
use App\Http\Requests\PublicSearchRequest;
use App\Models\Location;
use App\Models\StaffingRequest;
use App\Models\WorkCategory;
use App\Models\WorkType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

/**
 * Public work discovery.
 *
 * The Find Work landing page is a discovery page: filters, categories and
 * locations. It deliberately does not open with a feed of individual jobs.
 * Listings appear only once the visitor searches or filters, and they never
 * carry a match percentage.
 */
class FindWorkController extends Controller
{
    public function index(): View
    {
        return view('public.find-work', [
            'categories' => $this->categoriesWithCounts(),
            'locations' => $this->locationsWithCounts(),
            'workTypes' => WorkType::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function results(PublicSearchRequest $request): View
    {
        $filters = $request->filters();

        $sort = in_array($request->input('sort'), ['soonest', 'pay_high', 'pay_low', 'newest'], true)
            ? $request->input('sort')
            : 'soonest';

        $results = $this->applySort($this->query($filters), $sort)
            ->with(['employer:id,name,status', 'location:id,name,region', 'workType:id,name,slug', 'category:id,name,slug,icon'])
            ->paginate(config('shiftlink.pagination.public'))
            ->withQueryString();

        return view('public.search-results', [
            'results' => $results,
            'filters' => $filters,
            'sort' => $sort,
            'facets' => $this->facets($filters),
            'categories' => WorkCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'workTypes' => WorkType::where('is_active', true)->orderBy('sort_order')->get(),
            'payBases' => PayBasis::options(),
        ]);
    }

    public function show(StaffingRequest $staffingRequest): View
    {
        // Only an approved, published, still-live request is publicly readable.
        abort_unless(
            StaffingRequest::publiclyVisible()->whereKey($staffingRequest->id)->exists(),
            404
        );

        $staffingRequest->load([
            'employer:id,name,slug,about,logo_path,rating_average,rating_count',
            'location', 'workType', 'category', 'skills', 'requirements', 'branch:id,name,area',
        ]);

        $similar = StaffingRequest::publiclyVisible()
            ->where('id', '!=', $staffingRequest->id)
            ->where(function (Builder $q) use ($staffingRequest) {
                $q->where('work_category_id', $staffingRequest->work_category_id)
                    ->orWhere('location_id', $staffingRequest->location_id);
            })
            ->with(['employer:id,name', 'location:id,name', 'workType:id,name'])
            ->orderBy('work_date')
            ->limit(3)
            ->get();

        return view('public.shift-details', [
            'request' => $staffingRequest,
            'similar' => $similar,
        ]);
    }

    private function applySort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'pay_high' => $query->orderByDesc('pay_amount')->orderBy('work_date'),
            'pay_low' => $query->orderBy('pay_amount')->orderBy('work_date'),
            'newest' => $query->orderByDesc('published_at'),
            default => $query->orderBy('work_date')->orderBy('start_time'),
        };
    }

    /**
     * Counts for the refine panel. Each facet is counted with its own filter
     * removed, so the panel shows what selecting that option would return.
     *
     * @param  array<string,mixed>  $filters
     * @return array<string,array<string,int>>
     */
    private function facets(array $filters): array
    {
        $without = fn (string $key) => array_diff_key($filters, [$key => true]);

        $payBasis = $this->query($without('pay_basis'))
            ->selectRaw('pay_basis, count(*) as aggregate')
            ->groupBy('pay_basis')
            ->pluck('aggregate', 'pay_basis')
            ->all();

        $workType = $this->query($without('work_type'))
            ->join('work_types', 'work_types.id', '=', 'staffing_requests.work_type_id')
            ->selectRaw('work_types.slug as slug, count(*) as aggregate')
            ->groupBy('work_types.slug')
            ->pluck('aggregate', 'slug')
            ->all();

        $category = $this->query($without('category'))
            ->join('work_categories', 'work_categories.id', '=', 'staffing_requests.work_category_id')
            ->selectRaw('work_categories.slug as slug, count(*) as aggregate')
            ->groupBy('work_categories.slug')
            ->pluck('aggregate', 'slug')
            ->all();

        $location = $this->query($without('location'))
            ->join('locations', 'locations.id', '=', 'staffing_requests.location_id')
            ->selectRaw('locations.slug as slug, count(*) as aggregate')
            ->groupBy('locations.slug')
            ->pluck('aggregate', 'slug')
            ->all();

        return compact('payBasis', 'workType', 'category', 'location');
    }

    /** @param array<string,mixed> $filters */
    private function query(array $filters): Builder
    {
        return StaffingRequest::publiclyVisible()
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                // Columns are table-qualified: this query is also reused with a
                // join onto work_types, where "description" would be ambiguous.
                $q->where(function (Builder $w) use ($term) {
                    $w->where('staffing_requests.title', 'like', '%'.$term.'%')
                        ->orWhere('staffing_requests.description', 'like', '%'.$term.'%')
                        ->orWhereHas('category', fn (Builder $c) => $c->where('name', 'like', '%'.$term.'%'))
                        ->orWhereHas('skills', fn (Builder $s) => $s->where('name', 'like', '%'.$term.'%'));
                });
            })
            ->when($filters['location'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('location', fn (Builder $l) => $l->where('slug', $slug)))
            ->when($filters['category'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('category', fn (Builder $c) => $c->where('slug', $slug)))
            ->when($filters['work_type'] ?? null, fn (Builder $q, string $slug) => $q->whereHas('workType', fn (Builder $t) => $t->where('slug', $slug)))
            ->when($filters['date_from'] ?? null, fn (Builder $q, string $date) => $q->whereDate('staffing_requests.work_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $q, string $date) => $q->whereDate('staffing_requests.work_date', '<=', $date))
            ->when($filters['pay_basis'] ?? null, fn (Builder $q, string $basis) => $q->where('staffing_requests.pay_basis', $basis))
            ->when($filters['pay_min'] ?? null, fn (Builder $q, int $min) => $q->where('staffing_requests.pay_amount', '>=', $min))
            ->when($filters['pay_max'] ?? null, fn (Builder $q, int $max) => $q->where('staffing_requests.pay_amount', '<=', $max));
    }

    private function categoriesWithCounts()
    {
        return WorkCategory::query()
            ->where('is_active', true)
            ->withCount(['staffingRequests as open_count' => fn (Builder $q) => $q->publiclyVisible()])
            ->orderBy('sort_order')
            ->get();
    }

    private function locationsWithCounts()
    {
        return Location::query()
            ->where('is_active', true)
            ->withCount(['staffingRequests as open_count' => fn (Builder $q) => $q->publiclyVisible()])
            ->orderByDesc('open_count')
            ->orderBy('name')
            ->get();
    }
}
