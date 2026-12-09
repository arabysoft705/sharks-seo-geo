# Contributing

Thanks for helping make SEO and GEO tooling free and open. Contributions in English or Arabic are welcome.

## Ways to help

- **Report a bug** — open an issue with the URL you analyzed (if public), what you expected and what you got.
- **Propose a check** — explain the signal, why it matters for search or AI answers, and a source if one exists. Checks should be measurable from a single page's HTML, its `robots.txt` or `llms.txt`.
- **Translate** — copy `languages/sharks-seo-geo.pot` to `sharks-seo-geo-{locale}.po`, translate it, and compile it to `.mo` (Poedit or `msgfmt`).
- **Improve Arabic handling** — stop words, normalisation and question words live in `assets/js/tools.js` and `includes/class-analyzer.php`.

## Development setup

```bash
git clone https://github.com/arabysoft705/sharks-seo-geo.git
cd sharks-seo-geo
php tests/run.php        # PHP tests (no WordPress needed)
npm install && npm test  # JavaScript UI tests
```

To try it in WordPress, symlink the folder into `wp-content/plugins/` and activate it.

## Guidelines

- Follow the [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/) (tabs, Yoda conditions, escaping on output, sanitizing on input).
- Keep `class-analyzer.php` and `class-robots-parser.php` free of WordPress functions so they stay testable.
- Every user-facing string goes through `__()` / `t()` with the `sharks-seo-geo` text domain.
- Add or update a test in `tests/` for every new check or bug fix.
- One topic per pull request; describe what changed and how you tested it.

## Code of conduct

Be respectful and constructive. Harassment of any kind is not tolerated.
