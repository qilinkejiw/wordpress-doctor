# Incident response

## Phases

1. **Detect** - confirm user-visible impact and scope.
2. **Contain** - stop the bleeding without destroying evidence.
3. **Diagnose** - identify the earliest failing layer.
4. **Repair** - smallest safe change with rollback.
5. **Verify** - same checks as baseline, plus guardrails.
6. **Review** - timeline, root cause, prevention, owner.

## Severity

- S0: site down, payments/login broken, data loss, security exposure
- S1: widespread errors, indexing blocked, cache corruption
- S2: partial template/feature failure
- S3: cosmetic/metadata

## Containment options

- Put site in maintenance/read-only mode if appropriate.
- Disable the offending plugin/theme in staging first.
- Bypass CDN/page cache only if it is the suspected layer.
- Increase rate limits/timeouts only with evidence.
- Roll back the last change if it correlates and rollback is safe.

## Do not

- Run destructive SQL under pressure.
- Disable security/payment/auth controls to “see if it helps”.
- Delete logs or cache before capturing evidence.
- Make multiple unrelated changes at once.

## Postmortem

- What happened, when, and who was affected?
- Earliest failing layer and root cause.
- Detection gap and response gap.
- Fix, rollback, and verification evidence.
- Preventive action with owner/date.
