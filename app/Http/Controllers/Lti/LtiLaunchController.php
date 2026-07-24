<?php

declare(strict_types=1);

namespace App\Http\Controllers\Lti;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        $user = $this->provisionUser(
            (int) $platform->getRecordId(),
            $userResult->ltiUserId,
            $userResult->fullname,
            $userResult->email,
        );

        $request->session()->regenerate();
        Auth::login($user);

        $courseModel = $course
            ? Course::query()->where('slug', $course)->where('is_active', true)->first()
            : null;

        session([
            'lti_launch' => [
                'registration_id' => $platform->getRecordId(),
                'deployment_id' => $tool->deploymentId ?? request('lti_deployment_id'),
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
