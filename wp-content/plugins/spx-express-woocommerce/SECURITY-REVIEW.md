# Security review

- Secrets: Sodium secretbox; fallback AES-256-GCM; không plaintext fallback, không echo/log token, signature, header hay body.
- Network: HTTPS, exact environment host, port 443, root-relative endpoint allowlist, no redirect, SSL verify, bounded timeout, safe-read retry và circuit breaker.
- Environment: shipment bind bất biến; production cần contract + matching credential/host fingerprint + state `enabled`; không tự fallback.
- Authorization: admin handlers dùng capability + nonce; REST admin endpoints dùng permission callback; output escaped và input sanitized.
- Shipment safety: stable idempotency key, optimistic state transition, DB lock, uncertain response sang `reconciliation_pending`, không blind retry create/cancel.
- Webhook: 256 KB, JSON content type, rate limit, receipt/replay table. Processing vẫn disabled cho đến khi signature contract có fixture.
- Label: backend-only download, safe URL, host allowlist, no redirect, PDF MIME + `%PDF-`, tối đa 10 MB.
- Privacy: audit chỉ lưu redacted summaries/correlation ID; snapshots nghiệp vụ nằm trong DB site, không đưa vào logs/release.

Residual risk: endpoint/status/payload hiện có chưa được chứng minh bằng tài liệu được ủy quyền; xem blocker. Cần penetration review sau khi adapter contract cuối cùng được nhập.
