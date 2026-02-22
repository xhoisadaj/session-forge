# SessionForge

Authenticated sessions for headless Chrome — persistence, retry, and 2FA
handled for you, so you stop hand-rolling the part everyone gets wrong.

`SessionForge` manages logged-in sessions against websites with no public
API, driven through `chrome-php/chrome`. You write three small hooks; it
handles saving cookies across process runs, telling a dead session apart
from a flaky request, and re-authenticating — including through 2FA —
without a human watching.

## Install

```bash
composer require xhoisadaj/session-forge
```

Requires PHP `^8.2`. `TotpProvider` additionally needs `spomky-labs/otphp`,
already declared as a dependency.

## Quick start

A fictional portal, TOTP-protected, session surviving process restarts.
Illustrative skeleton: the three hook bodies are yours to fill in; the
comments describe what each should do.

```php
use SessionForge\SessionManager;
use SessionForge\AuthState;
use SessionForge\SessionState;
use SessionForge\Store\FileStore;
use SessionForge\Retry\ExponentialBackoff;
use SessionForge\TwoFactor\TotpProvider;

final class ExamplePortalSession extends SessionManager
{
    protected function checkSession(): bool
    {
        // cheap probe: hit a page that only loads when logged in
    }

    protected function authenticate(): bool
    {
        // fill username/password, submit
        // if prompted for 2FA:
        //   $code = $this->twoFactor->getCode(
        //       new \SessionForge\TwoFactorChallenge($this->key, 'totp')
        //   );
        //   submit $code

        // Capture the resulting cookies before returning true — ensure()
        // rejects a "successful" authenticate() that leaves this empty,
        // rather than silently persisting an unusable session.
        $this->state = new SessionState(cookies: /* cookies from your page */ []);

        return true;
    }

    protected function detectAuthState(): AuthState
    {
        // return Authenticated / Expired / Unauthenticated / Unknown
        // Unknown when the page didn't load at all — never guess Unauthenticated
    }
}

$session = new ExamplePortalSession(
    key:       'account-42',
    store:     new FileStore(__DIR__ . '/var/sessions'),
    retry:     new ExponentialBackoff(baseMs: 1000, maxMs: 30000, maxAttempts: 4),
    twoFactor: new TotpProvider(secret: getenv('PORTAL_TOTP_SECRET')),
);

$result = $session->ensure();

if ($result->success) {
    // drive the authenticated page
} else {
    // $result->error, $result->attempts
}
```

## Why this exists

Three hooks are all you write — `checkSession()`, `authenticate()`,
`detectAuthState()`. Everything else is injected and swappable:

- **`AuthState` is a type, not a guess.** The classic hand-rolled bug is
  treating a flaky request as a dead session. `detectAuthState()` forces you
  to say `Authenticated` / `Expired` / `Unauthenticated` / `Unknown`
  explicitly — `Unknown` feeds the retry policy instead of triggering a
  needless, possibly account-flagging re-login.
- **Storage, 2FA, and retry are all interfaces**, each shipped with a real
  default and an in-memory/no-op variant for tests:
  - `SessionStore` — `FileStore` (JSON per key, atomic writes, `0600`
    permissions) or `InMemoryStore`
  - `TwoFactorProvider` — `TotpProvider` (RFC 6238), `CallbackProvider`
    (pause-and-resume — poll an inbox, wait on a human, whatever), or
    `NullProvider`
  - `RetryPolicy` — `ExponentialBackoff` (jitter on by default, with an
    additive `alsoRetryIf` predicate for third-party exceptions you can't
    modify to opt in) or `NoRetry`
- **Retryability is a property of exception type, never a message match.**
  `TransientException` is retryable; `AuthenticationException` and
  `TwoFactorException` are not — a bad password won't become right on
  attempt four.
- **Nothing static, nothing global.** Constructor-promoted DI throughout; a
  PSR-3 logger is injected (defaults to a no-op).
- **`SessionPool`** keeps sessions warm across many jobs in a long-running
  worker: it re-validates on every `get()`, tears down and rebuilds a
  session that's gone stale, and never leaves a broken session parked in the
  pool even if teardown itself fails.

## Non-goals / roadmap

Explicitly out of scope for v0.1, so the scope stays honest:

- Proxy rotation / IP management.
- CAPTCHA solving.
- A general anti-bot / fingerprint-evasion toolkit.
- Scraping/parsing helpers (DOM extraction, table parsing) — this library
  gets you an authenticated page; what you do with it is yours.
- Distributed locking across machines — pooling is single-process only in
  v0.1.
- Reaping orphaned Chrome processes left by a previously crashed worker run.
  `chrome-php/chrome` exposes no public API for a process's PID or liveness,
  so building this safely would require either OS-level process forensics
  or reflection into its internals — both rejected for now. Revisit if
  chrome-php exposes this itself.

## Requirements

- PHP `^8.2`
- `chrome-php/chrome` for browser control — you drive it yourself inside the
  three hooks; this library never touches it directly
- `spomky-labs/otphp`, only if you use `TotpProvider`

## License

MIT.
