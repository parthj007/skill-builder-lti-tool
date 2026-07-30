<?php

declare(strict_types=1);

namespace App\Http\Controllers\Lti;

use App\Http\Controllers\Controller;
use ceLTIc\LTI\Context;
use ceLTIc\LTI\Enum\ServiceAction;
use ceLTIc\LTI\LineItem;
use ceLTIc\LTI\Outcome;
use ceLTIc\LTI\Platform;
use ceLTIc\LTI\ResourceLink;
use ceLTIc\LTI\UserResult;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use LonghornOpen\LaravelCelticLTI\DataConnector\DataConnectorProviderFactory;
use LonghornOpen\LaravelCelticLTI\LtiTool;
use LonghornOpen\LaravelCelticLTI\PlatformCreator;
use Throwable;

/**
 * Demonstrates and exercises each LTI 1.3 service supported by the tool, and
 * shows the mutual tool <-> platform configuration needed to connect them.
 * Deliberately public (no `auth` middleware): the configuration panel must be
 * viewable before any launch has ever happened.
 */
class LtiServiceController extends Controller
{
    public function index(): View
    {
        $launch = $this->activeLaunch();
        $link = $this->resourceLink();
        $context = $this->context();

        return view('lti.services.index', [
            'launch' => $launch,
            'badges' => [
                'launch' => $launch
                    ? ['class' => 'launched', 'label' => 'Active launch']
                    : ['class' => '', 'label' => 'No active launch'],
                'deep_linking' => match (true) {
                    (bool) session('lti_deep_link_last') => ['class' => 'launched', 'label' => 'Response sent'],
                    (bool) session('lti_deep_link') => ['class' => '', 'label' => 'Awaiting selection'],
                    default => ['class' => '', 'label' => 'Not tried yet'],
                },
                'roster' => $this->serviceBadge($link?->hasMembershipsService()),
                'grades' => $this->serviceBadge($link ? ($link->hasLineItemService() || $link->hasScoreService()) : null),
                'groups' => $this->serviceBadge($context?->hasGroupService()),
                'tool_settings' => $this->serviceBadge($link?->hasToolSettingsService()),
                'keys' => ['class' => 'launched', 'label' => 'Always available'],
            ],
        ]);
    }

    public function config(): View
    {
        $platforms = DB::table('lti2_consumer')
            ->select([
                'consumer_pk', 'name', 'consumer_name', 'platform_id', 'client_id',
                'deployment_id', 'signature_method', 'settings', 'enabled', 'last_access',
            ])
            ->orderBy('name')
            ->get()
            ->map(function (object $row): array {
                $settings = json_decode((string) $row->settings, true) ?: [];

                return [
                    'consumer_pk' => $row->consumer_pk,
                    'name' => $row->consumer_name ?: $row->name,
                    'platform_id' => $row->platform_id,
                    'client_id' => $row->client_id,
                    'deployment_id' => $row->deployment_id,
                    'jku' => $settings['_jku'] ?? null,
                    'authentication_url' => $settings['_authentication_request_url'] ?? null,
                    'access_token_url' => $settings['_oauth2_access_token_url'] ?? null,
                    'signature_method' => $row->signature_method,
                    'enabled' => (bool) $row->enabled,
                    'last_access' => $row->last_access,
                ];
            });

        return view('lti.services.config', [
            'tool' => [
                // In celtic the OIDC login-initiation URL and the launch/redirect URL
                // must be the same endpoint (celtic pins redirect_uri to the login-init
                // URL), so we advertise /lti/launch for both.
                'login_url' => route('lti.launch'),
                'launch_url' => route('lti.launch'),
                'redirect_uri' => route('lti.launch'),
                'deep_linking_url' => route('lti.deep-link'),
                'jwks_url' => route('lti.jwks'),
                'signature_method' => config('lti.lti13.signature_method'),
                'key_id' => config('lti.lti13.key_id'),
                'required_scopes' => config('lti.lti13.required_scopes', []),
                'auto_register_deployment_id' => config('lti.lti13.auto_register_deployment_id', false),
            ],
            'platforms' => $platforms,
        ]);
    }

