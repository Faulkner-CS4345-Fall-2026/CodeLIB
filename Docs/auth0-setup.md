# Setting up sign-in (Auth0 + Google)

CodeLIB uses [Auth0](https://auth0.com) for accounts. Visitors click **Sign in**, Auth0's
Universal Login page opens, and they continue with Google. CodeLIB never sees a password.

Nothing secret is stored in GitHub or in the `public/` folder. The secrets live in one file on
the server, **outside** the web folder:

```
/home/codelib/codelib-app/config.php     <- you create this once (never in git)
/home/codelib/codelib-app/vendor/        <- Composer packages (uploaded by the deploy)
/home/codelib/codelib-app/data/          <- saved snippets (created automatically)
/home/codelib/www/week12-project/        <- the public website (uploaded by the deploy)
```

Replace `codelib` with your alwaysdata account name if it is different.

---

## 1. Register the app in Auth0

1. Sign in at <https://manage.auth0.com> (a free account is fine).
2. **Applications > Applications > Create Application**.
3. Name it `CodeLIB`, choose **Regular Web Applications**, click **Create**.
4. Open the **Settings** tab and fill in these exact values (https, no spaces):

| Setting | Value |
|---|---|
| **Allowed Callback URLs** | `https://codelib.alwaysdata.net/account/callback.php` |
| **Allowed Logout URLs** | `https://codelib.alwaysdata.net/` |

   For testing on your own computer you can add the localhost versions after a comma:
   `http://localhost:8000/account/callback.php` and `http://localhost:8000/`.

5. Click **Save Changes**.
6. Keep this page open. You need three values from the top of the Settings tab:
   **Domain**, **Client ID** and **Client Secret**.

## 2. Turn on Google as the one sign-in method

1. **Authentication > Social > Create Connection > Google / Gmail > Continue**.
2. Leave the defaults (Auth0's development keys work for testing) and click **Create**.
   For a real launch, add your own Google OAuth client ID and secret here, because the
   development keys are only meant for testing.
3. On the connection's **Applications** tab, switch **CodeLIB** on.
4. So that Google is the only option: **Authentication > Database > Username-Password-Authentication >
   Applications**, and switch **CodeLIB** off.

## 3. Create the private settings file on the server

Connect with SSH (PowerShell):

```powershell
ssh codelib@ssh-codelib.alwaysdata.net
```

Then on the server:

```bash
mkdir -p ~/codelib-app
chmod 750 ~/codelib-app
openssl rand -hex 32          # prints a random string: this is your cookie secret
nano ~/codelib-app/config.php
```

Paste this, fill in your values, then save (Ctrl+O, Enter, Ctrl+X):

```php
<?php
return [
    'base_url' => 'https://codelib.alwaysdata.net',
    'auth0' => [
        'domain'        => 'your-tenant.us.auth0.com',
        'client_id'     => 'paste the Client ID',
        'client_secret' => 'paste the Client Secret',
        'cookie_secret' => 'paste the random string from openssl',
    ],
];
```

Lock the file down:

```bash
chmod 600 ~/codelib-app/config.php
```

(`config/config.example.php` in the repository is the same template with placeholders.)

## 4. Use PHP 8.2 or newer on alwaysdata

The Auth0 SDK needs PHP 8.2+. In the alwaysdata admin: **Web > Sites >** your site >
**PHP version** (or the PHP setting for the site) and pick 8.2 or newer. Save.

## 5. Deploy

Push to `main`. The workflow now also:

1. runs `composer install` (downloads the Auth0 SDK and its HTTP client),
2. uploads the website to `www/week12-project/`,
3. uploads `vendor/` to `codelib-app/vendor/`,
4. warns you in the log if `config.php` does not exist yet.

Tip: run `composer update` once on your computer and commit the `composer.lock` file it creates,
so every deploy installs exactly the same package versions.

## 6. Try it

1. Open <https://codelib.alwaysdata.net/> and click **Sign in** in the menu.
2. Click **Sign in** on the page. Auth0's page opens; continue with Google.
3. You land on **My Entries**. Create a snippet, then use **Sign out**.
4. Open My Entries again while signed out: you are sent back to the sign-in page.
5. Use **Search** (no sign-in needed) to find the snippet.

## Testing on your own computer

```bash
# 1. create a private folder and a config.php in it (base_url http://localhost:8000)
mkdir -p .local-app && cp config/config.example.php .local-app/config.php   # then edit it
# 2. install the packages into it
composer install --no-dev && mkdir -p .local-app && cp -r vendor .local-app/vendor
# 3. start the site
CODELIB_APP_DIR="$PWD/.local-app" php -S localhost:8000 -t public
```

`.local-app/` and `vendor/` are ignored by git.

## Troubleshooting

| What you see | What it means |
|---|---|
| Auth0 error "Callback URL mismatch" | The callback URL in Auth0 must match **exactly**: `https://codelib.alwaysdata.net/account/callback.php` |
| Auth0 error "returnTo ... not allowed" after signing out | Add `https://codelib.alwaysdata.net/` under Allowed Logout URLs |
| "Sign-in isn't set up on this server yet" | `config.php` or `vendor/` is missing on the server. Check step 3 and the deploy log |
| "Sign-in is unavailable" (503) | Something is wrong with the settings or the SDK. The exact reason is in the site's error log |
| "We could not finish signing you in" | The sign-in was interrupted or the cookie secret changed. Try again; if it keeps happening check the error log |
| Fatal error mentioning PHP version | The site is on PHP older than 8.2 (step 4) |
| Signed-in visitors are asked to sign in again after about a day | Expected: the sign-in lasts 24 hours |

If you ever change `cookie_secret`, everyone is simply signed out and signs in again.
