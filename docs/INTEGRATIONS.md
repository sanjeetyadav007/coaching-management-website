# SCHOOL OS — Integrations

Every third-party integration, its settings page, its honest connection
status and where its credentials live. One hub: **Integrations** in the
sidebar (Settings → Integrations, `/integrations`), built in Phase 7
(`app/Services/IntegrationService.php`,
`app/Http/Controllers/IntegrationController.php`).

## The honesty rule

A status is `Connected` only when credentials are present in the server
environment (or the feature is built-in and needs no provider, e.g. QR
codes) **and** the integration is enabled in settings. No live ping is
performed when the page loads — a failed live call is recorded in the
error log instead, so the hub never claims a live connection it has not
verified. With no credentials configured, everything reads
**Not connected**. That is the correct state, not a bug.

Status values: `Connected` · `Not connected` · `Error` (credentials are
configured but calls failed in the last 24 hours — see the error log).

## Credentials rule (applies to all ten)

- API keys and secrets live **in the server environment only**
  (Render dashboard env vars, or the real `.env`).
- They are **never stored in the database** and **never in the repo**.
  Settings pages store at most a "configured" flag and a provider /
  sender name. Pasting a key into a settings form only flips the flag;
  the key itself is discarded (see
  `CommunicationController::providersUpdate`).
- The only exception is the Razorpay **public** key id, which is not a
  secret and is stored so the settings page can show it masked.
- `.env.example` lists every variable as a placeholder — copy it, fill
  it in the deployment environment, never commit the filled copy.

## The ten integrations

| # | Integration | Settings page | Status source | Credentials |
|---|---|---|---|---|
| 1 | Razorpay | Fees → Razorpay Settings | `RazorpayService::status()` — env key id + secret, plus the enabled flag | `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET` |
| 2 | UPI payments | Fees → Razorpay Settings | Connected iff Razorpay is connected (online UPI checkout runs through Razorpay). UPI can always be recorded as a manual payment method. | Via Razorpay |
| 3 | SMS provider | Communication → Providers | `comm.sms.configured` flag (set only when a key was pasted — the key lives in env) | Provider-specific key in env (`SMS_API_KEY` etc.) |
| 4 | Email provider | Communication → Providers | Mailer: `log`/`array` = Not connected (nothing is delivered); `smtp` etc. = Connected | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` |
| 5 | WhatsApp Business API | Communication → Providers | `comm.whatsapp.configured` flag | Provider-specific key in env |
| 6 | QR scanning | Attendance → QR Check-in | **Connected (built in)** — QR codes are generated locally; no provider needed | None |
| 7 | Biometric attendance devices | Attendance → Biometric | `biometric_fingerprint_enabled` + provider name | Provider credentials in env |
| 8 | Face recognition | Attendance → Biometric | `biometric_face_enabled` + provider name | Provider credentials in env |
| 9 | GPS tracking | Transport → GPS tracking | `gps_provider` + `gps_api_key_set` flag | Provider key in env (only a "key set" flag is stored) |
| 10 | Cloud storage | Settings | `FILESYSTEM_DISK=s3` + `AWS_*` set = Connected; local disk = Not connected (local disk in use) | `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET` |

Push notifications are also configurable under Communication →
Providers (FCM etc.) and follow the same rule, but are not one of the
ten named integrations.

## Error log

- The hub shows the recent errors for each integration (failed
  deliveries from `delivery_logs` for SMS/WhatsApp/email/push, plus
  `integration_logs` rows for the rest).
- Full log: **Integrations → Error log** (`/integrations/errors`).
  Entries are append-only — they can be read, never edited or deleted
  (model-level guard, like the audit log).
- Rejected Razorpay webhooks (bad/missing signature) are logged here
  automatically (`RazorpayService::handleWebhook`).
- What to do with an error: read the message, check the provider
  dashboard / credentials in env, fix, and watch for a fresh error.
  A provider that keeps failing flips its hub status to `Error`.

## Per-integration notes

### Razorpay
Orders, webhook verification (HMAC signature, CSRF-exempt by design —
the webhook is the only CSRF-exempt route, see
`bootstrap/app.php`), reconciliation (Fees → Razorpay Reconciliation).
Card details are never stored anywhere in SCHOOL OS. Until credentials
exist, order creation refuses with "Razorpay is not connected".

### UPI
Two paths: **manual** — a cashier records a UPI payment against a
demand (always works, no provider needed); **online** — the parent
pays through Razorpay checkout (needs Razorpay connected). The hub
status describes the online path.

### SMS / WhatsApp / Email
All three go through the same delivery pipeline
(`NotificationService` + `NotificationRuleEngine`). When a channel is
not connected, sends are logged as `failed` with the honest reason
("provider is not connected") instead of pretending to send — see
`tests/Feature/Phase6Test.php::test_sms_delivery_is_logged_as_not_connected_not_pretended`.
Per-user channel preferences (Communication → Notification Rules →
Preferences) gate delivery per recipient.

### QR scanning
Student ID cards carry a QR code (Students → profile → QR ID card);
attendance QR check-in reads it. Fully local: generation
(`QrService`) and check-in need no network and no credentials.

### Biometric / face recognition
**Integration-ready only.** Consent records exist
(Attendance → Biometric), the settings toggles exist, but no device
or recognition provider is connected and no live attendance is taken
from a device. Connecting a provider means: pick a provider, put its
credentials in env, enable the toggle, and wire its sync into
`AttendanceService` — that wiring is pending work, listed in
`docs/DELIVERY_CHECKLIST.md`.

### GPS tracking
**Integration-ready only.** The provider name and a "key set" flag
can be saved (Transport → GPS tracking), vehicles are listed, but no
live positions are fetched. Wiring a provider's tracking API is
pending work (see the delivery checklist).

### Cloud storage
Default is the local disk. For S3-compatible storage set
`FILESYSTEM_DISK=s3` with `AWS_ACCESS_KEY_ID` /
`AWS_SECRET_ACCESS_KEY` / `AWS_BUCKET` (and `AWS_DEFAULT_REGION`).
Uploads then go to the bucket; see `docs/BACKUP_RECOVERY.md` for the
backup implications (enable bucket versioning).

## Adding a new integration

1. Add the env vars to `.env.example` (placeholders only) and to
   `render.yaml` (`sync: false` for secrets).
2. Add a registry entry + a `status()` case in
   `IntegrationService` — follow the honesty rule above.
3. Add its settings page (or reuse an existing one) and link it from
   the registry (`route` key).
4. Log its failures with `IntegrationService::logError($key, $schoolId,
   $message, $context)` so they surface on the hub.
5. Add a test asserting it reads `Not connected` with no credentials
   (see `tests/Feature/Phase7Test.php`).
