<?php

declare(strict_types=1);

namespace App\Http\Controllers\Lti;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LtiLoginController extends Controller
{
    /**
     * Handle the OIDC login initiation.
     *
     * In celtic the login-initiation URL and the launch/redirect URL are the
     * same endpoint: celtic pins the OIDC redirect_uri to whichever URL the
     * login-init arrived on, so the signed launch JWT comes back here too. We
     * therefore delegate to LtiLaunchController, which echoes the auth-request
     * form on the login-init hop (celtic exits before returning) and provisions
     * the user + session + redirect on the launch hop. This keeps /lti/login
     * from being a dead endpoint if a platform is still registered against it.
     */
    public function __invoke(Request $request, LtiLaunchController $launch): RedirectResponse
    {
        return $launch($request, null);
    }
}
