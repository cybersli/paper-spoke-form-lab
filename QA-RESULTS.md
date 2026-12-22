# Paper Spoke Form Lab
Self-directed AI-assisted WordPress demo for a fictional bicycle workshop. No client work, personal data, real email, or third-party website changes.

## Verified result
Environment: official WordPress Playground, temporary browser-only site; WordPress 7.2 (page generator tag). Actual PHP shortcode executed on WordPress and the simulated inbox uses its database. It is restricted to local site administrators, not a production-ready public contact form.
- 18/18 WordPress fixture checks passed in the actual running WordPress instance (PHP shortcode and database).
- Browser: initial 0 receipts; click Send a new enquiry → 1; click Retry the same enquiry → 1; click Send a new enquiry again with the identical service → 2 distinct request IDs, same service. The rendered result showed both distinct UUIDs and the count.
- SQLite contract (independently reviewed) verifies uniqueness and preservation of the first stored service; does not prove concurrent HTTP safety or MySQL behavior.
- No mail was sent or attempted by the fixture. The simulated inbox is not proof of live SMTP or CRM delivery.
- Refresh check in the fixture simulates GET; no production POST/redirect/GET guarantee. No public guest handling, security audit, performance or load test claimed.

## WordPress fixture output (observed)
PASS actual form renders a WordPress nonce
PASS actual form renders a request ID
PASS nonce and idempotency key are distinct
PASS GET never writes
PASS missing nonce rejected
PASS invalid nonce rejected
PASS invalid input rejected: psl_service
PASS invalid input rejected: psl_id
PASS invalid input rejected: psl_service_array
PASS first POST writes one receipt
PASS retry control shown
PASS apostrophe, Unicode, and markup escaped
PASS same-ID replay does not add a receipt
PASS same ID with changed service does not overwrite
PASS new ID with same contents creates another receipt
PASS status refresh leaves count unchanged
PASS unauthenticated access does not write
PASS no WordPress mail attempts

## Run locally
Open `launch-demo.html` in a browser, then press the launch button. It opens a disposable WordPress Playground from the inline, self-contained Blueprint. The source uses no real data or mail. Initial setup creates a fresh page in that temporary installation. It does not modify any existing WordPress site.
Alternatively use the official Playground Blueprint editor to run `blueprint.json` in a new instance. See https://wordpress.github.io/wordpress-playground/blueprints/using-blueprints/ .
