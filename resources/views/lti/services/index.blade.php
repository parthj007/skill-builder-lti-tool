@extends('layouts.app')

@section('title', 'LTI Services')

@section('content')
    <h1 style="margin-top:0;">LTI Services</h1>
    <p style="color:#4a5057;">
        A demo &amp; test bench for every LTI 1.3 service this tool speaks, plus the
        configuration needed to connect it to a platform like Katalyst.
    </p>

    <div class="card">
        <span class="badge {{ $badges['launch']['class'] }}">{{ $badges['launch']['label'] }}</span>
        @if ($launch)
            <p style="margin:10px 0 0;">
                Launched into <strong>{{ $launch['course_slug'] ?? 'the course catalog' }}</strong>
                at {{ $launch['launched_at'] }}.
                <a href="{{ route('lti.services.launch') }}">View launch details &rarr;</a>
            </p>
        @else
            <p style="margin:10px 0 0; color:#4a5057;">
                Launch this tool from Katalyst to unlock the live demos below. The
                configuration panel works either way.
            </p>
        @endif
    </div>

    <div class="card">
        <h2 style="margin:0 0 4px;">Configuration</h2>
        <p style="color:#4a5057; margin:0 0 12px;">
            This tool's endpoints for platform registration, and what this tool needs
            from a platform to connect &mdash; in both directions.
        </p>
        <a class="button" href="{{ route('lti.services.config') }}">Open configuration panel &rarr;</a>
    </div>

    @php
        $sections = [
            ['key' => 'launch', 'title' => 'Login & Resource Link Launch', 'desc' => 'OIDC login initiation and the core LTI launch message.', 'route' => 'lti.services.launch'],
            ['key' => 'deep_linking', 'title' => 'Deep Linking', 'desc' => 'Content-item selection: platform asks the tool to pick content.', 'route' => 'lti.services.deep-linking'],
            ['key' => 'roster', 'title' => 'Names & Role Provisioning (NRPS)', 'desc' => 'Fetch the course roster from the platform.', 'route' => 'lti.services.roster'],
            ['key' => 'grades', 'title' => 'Assignment & Grades (AGS)', 'desc' => 'List line items and send a test score back to the platform.', 'route' => 'lti.services.grades'],
            ['key' => 'groups', 'title' => 'Groups', 'desc' => 'Fetch course group sets and groups.', 'route' => 'lti.services.groups'],
            ['key' => 'tool_settings', 'title' => 'Tool Settings', 'desc' => 'Read and write arbitrary key/value settings on the platform.', 'route' => 'lti.services.tool-settings'],
            ['key' => 'keys', 'title' => 'Tool Keys / JWKS', 'desc' => "This tool's public JSON Web Key Set.", 'route' => 'lti.services.keys'],
        ];
    @endphp

    <div class="section-grid">
        @foreach ($sections as $section)
            <a href="{{ route($section['route']) }}">
                <div class="card" style="margin-bottom:0; height:100%;">
                    <span class="badge {{ $badges[$section['key']]['class'] }}">{{ $badges[$section['key']]['label'] }}</span>
                    <h3 style="margin:10px 0 4px;">{{ $section['title'] }}</h3>
                    <p style="color:#4a5057; margin:0; font-size:14px;">{{ $section['desc'] }}</p>
                </div>
            </a>
        @endforeach
    </div>
@endsection
