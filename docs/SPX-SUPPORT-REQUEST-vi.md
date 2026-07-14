# Mẫu yêu cầu SPX hỗ trợ API

Gửi cho đầu mối SPX đã cấp tài khoản và có thể CC địa chỉ hỗ trợ ứng dụng được
niêm yết trên Google Play: `devaccount.vn@spxexpress.com`.

> **Tiêu đề:** Yêu cầu cấp lại User Secret và tài liệu Open API cho tích hợp WooCommerce
>
> Kính gửi SPX Express,
>
> Chúng tôi đang tích hợp tài khoản SPX của doanh nghiệp với website WooCommerce.
> App credential hiện được gateway Production chấp nhận, nhưng operation Account
> Verify trả về `match_result=false` cho cặp User ID/User Secret đã được cung cấp.
>
> Nhờ SPX hỗ trợ:
>
> 1. Kiểm tra và cấp lại/regenerate User Secret đúng cho tài khoản hiện tại.
> 2. Xác nhận App ID và User ID/Shop ID đang được gắn với cùng một account Production.
> 3. Cung cấp tài liệu Open API được ủy quyền và sanitized examples cho các operation:
>    Account Verify, capabilities/services, check fee, create order, search/tracking,
>    shipping label, cancel, fee/COD reconciliation và webhook.
> 4. Xác nhận chính xác production/UAT host, canonical signing bytes, timestamp/nonce
>    policy, fee currency/unit, status codes, service codes và rate limits.
> 5. Cấp UAT credential/staging permission nếu có.
>
> Vì lý do bảo mật, chúng tôi sẽ gửi ID/credential qua kênh riêng theo hướng dẫn của
> SPX, không đính kèm secret trong email thông thường.
>
> Trân trọng.

Địa chỉ `devaccount.vn@spxexpress.com` là contact hỗ trợ/developer của ứng dụng
trên Google Play. Việc niêm yết này không tự nó chứng minh đây là bộ phận cấp API;
đầu mối account/sales của khách hàng vẫn nên được CC để định tuyến yêu cầu nội bộ.
