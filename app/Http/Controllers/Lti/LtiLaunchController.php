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
