# Security Policy

CtrlPanel is self-hosted software. This page explains how to report a security vulnerability, what's in scope, and what you can expect from us.

## Supported Versions

Fixes ship in the next stable release. We don't backport them to older versions, and we don't support pre-releases.

We accept reports for:

- the latest stable release
- the current `development` branch

If you're on an older version, please upgrade before reporting. If you can't, mention that in your report. For critical issues we may be able to suggest mitigations, even if there's no patch for your version.

## Reporting a Vulnerability

> [!CAUTION]
> Please do **not** open a public issue, discussion, or pull request for security vulnerabilities, and don't talk about them publicly until we've published an official writeup.

Open a private advisory through [GitHub Security Advisories][advisories]. It's the only way to report a vulnerability and the only place where the details belong.

If you like, you can also send `1day2die` or `mrweez_` a direct message on Discord with a link to the advisory, so it doesn't sit unseen. This is totally optional. Just never send vulnerability details over Discord.

### Writing your report

The report form asks for everything we need. A few rules make it easier for both sides:

- **One vulnerability per report.** Separate root causes go in separate reports. The same root cause in several places goes in one.
- **Keep it short.** Lead with the impact and the proof of concept. A long write-up doesn't make up for a missing one.
- **Show, don't describe.** Give exact steps and a working request, script, or screenshots that we can follow on a clean install.
- **State your preconditions.** Tell us which role, settings, or configuration the attack needs.

### AI-assisted reports

We judge the finding, not the tools. If AI helped you, please tick the "This report was submitted with AI assistance" checkbox. It helps us know what to expect and it won't count against you.

AI output isn't evidence though. Before you submit:

- reproduce the issue yourself on a running instance, not just by reading code
- check that the files, routes, and functions you mention really exist
- cut the filler, generic advice, and guesses about what "could" happen

Your proof of concept must show what actually happened on your instance, not what you expect would happen.

When we ask a question, answer it from your own testing. AI is fine for wording or translation, but don't paste in answers you haven't checked.

You should be able to explain your report and answer questions about it. Filling in the proof of concept field isn't the same as providing one that works.

### When we close a report

We may close a report if:

- there's no reproducible proof of concept
- it describes a theoretical or speculative issue
- we can't reproduce it
- we ask a follow-up question and don't hear back within 14 days

You're welcome to come back with the missing details. We won't block anyone for reporting in good faith. We may block accounts that keep sending spam, unrelated reports, or low-quality ones.

### Duplicate reports

Advisories are private, so you can't always know that someone got there first. There's no penalty for sending a duplicate. Here's how we handle them:

- **Same root cause means same issue**, even if you found a different endpoint or payload.
- **The first report with a working proof of concept gets the credit.** An earlier report without one doesn't count until it has one.
- **Already known to us?** If we found it ourselves or already fixed it on `development`, we'll tell you and close the report.
- **Added something important?** If your duplicate shows a bigger impact or a new attack path that changes the severity or the fix, we may credit you too.
- **What we share:** we'll tell you it's a duplicate, but we can't share details from someone else's report.

If you think we got it wrong, reply in the advisory and explain how your finding differs. We'll take another look.

## What to Expect

We're a small team of volunteers, so we can't guarantee response or fix times. We do our best to:

- acknowledge your report within **14 business days**
- triage it and assign a severity within **30 calendar days**

If you haven't heard from us, comment on the advisory again or ping a maintainer on Discord. We'll keep you updated, and we may ask you to retest a fix before or after release. Your report stays confidential until the advisory is published.

## Severity

Maintainers assign the severity. You don't need to calculate a CVSS score. We use [CVSS 4.0][cvss40] as a reference where it makes sense, so if you want to include a vector, please use 4.0 rather than 3.1.

## Disclosure Policy

After a fix is released, we publish the advisory within the window below. These are maximums, not minimums. If the issue carries little risk for users, we may publish sooner.

