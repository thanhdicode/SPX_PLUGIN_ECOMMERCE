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
- Vietnam public tracking example: https://gist.github.com/azurenekowo/0a388f3addc56d82daaf886aad94fa53
- Indonesia public tracking project: https://github.com/fyvri/shopee-express-waybill
- Malaysia public tracking project: https://github.com/WizisCool/spx-tracking
- Quarantined package record: https://pypi.org/project/spx-open-api/
