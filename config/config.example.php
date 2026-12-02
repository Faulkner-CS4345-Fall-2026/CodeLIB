<?php
/**
 * CodeLIB private settings (template).
 *
 * This file is only a TEMPLATE and holds no real secrets. Do not put real values in it.
 *
 * Create the real file on the server, OUTSIDE the public web folder:
 *
 *     /home/<your-account>/codelib-app/config.php
 *
 * (see Docs/auth0-setup.md for the exact steps). It is never uploaded by the deploy
 * and must never be committed to GitHub.
 */

return [
    // The exact address of the site, with https and WITHOUT a trailing slash.
    // For local testing use http://localhost:8000
    'base_url' => 'https://codelib.alwaysdata.net',

    // From your Auth0 application (Applications > CodeLIB > Settings).
    'auth0' => [
        'domain'        => 'YOUR_TENANT.us.auth0.com',   // "Domain", without https://
        'client_id'     => 'YOUR_AUTH0_CLIENT_ID',
        'client_secret' => 'YOUR_AUTH0_CLIENT_SECRET',

        // A long random string that encrypts the sign-in cookie. Make one with:
        //     openssl rand -hex 32
        'cookie_secret' => 'YOUR_RANDOM_64_CHARACTER_STRING',
    ],
];
