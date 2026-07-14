# SPX contract research — 2026-07-15

This note separates observed public behaviour from the authorized SPX Open API
contract. It contains no credentials, signatures, PII or raw production
responses.

## Confirmed directly against official SPX hosts

- The official sandbox gateway is `https://test-stable.spx.vn`; the official
  production gateway is `https://spx.vn`.
- `POST /open/api/v1/account/verify` exists on both hosts. An unsigned empty
  request returns HTTP 200 with `ret_code=1003` (timestamp missing).
- Supplying timestamp/random nonce without an app ID returns `ret_code=1005`;
  supplying a dummy app ID without a signature returns `ret_code=1006`.
- The configured order paths for check, create, search, label and cancel exist
  on the sandbox gateway and return the same timestamp-missing envelope when
  unsigned. This confirms routing only, not their request/response schemas.
- The official web bundle exposes account fields named `user_id` and
  `user_secret`, and links to an internal API documentation system. The linked
  documentation is not publicly authorized and was not bypassed.

## Sanitized signed verification result

A single read-only Account Verify probe was made against each official SPX
gateway using the customer-supplied credential set. No credential, signature,
request body, ID or raw response was logged or stored.

- Sandbox returned HTTP 200 with `ret_code=1005`, confirming that the App ID is
  not registered in that environment.
- Production returned HTTP 200 with `ret_code=0`. This confirms the production
  host, header names, JSON signing bytes and HMAC-SHA256 implementation currently
  used by `SPX_Request_Signer`.
- Production returned `data.match_result=false`. The App credential is accepted,
  but the supplied User ID/User Secret pair is not currently matched. Production
  verification must therefore remain fail-closed until SPX supplies or
  regenerates the correct User Secret.

A later profile screenshot supplied the account's distinct User ID and user-level
Secret Key (rather than the Account/Shop ID used in the first attempt). A second
sanitized probe returned HTTP 200, `ret_code=0`, and `match_result=true`. No
credential value was persisted or logged.

Additional read-only Production probes confirmed:

- `batch_check_order`: HTTP 200, root `ret_code=0`, one priced order, no failures,
  and raw estimated fee `22000`. This validates VND unit mode with multiplier 1.
- `batch_search_order`: HTTP 200 and root `ret_code=0`; a guaranteed nonexistent
  merchant reference produced per-order `ret_code=13251`.
- `batch_get_shipping_label`: HTTP 200 and root `ret_code=0`; a guaranteed
  nonexistent tracking number produced per-order `ret_code=13201` and no link.

No Create or Cancel request was made. The visible account status was
`User Verification: Pending Submit`, and no valid test sender/recipient shipment
was supplied.

## Shopee Open Platform hypothesis

The supplied credential shape alone does not establish that it is a Shopee Open
Platform credential. Direct evidence points to the independent SPX Open API:

- The official SPX gateway accepts the `app-id`, `check-sign`, `timestamp` and
  `random-num` envelope.
- The official SPX web application uses `user_id` and `user_secret` fields.
- The proposed Shopee path `/api/v2/logistics/channel/get` returns 404. Shopee's
  actual Open Platform logistics API uses a separate partner authorization and
  shop access-token lifecycle.
- The unverified host `openplatform.spx.vn` did not connect and is not used.

The SPX credential was intentionally not sent to any Shopee Open Platform host.

## Public code survey

- GitHub/Sourcegraph searches found no public source containing the Vietnam
  authenticated path/header combination (`batch_check_order`, `check-sign`,
  `random-num`).
- `fyvri/shopee-express-waybill` is an Indonesia public-tracking client. It is
  MIT licensed but disables TLS verification and is unsuitable for reuse.
- `WizisCool/spx-tracking` is a Malaysia public-tracking client. It provides
  useful event-shape examples but not the Vietnam authenticated contract.
- A Vietnam tracking gist documents the public tracking endpoint and event
  fields such as `tracking_code`, `actual_time`, `reason_code`,
  `milestone_code`, and buyer/seller descriptions. That response belongs to
  the public tracking API and must not be assumed to match Open API search.
- The package named `spx-open-api` published on PyPI in January 2026 is version
  0.0.0, has no meaningful documentation, and is quarantined by PyPI. It is not
  used.

## Engineering decision

The plugin may safely validate the supplied account with the read-only account
verify operation. Quote/create/search/label/cancel payloads and fee/status
semantics remain fail-closed until a sanitized authorized contract fixture or a
successful controlled UAT result confirms each operation. Public tracking
scrapers are never used to infer signing, create or cancellation behaviour.

## Sources

- Official SPX terms: https://spx.vn/vi/dieu-khoan-su-dung.html
- Official SPX web application: https://spx.vn/
- Official Google Play listing (support contact): https://play.google.com/store/apps/details?id=com.shopee.spx.vn.express
- Vietnam public tracking example: https://gist.github.com/azurenekowo/0a388f3addc56d82daaf886aad94fa53
- Indonesia public tracking project: https://github.com/fyvri/shopee-express-waybill
- Malaysia public tracking project: https://github.com/WizisCool/spx-tracking
- Quarantined package record: https://pypi.org/project/spx-open-api/
