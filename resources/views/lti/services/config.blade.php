@extends('layouts.app')

@section('title', 'LTI Configuration')

@section('content')
    <p><a href="{{ route('lti.services.index') }}">&larr; LTI Services</a></p>
    <h1 style="margin-top:0;">LTI Configuration</h1>
    <p style="color:#4a5057;">What this tool needs to be registered in a platform, and what it needs from a platform to connect &mdash; both directions.</p>

    <div class="card">
        <h2 style="margin:0 0 12px;">Step 1: Tool Endpoints (Copy to Platform)</h2>
        <p class="muted" style="margin:0 0 12px;">Give these to whoever is registering this tool inside Katalyst (or any other LTI 1.3 platform).</p>
        <dl class="kv">
            <div><dt>OIDC Login Initiation URL</dt><dd><code>{{ $tool['login_url'] }}</code></dd></div>
            <div><dt>Target Link / Launch URL</dt><dd><code>{{ $tool['launch_url'] }}</code></dd></div>
            <div><dt>Redirect URI</dt><dd><code>{{ $tool['redirect_uri'] }}</code></dd></div>
            <div><dt>Deep Linking URL</dt><dd><code>{{ $tool['deep_linking_url'] }}</code></dd></div>
            <div><dt>JWKS URL</dt><dd><code>{{ $tool['jwks_url'] }}</code></dd></div>
            <div><dt>Signature method</dt><dd><code>{{ $tool['signature_method'] }}</code></dd></div>
            <div><dt>Key ID (kid)</dt><dd><code>{{ $tool['key_id'] }}</code></dd></div>
            <div><dt>Client ID</dt><dd><code>10000000000123</code></dd></div>
            <div><dt>Deployment ID</dt><dd><code>1:deployment</code></dd></div>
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
        <h2 style="margin:0 0 12px;">Step 2: Register Platform Here</h2>
        <p class="muted" style="margin:0 0 12px;">
            To connect a new platform, gather the Client ID, Deployment ID, and platform endpoints from it.
        </p>
        
        <form method="POST" action="{{ route('lti.services.platforms.store') }}">
            @csrf
            
            <div style="display: flex; gap: 16px; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 250px; margin-bottom: 12px;">
                    <label style="display:block; font-weight:600; margin-bottom:4px;">Client ID</label>
                    <input type="text" name="client_id" required style="width:100%; padding:8px; border-radius:6px; border:1px solid #c7cbd1;" placeholder="10000000000123">
                </div>
                <div style="flex: 1; min-width: 250px; margin-bottom: 12px;">
                    <label style="display:block; font-weight:600; margin-bottom:4px;">Deployment ID</label>
                    <input type="text" name="deployment_id" required style="width:100%; padding:8px; border-radius:6px; border:1px solid #c7cbd1;" placeholder="1:deployment">
                </div>
            </div>

            <div style="padding-top: 12px; border-top: 1px solid #eef1f4;">
                <div style="margin-bottom: 12px;">
                    <label style="display:block; font-weight:600; margin-bottom:4px;">Platform ID (Issuer URL)</label>
                    <input type="text" name="platform_id" required style="width:100%; padding:8px; border-radius:6px; border:1px solid #c7cbd1;" placeholder="https://b2c.local">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display:block; font-weight:600; margin-bottom:4px;">Platform JWKS URL (jku)</label>
                    <input type="text" name="jku" required style="width:100%; padding:8px; border-radius:6px; border:1px solid #c7cbd1;" placeholder="https://b2c.local/.well-known/jwks.json">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display:block; font-weight:600; margin-bottom:4px;">OIDC Authentication URL</label>
                    <input type="text" name="authentication_url" required style="width:100%; padding:8px; border-radius:6px; border:1px solid #c7cbd1;" placeholder="https://b2c.local/oauth/authorize">
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display:block; font-weight:600; margin-bottom:4px;">Access Token URL</label>
                    <input type="text" name="access_token_url" required style="width:100%; padding:8px; border-radius:6px; border:1px solid #c7cbd1;" placeholder="https://b2c.local/oauth/token">
                </div>
            </div>

            <button type="submit" class="button" style="margin-top:12px;">Register Platform</button>
        </form>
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
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($platforms as $platform)
                            <tr>
                                <td>{{ $platform['name'] }}</td>
                                <td><code>{{ $platform['platform_id'] }}</code></td>
                                <td><code>{{ $platform['client_id'] }}</code></td>
                                <td><code>{{ $platform['deployment_id'] }}</code></td>
                                <td><span class="badge {{ $platform['enabled'] ? 'launched' : 'locked' }}">{{ $platform['enabled'] ? 'Enabled' : 'Disabled' }}</span></td>
                                <td>
                                    <form method="POST" action="{{ route('lti.services.platforms.delete', ['id' => $platform['consumer_pk'] ?? 0]) }}" onsubmit="return confirm('Remove this platform?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button secondary" style="padding: 4px 8px; font-size:11px; border-color:#b3261e; color:#b3261e;">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

@endsection
