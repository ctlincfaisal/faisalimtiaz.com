# Import the October 2026 marketing backup

This is a one-time, append-only business-data import. It reads SQL INSERT
literals; it does not execute the backup's CREATE, ALTER, DROP, or other SQL.
The import migration is deliberately outside `database/migrations`, so ordinary
deployments and fresh application installs do not import private customer data.

## Deployment

1. Back up the current database.
2. Deploy the new application files, normal schema migration, and
   `database/legacy-migrations` directory.
3. Upload the original `faisalimtiaz.sql` into
   `storage/app/private/legacy-import/faisalimtiaz.sql` on the server. This file
   is private and ignored by Git, so pushing application code does not upload it.
   A private local copy of the supplied backup has already been placed there.
4. From the application directory, run:

```bash
php artisan migrate --force
php artisan config:clear
LEGACY_IMPORT_OWNER_EMAIL="YOUR_EXISTING_ACCOUNT_EMAIL" php artisan migrate --path=database/legacy-migrations --force
php artisan optimize:clear
```

Replace `YOUR_EXISTING_ACCOUNT_EMAIL` with the login email of the admin account
that should receive the records. The importer requires an existing account; it
never guesses an account, creates login credentials, or changes a subscription.

For a different private input path, set `LEGACY_IMPORT_SQL_PATH` alongside
`LEGACY_IMPORT_OWNER_EMAIL` in the import command. Clear the config cache first
as shown above. Do not put the SQL backup under `public` or `storage/app/public`.

The command prints inserted, existing, mapped, and flagged record counts only.
An account error, missing input, broken parent link, or conflicting ownership
of a website causes the entire data transaction to roll back.

## Recoverable data in the supplied file

| Data | Source rows / recovered records |
| --- | ---: |
| Templates | 15 |
| Reconstructed leads | 285 unique valid email addresses |
| Unsubscribes | 29 |
| Contact submissions | 27 |
| Sent email history | 179 |
| Initial email tracking | 630 |
| Follow-up history | 18 |
| Follow-up tracking | 24 |
| Website visits | 542 |
| Website clicks | 223 |
| Historical connected websites | 2 |

These are source counts; fewer inserts are expected if equivalent records
already exist in the destination account. Other tenants' records are never
used for deduplication or changed.

## Import behavior

- Old IDs are mapped to new IDs using `legacy_import_records`. Original foreign
  keys are remapped, so existing records and ID collisions are safe.
- Running the importer again with the same file reuses that mapping. It
  leaves a user's later edits to existing records unchanged. Existing
  templates are reused only when their names, subjects, content, and subject
  variations match. Existing leads retain their names, categories, company,
  and status.
- All 285 recovered contacts can be retained. Six match the old unsubscribe
  list, so 279 are not unsubscribed. The unsubscribe table is restored first,
  and normal campaign audience selection continues to suppress opted-out
  addresses. No emails are sent and no queue jobs are created by this import.
- Reconstructed leads receive the category `Legacy import (October 2026)`.
  Available contact-form names are used; missing company/name fields remain
  empty. Imported lead creation timestamps reflect this import. `contacted`
  is derived from a delivered/sent message or recorded open; an open is never
  treated as a reply. Original message, submission, and analytics dates remain
  as exported in the backup.
- Templates and email bodies are preserved as plain text, matching the old
  system. The source has no reliable per-recipient success/failure counters:
  historical delivery status is preserved, while the new numeric counters
  remain zero rather than inventing exact totals.
- Four old pending initial emails are archived as `failed`, with an explicit
  import note in `delivery_error`. Any pending follow-ups in a future backup
  are treated the same way. They are never resumed or scheduled automatically.
- Thirteen templates reference attachment files absent from the supplied SQL.
  Missing attachment references are cleared in usable records and preserved
  in the import-map notes. Back up/upload the original attachment files or
  reattach them through the template editor. The SQL alone cannot restore files.
- Existing destination websites are reused. New historical websites are
  created disabled for analytics history; enable them deliberately if needed.
  A domain already owned by another tenant blocks the import.
- Original tracking IDs are retained where possible. If a tracking ID belongs
  to a different tenant or email, a new UUID is allocated for the recovered
  record and the original is recorded in notes. Existing tracking records are
  retained without overwriting more recent activity.
- Login credentials, authentication tokens, migration history, failed jobs,
  and operational queue state are not restored. The source has no newer
  campaign, SMTP settings, signature, billing, or AI chatbot records to recover.

## Rollback and verification

The two migration `down()` methods deliberately retain recovered business data
and its import map. Ordinary migration rollback must not erase imported rows
that users may have edited or linked to new activity. Re-running the import
migration remains safe because its record map is retained. To reverse an
import completely, restore the database backup taken before importing.

Verify the destination account in Templates, Leads, Sent Emails, and website
analytics. Check the CLI summary for attachment/status flags. The private
source file should remain secured with the application's backups, outside
public web access.
