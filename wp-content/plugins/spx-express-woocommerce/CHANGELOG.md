# Changelog

## 1.0.0-rc.2

- Cho phép thao tác Account Verify read-only khởi tạo verification marker trước khi contract marker tồn tại; các operation còn lại vẫn fail-closed.
- Hoàn thiện adapter label/cancel bằng service có sẵn, vẫn bắt buộc operation allowlist và cancel reason từ contract.
- Thêm unit test cho production bootstrap gate và công cụ probe credential local không log secret.
- Thêm sanitized live fixtures và allowlist cấu hình mẫu cho Verify, Rate, Search/Tracking/Reconcile và Label đã được xác minh Production.

## 1.0.0-rc.1

- Thêm ba môi trường tách biệt, contract operation allowlist, production state/readiness và secret AEAD.
- Thêm schema/domain shipment, nhiều kho/routing/snapshot, address index, audit và webhook receipts.
- Hợp nhất preview/create/automatic/bulk/reconcile; thêm locks, retry/backoff và fee/COD fields riêng.
- Nâng rate orchestrator, virtual-only guard, legacy fixed fallback, admin draft, HPOS columns/status.
- Backend PDF label stream, cancel reason contract, tracking state/fee sync và webhook fail-closed.
- Thêm PHPUnit/PHPCS/PHPStan/Playwright scaffolding, tài liệu security/UAT/blocker/release.
