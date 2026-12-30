![ConfHarbor](docs/assets/confharbor-logo.png)

[![Documentation](https://img.shields.io/badge/docs-read-006ee6)](https://leon-anavi.github.io/ConfHarbor/)
[![License: AGPL-3.0](https://img.shields.io/badge/license-AGPL--3.0-002b6b)](LICENSE)

**ConfHarbor** is an open source conference management system for ordinary
shared hosting. It takes a conference from the call for papers to the published
schedule, and needs only PHP and MySQL or MariaDB.

What ConfHarbor does for you:

- **Call for papers**: speakers submit and manage proposals with co-speakers,
  links and slides.
- **Review**: the programme committee scores assigned proposals against your
  criteria.
- **Selection**: accept, waitlist or reject, and notify speakers by email.
- **Scheduling**: arrange talks in tracks, rooms and time slots with a visual
  editor which detects conflicts.
- **Publication**: a mobile-friendly programme website with filters and export.
- **Integrations**: a read-only public API for custom websites, sign-in with
  Google or LinkedIn, and a translatable interface.

## ⚙️  Technology

- Programming language: PHP 8.3+
- Back-end framework: Laravel 13
- Database: MySQL or MariaDB
- Front-end: TypeScript, Vue 3, Inertia.js and Tailwind CSS 4
- Documentation: Zensical
- Containers: Docker for development and testing

No queue workers, cron jobs or Node.js are needed on the server. Deploy by
uploading the files with `scp` or FTP.

## 🚀 Getting Started

You host ConfHarbor yourself. See the documentation:

- [Installation](https://leon-anavi.github.io/ConfHarbor/installation/) on
  shared hosting
- [Usage](https://leon-anavi.github.io/ConfHarbor/usage/) for organisers,
  reviewers and speakers
- [Development](https://leon-anavi.github.io/ConfHarbor/development/) with
  Docker

## 📺 Look and Feel

| Public website | Schedule editor |
|---|---|
| ![Public conference programme](docs/assets/screenshots/website.png) | ![Visual schedule editor](docs/assets/screenshots/schedule.png) |
| **Call for papers** | **Proposal management** |
| ![Proposal submission form](docs/assets/screenshots/cfp.png) | ![List of proposals](docs/assets/screenshots/proposals.png) |

The public website is a separate client of the API, so you can adapt it or
replace it for your conference.

## 🚦 Project Status

ConfHarbor is under active development. It was inspired by the needs of
[TuxCon](https://tuxcon.mobi/), a local open source conference in Plovdiv,
Bulgaria, EU.

If you are looking for a more mature open source solution, check out
[pretalx](https://pretalx.com/).

## 🔨 Contributing

Contributions are very welcome. Report bugs and suggest features in the
[issues](https://github.com/leon-anavi/ConfHarbor/issues). To change the code,
start with the
[development guide](https://leon-anavi.github.io/ConfHarbor/development/) and
run `make test` before opening a pull request. Translations are a good first
contribution.

## 💡 Project Information

- [Documentation](https://leon-anavi.github.io/ConfHarbor/)
- [Public API](https://leon-anavi.github.io/ConfHarbor/api/)
- [Source code](https://github.com/leon-anavi/ConfHarbor) and
  [issue tracker](https://github.com/leon-anavi/ConfHarbor/issues)

ConfHarbor is published under the [GNU Affero General Public License 3.0](LICENSE).
It is maintained by [Leon Anavi](https://github.com/leon-anavi).

## 🧭 Users

If you use ConfHarbor for your event,
[get in touch](https://github.com/leon-anavi/ConfHarbor/issues)!
