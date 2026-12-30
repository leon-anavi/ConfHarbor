# Public API

The API is read-only, returns JSON and can be used from other domains. All paths
start with `/api/v1`.

| Path | Returns |
|---|---|
| `events` | Public events |
| `events/{event}` | An event with its tracks, rooms and presentation types |
| `events/{event}/schedule` | Time slots, including breaks |
| `events/{event}/talks` | Accepted talks |
| `events/{event}/talks/{id}` | One talk |
| `events/{event}/talks/{id}/slides` | Slides, if the speaker published them |
| `events/{event}/speakers` | Speakers and their biographies |
| `events/{event}/speakers/{id}` | One speaker |
| `events/{event}/export.{format}` | The programme as `ics`, `csv` or `json` |

`{event}` is the short name of the event. Lists and single items are wrapped in
`data`, except in the exports. Only public events are listed, and talks, speakers
and times appear after the schedule is published.

## Custom websites

- To change settings of the default website, edit `public_html/site-config.js`.
  Set `event` to dedicate the site to one conference.
- To change its design, edit the sources in `frontend/` and rebuild.
- To replace it, write your own client. `frontend/src/api.ts` is a reference.
