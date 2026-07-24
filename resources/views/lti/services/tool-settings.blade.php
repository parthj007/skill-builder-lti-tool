@extends('layouts.app')

@section('title', 'Tool Settings')

@section('content')
    <p><a href="{{ route('lti.services.index') }}">&larr; LTI Services</a></p>
    <h1 style="margin-top:0;">Tool Settings Service</h1>
    <p style="color:#4a5057;">Read and write arbitrary key/value settings the platform stores on this tool's behalf, scoped to the resource link.</p>

    @if (!$launch)
        <div class="card">
            <span class="badge">Launch first</span>
            <p style="margin:10px 0 0; color:#4a5057;">Launch this tool from a platform to try the tool settings service.</p>
        </div>
    @elseif (!$available)
        <div class="card">
            <span class="badge locked">Not granted by platform</span>
            <p style="margin:10px 0 0; color:#4a5057;">This launch did not advertise a tool-settings URL.</p>
        </div>
    @else
        <div class="card">
            <h2 style="margin:0 0 8px;">Get current settings</h2>
            <span class="badge launched">Available</span>
            <form method="POST" action="{{ route('lti.services.tool-settings.fetch') }}" class="inline-form">
                @csrf
                <button type="submit" class="button">Fetch settings</button>
            </form>

            @if ($settingsResult)
                <pre class="dump" style="margin-top:12px;">{{ $settingsResult }}</pre>
            @endif
        </div>

        <div class="card">
            <h2 style="margin:0 0 8px;">Save settings</h2>
            <form method="POST" action="{{ route('lti.services.tool-settings.save') }}">
                @csrf
                <textarea name="settings_json" class="settings-input">{"demo_setting": "hello from playground"}</textarea>
                <button type="submit" class="button" style="margin-top:10px;">Save settings</button>
            </form>
        </div>
    @endif
@endsection
