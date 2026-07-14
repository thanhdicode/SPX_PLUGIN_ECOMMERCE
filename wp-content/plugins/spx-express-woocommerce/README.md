# SPX Express for WooCommerce

Plugin clean-room quản lý báo giá, kho gửi, vận đơn, tracking, label và cancel SPX cho WooCommerce. Bản `1.0.0-rc.1` hoàn thiện kiến trúc offline nhưng cố ý **fail-closed** đối với API cho đến khi contract SPX được ủy quyền được cài đặt và xác minh.

## Yêu cầu

- WordPress 5.6+, WooCommerce 5.6+, PHP 7.2+.
- HTTPS cho production; Action Scheduler (đi kèm WooCommerce) cho automation/bulk/polling.
- Sodium hoặc OpenSSL AES-256-GCM để lưu secret. Nếu không có AEAD, chỉ dùng constants/environment variables; plugin không lưu plaintext.

## Cài đặt và cấu hình

1. Cài ZIP, kích hoạt plugin, thêm `SPX Express` vào Shipping Zone.
2. Import dataset địa chỉ SPX đã được phép và tạo ít nhất một kho.
3. Cấu hình riêng credentials cho `sandbox`, `uat`, `production`; chọn `spx_active_environment` rõ ràng. Plugin không fallback môi trường.
4. Sau khi đối chiếu contract, khai báo constants phía server: `SPX_CONTRACT_VERIFIED`, `SPX_CONTRACT_VERSION`, `SPX_CONTRACT_OPERATIONS`, `SPX_RATE_FEE_UNIT` (`verified_vnd` hoặc `verified_thousand_vnd`), `SPX_RATE_FEE_MULTIPLIER` tương ứng (`1` hoặc `1000`), host UAT nếu có và các trường cancel được tài liệu xác nhận.
5. Verify account, kiểm tra readiness rồi mới chuyển production từ `verified` sang `enabled`.

Không đưa credentials, PII, raw production responses hoặc fixtures nhạy cảm vào repo. Xem `SPX-INTEGRATION-BLOCKERS.md` trước UAT.

## Kiểm thử

`composer test`, `composer lint`, `composer analyse`, và `npm run test:e2e`. Matrix/container và checklist nghiệm thu nằm trong `UAT-CHECKLIST.md`.
