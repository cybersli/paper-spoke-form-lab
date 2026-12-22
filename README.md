# Paper Spoke Form Lab

[**Try the WordPress demo →**](https://playground.wordpress.net/?storage=temp&blueprint-url=https://raw.githubusercontent.com/cybersli/paper-spoke-form-lab/main/blueprint.json)

Self-directed AI-assisted exercise for a fictional bicycle workshop, not client work. A PHP WordPress shortcode and local test receipt database demonstrate new enquiries, same-ID replay, and distinct new submissions. The lab is administrator-only, does not collect personal information or send actual messages, and is not a production contact form.

Verified in WordPress 7.2: 18/18 shortcode/database checks; browser clicks changed the receipt count from 0 to 1 to 1 to 2. Read [QA results](QA-RESULTS.md) for scope and limitations. The Blueprint starts a fresh temporary browser-based WordPress site.

- [Plugin source](paper-spoke-lab/paper-spoke-lab.php)
- [WordPress fixture checks](paper-spoke-lab/tests/wp-check.php)
- [Isolated SQLite contract](paper-spoke-lab/tests/storage_contract.py)
- [Blueprint](blueprint.json)
