# How This LTI 1.3 Tool Works Internally

> A from-scratch teaching walkthrough of the `skillbuilder-tool-playground` LTI Tool,
> grounded in the actual code (`celtic/lti` via `longhornopen/laravel-celtic-lti`).
> Audience: a junior Laravel developer. Read top-to-bottom once, then use as reference.

---

## ⚠️ Honest correction about your own code (read first)

This app has an `app/Models/LtiRegistration.php` model pointing at a `lti_registrations`
table, **but there is no migration that creates that table**. The *real* registration
store used by every launch is the ceLTIc table **`lti2_consumer`**. The column
`users.lti_registration_id` actually holds a `lti2_consumer.consumer_pk` value, even
though its foreign key is declared `->constrained()` (which infers `lti_registrations`).
On SQLite with FK enforcement off this "works", but the `LtiRegistration` model is
**vestigial** — a leftover from before the `celtic/lti` refactor. Ignore it; this doc
teaches the code path that actually runs.

---

## Part 0 — The mental model

### What an "LTI Tool" is

**LTI = Learning Tools Interoperability.** It lets an external web app (your Laravel
app = the **Tool**) be embedded inside a Learning Management System (Canvas, Moodle,
Blackboard = the **Platform**), so that:

1. A student clicks a link inside their course and lands in *your* app, **already
   logged in**, without ever typing a password into your app.
2. Your app learns *who they are*, *what course they're in*, and *what role* they have.
3. Your app can push **grades back** into the LMS gradebook and **read the roster** over
   secure server-to-server APIs.

LTI 1.3 is built on three standards:

| Standard | Role in LTI | Where you see it |
|---|---|---|
| **OpenID Connect (OIDC)** | The login handshake | `/lti/login` → `/lti/launch` |
| **JWT** | The signed message format carrying identity | the `id_token` |
| **OAuth 2.0 Client Credentials** | Server-to-server auth for grade/roster APIs | access-token requests |

### The two actors

```
┌─────────────────────────┐                      ┌─────────────────────────────┐
│   PLATFORM (the LMS)     │                      │   TOOL (your Laravel app)   │
│   Canvas / Moodle / ...  │                      │   skillbuilder-tool-...     │
│                          │                      │                             │
│  • Owns the students     │  ◀───  launches  ──▶ │  • Shows course content     │
│  • Owns the gradebook    │                      │  • Provisions a local user  │
│  • Signs id_tokens with  │                      │  • Verifies the id_token    │
│    ITS private key       │                      │  • Signs grade pushes with  │
│  • Publishes ITS public  │                      │    ITS OWN private key      │
│    keys at a JWKS URL    │                      │  • Publishes ITS public key │
│                          │                      │    at /lti/jwks             │
└─────────────────────────┘                      └─────────────────────────────┘
```

**Two key pairs exist. Do not confuse them:**

- **Platform's key pair** — the LMS signs the `id_token` with its private key. Your Tool
  downloads the LMS's *public* key from its **JWKS URL** to verify.
- **Tool's key pair** — *your* app signs things it sends *back* (deep-linking responses,
  OAuth token requests) with *your* private key. The LMS downloads *your* public key from
  **your** JWKS endpoint (`/lti/jwks`) to verify.

Your Tool's key pair: `config/lti.php` → `rsa_private_key`, `rsa_public_key`,
`signature_method` (RS256), `key_id` (`key-1`).

### Who does the heavy lifting

You do **not** implement JWT verification, nonce checks, or OAuth by hand. The package
**`longhornopen/laravel-celtic-lti`** (a Laravel wrapper) around **`longhornopen/lti`**
(the pure-PHP "ceLTIc" engine) does it. Your controllers are *thin*.

The most important class is **`LonghornOpen\LaravelCelticLTI\LtiTool`**
(`vendor/.../src/LtiTool.php`), which `extends ceLTIc\LTI\Tool`. It's a **singleton**
(`LtiTool::getLtiTool()`) — and must be, because ceLTIc consumes one-time nonces during
a request; building a second one mid-request would fail nonce checks.

### Architecture (Controller → Library → DataConnector → DB)

```
   HTTP request
        │
        ▼
┌──────────────────────┐   Laravel routing (routes/web.php)
│   Route              │
└──────────┬───────────┘
           ▼
┌──────────────────────┐   Thin controllers (app/Http/Controllers/Lti/*)
│   Controller         │   - LtiLoginController, LtiLaunchController,
│                      │     LtiJwksController, LtiServiceController, DeepLinkController
└──────────┬───────────┘
           ▼
┌──────────────────────┐   LtiTool (extends ceLTIc\LTI\Tool)   ← "the Service layer"
│   ceLTIc engine      │   - handleRequest(): JWT verify, state/nonce, OAuth
│                      │   - ResourceLink, Context, UserResult, Platform, LineItem
└──────────┬───────────┘
           ▼
┌──────────────────────┐   LaravelDataConnectorProvider          ← "the Repository layer"
│   DataConnector      │   maps ceLTIc objects ↔ lti2_* tables
└──────────┬───────────┘
           ▼
┌──────────────────────┐   SQLite (DB_CONNECTION=sqlite)
│   Database           │   lti2_consumer, lti2_nonce, lti2_context, ...
└──────────────────────┘
```

### Folder structure (LTI-relevant only)

