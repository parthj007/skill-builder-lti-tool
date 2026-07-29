@extends('layouts.app')

@section('title', 'Select courses')

@section('content')
    <div class="card">
        <h1 style="margin:8px 0 4px;">Select courses for Katalyst</h1>
        <p style="color:#4a5057;">
            Katalyst asked this tool to pick content (LTI Deep Linking).
            Choose the {{ $acceptMultiple ? 'courses' : 'course' }} to send back.
        </p>

        <form method="POST" action="{{ route('lti.deep-link.respond') }}">
            @csrf

            <div style="margin-bottom: 24px; padding: 16px; border: 1px solid #e2e5e9; border-radius: 8px; background: #f9f9f9;">
                <h3 style="margin-top:0; font-size:15px;">Custom Parameters (Optional)</h3>
                <p style="color:#4a5057; font-size:13px; margin-bottom:12px;">Test passing custom parameters back to the platform via the deep link response.</p>
                <div style="display: flex; gap: 16px;">
                    <div style="flex:1;">
                        <label style="display:block; font-weight:600; font-size:13px; margin-bottom:4px;">Provider ID</label>
                        <input type="text" name="custom_provider_id" style="width:100%; padding:6px; border-radius:4px; border:1px solid #c7cbd1;" placeholder="e.g. prov-123">
                    </div>
                    <div style="flex:1;">
                        <label style="display:block; font-weight:600; font-size:13px; margin-bottom:4px;">Course ID (Override)</label>
                        <input type="text" name="custom_course_id" style="width:100%; padding:6px; border-radius:4px; border:1px solid #c7cbd1;" placeholder="e.g. course-abc">
                    </div>
                </div>
            </div>

            @foreach ($courses as $course)
                <label style="display:block; padding:10px 12px; border:1px solid #e2e5e9; border-radius:8px; margin:8px 0; cursor:pointer;">
                    <input
                        type="{{ $acceptMultiple ? 'checkbox' : 'radio' }}"
                        name="courses[]"
                        value="{{ $course->slug }}"
                        style="margin-right:8px;"
                    >
                    <strong>{{ $course->title }}</strong>
                    <span style="color:#8a8f96; font-size:13px;"> &middot; {{ $course->category }} &middot; {{ $course->duration_minutes }} min</span>
                </label>
            @endforeach

            <button type="submit" class="button" style="margin-top:12px;">Send selection to Katalyst</button>
        </form>
    </div>
@endsection
