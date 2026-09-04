<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MatchingRun;
use App\Models\MatchingScore;
use App\Models\MatchingScoreHistory;
use App\Services\Matching\MatchingEngine;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Matching rules and history.
 *
 * The approved Phase 1 weights are fixed and this screen is inspection-only:
 * changing a weight would change every stored score and has not been
 * authorised, so no editing is offered.
 */
class MatchingController extends Controller
{
    public function __construct(private readonly MatchingEngine $engine) {}

    public function rules(): View
    {
        $weights = $this->engine->weights();

        return view('admin.matching.rules', [
            'weights' => $weights,
            'total' => array_sum($weights),
            'editable' => (bool) config('shiftlink.matching.weights_editable', false),
            'factors' => [
                'skills' => [
                    'label' => 'Skills',
                    'icon' => 'target',
                    'description' => 'How many of the skills the staffing request names are on the worker profile. Required skills carry four fifths of the factor and preferred skills one fifth. Where a request names no skills, relevance to the category is used instead.',
                ],
                'experience' => [
                    'label' => 'Experience',
                    'icon' => 'briefcase',
                    'description' => 'Recorded months of experience measured against the requirement on the request, combined with whether that experience is in the same work category.',
                ],
                'availability' => [
                    'label' => 'Availability',
                    'icon' => 'cal',
                    'description' => 'How much of the shift falls inside the availability the worker has opened. A worker already booked for an overlapping shift scores zero on this factor.',
                ],
                'location' => [
                    'label' => 'Location',
                    'icon' => 'pin',
                    'description' => 'Same city scores in full. Otherwise the distance is measured against the travel radius the worker set, falling away beyond it.',
                ],
                'documents' => [
                    'label' => 'Documents',
                    'icon' => 'shieldcheck',
                    'description' => 'Identity verification status, combined with how many of the documents the request requires are verified on the worker profile.',
                ],
                'rating' => [
                    'label' => 'Rating',
                    'icon' => 'star',
                    'description' => 'The average rating employers have given the worker. A worker with no ratings yet receives a fixed neutral baseline rather than a penalty.',
                ],
            ],
            'settings' => [
                'recommendation_threshold' => config('shiftlink.matching.recommendation_threshold'),
                'location_falloff_km' => config('shiftlink.matching.location_falloff_km'),
                'experience_target_years' => config('shiftlink.matching.experience_target_years'),
            ],
            'stats' => [
                'stored_scores' => MatchingScore::count(),
                'calculations' => MatchingScoreHistory::count(),
                'runs_today' => MatchingRun::whereDate('created_at', now()->toDateString())->count(),
                'last_run' => MatchingRun::latest('created_at')->first(),
                'average_score' => MatchingScore::avg('total_score'),
            ],
        ]);
    }

    public function history(Request $request): View
    {
        $query = MatchingScoreHistory::query()
            ->with(['staffingRequest.employer', 'workerProfile.user', 'run'])
            ->when($request->input('request'), fn ($q, $ref) => $q->whereHas(
                'staffingRequest', fn ($r) => $r->where('reference', 'like', "%{$ref}%")
            ))
            ->when($request->input('worker'), fn ($q, $name) => $q->whereHas(
                'workerProfile.user', fn ($u) => $u->where('name', 'like', "%{$name}%")
            ))
            ->when($request->input('trigger'), fn ($q, $t) => $q->where('trigger', $t))
            ->when($request->input('min_score'), fn ($q, $min) => $q->where('total_score', '>=', $min))
            ->latest('calculated_at');

        return view('admin.matching.history', [
            'entries' => $query->paginate(config('shiftlink.pagination.tables'))->withQueryString(),
            'weights' => $this->engine->weights(),
            'triggers' => MatchingScoreHistory::select('trigger')->distinct()->orderBy('trigger')->pluck('trigger'),
            'filters' => $request->only(['request', 'worker', 'trigger', 'min_score']),
        ]);
    }

    public function historyDetail(MatchingScoreHistory $history): View
    {
        $history->load(['staffingRequest.employer', 'staffingRequest.location', 'workerProfile.user', 'run.triggeredBy']);

        return view('admin.matching.history-detail', [
            'entry' => $history,
            'weights' => $this->engine->weights(),
        ]);
    }
}
