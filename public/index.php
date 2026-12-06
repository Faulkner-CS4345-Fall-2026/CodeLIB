<?php
/**
 * CodeLIB - home page.
 *
 * The hero, the purpose cards and the "snippet of the day" holder. The snippet is
 * filled in by /js/home.js from /api/snippet-of-the-day.php.
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

send_security_headers();   // no session needed: the header menu asks /account/status.php itself

page_start('Home', 'CodeLIB is a library of code snippets you can save, organize, and search.');
?>
    <main id="main-content" tabindex="-1">
        <!-- Hero -->
        <section class="hero" aria-labelledby="hero-title">
            <div class="container hero-inner">
                <img class="hero-logo" src="/assets/CodeLIBImage.svg" alt="" width="112" height="112">
                <h1 id="hero-title">Code<span class="hero-accent">{LIB}</span></h1>
                <p class="hero-tagline">Your personal library of code snippets. Save what works, find it fast, and get inspired by what others have built.</p>

                <form class="hero-search" action="/search/search.php" method="get" role="search">
                    <label class="visually-hidden" for="hero-q">Search snippets</label>
                    <input type="search" id="hero-q" name="q" placeholder="Search titles, code, or tags...">
                    <button type="submit" class="btn btn-primary">Search</button>
                </form>

                <p class="hero-links">
                    <a class="btn btn-secondary" href="/my-entries/my-entries.php">My Entries</a>
                    <a class="btn btn-secondary" href="/about.php">Learn More</a>
                </p>
            </div>
        </section>

        <!-- Purpose cards -->
        <section class="container section" aria-labelledby="purpose-title">
            <h2 id="purpose-title" class="section-title">What is CodeLIB?</h2>
            <div class="grid">
                <article class="card">
                    <h3>Save your snippets</h3>
                    <p>Keep the code you reuse in one place. Create, edit, and delete your own entries whenever you need to.</p>
                </article>
                <article class="card">
                    <h3>Find exactly what you need</h3>
                    <p>Search by keyword or narrow things down with tags and filters to jump straight to the right snippet.</p>
                </article>
                <article class="card">
                    <h3>Learn from others</h3>
                    <p>Browse other people's libraries for ideas and examples. It's built for coders of every skill level, beginner to advanced.</p>
                </article>
            </div>
        </section>

        <!-- Snippet of the day (filled in by home.js, hidden until it loads) -->
        <section class="container section" aria-labelledby="snippet-heading" data-snippet hidden>
            <h2 id="snippet-heading" class="section-title">Snippet of the day</h2>
            <article class="card">
                <div class="snippet-header">
                    <h3 data-snippet-title></h3>
                    <span class="snippet-language" data-snippet-language></span>
                </div>
                <p data-snippet-description></p>
                <pre class="snippet-code" tabindex="0" role="region" aria-label="Code for the snippet of the day"><code data-snippet-code></code></pre>
                <div class="snippet-actions">
                    <button type="button" class="btn btn-secondary" data-snippet-copy>Copy code</button>
                    <span class="snippet-status" role="status" data-snippet-status></span>
                </div>
            </article>
        </section>
    </main>
<?php page_end(['/js/home.js']); ?>
