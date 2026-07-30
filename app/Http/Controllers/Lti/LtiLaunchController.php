<?php

declare(strict_types=1);

namespace App\Http\Controllers\Lti;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\LtiRegistration;
use App\Models\User;
use ceLTIc\LTI\Platform;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use LonghornOpen\LaravelCelticLTI\LtiTool;

class LtiLaunchController extends Controller
{
    /**
     * Handle the LTI launch request (and login init request if they share the same endpoint).
     */
    public function __invoke(
        Request $request,
        ?string $course = null,
    ): RedirectResponse {
        // TEMP DEBUG: remove once the "Platform not found" mismatch is confirmed/fixed.
        Log::info('LTI incoming request', $request->only(['iss', 'client_id', 'lti_deployment_id', 'login_hint', 'target_link_uri']));

        $tool = LtiTool::getLtiTool();
        $tool->handleRequest();

        if (!$tool->ok) {
            abort(422, $tool->reason ?? 'LTI validation failed.');
        }

        if ($tool->getLaunchType() === LtiTool::LAUNCH_TYPE_CONTENT_ITEM) {
            $params = $tool->getMessageParameters();
            session([
                'lti_deep_link' => [
                    'return_url' => $params['content_item_return_url'] ?? $params['launch_presentation_return_url'] ?? null,
                    'accept_multiple' => $params['accept_multiple'] ?? false,
                    'data' => $params['data'] ?? '',
                    'platform_pk' => $tool->platform->getRecordId(),
                ],
            ]);

            return redirect()->route('lti.deep-link');
        }

        $userResult = $tool->userResult;
        $platform = $tool->platform;

        if (!$userResult || !$userResult->ltiUserId) {
            abort(422, 'LTI launch payload carries no user identity.');
        }

        $registration = $this->resolveRegistration($platform);

        $user = $this->provisionUser(
            $registration->id,
            $userResult->ltiUserId,
            $userResult->fullname,
            $userResult->email,
        );

        $request->session()->regenerate();
        Auth::login($user);

        // celtic pins the OIDC redirect_uri to whichever URL the login-init request
        // arrived on (the single, course-less URL registered with the platform), so
        // the `{course}` route segment is never populated on a real platform launch.
        // The actual target is only available via the verified target_link_uri claim.
        $course ??= $this->courseSlugFromTargetLinkUri($tool->getMessageParameters()['target_link_uri'] ?? null);

        $courseModel = $course
            ? Course::query()->where('slug', $course)->where('is_active', true)->first()
            : null;

        session([
            'lti_launch' => [
                'registration_id' => $registration->id,
                'deployment_id' => $platform->deploymentId,
                'course_slug' => $courseModel?->slug,
                'launched_at' => now()->toIso8601String(),
                'resource_link_id' => $tool->resourceLink?->getRecordId(),
                'context_id' => $tool->context?->getRecordId(),
                'user_result_id' => $userResult->getRecordId(),
                'claims' => [
                    'platform_issuer' => $platform->platformId,
                    'platform_client_id' => $platform->clientId,
                    'platform_name' => $platform->consumerName ?: $platform->name,
                    'platform_guid' => $platform->consumerGuid,
                    'context_title' => $tool->context?->title,
                    'resource_link_title' => $tool->resourceLink?->title,
                    'lti_version' => $tool->ltiVersion?->value,
                    'user_fullname' => $userResult->fullname,
                    'user_email' => $userResult->email,
                    'user_roles' => $userResult->roles,
                ],
            ],
        ]);

        return $courseModel
            ? redirect()->route('courses.show', $courseModel)
            : redirect()->route('courses.index');
    }

    /**
     * The celtic/lti package tracks platforms in its own `lti2_consumer` table
     * (managed via the LTI Configuration page), which is a different record
     * from the app-level `LtiRegistration` that `users.lti_registration_id`
     * and `course_completions.lti_registration_id` actually reference. Keep
     * the two in sync here, using the just-verified launch as the source of
     * truth for the app-level record.
     */
    private function resolveRegistration(Platform $platform): LtiRegistration
    {
        $registration = LtiRegistration::query()->firstOrNew([
            'platform_issuer' => $platform->platformId,
            'client_id' => $platform->clientId,
        ]);

        $registration->name = $platform->consumerName ?: ($platform->name ?: $platform->platformId);
        $registration->platform_oidc_authentication_url = $platform->authenticationUrl;
        $registration->platform_jwks_url = $platform->jku;
        $registration->deployment_ids = array_values(array_unique(array_filter([
            ...($registration->deployment_ids ?? []),
            $platform->deploymentId,
        ])));
        $registration->is_active = true;
        $registration->save();

        return $registration;
    }

    private function courseSlugFromTargetLinkUri(?string $targetLinkUri): ?string
    {
        if (!$targetLinkUri) {
            return null;
        }

        $path = parse_url($targetLinkUri, PHP_URL_PATH) ?: '';

        return preg_match('#/lti/launch/([^/]+)$#', $path, $matches) ? $matches[1] : null;
    }

    private function provisionUser(int $registrationId, string $sub, ?string $name, ?string $email): User
    {
        $user = User::query()
            ->where('lti_registration_id', $registrationId)
            ->where('lti_user_identifier', $sub)
            ->first();

        if ($user) {
            $user->update(['name' => $name ?? $user->name]);

            return $user;
        }

        if (empty($email) || User::query()->where('email', $email)->exists()) {
            $email = $sub.'@lti.katalyst.local';
        }

        return User::query()->create([
            'lti_registration_id' => $registrationId,
            'lti_user_identifier' => $sub,
            'name' => $name ?: 'LTI Learner',
            'email' => $email,
            'password' => Str::random(40),
        ]);
    }
}
