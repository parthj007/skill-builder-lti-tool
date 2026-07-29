@extends('layouts.app')

@section('title', 'Assignment & Grades')

@section('content')
    <p><a href="{{ route('lti.services.index') }}">&larr; LTI Services</a></p>
    <h1 style="margin-top:0;">Assignment & Grades Service (AGS)</h1>
    <p style="color:#4a5057;">Line items and score passback are separate scopes &mdash; a platform can grant one without the other.</p>

    @if (!$launch)
        <div class="card">
            <span class="badge">Launch first</span>
            <p style="margin:10px 0 0; color:#4a5057;">Launch this tool from a platform to try line items or score passback.</p>
        </div>
    @else
        <div class="card">
            <h2 style="margin:0 0 8px;">Line items</h2>
            @if (!$lineItemsAvailable)
                <span class="badge locked">Not granted by platform</span>
                <p style="margin:10px 0 0; color:#4a5057;">This launch did not advertise a line-item URL.</p>
            @else
                <span class="badge launched">Available</span>
                <form method="POST" action="{{ route('lti.services.grades.line-items') }}" class="inline-form">
                    @csrf
                    <button type="submit" class="button">Fetch line items</button>
                </form>

                @if ($lineItems)
                    <div style="overflow-x:auto; margin-top:12px;">
                        <table class="data">
                            <thead>
                                <tr><th>Label</th><th>Points possible</th><th>Resource ID</th><th>Tag</th><th>Endpoint</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($lineItems as $item)
                                    <tr>
                                        <td>{{ $item['label'] }}</td>
                                        <td>{{ $item['points_possible'] }}</td>
                                        <td>{{ $item['resource_id'] ?? '—' }}</td>
                                        <td>{{ $item['tag'] ?? '—' }}</td>
                                        <td style="word-break:break-all;">{{ $item['endpoint'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @endif
        </div>

        <div class="card">
            <h2 style="margin:0 0 8px;">Send a test score</h2>
            @if (!$scoreAvailable)
                <span class="badge locked">Not granted by platform</span>
                <p style="margin:10px 0 0; color:#4a5057;">This launch did not advertise the AGS Score service.</p>
            @else
                <span class="badge launched">Available</span>
                <form method="POST" action="{{ route('lti.services.grades.score') }}" class="inline-form">
                    @csrf
                    <label for="score_percent" class="muted">Score (%)</label>
                    <input type="number" id="score_percent" name="score_percent" min="0" max="100" step="1" value="100" required>
                    <input type="text" name="comment" placeholder="Optional comment" style="flex:1; min-width:180px;">
                    <button type="submit" class="button">Send test score</button>
                </form>
                <p class="muted" style="margin-top:8px;">
                    Sends a stateless protocol test &mdash; this does not affect course
                    completion tracking.
                </p>
            @endif
        </div>
    @endif

    <div class="card" style="background-color: #f8f9fa; border-left: 4px solid #0052cc;">
        <h3 style="margin-top:0; color:#0052cc;">Testing Guide: Assignment & Grades (AGS)</h3>
        <p style="margin-bottom: 8px;"><strong>How to test:</strong></p>
        <ul style="margin-top: 0; padding-left: 20px; color:#4a5057; font-size: 14px;">
            <li>First, complete a basic LTI Launch from your platform. Ensure the tool is configured with AGS scopes (e.g., `https://purl.imsglobal.org/spec/lti-ags/scope/lineitem`, `https://purl.imsglobal.org/spec/lti-ags/scope/score`).</li>
            <li>For <strong>Line items</strong>: Click "Fetch line items" above.</li>
            <li>For <strong>Score</strong>: Enter a test score and optional comment, then click "Send test score".</li>
        </ul>
        <p style="margin-bottom: 8px;"><strong>Expected Output:</strong></p>
        <ul style="margin-top: 0; padding-left: 20px; color:#4a5057; font-size: 14px;">
            <li><strong>Line items</strong>: A table will display the assignments/gradebook columns associated with this tool link in the platform.</li>
            <li><strong>Score</strong>: A success message indicates the score was accepted by the platform. You can log into your platform's gradebook as an instructor to verify the score appears for the user who performed the launch.</li>
        </ul>
    </div>
@endsection
