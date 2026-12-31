# Scheduled tasks and alerts

Claude tasks: state on 31 December 2026. Everything else: 22 December 2026. In plain words: [Start here](../docs/00-START-HERE.md#7-the-daily-timetable).

## Claude scheduled tasks

Full prompts are in `scheduled-tasks/`, with settings in `schedule.json`. They live in the owner's Claude account, so moving the website does not move or stop them. The prompts name WordPress.com site 258869191 and must be edited if the site ID changes.

| Task | Runs | On |
| --- | --- | --- |
| Hourly news | Every hour, 7:03 am to 9:03 pm India time | Yes |
| In cinemas daily refresh (edits the older homepage only) | 7:43 am India time | Yes |
| Daily news (runs in this chat) | 9:37 am India time | Yes |
| Daily news, older copy. Holds the rules the one above reads, so do not delete it | 9:37 am India time | No, since 22 December |
| Hourly build toward 80% | Hourly | No |
| Box office collector | 1:11 pm Singapore time | No |
| Pipeline watchdog | 9:17 am Singapore time | No |

The hourly and daily news tasks both publish verified news to the same site. Consider keeping only one.

## Other scheduled jobs

| Job | Where | Notes |
| --- | --- | --- |
| Browser audit | Audit plugin plus a GitHub workflow | Every six hours, run by the host command `wp tfbz-audit tick`. Needs a GitHub token |
| News intake | `github-workflows/news-cron.yml`, a saved copy | Every 30 minutes, only if the repository variable `TFBZ_NEWS_CRON_ENABLED` is `true`. Needs the secret `TFBZ_NEWS_CRON_TOKEN`. Whether it is on could not be read |
| WordPress jobs | Custom plugins | The full list needs `wp cron event list` on the host |
| Uncanny Automator | WordPress | No recipes |
| WordPress.com agent tasks and plugin update schedules | WordPress.com | None |

## Alerts

| Alert | State |
| --- | --- |
| Phone notification from the hourly and daily news tasks | On |
| Phone notification from the box office collector and watchdog | Set up, but both tasks are off |
| Email report from the browser audit | In the code. Delivery not checked |
| Email for new comments and comments awaiting moderation | On |
| Jetpack downtime monitoring | **Off**, so nobody is told if the site goes down |

## Project tasks

`project-tasks/github-issues.json` holds the four open issues. The 82-task plan is in `../archive/project-plans/docs/tasks/baseline-82.json` and `../archive/project-plans/docs/teams/`. The booking task board is `apps/tbz_booking/docs/TASKS.md`. The Jira site contains only Atlassian's sample tasks, so it was not exported.
