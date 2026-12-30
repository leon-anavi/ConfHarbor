# ConfHarbor

![ConfHarbor](assets/confharbor-logo.svg){ width="320" }

ConfHarbor is an open source conference management system which runs on ordinary
shared hosting with PHP and MySQL or MariaDB. It is licensed under the
[AGPL-3.0](https://github.com/leon-anavi/ConfHarbor/blob/main/LICENSE).

## Features

- **Call for papers:** speakers submit and manage proposals, co-speakers, links
  and slides.
- **Review:** the programme committee scores assigned proposals against your
  criteria.
- **Selection:** accept, waitlist or reject, with email notifications.
- **Scheduling:** a visual editor for rooms and time slots with conflict
  detection.
- **Publication:** a mobile-friendly programme website with filters and export,
  backed by a public API.

## Parts

| Address | Purpose |
|---|---|
| `/` | Public conference website |
| `/cfp` | Call for papers, for speakers |
| `/cfp/admin` | Administration, for organisers and reviewers |
| `/api/v1` | Read-only public API |

Built with Laravel 13, Inertia.js, Vue 3, TypeScript and Tailwind CSS 4. The
initial code and documentation were AI-generated (OpenCode with Claude).

## Where to start

- [Install ConfHarbor](installation.md) on your hosting.
- [Run your first conference](usage.md).
- [Work on the code](development.md).
