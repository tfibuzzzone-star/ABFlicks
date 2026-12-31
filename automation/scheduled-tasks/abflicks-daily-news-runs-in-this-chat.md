# ABFlicks daily news (runs in this chat)

- Schedule: `CRON_TZ=Asia/Kolkata 37 9 * * *`
- Enabled on 31 Dec 2026: yes
- Connectors: none listed

## Prompt

Daily news run for abflicks.com (WordPress.com site ID 258869191). The site owner asked for this daily run in this chat, because this chat has the WordPress connector and the original task does not.

1. Read the full newsroom instructions stored in the paused scheduled task (the paused task "TFIBuzzZone daily news") (get_trigger, field "prompt") and follow them exactly: goal, verification rule, naming sources, writing, headlines, SEO, featured image, publishing and report. Leave that task paused.
2. The hourly news task also publishes (7 am to 9 pm India time). List the posts from the last 14 days before choosing stories, and list the latest posts again right before each publish. Skip any story already covered, unless there is a genuinely new development.
3. Load the WordPress tools with ToolSearch first. If they are not available, publish nothing and say so clearly.
4. Do only the news run. Do not change the homepage, film pages, styles, settings or existing posts.
5. Finish with the short report the instructions ask for, in plain words. If no story passes the rules, publish nothing and say so.
