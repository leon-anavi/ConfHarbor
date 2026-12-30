# Configuration

Settings are in `confharbor/.env`.

## Address

`APP_URL` is the public address of the site. Links in emails and the sign-in
redirects are built from it.

## Email

The web installer selects `sendmail`. If your host requires SMTP, set:

```ini
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.org
MAIL_PORT=587
MAIL_USERNAME=conf@example.org
MAIL_PASSWORD=your-password
MAIL_FROM_ADDRESS=conf@example.org
```

## Slide uploads

`MAX_SLIDES_MB` limits the size of slides (default 20). PHP's
`upload_max_filesize` and `post_max_size` must allow at least as much.

## Sign-in with Google and LinkedIn

The buttons appear once a provider is configured:

```ini
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
LINKEDIN_CLIENT_ID=
LINKEDIN_CLIENT_SECRET=
```

Register these redirect URLs with the providers:

```
<APP_URL>/cfp/auth/google/callback
<APP_URL>/cfp/auth/linkedin/callback
```

LinkedIn needs the *Sign In with LinkedIn using OpenID Connect* product.
