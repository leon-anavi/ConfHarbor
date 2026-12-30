# Development

All you need is Docker with Compose, and `make`.

```sh
make setup                                   # build, install, start, migrate
make admin EMAIL=you@example.org NAME=you    # create an administrator
```

The site is at <http://localhost:8080> and outgoing mail is caught at
<http://localhost:8025>.

| Command | Does |
|---|---|
| `make up` / `make down` | Start or stop the environment |
| `make test` | Run PHPUnit against MariaDB |
| `make build` | Type check and rebuild the web assets |
| `make release` | Build the deployment archive |
| `make docs` | Preview this documentation at <http://localhost:8000> |

## Layout

| Path | Purpose |
|---|---|
| `public_html/` | Web root: public website, plus `cfp/` and `api/` |
| `confharbor/` | Laravel application, configuration and uploads |
| `frontend/` | Source of the default public website |
| `docs/` | This documentation |

## Documentation

The pages in `docs/` are built with [Zensical](https://zensical.org/) and listed
in `zensical.toml`. A GitHub Actions workflow publishes them to GitHub Pages when
they change on the `main` branch.

## Contributing

Commits with AI-generated content must carry an `AI-Generated:` line naming the
tool, followed by the contributor's `Signed-off-by` (`git commit -s`).