```
skillbuilder-tool-playground/
├─ routes/web.php                     ← all LTI endpoints declared here
├─ config/lti.php                     ← YOUR tool's RSA keys, kid, scopes
├─ app/
│  ├─ Http/Controllers/
│  │  ├─ Lti/
│  │  │  ├─ LtiLoginController.php    ← OIDC login-init hop (delegates to launch)
│  │  │  ├─ LtiLaunchController.php   ← THE launch: verify + provision + session
│  │  │  ├─ LtiJwksController.php     ← publishes YOUR public key (JWKS)
│  │  │  └─ LtiServiceController.php  ← AGS/NRPS/Groups/ToolSettings demo dashboard
│  │  ├─ DeepLinkController.php       ← content picker + signed deep-link response
│  │  └─ CourseController.php         ← the actual product (post-launch)
│  └─ Models/
│     ├─ User.php                     ← +lti_registration_id, +lti_user_identifier
│     ├─ Course.php / CourseCompletion.php
│     └─ LtiRegistration.php          ← VESTIGIAL, ignore (see note above)
├─ database/migrations/
│  └─ 2026_..._add_lti_identity_to_users_table.php
└─ vendor/longhornopen/
   ├─ laravel-celtic-lti/             ← Laravel wrapper (LtiTool, DataConnector, lti2_* migrations)
   └─ lti/                            ← pure-PHP ceLTIc engine (Tool, Jwt, Service/*, Platform, ...)
```

> 🏫 **Analogy — the whole system.** A **university that hires a specialist tutoring
> company**. The university (Platform) owns the students and the transcript (gradebook).
> When a student walks to the tutoring center (Tool), they carry a **sealed, signed letter
> of introduction** (`id_token`) from the registrar. The center verifies the registrar's
> **wax seal** against a seal sample the registrar publicly posts (JWKS), then lets the
> student in without re-checking their ID. Later, the tutor mails **grades back** to the
> registrar in an envelope sealed with the *tutoring center's own* seal. Two seals, two
> directions.

---

## Part 1 — Foundation: your Tool's keys and the JWKS endpoint

Before *any* launch, your Tool must have an RSA key pair and expose its public half.

- **Route:** `routes/web.php` — `Route::get('lti/jwks', LtiJwksController::class)`
- **Controller:** `LtiJwksController` (the whole controller):

```php
public function __invoke(): JsonResponse
{
    $tool = LtiTool::getLtiTool();
    return response()->json($tool->getJWKS());
}
```

`getJWKS()` takes your PEM private key + `RS256` + `kid` and derives the **public** JWK set.

**Request:** `GET /lti/jwks` — no headers, no body, public.
**Response:**

```json
{
  "keys": [
    {
      "kty": "RSA",
      "alg": "RS256",
      "use": "sig",
      "kid": "key-1",
      "n": "0vx7ag...very-long-modulus...w",
      "e": "AQAB"
    }
  ]
}
```

Only public numbers (`n` = modulus, `e` = exponent) are exposed. The private key **never**
leaves the server.

- **JWT claims:** none — returns *keys*, not a token.
- **DB operations:** none. Purely derived from config.
- **Error handling:** if `rsa_private_key` is empty/misconfigured, `getJWKS()` returns an
  empty/invalid set; the LMS then can't verify your signatures.
- **Debug:** `curl -s localhost:8000/lti/jwks | jq` — must show a `keys` array with your `kid`.
- **Security:** never expose the private key; keep it in `.env` / `storage/app/lti/tool.key`
  (outside web root, gitignored). Rotate by changing `kid` and keeping the old key until
  all LMSs re-fetch.

> 🏦 **Analogy.** JWKS is a bank publishing **specimen signatures** of its authorized
> officers on a notice board. Publishing the specimen (public key) is safe; the officer's
> actual hand (private key) stays with the officer.

---

## Part 2 — Tool Registration (one-time setup)

**Why:** trust must be established *before* the first launch. Both sides exchange URLs and
key locations and agree on identifiers. **Who triggers it:** a human admin, in the LMS UI
and on your server via artisan.

### 2a. Registered inside the LMS

The admin pastes **your Tool's** three URLs (shown by `/lti/services/config`):

| What the LMS asks for | Your value |
|---|---|
| OIDC login/initiation URL | `route('lti.launch')` → `/lti/launch` |
| Launch / redirect URL | `/lti/launch` (same as above — see note) |
| Public JWKS URL | `/lti/jwks` |

**Critical ceLTIc quirk:** the OIDC login-init URL and the launch redirect URL **must be
the same endpoint**, because ceLTIc pins the OIDC `redirect_uri` to whatever URL the
login-init request arrived on. That is why `LtiLoginController` just delegates:

```php
return $launch($request, null);   // /lti/login is kept alive but forwards to launch
```

and why `config()` advertises `/lti/launch` for *both* login and launch URLs.

In return, the LMS gives the admin: **Issuer / Platform ID** (`iss`), **Client ID**,
**Deployment ID**, plus the LMS's own **auth URL**, **access-token URL**, and **JWKS URL**.

### 2b. Registered on your server

```bash
php artisan lti:add_platform_1.3 canvas-cloud \
    --client_id=10000000000123 \
    --deployment_id=567:abcdef
```

For `custom` LMSs the command *asks* for platform ID, JWKS URL (JKU), auth URL, and
access-token URL interactively. Canvas/Moodle/Schoology/Blackboard have preset URLs in
`PlatformCreator`.

- **Classes:** `AddLti1p3Platform` → `PlatformCreator` → `ceLTIc\LTI\Platform` → `DataConnector`.
- **Table written:** **`lti2_consumer`** — one row per `(platform_id, client_id, deployment_id)`
  triple (UNIQUE). A JSON `settings` blob stores `_jku` (LMS JWKS URL),
  `_authentication_request_url`, `_oauth2_access_token_url` — the fields the config panel reads back.

