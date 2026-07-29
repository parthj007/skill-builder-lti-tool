<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Course;
use ceLTIc\LTI\Content\Item;
use ceLTIc\LTI\Content\LtiLinkItem;
use ceLTIc\LTI\Enum\LtiVersion;
use ceLTIc\LTI\Platform;
use ceLTIc\LTI\Util;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use LonghornOpen\LaravelCelticLTI\LtiTool;

class DeepLinkController extends Controller
{
    /**
     * Course picker shown after an LtiDeepLinkingRequest launch.
     */
    public function picker(): View
    {
        $context = session('lti_deep_link');

        abort_unless(is_array($context) && ! empty($context['return_url']), 403, 'No deep linking launch in this session.');

        return view('deep-link.picker', [
            'courses' => Course::query()->where('is_active', true)->orderBy('title')->get(),
            'acceptMultiple' => (bool) ($context['accept_multiple'] ?? false),
        ]);
    }

    /**
     * Builds the LtiDeepLinkingResponse JWT (signed with the tool key) and
     * auto-submits it to the platform's deep_link_return_url, echoing the
     * opaque data parameter from the request settings.
     */
    public function respond(Request $request): Response
    {
        $context = session('lti_deep_link');

        abort_unless(is_array($context) && ! empty($context['return_url']), 403, 'No deep linking launch in this session.');

        $slugs = array_values(array_filter((array) $request->input('courses', [])));

        $courses = Course::query()
            ->whereIn('slug', $slugs)
            ->where('is_active', true)
            ->get();

        abort_if($courses->isEmpty(), 422, 'Select at least one course.');

        $tool = LtiTool::getLtiTool();
        // Reload the platform so the response JWT carries its client_id,
        // issuer and deployment_id claims.
        $tool->platform = Platform::fromRecordId((int) $context['platform_pk'], $tool->getDataConnector());

        $items = $courses->map(function (Course $course) use ($request): LtiLinkItem {
            $item = new LtiLinkItem;
            $item->setTitle($course->title);
            $item->setText((string) $course->description);
            $item->setUrl(route('lti.launch', ['course' => $course->slug]));
            $item->addCustom('course_slug', $course->slug);

            if ($request->filled('custom_course_id')) {
                $item->addCustom('course_id', $request->input('custom_course_id'));
            }
            if ($request->filled('custom_provider_id')) {
                $item->addCustom('provider_id', $request->input('custom_provider_id'));
            }

            return $item;
        })->all();

        $params = ['content_items' => Item::toJson($items, LtiVersion::V1P3)];

        if (! empty($context['data'])) {
            $params['data'] = (string) $context['data'];
        }

        $formParams = $tool->signParameters(
            (string) $context['return_url'],
            'ContentItemSelection',
            LtiVersion::V1P3->value,
            $params,
        );

        session(['lti_deep_link_last' => [
            'courses' => $courses->pluck('title')->all(),
            'return_url' => (string) $context['return_url'],
            'submitted_at' => now()->toIso8601String(),
        ]]);

        session()->forget('lti_deep_link');

        return response(Util::sendForm((string) $context['return_url'], (array) $formParams));
    }
}
