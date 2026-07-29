@extends('layouts.app')

@section('title', 'Login & Launch')

@section('content')
    <p><a href="{{ route('lti.services.index') }}">&larr; LTI Services</a></p>
    <h1 style="margin-top:0;">Login & Resource Link Launch</h1>
    <p style="color:#4a5057;">
        The OIDC login-initiation step (<code>lti/login</code>) and the LTI Resource
        Link launch message it hands off to (<code>lti/launch</code>). This shows what
        the last launch actually carried.
    </p>

    @if (!$launch)
        <div class="card">
            <span class="badge">No active launch</span>
            <p style="margin:10px 0 0; color:#4a5057;">
                Launch this tool from Katalyst (or your platform of choice) to see live
                claims here.
            </p>
        </div>
    @else
        @php $claims = $launch['claims'] ?? []; @endphp
        <div class="card">
            <span class="badge launched">Active launch</span>
            <dl class="kv" style="margin-top:12px;">
                <div><dt>Platform</dt><dd>{{ $claims['platform_name'] ?? '—' }}</dd></div>
                <div><dt>Platform issuer</dt><dd><code>{{ $claims['platform_issuer'] ?? '—' }}</code></dd></div>
                <div><dt>Platform client ID</dt><dd><code>{{ $claims['platform_client_id'] ?? '—' }}</code></dd></div>
                <div><dt>Deployment ID</dt><dd><code>{{ $launch['deployment_id'] ?? '—' }}</code></dd></div>
                <div><dt>LTI version</dt><dd>{{ $claims['lti_version'] ?? '—' }}</dd></div>
                <div><dt>Context title</dt><dd>{{ $claims['context_title'] ?? '—' }}</dd></div>
                <div><dt>Resource link title</dt><dd>{{ $claims['resource_link_title'] ?? '—' }}</dd></div>
                <div><dt>User</dt><dd>{{ $claims['user_fullname'] ?? '—' }} ({{ $claims['user_email'] ?? 'no email' }})</dd></div>
                <div><dt>Roles</dt><dd>{{ implode(', ', $claims['user_roles'] ?? []) ?: '—' }}</dd></div>
                <div><dt>Launched at</dt><dd>{{ $launch['launched_at'] ?? '—' }}</dd></div>
            </dl>
        </div>

        <div class="card">
            <h3 style="margin:0 0 8px;">Raw session data</h3>
            <pre class="dump">{{ json_encode($launch, JSON_PRETTY_PRINT) }}</pre>
        </div>
    @endif

    <div class="card" style="background-color: #f8f9fa; border-left: 4px solid #0052cc;">
        <h3 style="margin-top:0; color:#0052cc;">Testing Guide: Login & Launch</h3>
        <p style="margin-bottom: 8px;"><strong>How to test:</strong></p>
        <ul style="margin-top: 0; padding-left: 20px; color:#4a5057; font-size: 14px;">
            <li>In your LTI Platform (e.g. Katalyst, Canvas), add a basic LTI 1.3 External Tool link to a course or module.</li>
            <li>Click the link as a Learner or Instructor.</li>
            <li>The platform will send an OIDC login initiation, then redirect to the tool's launch endpoint.</li>
        </ul>
        <p style="margin-bottom: 8px;"><strong>Expected Output:</strong></p>
        <ul style="margin-top: 0; padding-left: 20px; color:#4a5057; font-size: 14px;">
            <li>The tool will establish an active session.</li>
            <li>This page will change from "No active launch" to "Active launch".</li>
            <li>You will see the user's name, role, course context, and the full LTI JWT claims payload displayed above.</li>
        </ul>
    </div>
@endsection
