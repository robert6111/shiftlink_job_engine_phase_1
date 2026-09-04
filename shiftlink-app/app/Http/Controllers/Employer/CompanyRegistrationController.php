<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * An employer account always has a company, created during registration. This
 * controller exists for the rare case where a company record is missing, so a
 * signed-in employer is never stranded on an error page.
 */
class CompanyRegistrationController extends Controller
{
    public function create(): RedirectResponse|View
    {
        if (request()->user()->currentEmployer()) {
            return redirect()->route('employer.dashboard');
        }

        return view('employer.registration-required');
    }

    public function store(): RedirectResponse
    {
        return redirect()->route('auth.register.employer');
    }
}
