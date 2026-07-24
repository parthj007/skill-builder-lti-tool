<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseCompletion;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use LonghornOpen\LaravelCelticLTI\LtiTool;
use ceLTIc\LTI\Enum\ServiceAction;
use ceLTIc\LTI\Outcome;

class CourseController extends Controller
{
    public function index(): View
    {
        return view('courses.index', [
            'courses' => Course::query()->where('is_active', true)->orderBy('title')->get(),
            'launch' => session('lti_launch'),
        ]);
    }

    public function show(Course $course): View
    {
        /** @var User $user */
        $user = Auth::user();
        $launch = session('lti_launch');
        $isLaunched = $launch && ($launch['course_slug'] ?? null) === $course->slug;

        $completion = CourseCompletion::query()
            ->where('course_id', $course->id)
            ->where('lti_registration_id', $user->lti_registration_id)
            ->where('lti_user_identifier', $user->lti_user_identifier)
            ->first();

        if ($isLaunched && $completion === null) {
            $completion = CourseCompletion::query()->create([
                'course_id' => $course->id,
                'lti_registration_id' => $user->lti_registration_id,
                'lti_user_identifier' => $user->lti_user_identifier,
                'lti_deployment_id' => $launch['deployment_id'],
            ]);
        }

        return view('courses.show', [
            'course' => $course,
            'isLaunched' => $isLaunched,
            'launch' => $launch,
            'completion' => $completion,
        ]);
    }

    public function complete(Course $course): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $launch = session('lti_launch');
        abort_unless($launch && ($launch['course_slug'] ?? null) === $course->slug, 403);

        $completion = CourseCompletion::query()->updateOrCreate([
            'course_id' => $course->id,
            'lti_registration_id' => $user->lti_registration_id,
            'lti_user_identifier' => $user->lti_user_identifier,
        ], [
            'lti_deployment_id' => $launch['deployment_id'],
            'completed_at' => now(),
        ]);

        $resourceLinkId = $launch['resource_link_id'] ?? null;
        $userResultId = $launch['user_result_id'] ?? null;

        if ($resourceLinkId && $userResultId && empty($completion->ags_score_sent_at)) {
            $tool = LtiTool::getLtiTool();
            $resourceLink = $tool->getResourceLinkById($resourceLinkId);
            $userResult = $tool->getUserResultById($userResultId);

            if ($resourceLink->hasScoreService()) {
                $outcome = new Outcome(1.0, 1.0, 'Completed', 'FullyGraded');
                $resourceLink->doOutcomesService(ServiceAction::Write, $outcome, $userResult);
                
                $completion->update(['ags_score_sent_at' => now()]);
            }
        }

        return back()->with('success', 'Course marked as complete.');
    }
}