```
lti2_consumer (one row = one registered LMS deployment)
┌────────────┬──────────────────────┬──────────────┬───────────────┬───────────────────────────────┐
│ consumer_pk│ platform_id (iss)     │ client_id    │ deployment_id │ settings (JSON)               │
├────────────┼──────────────────────┼──────────────┼───────────────┼───────────────────────────────┤
│ 1          │ https://canvas.../    │ 100000...123 │ 567:abcdef    │ {_jku, _authentication_request│
│            │                       │              │               │  _url, _oauth2_access_token_url│
└────────────┴──────────────────────┴──────────────┴───────────────┴───────────────────────────────┘
        ▲
        └── users.lti_registration_id points HERE (to consumer_pk)
```

- **`deployment_id`:** ceLTIc treats it as *mandatory*. `LtiTool::createDeploymentIdFromExistingPlatform()`
  is an escape hatch: if `LTI13_AUTO_REGISTER_DEPLOYMENT_ID=true` and a launch arrives with
  a new deployment_id for an already-known `(platform_id, client_id)`, it **clones** the
  existing `lti2_consumer` row with the new deployment_id. Off by default.
- **Error handling:** the command refuses to run without all three of
  lms_type/client_id/deployment_id and prints usage. A duplicate triple violates UNIQUE.
- **Debug:** `sqlite3 database/database.sqlite "SELECT consumer_pk,platform_id,client_id,deployment_id FROM lti2_consumer;"`
  or open `/lti/services/config`.

> ✈️ **Analogy.** Registration is **onboarding an airline into an airport before the first
> flight**. The airport (LMS) gives the airline (Tool) gate assignments and radio
> frequencies (client_id, deployment_id, auth/token URLs). The airline tells the airport
> which runway its planes land on (login/launch URL) and where its transponder codes are
> published (JWKS). No passenger can be processed until this exists on *both* sides.

---

## Part 3 — The runtime launch, bird's-eye view

```
STUDENT          PLATFORM (LMS)                      TOOL (your Laravel app)
  │                   │                                       │
  │  clicks link      │                                       │
  ├──────────────────▶│                                       │
  │                   │  ①  OIDC login initiation             │
  │                   │  GET/POST /lti/login                   │
  │                   │  {iss, login_hint, target_link_uri,   │
  │                   │   client_id, lti_deployment_id}        │
  │                   ├───────────────────────────────────────▶│  LtiLoginController → LtiLaunchController
  │                   │                                        │  ceLTIc: onInitiateLogin()
  │                   │                                        │  generates state + nonce,
  │                   │                                        │  stores them in session,
  │                   │  ②  302 redirect to LMS auth URL       │  builds auth request form
  │                   │◀───────────────────────────────────────┤  (state, nonce, redirect_uri,
  │                   │  {redirect_uri, state, nonce,          │   response_type=id_token, ...)
  │                   │   client_id, scope=openid, ...}        │
  │  ③ browser follows redirect to LMS                         │
  │◀──────────────────┤                                        │
  │                   │  LMS authenticates the student         │
  │                   │  builds & SIGNS the id_token (JWT)      │
  │                   │  with LMS private key                  │
  │                   │  ④  auto-POST back to redirect_uri     │
  │                   ├───────────────────────────────────────▶│  POST /lti/launch
  │                   │  {id_token=<JWT>, state}               │  ceLTIc handleRequest():
  │                   │                                        │   - state matches session?
  │                   │◀─ ─ ─ ─ GET JWKS ─ ─ ─ ─ ─ ─ ─ ─ ─ ─ ─┤   - fetch LMS JWKS (jku)
  │                   │─ ─ ─ ─ {keys:[...]} ─ ─ ─ ─ ─ ─ ─ ─ ─ ▶│   - verify JWT signature
  │                   │                                        │   - nonce unused & fresh?
  │                   │                                        │   - exp/iat/aud/iss valid?
  │                   │                                        │   - deployment_id known?
  │                   │  ⑤  302 → /courses/{slug}              │  provisionUser(), Auth::login(),
  │◀──────────────────┼────────────────────────────────────────┤  session('lti_launch'=>...)
  │  student now sees the course, logged in                    │
```

Both ① (login-init) and ④ (launch) land on the **same** `/lti/launch` code (the ceLTIc
"same endpoint" quirk). The library uses request shape to know which hop: login-init has
`iss`+`login_hint` and *no* `id_token`; the real launch has an `id_token`.

---

## Part 4 — Step ①/②: OIDC Login Initiation

**Why:** the LMS can't POST the identity token blindly — that would allow login CSRF /
token injection. OIDC third-party-initiated login solves it: the Tool first gets a ping,
and **the Tool itself mints `state` and `nonce`** that must come back later. This binds the
eventual token to *this* browser and *this* attempt.

- **Endpoint:** `Route::match(['get','post'], 'lti/login', LtiLoginController::class)`
- **Request URL:** `GET /lti/login?iss=...&login_hint=...&target_link_uri=...&client_id=...&lti_deployment_id=...`
- **Request body (login-init hop):**
  ```
  iss              = https://canvas.instructure.com   (platform_id / issuer)
  login_hint       = 2f10...                           (opaque LMS user handle)
  target_link_uri  = https://your-tool/lti/launch      (final destination)
  client_id        = 10000000000123
  lti_deployment_id= 567:abcdef
  ```
- **Classes:** `LtiLoginController` → `LtiLaunchController` → `LtiTool::getLtiTool()->handleRequest()`.

Because there's no `id_token`, ceLTIc treats it as login-init → `sendAuthenticationRequest()`
→ `onInitiateLogin()`:

