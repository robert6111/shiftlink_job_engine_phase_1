<?php

namespace App\Http\Controllers\Worker;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Worker\Concerns\ResolvesWorkerProfile;
use App\Models\WorkCategory;
use App\Models\WorkType;
use App\Services\Matching\MatchingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Recommended Shifts - the personalised matching feed.
 *
 * This is the only place a worker sees a match percentage, and it is produced
 * only when the profile carries enough matching data. A worker whose profile is
 * incomplete gets the approved "No recommendations yet" state instead of a
 * score built on missing information.
 */
class RecommendedController extends Controller
{
    use ResolvesWorkerProfile;

    public function __construct(private readonly MatchingService $matching) {}

    public function index(Request $request): View
    {
        $profile = $this->profile();

        if (! $profile->isMatchReady()) {
            return view('worker.recommended', [
                'profile' => $profile,
                'ready' => false,
                'missing' => $profile->missingProfileRequirements(),
                'onboarding' => $this->onboarding($profile),
                'scores' => collect(),
                'categories' => collect(),
                'workTypes' => collect(),
                'filters' => [],
            ]);
        }

        $filters = [
            'category' => $request->input('category'),
            'work_type' => $request->input('work_type'),
            'sort' => in_array($request->input('sort'), ['match', 'soonest', 'pay'], true)
                ? $request->input('sort') : 'match',
        ];

        $query = $this->matching->recommendationsFor($profile, 200)
            ->when($filters['category'], fn ($q, $slug) => $q->whereHas(
                'staffingRequest.category', fn ($c) => $c->where('slug', $slug)
            ))
            ->when($filters['work_type'], fn ($q, $slug) => $q->whereHas(
                'staffingRequest.workType', fn ($t) => $t->where('slug', $slug)
            ));

        $scores = $query->get();

        $scores = match ($filters['sort']) {
            'soonest' => $scores->sortBy(fn ($s) => $s->staffingRequest->startsAt())->values(),
            'pay' => $scores->sortByDesc(fn ($s) => $s->staffingRequest->pay_amount)->values(),
            default => $scores,
        };

        return view('worker.recommended', [
            'profile' => $profile,
            'ready' => true,
            'missing' => [],
            'onboarding' => $this->onboarding($profile),
            'scores' => $scores,
            'categories' => WorkCategory::where('is_active', true)->orderBy('sort_order')->get(),
            'workTypes' => WorkType::where('is_active', true)->orderBy('sort_order')->get(),
            'filters' => $filters,
        ]);
    }
}
