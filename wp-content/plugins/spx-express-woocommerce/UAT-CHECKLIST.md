# UAT checklist

- [ ] Import sanitized official fixtures; contract tests pass cho mọi operation.
- [ ] WP 5.6 + WC 5.6 + PHP 7.2 legacy storage: activation, classic checkout, create, tracking.
- [ ] WP/WC trung gian + PHP 7.4: HPOS off/on, Classic + Blocks.
- [ ] WP/WC stable mới nhất + PHP 8.2/8.3: HPOS + Blocks.
- [ ] Address 3-level và official 2-level; dataset replacement không đổi snapshot cũ.
- [ ] Virtual-only không có rate/job; variations, unit conversion, packaging and overrides.
- [ ] Quote success/timeout/error; cache fingerprint đổi khi warehouse/address/cart/parcel/COD/service đổi.
- [ ] Duplicate click, automatic create, dry-run, retryable/permanent failure, uncertain timeout reconcile.
- [ ] Bulk create/retry/sync/label/cancel báo kết quả theo order và không timeout HTTP admin.
- [ ] Webhook valid/invalid/stale/replay/oversize/rate-limit; polling không trộn environment.
- [ ] PDF label validation; cancel reason/state/reconcile; WC order không tự cancel/refund.
- [ ] Actual fee/COD fields chỉ cập nhật khi official response có trường tương ứng.
- [ ] Secret redaction, SSRF attempts, nonce/capability, production fingerprint invalidation.
- [ ] Clean ZIP install; activation không fatal khi WooCommerce vắng; checkout/order smoke test.

Production smoke chỉ chạy sau readiness approval, một order kiểm soát, theo runbook rollback của cửa hàng.
