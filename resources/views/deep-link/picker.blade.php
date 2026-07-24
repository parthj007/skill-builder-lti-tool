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
