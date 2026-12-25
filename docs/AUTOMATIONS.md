# StudyFlow Automations

One server cron line runs everything:

```
* * * * * cd /path/to/studyflow && php artisan schedule:run >> /dev/null 2>&1
```

Local testing: `php artisan schedule:work` (keep the terminal open), or use
Panel → Automations → **Run now**.

| Job | Schedule | What it does |
|---|---|---|
| `studyflow:membership-lifecycle` | Daily 07:00 | Renewal reminders 7/3/1 days before expiry (once per end date); expiry → grace period (seat held, last-day reminder) → expired (seat released, deposit settlement pending, waiting list notified); late-fee auto-apply once per overdue period. |
| `studyflow:attendance-alerts` | Hourly | Auto-closes forgotten check-outs 2h after slot end (capped at slot end, overstay flagged); absent-7+days alert to owner/manager (once per week per member). |
| `studyflow:automations` | Daily 08:00 | Recurring monthly expenses auto-create; weekly (Monday) dues reminders to students with balance; daily owner summary (yesterday collection, visits, present now, expiring in 7 days, dues, absent); weekly seat-vacancy alert below 60% allocation; birthday wishes to active students. |
| `studyflow:backup` | Daily 02:30 | Database backup to `storage/app/backups` (SQLite copy / mysqldump), keeps last 14 (`--keep=`). |

## Branch switches (Panel → Automations)

Per branch, owner/manager/superadmin can turn off: daily summary, dues
reminders, absent alert, vacancy alert, birthday wishes. Renewal reminders,
grace release + waiting-list notify, late fee, holiday extension (when the
owner chooses it on the holiday form) and recurring expenses are always on —
they protect revenue and seats.

## Dedupe safety

Every automation is idempotent: reminders keyed by membership + end date,
dues by ISO week, summaries/vacancy/birthday by branch + date in
`automation_runs`, recurring expenses by template + month reference.
Running a job twice never double-notifies or double-creates.