```php
protected function onInitiateLogin(array $requestParameters, array &$authParameters): void
{
    Session::put('ceLTIc_lti_authentication_request', array(
        'state' => $authParameters['state'],
        'nonce' => $authParameters['nonce']
    ));
}
```

**This is where `state` and `nonce` are generated and remembered.** ceLTIc creates random
values, stashes them in the **Laravel session**, and emits a redirect to the LMS's
`_authentication_request_url` (from `lti2_consumer.settings`).

### Step ② — the authentication (redirect) response

- **Sends:** a redirect/auto-submitting form to the LMS auth URL with OIDC params:
  ```
  scope          = openid
  response_type  = id_token
  response_mode  = form_post
  prompt         = none
  client_id      = 10000000000123
  redirect_uri   = https://your-tool/lti/launch      ← pinned to the login-init URL
  login_hint     = 2f10...                            ← echoed back
  state          = <random, also saved in session>   ← anti-CSRF
  nonce          = <random, also saved in session>   ← anti-replay
  lti_message_hint = <opaque, echoed>
  ```
- **DB:** none in this hop (state/nonce live in the **session**).
- **Error handling:** `handleRequest()` sets `$tool->ok=false` + `$tool->reason`; controller
  does `abort(422, $tool->reason)`.
- **Debug:** watch the redirect in devtools → Network; confirm `state` & `nonce` present.
  `php artisan pail` tails logs live.

### `state` vs `nonce`

| | **state** | **nonce** |
|---|---|---|
| Purpose | anti-CSRF / session binding | anti-replay (one-time use) |
| Generated by | the **Tool** (step ①) | the **Tool** (step ①) |
| Stored where | Laravel session (`ceLTIc_lti_authentication_request`) | session **and** later `lti2_nonce` |
| Checked in | step ④ `onAuthenticate()` | step ④ JWT `nonce` claim vs stored |
| Failure | `Invalid 'state' and/or 'nonce' values` | reused nonce → rejected |

The check (ceLTIc `Tool::onAuthenticate()`):

```php
protected function onAuthenticate(string $state, string $nonce, bool $usePlatformStorage): void
{
    // ...
    if (($state !== $auth['state']) || ($nonce !== $auth['nonce'])) {
        $this->setReason("Invalid 'state' parameter value and/or 'nonce' claim value");
    }
}
```

> 🏦 **Analogy.** You call the bank to start a wire. Instead of acting on a form that shows
> up from nowhere, *you* call first and the bank reads you a **one-time reference code**
> (`nonce`) and a **case number** (`state`). The later paperwork must quote *both*. A stolen
> form with the wrong code is refused, and the same code can't be used twice.

---

## Part 5 — Step ③/④: The Launch and `id_token` verification (the crux)

