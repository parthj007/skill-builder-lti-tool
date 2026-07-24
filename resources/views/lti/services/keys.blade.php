@extends('layouts.app')

@section('title', 'Tool Keys / JWKS')

@section('content')
    <p><a href="{{ route('lti.services.index') }}">&larr; LTI Services</a></p>
    <h1 style="margin-top:0;">Tool Keys / JWKS</h1>
    <p style="color:#4a5057;">
        This tool's public JSON Web Key Set, used by platforms to verify service
        requests it signs. Always available &mdash; no launch required.
    </p>

    <div class="card">
        <dl class="kv">
            <div><dt>Signature method</dt><dd><code>{{ $signature_method }}</code></dd></div>
            <div><dt>Key ID (kid)</dt><dd><code>{{ $key_id }}</code></dd></div>
            <div><dt>Raw endpoint</dt><dd><a href="{{ $jwks_url }}" target="_blank" rel="noopener">{{ $jwks_url }}</a></dd></div>
        </dl>
    </div>

    <div class="card">
        <h3 style="margin:0 0 8px;">JWKS</h3>
        <pre class="dump">{{ json_encode($jwks, JSON_PRETTY_PRINT) }}</pre>
    </div>

    <div class="card">
        <p class="muted" style="margin:0;">
            Rotate keys via <code>storage/app/lti/tool.pub</code> /
            <code>storage/app/lti/tool.key</code>, or the
            <code>LTI13_RSA_PUBLIC_KEY</code> / <code>LTI13_RSA_PRIVATE_KEY</code> /
            <code>LTI13_KEY_ID</code> environment variables.
        </p>
    </div>
@endsection
