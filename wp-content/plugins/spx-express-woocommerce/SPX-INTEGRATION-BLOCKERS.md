# SPX integration blockers

Production hiện bị khóa có chủ đích. Cần cung cấp qua kênh an toàn:

1. Tài liệu SPX được ủy quyền cho account: exact sandbox/UAT/production hosts, endpoints, headers, canonical signing bytes, timestamp/nonce rules và error taxonomy.
2. Sanitized request/response fixtures cho verify, capabilities, quote, create, search/reconcile, tracking/routes, label, cancel, fee/COD reconciliation và webhook.
3. Xác nhận fee currency/unit, rounding, VAT/insurance/COD/surcharge semantics, weight/dimension/value limits và service capability response.
4. Webhook signature header/algorithm, timestamp header/tolerance, event ID, raw-body rules và retry contract.
5. Cancel reason field/codes và trạng thái được phép; label host/content formats; official status/service tables.
6. UAT credentials, UAT base URL và staging access; Docker daemon đang chạy để thực thi matrix.

Chỉ sau khi đối chiếu mới được đặt `SPX_CONTRACT_VERIFIED=true`, version, operation allowlist và fee multiplier. Không dùng fixtures suy đoán hoặc payload hiện có làm bằng chứng contract.
