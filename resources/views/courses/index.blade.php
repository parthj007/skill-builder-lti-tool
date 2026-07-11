@extends('layouts.app')

@section('title', 'Courses')

@section('content')
    <h1 style="margin-top:0;">Course Catalog</h1>
    <p style="color:#4a5057;">This catalog is owned by the tool, independent of Katalyst — exactly like AWS Skill Builder owns its own catalog. Launch a course from Katalyst to unlock it here.</p>

    <div class="course-list">
        @foreach ($courses as $course)
            <a href="{{ route('courses.show', $course) }}">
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