After authenticating the student, the LMS builds the **`id_token`** (a JWT signed with the
*LMS's* private key) and auto-POSTs it back.

- **Endpoint:** `Route::match(['get','post'], 'lti/launch/{course?}', LtiLaunchController::class)`.
  The optional `{course?}` lets deep-linking build URLs like `/lti/launch/{slug}` so a
  specific course opens directly.
- **Request:** `POST /lti/launch` (or `/lti/launch/php-basics`),
  `Content-Type: application/x-www-form-urlencoded`, browser cookies (to match the session
  holding `state`/`nonce`).
- **Request body:**
  ```
  id_token = eyJhbGciOiJSUzI1NiIsImtpZCI6...   (signed JWT, 3 base64url parts)
  state    = <the same value from step ①>
  ```

### The `id_token` JWT, decoded

**Header:**
```json
{ "alg": "RS256", "typ": "JWT", "kid": "2af...platform-key-id" }
```
`kid` tells your Tool *which* LMS public key to use.

**Payload (the important LTI claims):**
```json
{
  "iss": "https://canvas.instructure.com",
  "aud": "10000000000123",
  "sub": "2f10...stable-user-id",
  "exp": 1753449600,
  "iat": 1753449300,
  "nonce": "<the nonce from step ①>",

  "https://purl.imsglobal.org/spec/lti/claim/message_type": "LtiResourceLinkRequest",
  "https://purl.imsglobal.org/spec/lti/claim/version": "1.3.0",
  "https://purl.imsglobal.org/spec/lti/claim/deployment_id": "567:abcdef",

  "https://purl.imsglobal.org/spec/lti/claim/roles": [
    "http://purl.imsglobal.org/vocab/lis/v2/membership#Learner"
  ],
  "https://purl.imsglobal.org/spec/lti/claim/context": {
    "id": "course-123", "title": "Intro to PHP", "type": ["CourseSection"]
  },
  "https://purl.imsglobal.org/spec/lti/claim/resource_link": {
    "id": "rl-987", "title": "Week 1 Exercise"
  },
  "name": "Ada Lovelace",
  "email": "ada@school.edu",

  "https://purl.imsglobal.org/spec/lti-ags/claim/endpoint": {
    "scope": ["...lineitem", "...score", "...result.readonly"],
    "lineitems": "https://canvas.../line_items",
    "lineitem":  "https://canvas.../line_items/455"
  },
  "https://purl.imsglobal.org/spec/lti-nrps/claim/namesroleservice": {
    "context_memberships_url": "https://canvas.../names_and_roles"
  }
}
```

The **service claims** (`ags/claim/endpoint`, `nrps/...namesroleservice`) are embedded in
the launch itself — that's how your Tool discovers whether it may push grades / read the
roster for *this* launch. The dashboard checks `hasScoreService()`, `hasLineItemService()`,
`hasMembershipsService()`.

### The verification pipeline — what `$tool->handleRequest()` does, in order

Line `$tool->handleRequest();` is the entire security surface. Inside `authenticate()`:

```
 1. state matches session?           onAuthenticate()   → else "Invalid 'state'"
 2. platform recognised?             lookup lti2_consumer by (iss,client_id,deployment_id)
                                       → else "Platform not recognised..."
 3. FETCH the LMS's public key        FirebaseClient::fetchPublicKey($jku)  ← JWKS retrieval
 4. VERIFY JWT signature (RS256)      verifySignature($publicKey, $jku)
 5. exp / iat valid? (with leeway)    JWT::decode enforces temporal claims
 6. aud === your client_id?           audience check
 7. iss === registered platform_id?   issuer check
 8. nonce present, matches, unused?   nonce replay guard
 9. deployment_id known?              → else auto-register (if enabled) or reject
10. required claims present?          message_type, version, roles, resource_link.id,
                                       context.id, guid → setError(...)
11. persist context / resource_link / user_result rows; then onLaunch() or onContentItem()
```

### JWKS retrieval + public-key verification

`FirebaseClient::verifySignature()`. Two paths: use a cached PEM `public_key` if present,
otherwise `fetchPublicKey($jku)` — an HTTP `GET` to the LMS JWKS URL:

```php
private function fetchPublicKey(string $jku): array
{
    $http = new HttpMessage($jku);          // GET the LMS JWKS
    if ($http->send()) {
        $keys = Util::jsonDecode($http->response, true);
        foreach ($keys['keys'] as $key) {
            if ($key['kid'] === $this->getHeader('kid')) {   // match on kid!
                // ... JWK::parseKeySet(...)                  // build a usable key
            }
        }
    }
}
```

Then firebase/php-jwt does the RSA-SHA256 verification:

```php
JWT::$leeway = Jwt::$leeway;              // small clock-skew tolerance
JWT::decode($this->jwtString, $jwk);      // throws on bad sig / expiry
```

**Plain English:** the LMS hashed the token's header+payload and encrypted that hash with
its private key = the signature. Your Tool re-hashes the same bytes and uses the LMS's
*public* key (from JWKS, selected by `kid`) to check the signature; if they match, the
token is authentic and unmodified. There's a **retry**: if verification fails with a cached
key but a `jku` exists, it re-fetches JWKS (handles LMS key rotation).

- **DB tables updated on a successful launch:**
  - `lti2_nonce` — nonce recorded/consumed (one-time-use).
  - `lti2_context` — one row per LMS course/context.
  - `lti2_resource_link` — one row per placement + service endpoints.
  - `lti2_user_result` — one row per launching user (ltiUserId=`sub`, roles).
  - `lti2_consumer.last_access` — touched.
- **Error handling:** every gate funnels into `setReason()`/`setError()`;
  `handleRequest()` returns `$tool->ok=false`, controller `abort(422, $tool->reason ?? 'LTI validation failed.')`.
  `onError()` in `LtiTool` throws `LtiException`.
- **Security validations:** signature (authenticity) + `exp`/`iat` (freshness) + `aud`
  (meant for you) + `iss` (registered LMS) + `nonce` (not replayed) + `deployment_id`
  (known placement) + `state` (same browser). Miss any → launch dies.
- **Debug:**
  - Decode the `id_token` in a JWT viewer / tinker to inspect claims (**decode ≠ verify**).
  - `curl` the LMS JWKS URL; confirm a key with the token's `kid` exists.
  - Common failures: clock skew (`exp`), `aud` mismatch (wrong client_id),
    "Platform not recognised" (triple not in `lti2_consumer`).
  - `php artisan pail` / `storage/logs/laravel.log`.

> 🏫 **Analogy — verifying the sealed letter.** The envelope's **stamp number** (`kid`)
> says "sealed by registrar press #2". The clerk looks up press #2's **specimen seal** on
> the registrar's public board (JWKS), presses it against the wax (signature), then checks
> the letter isn't **stale** (`exp`), is **addressed to this center** (`aud`), came **from
> our partner registrar** (`iss`), and quotes the **one-time code we issued** (`nonce`).

---

## Part 6 — Provisioning: user, course, resource link, roles, session

Once `handleRequest()` succeeds and it's a normal launch, `LtiLaunchController` does the
app-specific work. **This is the part you own.**

### 6a. User creation/update — `provisionUser()`

Stable identity is `(platform record id, sub)`. `sub` is the LMS's stable, opaque user id
— **never** an email.

```php
private function provisionUser(int $registrationId, string $sub, ?string $name, ?string $email): User
{
    $user = User::query()
        ->where('lti_registration_id', $registrationId)   // which LMS
        ->where('lti_user_identifier', $sub)              // which user in it
        ->first();

    if ($user) {                        // returning user → update name, reuse
        $user->update(['name' => $name ?? $user->name]);
        return $user;
    }
    // new user: avoid email collisions with a synthetic address
    if (empty($email) || User::query()->where('email', $email)->exists()) {
        $email = $sub.'@lti.katalyst.local';
    }
    return User::query()->create([
        'lti_registration_id' => $registrationId,
        'lti_user_identifier' => $sub,
        'name'  => $name ?: 'LTI Learner',
        'email' => $email,
        'password' => Str::random(40),   // random → password login effectively disabled
    ]);
}
```

- **Table updated:** `users`, keyed by `UNIQUE(lti_registration_id, lti_user_identifier)`.
- **Security:** random password → these users can't use the password form; synthetic-email
  fallback prevents email-collision hijacking.
- **Multi-tenancy:** the same human in two LMSs = two rows (different `lti_registration_id`).

### 6b. Course lookup, resource link, roles, session

```php
$courseModel = $course
    ? Course::query()->where('slug', $course)->where('is_active', true)->first()
    : null;

session(['lti_launch' => [
    'registration_id'  => $platform->getRecordId(),          // → lti2_consumer.consumer_pk
    'deployment_id'    => $tool->deploymentId ?? request('lti_deployment_id'),
    'course_slug'      => $courseModel?->slug,
    'resource_link_id' => $tool->resourceLink?->getRecordId(),// → lti2_resource_link.resource_link_pk
    'context_id'       => $tool->context?->getRecordId(),     // → lti2_context.context_pk
    'user_result_id'   => $userResult->getRecordId(),         // → lti2_user_result.user_result_pk
    'claims' => [ 'platform_issuer'=>'...', 'user_roles'=>$userResult->roles, /* ... */ ],
]]);
```

- **Course lookup:** LTI doesn't know your `courses` table. You map an LMS placement to a
  local course via the `{course?}` slug in the launch URL (set during deep-linking). No slug
  → land on the course index.
- **Resource Link handling:** ceLTIc persists the placement as `lti2_resource_link`. You
  keep only its record id in the session; service calls rehydrate the full object via
  `getResourceLinkById()`. A resource link is *the specific placement* — distinct from the
  context (the course) and from your local `Course`.
- **Role mapping:** roles arrive as IMS URIs (`.../membership#Instructor`, `#Learner`).
  ceLTIc parses them into `$userResult->roles`; the app currently just stores them in the
  session claims. Gate teacher-only screens here if needed.
- **Session creation:**
  ```php
  $request->session()->regenerate();   // NEW session id → prevents session fixation
  Auth::login($user);                  // standard Laravel auth guard from here on
  ```
  After this, real product routes use plain `auth` middleware; the LMS is out of the picture.
- **Redirect:** `redirect()->route('courses.show', $courseModel)` or `courses.index`.
- **Debug:** `dd(session('lti_launch'))` on a post-launch page, or open `/lti/services`.

> 🏫 **Analogy.** Provisioning is the tutoring center's **front desk**. First visit → new
> file keyed by your *registrar student number* (`sub`), not your name. Return → pull the
> existing file, update the name. Then a **day-pass** (`Auth::login` + fresh session) lets
> you walk the halls without showing the sealed letter at every door.

---

## Part 7 — After launch: OAuth, Access Tokens, and AGS/NRPS

Server-to-server calls (roster, grades) can't use cookies. LTI Advantage uses **OAuth 2.0
Client Credentials with a signed JWT assertion**.

### 7a. The Access Token request (OAuth client-credentials, JWT-bearer)

Triggered *implicitly* inside ceLTIc the first time you call a service method:

```
TOOL                                              LMS TOKEN ENDPOINT (_oauth2_access_token_url)
 │  1. build a client-assertion JWT:                          │
 │     { iss=client_id, sub=client_id, aud=token_url,         │
 │       jti=random, iat, exp }                               │
 │     SIGN it with the TOOL's private key (config/lti.php)   │
 │  2. POST application/x-www-form-urlencoded ───────────────▶│
 │     grant_type            = client_credentials             │  LMS verifies the assertion
 │     client_assertion_type = ...jwt-bearer                  │  against YOUR JWKS (/lti/jwks)
 │     client_assertion      = <signed JWT>                   │
 │     scope                 = "...lineitem ...score"         │
 │  3. ◀───────────────────────────────────────────────────  │  { access_token, token_type:Bearer,
 │     { "access_token":"abc","expires_in":3600,... }         │    expires_in, scope }
 │  4. cache it in lti2_access_token, reuse until expiry      │
```

- **Key insight:** there's **no client secret**. The proof of identity is the
  client-assertion JWT signed with your Tool's private key — which is why `/lti/jwks`
  matters in *both* directions. Requested scopes must be a subset of what the platform
  granted in the launch's `ags/claim/endpoint.scope`.
- **DB table:** `lti2_access_token` caches the token + expiry per platform.
- **Classes:** `ceLTIc\LTI\Service\*`, `ceLTIc\LTI\Http\HttpMessage`,
  `ceLTIc\LTI\Jwt\FirebaseClient::sign()`.

> 🏦 **Analogy.** The access token is a **visitor badge from the LMS's security desk**. To
> get one, the Tool shows a **document it signed with its own corporate seal** (the
> client-assertion JWT). Security verifies that seal against the specimen your company filed
> (your JWKS), then issues a badge valid for an hour and only for certain floors (scopes).

### 7b. AGS — Assignment & Grade Services

**Reading line items** — `gradesLineItems()`:
```php
$link = $this->resourceLink();          // rehydrated from lti2_resource_link
if (!$link->hasLineItemService()) { /* error */ }
$lineItems = $link->getLineItems();     // ceLTIc: OAuth token → GET .../line_items
// each LineItem: label, pointsPossible, resourceId, tag, endpoint
```

**Pushing a score** — `gradesScore()`:
```php
$data = $request->validate([
    'score_percent' => ['required','numeric','min:0','max:100'],
    'comment'       => ['nullable','string','max:500'],
]);
$outcome = new Outcome((float)$data['score_percent']/100, 1.0, 'Completed', 'FullyGraded');
$outcome->comment = $data['comment'] ?? '';
$link->doOutcomesService(ServiceAction::Write, $outcome, $user);   // POST .../scores
```

`doOutcomesService(Write,...)` obtains the access token, then POSTs an AGS **Score** JSON:
```json
{
  "userId": "2f10...sub",
  "scoreGiven": 0.87, "scoreMaximum": 1.0,
  "comment": "Nice work",
  "activityProgress": "Completed",
  "gradingProgress": "FullyGraded",
  "timestamp": "2026-07-25T10:00:00Z"
}
```
- **URL:** the LMS's `lineitem` + `/scores` (from the launch AGS claim).
- **Headers:** `Authorization: Bearer <access_token>`, `Content-Type: application/vnd.ims.lis.v1.score+json`.
- **DB:** none of *your* tables; `lti2_access_token` may be read/written. The grade lands in
  the *LMS's* gradebook.
- **Error handling:** falsy return → read `$link->lastServiceRequest->{status,error}` via
  `requestDetail()`; `try/catch Throwable`.
- **Security:** platform must have granted the `score` scope in the launch; `hasScoreService()`
  guards it.

### 7c. NRPS — Names & Role Provisioning (the roster)

`rosterFetch()`: `$link->getMemberships()` → OAuth token → `GET context_memberships_url`
→ array of `UserResult` (fullname, email, roles, ltiUserId). Same guard
(`hasMembershipsService()`) and error handling.

### 7d. Groups & Tool Settings

Same shape: `Context::getGroups()` (`groupsFetch`) and
`ResourceLink::getToolSettings()/setToolSettings()` (`toolSettings*`), each guarded by a
`has…Service()` capability derived from launch claims.

> 🏫 **Analogy — AGS/NRPS.** After tutoring, the center **mails the grade back** to the
> registrar (AGS), sealed with the center's own seal (OAuth client-assertion). NRPS is the
> center **requesting the official class list**. In both cases they first pick up a
> **visitor badge** (access token) and can only enter pre-authorized rooms (scopes).

---

## Part 8 — Deep Linking (content selection)

**Why:** so a *teacher*, while building a course, can browse *your* Tool and **pick which
content** to embed, instead of pasting launch URLs. The LMS stores the choice and later
launches students straight into it.

```
TEACHER          LMS                         TOOL
  │  "Add external tool → your Tool"          │
  │────────────▶│  LtiDeepLinkingRequest      │
  │             │  (id_token, message_type=   │
  │             │   LtiDeepLinkingRequest)    │
  │             │────────────────────────────▶│  /lti/launch → handleRequest()
  │             │                             │  ceLTIc: getLaunchType()==CONTENT_ITEM
  │             │                             │  → onContentItem() fires
  │             │  302 → /lti/deep-link       │  store return_url etc in session
  │◀────────────┼─────────────────────────────┤
  │  picks courses in DeepLinkController      │  GET /lti/deep-link (picker view)
  │────────────────────────────────────────▶ │  POST /lti/deep-link (respond)
  │             │                             │  build LtiLinkItem[] → sign JWT
  │             │  auto-POST content_items ◀──┤  with TOOL private key
  │◀────────────┤  to deep_link_return_url    │
  │  LMS saves the chosen items                │
```

### The two branches in the launch controller

```php
if ($tool->getLaunchType() === LtiTool::LAUNCH_TYPE_CONTENT_ITEM) {
    $params = $tool->getMessageParameters();
    session(['lti_deep_link' => [
        'return_url'      => $params['content_item_return_url'] ?? $params['launch_presentation_return_url'] ?? null,
        'accept_multiple' => $params['accept_multiple'] ?? false,
        'data'            => $params['data'] ?? '',        // opaque; must be echoed back
        'platform_pk'     => $tool->platform->getRecordId(),
    ]]);
    return redirect()->route('lti.deep-link');   // show the picker
}
```
`getLaunchType()` is set by ceLTIc's `onContentItem()` callback that `LtiTool` overrides.

### Building & signing the response — `DeepLinkController::respond()`

```php
$tool->platform = Platform::fromRecordId((int)$context['platform_pk'], $tool->getDataConnector());

$items = $courses->map(function (Course $course): LtiLinkItem {
    $item = new LtiLinkItem();
    $item->setTitle($course->title);
    $item->setText((string) $course->description);
    $item->setUrl(route('lti.launch', ['course' => $course->slug]));  // future student launch URL
    $item->addCustom('course_slug', $course->slug);
    return $item;
})->all();

$params = ['content_items' => Item::toJson($items, LtiVersion::V1P3)];
if (!empty($context['data'])) $params['data'] = (string) $context['data'];  // echo opaque data

$formParams = $tool->signParameters(              // signs the response JWT with YOUR private key
    (string) $context['return_url'], 'ContentItemSelection', LtiVersion::V1P3->value, $params,
);
return response(Util::sendForm((string) $context['return_url'], (array) $formParams));  // auto-POST
```

- **Response JWT claims:** `message_type=LtiDeepLinkingResponse`, `deployment_id`,
  `iss`/`aud`, a `content_items` array, echoed `data`. Signed by *your* key → LMS verifies
  via *your* JWKS.
- **Why reload the platform:** the picker POST is a fresh request with no launch in memory,
  so it rehydrates `Platform::fromRecordId($platform_pk)` for the right `client_id`/`iss`/`deployment_id`.
- **Security:** `return_url` comes from the *original signed request* (session), not user
  input. Picker aborts 403 if no deep-link launch in session. Opaque `data` **must** be
  echoed unchanged.
- **DB:** none of your tables; reads `lti2_consumer`. `session('lti_deep_link')` is consumed.
- **Debug:** `/lti/services/deep-linking` shows pending vs last-sent; check the auto-POST
  form in devtools has a `JWT` field.

> 📚 **Analogy — deep linking.** A teacher building a **reading list** visits the library
> (your Tool) to pick books. The library shows a catalog (picker), the teacher ticks
> titles, and the library hands back **catalog cards** (`content_items`) stamped with its
> own seal (signed JWT). Later, any student clicking a card is walked straight to *that
> exact book* (`/lti/launch/{slug}`).

---

## Part 9 — Cross-cutting concerns

### Error handling

| Layer | Mechanism |
|---|---|
| ceLTIc validation | sets `$tool->ok=false`, `$tool->reason`; `onError()` throws `LtiException` |
| Launch controller | `abort(422, $tool->reason ?? 'LTI validation failed.')`; `abort(422,'…no user identity')` |
| Deep-link controller | `abort_unless(...403)`, `abort_if($courses->isEmpty(),422)` |
| Service controller | capability guard (`has…Service()`) → flash `error`; `try/catch (Throwable)`; HTTP detail via `lastServiceRequest->{status,error}` |
| Form validation | `$request->validate([...])` for score % and settings JSON |

### Logging

ceLTIc logs via `ceLTIc\LTI\Util::logError()/logInfo()/logDebug()` → Laravel log. The dev
script runs **`php artisan pail`** for live tailing; also `storage/logs/laravel.log`. The
`/lti/services/*` dashboard *is* your human-readable log of what a launch granted.

### Security best practices this code follows

1. **Verify, don't trust:** every launch runs the full `handleRequest()` gauntlet.
2. **Session fixation defense:** `session()->regenerate()` before `Auth::login()`.
3. **Nonce = one-time:** replay blocked at DB level (`lti2_nonce`).
4. **No secrets in transit:** OAuth uses signed JWT assertions; private key stays server-side.
5. **Least privilege:** service calls gated by platform-granted scopes (`has…Service()`).
6. **Stable identity:** users keyed on `(registration, sub)`, never email; random passwords.
7. **Minimal public endpoints:** `/lti/login`, `/lti/launch`, `/lti/jwks` outside `auth`
   (the launch *creates* auth) — safe because each self-validates.
8. **Deep-link `return_url` from signed request**, never user input.
9. **HTTPS everywhere** in production.

### Debugging checklist

- Decode a token safely (decode ≠ verify) to inspect claims.
- `SELECT * FROM lti2_consumer;` — the `(iss,client_id,deployment_id)` must match the token.
- `curl localhost:8000/lti/jwks | jq` → must show your `kid`.
- `curl <lms_jwks_url> | jq` → must contain the token header's `kid`.
- `php artisan pail` for live logs.
- `/lti/services` and `/lti/services/config` for launch/registration state.
- **Clock skew** is the #1 silent killer of `exp` — sync server time (NTP).

---

## Part 10 — Database schema summary

**ceLTIc tables** (created by vendor migrations, managed *for* you):

| Table | Holds | Written when |
|---|---|---|
| `lti2_consumer` | one registered LMS deployment (iss/client_id/deployment_id, service URLs in `settings`) | registration; `last_access` on launch |
| `lti2_nonce` | one-time launch nonces | each launch (replay guard) |
| `lti2_access_token` | cached OAuth bearer tokens per platform | first service call, reused till expiry |
| `lti2_context` | LMS courses/contexts | launch |
| `lti2_resource_link` | LMS placements + AGS/NRPS/tool-settings endpoints | launch |
| `lti2_user_result` | launching users (sub, roles) | launch / roster |
| `lti2_share_key` | resource-link sharing (unused here) | — |

**Your app tables:**

| Table | LTI-relevant columns |
|---|---|
| `users` | `lti_registration_id` (→ `lti2_consumer.consumer_pk`), `lti_user_identifier` (=`sub`), UNIQUE together |
| `courses` | `slug` (the deep-link/launch target), `is_active`, title, description |
| `course_completions` | your product's progress tracking |

Relationship map:
```
lti2_consumer.consumer_pk ─┐
                           ├──▶ users.lti_registration_id  (+ lti_user_identifier = sub)
lti2_context.context_pk ───┼──▶ session('lti_launch.context_id')
lti2_resource_link.rl_pk ──┼──▶ session('lti_launch.resource_link_id') ──▶ AGS/NRPS calls
lti2_user_result.ur_pk ────┘──▶ session('lti_launch.user_result_id')  ──▶ score push target
courses.slug ──────────────────▶ /lti/launch/{slug}  (set by deep linking)
```

---

## The whole lifecycle in one sentence each

1. **Register** — admin records the LMS in `lti2_consumer` and gives the LMS your 3 URLs.
   *(airport onboards the airline)*
2. **Login-init** — LMS pings `/lti/login`; your Tool mints `state`+`nonce`, saves them,
   redirects to the LMS auth URL. *(you call the bank, get a one-time code)*
3. **Launch** — LMS auto-POSTs a signed `id_token` to `/lti/launch`; ceLTIc fetches the
   LMS's JWKS and verifies signature + `exp`/`aud`/`iss`/`nonce`/`state`/`deployment`.
   *(clerk checks the wax seal on the sealed letter)*
4. **Provision** — controller upserts a `users` row on `(registration, sub)`,
   `session()->regenerate()`, `Auth::login()`, redirects to the course.
   *(front desk clips on a day-pass)*
5. **Services** — for grades/roster, ceLTIc gets an OAuth bearer token via a JWT signed
   with *your* key, then calls AGS/NRPS. *(pick up a badge, mail grades to the registrar)*
6. **Deep linking** — a teacher picks content; you return a signed `content_items` response
   the LMS stores as future launch links. *(teacher picks books; library hands back sealed
   catalog cards)*