    public function storePlatform(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'platform_id' => ['required', 'string'],
            'client_id' => ['required', 'string'],
            'deployment_id' => ['required', 'string'],
            'jku' => ['required', 'string'],
            'authentication_url' => ['required', 'string'],
            'access_token_url' => ['required', 'string'],
        ]);

        $dataConnector = DataConnectorProviderFactory::getDataConnectorProvider()->getDataConnector();

        try {
            PlatformCreator::createLTI1p3Platform(
                $dataConnector,
                $data['platform_id'],
                $data['deployment_id'],
                $data['client_id'],
                $data['jku'],
                null,
                'RS256',
                $data['authentication_url'],
                $data['access_token_url'],
                null
            );

            return redirect()->route('lti.services.config')->with('success', 'Platform successfully registered.');
        } catch (Throwable $e) {
            return redirect()->route('lti.services.config')->with('error', 'Error registering platform: ' . $e->getMessage());
        }
    }

    public function deletePlatform(int $id): RedirectResponse
    {
        try {
            $dataConnector = DataConnectorProviderFactory::getDataConnectorProvider()->getDataConnector();
            $platform = Platform::fromRecordId($id, $dataConnector);
            
            if ($platform) {
                $dataConnector->deletePlatform($platform);
            }
            
            return redirect()->route('lti.services.config')->with('success', 'Platform registration removed.');
        } catch (Throwable $e) {
            return redirect()->route('lti.services.config')->with('error', 'Error deleting platform: ' . $e->getMessage());
        }
    }

    public function launch(): View
    {
        return view('lti.services.launch', [
            'launch' => $this->activeLaunch(),
        ]);
    }

    public function deepLinking(): View
    {
        return view('lti.services.deep-linking', [
            'pending' => session('lti_deep_link'),
            'last' => session('lti_deep_link_last'),
        ]);
    }

    public function roster(): View
    {
        $link = $this->resourceLink();

        return view('lti.services.roster', [
            'launch' => $this->activeLaunch(),
            'available' => $link?->hasMembershipsService(),
            'members' => session('roster_result'),
        ]);
    }

    public function rosterFetch(): RedirectResponse
    {
        $link = $this->resourceLink();

        if (!$link || !$link->hasMembershipsService()) {
            return redirect()->route('lti.services.roster')
                ->with('error', 'This launch does not advertise the Names & Role Provisioning Service.');
        }

        try {
            $members = $link->getMemberships();

            if ($members === false) {
                return redirect()->route('lti.services.roster')
                    ->with('error', 'Roster request failed'.$this->requestDetail($link->lastServiceRequest).'.');
            }

            $rows = collect($members)->map(fn (UserResult $member): array => [
                'fullname' => $member->fullname,
                'email' => $member->email,
                'roles' => implode(', ', $member->roles),
                'lti_user_id' => $member->ltiUserId,
            ])->all();

            return redirect()->route('lti.services.roster')->with('roster_result', $rows);
        } catch (Throwable $e) {
            return redirect()->route('lti.services.roster')->with('error', $e->getMessage());
        }
    }

    public function grades(): View
    {
        $link = $this->resourceLink();

        return view('lti.services.grades', [
            'launch' => $this->activeLaunch(),
            'lineItemsAvailable' => $link?->hasLineItemService(),
            'scoreAvailable' => $link?->hasScoreService(),
            'lineItems' => session('lineitems_result'),
        ]);
    }

    public function gradesLineItems(): RedirectResponse
    {
        $link = $this->resourceLink();

        if (!$link || !$link->hasLineItemService()) {
            return redirect()->route('lti.services.grades')
                ->with('error', 'This launch does not advertise the AGS Line Item service.');
        }

        try {
            $lineItems = $link->getLineItems();

            if ($lineItems === false) {
                return redirect()->route('lti.services.grades')
                    ->with('error', 'Line item request failed'.$this->requestDetail($link->lastServiceRequest).'.');
            }

            $rows = collect($lineItems)->map(fn (LineItem $item): array => [
                'label' => $item->label,
                'points_possible' => $item->pointsPossible,
                'resource_id' => $item->resourceId,
                'tag' => $item->tag,
                'endpoint' => $item->endpoint,
            ])->all();

            return redirect()->route('lti.services.grades')->with('lineitems_result', $rows);
        } catch (Throwable $e) {
            return redirect()->route('lti.services.grades')->with('error', $e->getMessage());
        }
    }

    public function gradesScore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'score_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $link = $this->resourceLink();
        $user = $this->userResult();

        if (!$link || !$user || !$link->hasScoreService()) {
            return redirect()->route('lti.services.grades')
                ->with('error', 'This launch does not advertise the AGS Score service.');
        }

        try {
            $outcome = new Outcome((float) $data['score_percent'] / 100, 1.0, 'Completed', 'FullyGraded');
            $outcome->comment = $data['comment'] ?? '';

            if (!$link->doOutcomesService(ServiceAction::Write, $outcome, $user)) {
                return redirect()->route('lti.services.grades')
                    ->with('error', 'Score submission failed'.$this->requestDetail($link->lastServiceRequest).'.');
            }

            return redirect()->route('lti.services.grades')
                ->with('success', "Sent a test score of {$data['score_percent']}%.");
        } catch (Throwable $e) {
            return redirect()->route('lti.services.grades')->with('error', $e->getMessage());
        }
    }

    public function groups(): View
    {
        $context = $this->context();

        return view('lti.services.groups', [
            'launch' => $this->activeLaunch(),
            'context' => $context,
            'available' => $context?->hasGroupService(),
            'groupSets' => session('groups_result_sets'),
            'groups' => session('groups_result_groups'),
        ]);
    }

    public function groupsFetch(): RedirectResponse
    {
        $context = $this->context();

        if (!$context || !$context->hasGroupService()) {
            return redirect()->route('lti.services.groups')
                ->with('error', 'This launch does not advertise the Course Groups service.');
        }

        try {
            if (!$context->getGroups()) {
                return redirect()->route('lti.services.groups')
                    ->with('error', 'Groups request failed'.$this->requestDetail($context->lastServiceRequest).'.');
            }

            return redirect()->route('lti.services.groups')
                ->with('groups_result_sets', $context->groupSets ?? [])
                ->with('groups_result_groups', $context->groups ?? []);
        } catch (Throwable $e) {
            return redirect()->route('lti.services.groups')->with('error', $e->getMessage());
        }
    }

    public function toolSettings(): View
    {
        $link = $this->resourceLink();

        return view('lti.services.tool-settings', [
            'launch' => $this->activeLaunch(),
            'available' => $link?->hasToolSettingsService(),
            'settingsResult' => session('tool_settings_result'),
        ]);
    }

    public function toolSettingsFetch(): RedirectResponse
    {
        $link = $this->resourceLink();

        if (!$link || !$link->hasToolSettingsService()) {
            return redirect()->route('lti.services.tool-settings')
                ->with('error', 'This launch does not advertise the Tool Settings service.');
        }

        try {
            $settings = $link->getToolSettings();

            if ($settings === false) {
                return redirect()->route('lti.services.tool-settings')
                    ->with('error', 'Tool settings request failed'.$this->requestDetail($link->lastServiceRequest).'.');
            }

            return redirect()->route('lti.services.tool-settings')
                ->with('tool_settings_result', json_encode($settings, JSON_PRETTY_PRINT));
        } catch (Throwable $e) {
            return redirect()->route('lti.services.tool-settings')->with('error', $e->getMessage());
        }
    }

    public function toolSettingsSave(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'settings_json' => ['required', 'string'],
        ]);

        $settings = json_decode($data['settings_json'], true);

        if (!is_array($settings)) {
            return redirect()->route('lti.services.tool-settings')
                ->with('error', 'Settings must be valid JSON representing an object.');
        }

        $link = $this->resourceLink();

        if (!$link || !$link->hasToolSettingsService()) {
            return redirect()->route('lti.services.tool-settings')
                ->with('error', 'This launch does not advertise the Tool Settings service.');
        }

        try {
            if (!$link->setToolSettings($settings)) {
                return redirect()->route('lti.services.tool-settings')
                    ->with('error', 'Saving settings failed'.$this->requestDetail($link->lastServiceRequest).'.');
            }

            return redirect()->route('lti.services.tool-settings')->with('success', 'Tool settings saved.');
        } catch (Throwable $e) {
            return redirect()->route('lti.services.tool-settings')->with('error', $e->getMessage());
        }
    }

    public function keys(): View
    {
        return view('lti.services.keys', [
            'signature_method' => config('lti.lti13.signature_method'),
            'key_id' => config('lti.lti13.key_id'),
            'jwks' => LtiTool::getLtiTool()->getJWKS(),
            'jwks_url' => route('lti.jwks'),
        ]);
    }

    private function serviceBadge(?bool $available): array
    {
        if ($available === null) {
            return ['class' => '', 'label' => 'Launch first'];
        }

        return $available
            ? ['class' => 'launched', 'label' => 'Available']
            : ['class' => 'locked', 'label' => 'Not granted by platform'];
    }

    private function requestDetail(mixed $http): string
    {
        return $http ? " (HTTP {$http->status}: {$http->error})" : '';
    }

    private function activeLaunch(): ?array
    {
        $launch = session('lti_launch');

        return is_array($launch) ? $launch : null;
    }

    private function resourceLink(): ?ResourceLink
    {
        $id = $this->activeLaunch()['resource_link_id'] ?? null;

        if (!$id || !DB::table('lti2_resource_link')->where('resource_link_pk', $id)->exists()) {
            return null;
        }

        return LtiTool::getLtiTool()->getResourceLinkById($id);
    }

    private function context(): ?Context
    {
        $id = $this->activeLaunch()['context_id'] ?? null;

        if (!$id || !DB::table('lti2_context')->where('context_pk', $id)->exists()) {
            return null;
        }

        return LtiTool::getLtiTool()->getContextById($id);
    }

    private function userResult(): ?UserResult
    {
        $id = $this->activeLaunch()['user_result_id'] ?? null;

        if (!$id || !DB::table('lti2_user_result')->where('user_result_pk', $id)->exists()) {
            return null;
        }

        return LtiTool::getLtiTool()->getUserResultById($id);
    }
}
