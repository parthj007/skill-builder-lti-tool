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
@endsection
