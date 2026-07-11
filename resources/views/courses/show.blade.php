@extends('layouts.app')

@section('title', $course->title)

@section('content')
    <p><a href="{{ route('courses.index') }}" style="color:#4a5057; text-decoration:none;">&larr; Back to catalog</a></p>

    <div class="card">
        <span class="badge {{ $isLaunched ? 'launched' : 'locked' }}">
            {{ $isLaunched ? 'Launched via LTI' : 'Not launched' }}
        </span>
        <h1 style="margin:8px 0 4px;">{{ $course->title }}</h1>
        <p style="color:#4a5057;">{{ $course->description }}</p>
        <p style="color:#8a8f96; font-size:13px;">{{ $course->category }} &middot; {{ $course->duration_minutes }} minutes</p>

        @if ($isLaunched)
            <hr style="border:none; border-top:1px solid #e2e5e9; margin:20px 0;">
            <p style="font-size:14px; color:#4a5057;">
                Launched by <strong>{{ auth()->user()->name }}</strong>
                (sub: <code>{{ auth()->user()->lti_user_identifier }}</code>, deployment: <code>{{ $launch['deployment_id'] }}</code>)
            </p>

            @if ($completion?->completed_at)
                <p class="badge launched">Completed {{ $completion->completed_at->diffForHumans() }}</p>
            @else
                <form method="POST" action="{{ route('courses.complete', $course) }}">
                    @csrf
                    <button type="submit" class="button">Mark Course Complete</button>
                </form>
            @endif
        @else
            <hr style="border:none; border-top:1px solid #e2e5e9; margin:20px 0;">
            <p style="font-size:14px; color:#b3261e;">
                This course's content is locked. Launch it from Katalyst via LTI to access it.
            </p>
        @endif
    </div>
@endsection
