@extends('layouts.app')

@section('title', 'LTI Configuration')

@section('content')
    <p><a href="{{ route('lti.services.index') }}">&larr; LTI Services</a></p>
    <h1 style="margin-top:0;">LTI Configuration</h1>
    <p style="color:#4a5057;">What this tool needs to be registered in a platform, and what it needs from a platform to connect &mdash; both directions.</p>

    <div class="card">
        <h2 style="margin:0 0 12px;">This tool's endpoints</h2>
        <p class="muted" style="margin:0 0 12px;">Give these to whoever is registering this tool inside Katalyst (or any other LTI 1.3 platform).</p>
        <dl class="kv">
            <div><dt>OIDC Login Initiation URL</dt><dd><code>{{ $tool['login_url'] }}</code></dd></div>
            <div><dt>Target Link / Launch URL</dt><dd><code>{{ $tool['launch_url'] }}</code></dd></div>
            <div><dt>JWKS URL</dt><dd><code>{{ $tool['jwks_url'] }}</code></dd></div>
            <div><dt>Signature method</dt><dd><code>{{ $tool['signature_method'] }}</code></dd></div>
            <div><dt>Key ID (kid)</dt><dd><code>{{ $tool['key_id'] }}</code></dd></div>
            <div><dt>Auto-register deployment IDs</dt><dd>{{ $tool['auto_register_deployment_id'] ? 'Yes' : 'No' }}</dd></div>
        </dl>

        @if (empty($tool['required_scopes']))
            <div class="warning">
                <strong>No required scopes configured.</strong> <code>config('lti.lti13.required_scopes')</code>
                is empty, so access-token requests for the Grades, Roster and Groups
                services below will ask for no scopes at all &mdash; that's very likely
                why those live calls fail against a real platform. Uncomment the
                relevant scope URLs in <code>config/lti.php</code>.
            </div>
        @else
            <dl class="kv" style="margin-top:8px;">
                <div><dt>Required scopes</dt><dd>
                    @foreach ($tool['required_scopes'] as $scope)
                        <code style="display:block; margin-bottom:4px;">{{ $scope }}</code>
                    @endforeach
                </dd></div>
            </dl>
        @endif
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;">What this tool needs from a platform</h2>
        <p class="muted" style="margin:0 0 12px;">
            To connect a new platform, gather these values from it (mirrors
            <code>php artisan lti:add_platform_1.3 custom --client_id=... --deployment_id=...</code>).
        </p>
        <dl class="kv">
            <div><dt>Platform ID (issuer)</dt><dd>The platform's OIDC issuer URL.</dd></div>
            <div><dt>Client ID</dt><dd>Assigned by the platform when it registers this tool.</dd></div>
            <div><dt>Deployment ID</dt><dd>Assigned by the platform, identifies this specific deployment.</dd></div>
            <div><dt>Platform JWKS URL (jku)</dt><dd>Where the platform publishes its public keys.</dd></div>
            <div><dt>OIDC Authentication URL</dt><dd>The platform's login/authorization endpoint.</dd></div>
            <div><dt>Access Token URL</dt><dd>The platform's OAuth2 token endpoint, used for service calls.</dd></div>
            <div><dt>Signature method</dt><dd>Expected to be <code>RS256</code>.</dd></div>
            <div><dt>Authorization Server ID</dt><dd>Optional &mdash; defaults to the Access Token URL.</dd></div>
        </dl>
    </div>

    <div class="card">
        <h2 style="margin:0 0 12px;">Registered platforms</h2>
        @if ($platforms->isEmpty())
            <p class="muted">No platforms registered yet.</p>
        @else
            <div style="overflow-x:auto;">
                <table class="data">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Platform ID</th>
                            <th>Client ID</th>
                            <th>Deployment ID</th>
                            <th>JKU</th>
                            <th>Auth URL</th>
                            <th>Token URL</th>
                            <th>Signature</th>
                            <th>Status</th>
                            <th>Last access</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($platforms as $platform)
                            <tr>
                                <td>{{ $platform['name'] }}</td>
                                <td><code>{{ $platform['platform_id'] }}</code></td>
                                <td><code>{{ $platform['client_id'] }}</code></td>
                                <td><code>{{ $platform['deployment_id'] }}</code></td>
                                <td>{{ $platform['jku'] ?? '—' }}</td>
                                <td>{{ $platform['authentication_url'] ?? '—' }}</td>
                                <td>{{ $platform['access_token_url'] ?? '—' }}</td>
                                <td>{{ $platform['signature_method'] }}</td>
                                <td><span class="badge {{ $platform['enabled'] ? 'launched' : 'locked' }}">{{ $platform['enabled'] ? 'Enabled' : 'Disabled' }}</span></td>
                                <td>{{ $platform['last_access'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
