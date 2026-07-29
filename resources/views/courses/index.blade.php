@extends('layouts.app')

@section('title', 'Courses')

@section('content')
    <h1 style="margin-top:0;">Course Catalog</h1>
    <p style="color:#4a5057;">This catalog is owned by the tool, independent of Katalyst — exactly like AWS Skill Builder owns its own catalog. Launch a course from Katalyst to unlock it here.</p>

    @guest
        <div class="warning" style="margin-bottom: 24px; padding: 16px; font-size: 14px;">
            <strong>🔒 LTI Launch Required</strong><br>
            You are viewing the course catalog in preview mode. To enroll in and complete these courses, you must access them through your Learning Management System (LMS) platform via an LTI 1.3 launch. 
            <br><a href="{{ route('lti.services.config') }}" style="color: #8a6100; font-weight: 600; text-decoration: underline;">Learn how to setup a platform integration</a>.
        </div>
    @endguest

    <div class="course-list">
        @foreach ($courses as $course)
            <a href="{{ auth()->check() ? route('courses.show', $course) : '#' }}" {!! auth()->guest() ? 'onclick="alert(\'Please launch this tool from your LTI Platform to access course content.\'); return false;"' : '' !!}>
                <div class="card">
                    <span class="badge">{{ $course->category }}</span>
                    <h2 style="margin:8px 0 4px;">{{ $course->title }}</h2>
                    <p style="color:#4a5057; margin:0;">{{ $course->description }}</p>
                    <p style="color:#8a8f96; font-size:13px; margin:8px 0 0;">{{ $course->duration_minutes }} minutes</p>
                </div>
            </a>
        @endforeach
    </div>
@endsection
