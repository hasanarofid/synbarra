# Synbarra Laravel — English Coach Backend Implementation Guide

This folder represents the existing Synbarra Laravel/Vue platform. All Synbarra Speak backend functionality must be implemented inside this existing application.

## Non-negotiable

- No second Laravel project.
- No duplicate users table or independent identity service.
- Reuse existing authentication, roles, permissions, database, queues, scheduler, and deployment conventions after inspection.
- Vue admin pages live in the existing frontend.
- Mobile APIs are versioned and authenticated.
- Keep provider secrets on the server.

## First inspect

- Laravel/PHP versions.
- Existing user model and auth guard.
- Sanctum/Passport/custom token implementation.
- API routes and response format.
- Existing social login and account-linking logic.
- Existing Firebase/FCM setup.
- Queue and scheduler.
- Vue admin navigation and permissions.
- Database conventions and deployment.

## Suggested logical module boundary

Use current repository conventions. If no module architecture exists, organize by domain without adding a new framework unnecessarily:

```text
EnglishCoach/
  Profiles/
  Scenarios/
  Sessions/
  Realtime/
  Listening/
  Evaluations/
  Recommendations/
  Progress/
  Notifications/
  Usage/
```

## API namespace

Proposed prefix: `/api/v1/english-coach`.

Auth endpoints may follow existing Synbarra auth conventions rather than being nested under English Coach.

## Google sign-in

- Mobile submits Google ID token.
- Backend validates token signature, issuer, audience, expiry, and provider subject.
- Resolve local user using a documented account-linking policy.
- Issue Synbarra's own API token.
- Revoke current token on logout.
- Never trust a client-supplied email as identity proof.
- Do not store Google service-account secrets in the mobile app.
- Add rate limiting and security logging without logging raw tokens.

## Firebase Cloud Messaging

- Use Firebase Admin SDK or approved server-side FCM integration.
- Store Firebase Admin credentials in deployment secrets/secret manager.
- Mobile registers its FCM token through authenticated API.
- Backend stores device-token ownership and preferences.
- Laravel Scheduler dispatches queued notification jobs.
- Clean invalid/unregistered tokens.
- Respect timezone, opt-out, quiet hours, and frequency caps.
- Use generic notification payloads; fetch private content after app opens.

## AI provider integration

- Provider adapter/service boundary.
- Short-lived scoped realtime credentials only.
- Never expose permanent provider key.
- Queue post-session evaluation.
- Enforce user quotas and session limits.
- Track usage/cost.
- Do not store raw audio by default.

## Database and migrations

Add tables only when the related stage is approved. Do not create a large migration bundle for future functionality. Reuse existing users and any existing notification/device infrastructure.

## Backend quality gates

- Feature tests for API behavior.
- Policy/ownership tests.
- Validation and rate-limit tests.
- Queue retry/idempotency tests.
- Migration rollback test where feasible.
- Static analysis/lint according to repository standards.
- No secrets in source control or logs.
