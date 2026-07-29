@extends('layouts.app')

@section('title', 'Names & Role Provisioning')

@section('content')
    <p><a href="{{ route('lti.services.index') }}">&larr; LTI Services</a></p>
    <h1 style="margin-top:0;">Names & Role Provisioning Service (NRPS)</h1>
    <p style="color:#4a5057;">Fetches the course roster from the platform for the currently active launch.</p>

    @if (!$launch)
        <div class="card">
            <span class="badge">Launch first</span>
            <p style="margin:10px 0 0; color:#4a5057;">Launch this tool from a platform to try the roster fetch.</p>
        </div>
    @elseif (!$available)
        <div class="card">
            <span class="badge locked">Not granted by platform</span>
            <p style="margin:10px 0 0; color:#4a5057;">
                This launch's ID token carried no membership-service claim &mdash; the
                platform either doesn't support NRPS or didn't grant it for this
                deployment.
            </p>
        </div>
    @else
        <div class="card">
            <span class="badge launched">Available</span>
            <form method="POST" action="{{ route('lti.services.roster.fetch') }}" class="inline-form">
                @csrf
                <button type="submit" class="button">Fetch roster</button>
            </form>
        </div>

        @if ($members)
            <div class="card">
                <div style="overflow-x:auto;">
                    <table class="data">
                        <thead>
                            <tr><th>Full name</th><th>Email</th><th>Roles</th><th>LTI User ID</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($members as $member)
                                <tr>
                                    <td>{{ $member['fullname'] }}</td>
                                    <td>{{ $member['email'] }}</td>
                                    <td>{{ $member['roles'] }}</td>
                                    <td><code>{{ $member['lti_user_id'] }}</code></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endif

    <div class="card" style="background-color: #f8f9fa; border-left: 4px solid #0052cc;">
        <h3 style="margin-top:0; color:#0052cc;">Testing Guide: Course Roster (NRPS)</h3>
        <p style="margin-bottom: 8px;"><strong>How to test:</strong></p>
        <ul style="margin-top: 0; padding-left: 20px; color:#4a5057; font-size: 14px;">
            <li>First, complete a basic LTI Launch from your platform (so this tool has an active session and knows which course context you are in).</li>
            <li>Ensure the tool has been granted the `https://purl.imsglobal.org/spec/lti-nrps/scope/contextmembership.readonly` scope in the LTI configuration (Step 1).</li>
            <li>Return to this page and click the "Fetch roster" button.</li>
        </ul>
        <p style="margin-bottom: 8px;"><strong>Expected Output:</strong></p>
        <ul style="margin-top: 0; padding-left: 20px; color:#4a5057; font-size: 14px;">
            <li>The tool makes a server-to-server API call to the platform using its OAuth2 access token.</li>
            <li>A table will populate below showing the full list of enrolled students, instructors, and their email addresses and roles for the course you launched from.</li>
        </ul>
    </div>
@endsection
