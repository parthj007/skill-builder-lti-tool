@extends('layouts.app')

@section('title', 'Deep Linking')

@section('content')
    <p><a href="{{ route('lti.services.index') }}">&larr; LTI Services</a></p>
    <h1 style="margin-top:0;">Deep Linking</h1>
    <p style="color:#4a5057;">
        A platform launches this tool with a content-item message asking it to pick
        content; the tool responds with a signed <code>LtiDeepLinkingResponse</code> JWT
        pointing back at the courses selected.
    </p>

    @if ($pending)
        <div class="card">
            <span class="badge">Awaiting selection</span>
            <p style="margin:10px 0;">A platform is waiting for a content selection.</p>
            <a class="button" href="{{ route('lti.deep-link') }}">Open the course picker &rarr;</a>
        </div>
    @elseif ($last)
        <div class="card">
            <span class="badge launched">Response sent</span>
            <p style="margin:10px 0 0;">
                Sent <strong>{{ count($last['courses']) }}</strong> course(s) back to
                <code>{{ $last['return_url'] }}</code> at {{ $last['submitted_at'] }}.
            </p>
            <ul style="margin:8px 0 0; color:#4a5057;">
                @foreach ($last['courses'] as $title)
                    <li>{{ $title }}</li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="card">
            <span class="badge">Not tried yet</span>
            <p style="margin:10px 0 0; color:#4a5057;">
                Trigger a deep-linking placement of this tool from Katalyst to try this
                flow &mdash; it starts the same way as a regular launch
                (<code>lti/launch</code>), but with a content-item message type.
            </p>
        </div>
    @endif

    <div class="card" style="background-color: #f8f9fa; border-left: 4px solid #0052cc;">
        <h3 style="margin-top:0; color:#0052cc;">Testing Guide: Deep Linking</h3>
        <p style="margin-bottom: 8px;"><strong>How to test:</strong></p>
        <ul style="margin-top: 0; padding-left: 20px; color:#4a5057; font-size: 14px;">
            <li>In your LTI Platform, look for an option to "Add Content", "Import from Tool", or "Deep Link" when building a course module.</li>
            <li>Select this tool. The platform will send an <code>LtiDeepLinkingRequest</code> to the tool.</li>
            <li>The tool will display the Course Picker UI where you can optionally set a custom Provider ID or Course ID.</li>
            <li>Select a course and click "Send selection".</li>
        </ul>
        <p style="margin-bottom: 8px;"><strong>Expected Output:</strong></p>
        <ul style="margin-top: 0; padding-left: 20px; color:#4a5057; font-size: 14px;">
            <li>The tool redirects you back to the platform.</li>
            <li>The platform should now display a new link to the specific course you selected.</li>
            <li>This page will change to "Response sent", showing the JWT payload details returned to the platform.</li>
        </ul>
    </div>
@endsection
