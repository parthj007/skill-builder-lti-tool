@extends('layouts.app')

@section('title', 'Groups')

@section('content')
    <p><a href="{{ route('lti.services.index') }}">&larr; LTI Services</a></p>
    <h1 style="margin-top:0;">Groups Service</h1>
    <p style="color:#4a5057;">Fetches course group sets and groups for the launch's context.</p>

    @if (!$launch)
        <div class="card">
            <span class="badge">Launch first</span>
            <p style="margin:10px 0 0; color:#4a5057;">Launch this tool from a platform to try the groups fetch.</p>
        </div>
    @elseif (!$context)
        <div class="card">
            <span class="badge locked">No course context</span>
            <p style="margin:10px 0 0; color:#4a5057;">
                This launch didn't include a course context (e.g. a resource-link-only
                placement) &mdash; the Groups service is scoped to a context.
            </p>
        </div>
    @elseif (!$available)
        <div class="card">
            <span class="badge locked">Not granted by platform</span>
            <p style="margin:10px 0 0; color:#4a5057;">This context carried no course-groups URL.</p>
        </div>
    @else
        <div class="card">
            <span class="badge launched">Available</span>
            <form method="POST" action="{{ route('lti.services.groups.fetch') }}" class="inline-form">
                @csrf
                <button type="submit" class="button">Fetch groups</button>
            </form>
        </div>

        @if ($groupSets || $groups)
            <div class="card">
                <h3 style="margin:0 0 8px;">Group sets</h3>
                @if (empty($groupSets))
                    <p class="muted">None returned.</p>
                @else
                    <div style="overflow-x:auto;">
                        <table class="data">
                            <thead><tr><th>ID</th><th>Title</th><th>Hidden</th></tr></thead>
                            <tbody>
                                @foreach ($groupSets as $id => $set)
                                    <tr>
                                        <td><code>{{ $id }}</code></td>
                                        <td>{{ $set['title'] ?? '—' }}</td>
                                        <td>{{ !empty($set['hidden']) ? 'Yes' : 'No' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            <div class="card">
                <h3 style="margin:0 0 8px;">Groups</h3>
                @if (empty($groups))
                    <p class="muted">None returned.</p>
                @else
                    <div style="overflow-x:auto;">
                        <table class="data">
                            <thead><tr><th>ID</th><th>Title</th><th>Hidden</th></tr></thead>
                            <tbody>
                                @foreach ($groups as $id => $group)
                                    <tr>
                                        <td><code>{{ $id }}</code></td>
                                        <td>{{ $group['title'] ?? '—' }}</td>
                                        <td>{{ !empty($group['hidden']) ? 'Yes' : 'No' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif
    @endif
@endsection