We don't disclose a vulnerability before there's a fix, unless it's already public or being actively exploited. In that case we publish right away with mitigations.

| Severity | Typical case | Embargo |
|----------|--------------|---------|
| Critical | No account needed, leads to RCE, full takeover, or mass data exposure | 14 days after the fix release |
| High | A regular account leads to RCE, admin access, or other users' sensitive data, or no account is needed for serious but narrower impact | 14 days after the fix release |
| Moderate | Limited impact, or needs a specific non-default configuration | 7 days after the fix release |
| Low | Needs admin or staff access, or very unlikely conditions | With the fix release, no embargo |

These are guidelines, not strict rules. We look at both the access needed and the impact. For example, a staff role with very few permissions that can become a full admin may be rated higher than Low.

When we publish, we release a GitHub Security Advisory. We'll let you know beforehand so you can check your credit.

### Advisory IDs and CVEs

The GHSA ID is our primary identifier, and every published advisory has one. We don't request a CVE for every issue, since getting one can take months. We may request one if the issue is critical enough to need its own global ID, or when we have time to follow it up. If you need a CVE, ask in the advisory thread. Please don't request one elsewhere without talking to us first, so the same issue doesn't end up with two.

Please don't publish or share details before the window has passed. We don't grant a right to unilateral disclosure.

## Scope

We don't run a hosted or SaaS version of CtrlPanel. This policy only covers the code in this repository, and we don't manage or have access to your deployment.

We accept reports for instances that are:

- deployed following the official documentation
- running the latest stable release or the current `development` branch
- free of extensions, themes, and other modifications that alter the database, now or previously

Please reproduce issues on an instance that has never had extensions installed. Extensions can change the database structure, even after removal, which can make an issue impossible to reproduce. If a problem only happens with an extension installed, report it to the extension's author.

Our Docker setup is fine for testing, even though it's still in beta and not ready for production. If a problem comes only from the Docker setup itself, we may treat it as out of scope.

Issues that only happen on misconfigured or unsupported setups are out of scope. We can't verify or support every configuration.

### In scope

- Authentication and authorization bypass
- Remote code execution
- SQL injection
- Cross-site scripting (XSS)
- Server-side request forgery (SSRF)
- Insecure deserialization
- Sensitive data exposure
- Privilege escalation
- Insecure direct object references (IDOR) affecting other users' data

### Out of scope

"Out of scope" means we may close a report without recognition or a fix. It doesn't mean the issue isn't real, and we may still fix it if we have time.

- Third-party extensions, themes, and marketplace addons
- Vulnerabilities in third-party dependencies (report those upstream)
- Forks and third-party distributions
- Pterodactyl and other upstream projects
- Third-party integrations and providers, such as Stripe, PayPal, Discord, or email providers
- The project website, documentation, and marketplace sites, unless the issue also affects the panel
- Issues in a specific operator's deployment, or secrets leaked in one
- Misconfigured, undocumented, or otherwise unsupported deployments
- Reports that don't demonstrate a security impact, including hardening and best-practice suggestions
- Automated scanner or AI-generated output without a reproducible proof of concept
- Disclosure of non-sensitive information, version numbers, or error messages without a security impact
- User or account enumeration without a security impact
- Brute force or missing rate limits without a concrete bypass
- Missing security headers, cookie flags, or TLS config without an exploit
- Self-XSS, clickjacking on non-sensitive pages, CSRF on logout
- Actions an administrator can perform by design, with no privilege boundary crossed
- Issues that only affect the actor performing them
- Denial of service and resource exhaustion
- Social engineering
- Issues requiring physical access to the server

### Testing

- Test against your own instance. Don't use the public demo server, and don't disrupt other users.
- Don't access, modify, or exfiltrate data that isn't yours.
- Don't run denial of service, brute force, or load tests.
- Keep the test footprint small and stop once you've proven impact.

## Safe Harbor

Security research conducted in accordance with this policy is considered authorized. We won't start or support legal action against researchers who:

