# Authentication hardening release

## Changes
- Single-use SSO claims in the existing auth_attempt_limits table; HMAC secret must be at least 32 characters. Unsigned phone values are ignored.
- Google authorization code flow uses S256 PKCE. Existing non-client accounts cannot use OAuth or SSO; staff use password plus fresh email OTP on every login.
- New registration, password reset, profile password change, setup and admin-created credentials require 12–72 bytes; existing passwords are not changed automatically.
- OTP dispatch messages use AES-256-GCM with authenticated recipient/purpose metadata. No OTP is stored in the separate queue code column. Legacy/expired queue rows are cleared by the dispatch worker. The direct email path remains available without the queue key; if direct delivery fails, the queue fails closed.
- Google OAuth secret may be supplied by GOOGLE_CLIENT_SECRET. Remove stale database secret only after verifying environment configuration.

## Before deployment
1. Back up the database and application. Verify the auth_attempt_limits migration is present.
2. Provision a separate random 32-byte key as base64 in OTP_QUEUE_KEY (or security.otp_queue_key in ignored config.php). Use the same key for web and CLI cron; never commit or log it. Generate locally using openssl rand -base64 32.
3. Set a high-entropy SSO_SHARED_SECRET of at least 32 characters on both the producer and consumer, or leave SSO disabled. Confirm the sender uses the existing signed email/name/timestamp contract.
4. Verify PHP openssl, HTTPS, SMTP, Google callback, and staff access before rollout. Staff who only used Google must set a password via recovery first.
5. During the maintenance window, clear legacy plaintext OTP queue records (including older backups according to retention policy); invalidate pending login challenges and ask users to request fresh codes. Do not copy queue secrets into tickets.
6. Run the existing CI suite and test registration, email verification, password login, remembered device, staff login, Google, SSO replay rejection, password reset, logout, and authorization on staging before production.

Email OTP is not phishing-resistant MFA. A separate TOTP/WebAuthn enrollment, recovery and rollout remains recommended for privileged accounts. This patch does not prove production secret encryption, rotate existing credentials, or replace a security audit.
