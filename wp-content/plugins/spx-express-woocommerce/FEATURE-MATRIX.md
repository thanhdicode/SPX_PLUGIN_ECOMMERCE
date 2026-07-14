# Feature matrix

| Nhóm | Offline | Cần contract/UAT |
|---|---:|---:|
| Schema versioned, shipment aggregate, state machine, locks | ✅ | |
| Nhiều kho, region routing, snapshot, legacy sender migration | ✅ | |
| Address index + atomic mirror, snapshot Classic/Blocks/admin | ✅ | Mapping 2-level chính thức |
| Parcel virtual/variation/quantity/unit/override | ✅ | Limits/rounding cuối cùng |
| Sandbox/UAT/production tách biệt, secret AEAD, SSRF guard | ✅ | Host/header/signing chính thức |
| Rate cache fingerprint, live fail-closed, legacy fixed fallback | ✅ | Fee unit/services response |
| Manual/auto/bulk create, idempotency, lock, reconcile-before-retry | ✅ | Create/search fixtures |
| Tracking polling, timeline, HPOS meta | ✅ | Status/fee/COD mapping |
| Webhook route, payload/rate limit/replay storage | ✅ | Signature/timestamp/event schema |
| Label backend PDF stream | ✅ | Label endpoint/host |
| Cancel pending/reconcile/no WC refund | ✅ | Reason field/codes/status eligibility |
| Optional `wc-spx-uploaded`, legacy/HPOS columns, bulk background | ✅ | UAT UI evidence |

`✅ Offline` nghĩa là code path và guard đã có, không có nghĩa là operation mạng đã được chứng nhận production.
