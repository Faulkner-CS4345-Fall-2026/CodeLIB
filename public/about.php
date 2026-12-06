<?php
/**
 * CodeLIB - About page.
 */

declare(strict_types=1);

require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';

send_security_headers();

page_start('About', 'About CodeLIB, a library of code snippets, and how to contact the development team.');
?>
    <main id="main-content" tabindex="-1" class="container section">
    <h1>About our site:</h1>
    <p>Welcome! CodeLIB is a dedicated library of functional code snippets that can be referenced to either be stored for later use and reference; or to gather inspiration for projects from other people's libraries. </p>
    <p>You should be able to not only create and manage your own libraries but also search the database for other people's entries.</p>

    <h2>Contact The Development Team:</h2>
    <p>If you have any questions or feedback, feel free to reach out to us!</p>
    <p>Email: <a href="mailto:749440@faulkner.edu">749440@faulkner.edu</a></p>
    </main>

<?php page_end([]); ?>
