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
@endsection