- act in good faith and follow this policy
- test only against their own instance or an authorized target
- avoid privacy violations, data destruction, and service disruption
- give us a reasonable time to fix the issue before disclosing

This safe harbor only applies to the project. It can't bind third parties, such as hosting providers, Pterodactyl, or other upstream projects. If you're not sure, ask us through an advisory before testing.

## Recognition

We can't offer money, but we do recognize people who report valid vulnerabilities.

### Roles

Confirmed reports earn you a role on our Discord server:

| Role                | Awarded for                                             |
|---------------------|---------------------------------------------------------|
| `Bug Hunter`        | Any confirmed report that meets the requirements        |
| `Golden Bug Hunter` | Maintainer discretion for notable non-critical bugs     |
| `White Hat`         | Maintainer discretion for notable vulnerability reports |

`Golden Bug Hunter` and `White Hat` are extra honors. Maintainers grant them based on the impact and quality of your work, not just the number of reports.

### Hall of Fame

These people have responsibly disclosed vulnerabilities to us. There's one entry per advisory, added after the advisory is published, newest first.

If you accept credit in the advisory, we'll list you here under your GitHub display name. Want a different name, or to stay off the list? Just tell us in the advisory thread.

| Researcher | Finding | Advisory |
|------------|---------|----------|
| [Wiktor Dudek](https://github.com/wiktordudek) | Unauthenticated RCE via Installer Accessible After Installation and Unsanitized Shell Arguments | [GHSA-jmhr-q9q5-fqwh](https://github.com/Ctrlpanel-gg/panel/security/advisories/GHSA-jmhr-q9q5-fqwh) (CVE-2026-34234) |
| [Simba](https://github.com/simbabimba-dev) | Unsafe Dynamic Class Instantiation in Admin Settings Allows Potential Remote Code Execution | [GHSA-vcg3-fjrx-rg5q](https://github.com/Ctrlpanel-gg/panel/security/advisories/GHSA-vcg3-fjrx-rg5q) (CVE-2026-34216) |
| [Simba](https://github.com/simbabimba-dev) | Stored XSS in Admin Role Management via Unescaped DataTable HTML Output | [GHSA-wpqj-xwhq-2mmh](https://github.com/Ctrlpanel-gg/panel/security/advisories/GHSA-wpqj-xwhq-2mmh) (CVE-2026-34246) |
| [Lighthouse Keeper](https://github.com/lighthousekeeper1212) | Missing Authorization on Admin Write Endpoints Allows RBAC Bypass | [GHSA-pxmw-gj52-9p68](https://github.com/Ctrlpanel-gg/panel/security/advisories/GHSA-pxmw-gj52-9p68) (CVE-2026-34358) |
| [R34P3R](https://github.com/knull-reaper) | Stored XSS in Ticket Reply Notifications Allows Session Hijacking | [GHSA-cmrr-q3hw-3vqh](https://github.com/Ctrlpanel-gg/panel/security/advisories/GHSA-cmrr-q3hw-3vqh) (CVE-2026-34241) |
| [Arda](https://github.com/ardapaydin) | Missing Authorization on Admin Datatable Endpoints Allows Unauthorized Access to Sensitive Data | [GHSA-mj5g-j7fq-7hc4](https://github.com/Ctrlpanel-gg/panel/security/advisories/GHSA-mj5g-j7fq-7hc4) (CVE-2026-34233) |
| [Arda](https://github.com/ardapaydin) | Stored XSS vulnerability in TicketsController priority field | [GHSA-2q43-grv2-jxwh](https://github.com/Ctrlpanel-gg/panel/security/advisories/GHSA-2q43-grv2-jxwh) (CVE-2025-25203) |

### Published advisories

Past advisories are listed on the [published advisories page][published].

[advisories]: https://github.com/ctrlpanel-gg/panel/security/advisories/new
[published]: https://github.com/ctrlpanel-gg/panel/security/advisories
[cvss40]: https://www.first.org/cvss/calculator/4.0
