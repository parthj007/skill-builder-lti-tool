@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
    <div class="card" style="max-width: 560px; margin: 48px auto; text-align: center;">
        <span class="badge locked">Access restricted</span>
        <h1 style="margin: 12px 0 8px;">Sign in via Katalyst</h1>
        <p style="color: #4a5057;">
            This is an LTI 1.3 tool — it has no login form of its own, just like
            AWS Skill Builder's LMS integration. Accounts are provisioned
            automatically the first time you launch a course from Katalyst.
        </p>
        <p style="color: #4a5057; font-size: 14px;">
            Go to Katalyst, sign in there, and launch a course. You will land
            back here with an authenticated session.
        </p>
        <p style="margin-top: 24px; display: flex; gap: 12px; justify-content: center;">
            <a class="button" href="http://b2c.local">Open Katalyst</a>
            <a class="button secondary" href="{{ route('lti.services.config') }}">LTI Configuration Setup</a>
        </p>
    </div>
@endsection
