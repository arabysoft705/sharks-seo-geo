# Sharks SEO & GEO Toolkit

**Free, open-source SEO and GEO (Generative Engine Optimization) tools for WordPress — built Arabic-first.**

[![Tests](https://github.com/arabysoft705/sharks-seo-geo/actions/workflows/tests.yml/badge.svg)](https://github.com/arabysoft705/sharks-seo-geo/actions/workflows/tests.yml)
[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-blue.svg)](LICENSE)

[العربية](#بالعربية) · [English](#english)

---

## English

People increasingly get answers from AI assistants (ChatGPT, Claude, Perplexity, Google AI Overviews) instead of clicking search results. Most tools that help a site show up in those answers are closed and paid, and almost none handle Arabic content properly.

This plugin adds free tools that any WordPress site can offer to its visitors or use for itself.

### Tools

| Tool | What it does |
| --- | --- |
| **SEO & GEO analyzer** | Fetches any public URL and scores it on 23 checks: 13 classic SEO checks (title, meta description, H1, heading order, canonical, noindex, lang, viewport, HTTPS, image alt, content length, internal links, Open Graph) and 10 GEO checks (AI crawler access, llms.txt, structured data, author/E-E-A-T, freshness, question-style headings, lists & tables, concise answer paragraphs, facts & cited sources, FAQ). |
| **AI crawler access table** | Parses `robots.txt` (RFC 9309 longest-match rules) and shows whether GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, Claude-SearchBot, Claude-User, PerplexityBot, Google-Extended, Bingbot and CCBot may read the page. It separates **search** bots (blocking them removes you from AI answers) from **training** bots (a business choice). |
| **llms.txt generator** | Serves an automatic [`/llms.txt`](https://llmstxt.org) built from your pages and posts, with a custom intro. Cached and rebuilt when content changes. |
| **SERP preview** | Live Google result preview for desktop and mobile with pixel-width truncation and character counters. |
| **Schema generator** | JSON-LD for FAQPage, Article, LocalBusiness and Organization, ready to paste. |
| **Keyword density** | Arabic-aware: strips diacritics and tatweel, normalises أ/إ/آ → ا, ى → ي, ة → ه, filters Arabic and English stop words, and shows 1-, 2- and 3-word phrases plus focus-keyword density. |

The interface ships in **English and Arabic** (RTL supported) and is translatable through the included `.pot` file.

### Install

1. Download the latest release ZIP (or clone this repo into `wp-content/plugins/sharks-seo-geo`).
2. Activate **Sharks SEO & GEO Toolkit** in *Plugins*.
3. Go to *Settings → SEO & GEO Toolkit* to configure llms.txt and rate limits.
4. Add a shortcode to any page:

```text
[sharks_seo_geo]                  all tools in tabs
[sharks_seo_geo tool="analyzer"]  SEO + GEO analyzer
[sharks_seo_geo tool="serp"]      SERP preview
[sharks_seo_geo tool="schema"]    schema generator
[sharks_seo_geo tool="density"]   keyword density
```

Requirements: WordPress 6.0+, PHP 7.4+ with the `dom` extension.

### REST API

```http
POST /wp-json/sharks-seo-geo/v1/analyze
Content-Type: application/json

{ "url": "https://example.com/page" }
```

Returns `scores.seo`, `scores.geo`, a list of `checks` (`group`, `id`, `status` = pass | warn | fail, `title`, `message`, `value`), the `crawlers` table and the detected `schemas`.

### Security & privacy

- Remote requests use `wp_safe_remote_get()` and `wp_http_validate_url()`, so private and local addresses are refused (SSRF protection), including after redirects.
- Responses are capped at 3 MB and cached for one hour per URL.
- Per-IP rate limiting (default 10 analyses / 10 minutes; IPs are stored only as salted hashes in transients).
- No external services, no tracking, no account needed. Text tools run entirely in the browser.

### Filters

| Filter | Purpose |
| --- | --- |
| `sharks_seo_geo_rate_limit` | Change the per-IP limit (int). |
| `sharks_seo_geo_llms_txt` | Modify the generated llms.txt body (string). |

### Development

```bash
php tests/run.php          # analyzer + robots.txt parser tests, no WordPress needed
npm install && npm test    # UI tests with jsdom
```

The analyzer (`includes/class-analyzer.php`) and robots parser have no WordPress dependency, so they can be reused in other PHP projects.

### Roadmap

- Site-wide crawl (multiple pages) with an exportable report
- Entity / topical-coverage suggestions
- Gutenberg blocks for each tool
- More languages (French, Turkish, Urdu)

Contributions are welcome — see [CONTRIBUTING.md](CONTRIBUTING.md).

### License

GPL-3.0-or-later. © Eslam Ramadan — [SEO Sharks](https://seosharks.net).

---

## بالعربية

<div dir="rtl">

الناس أصبحت تأخذ إجاباتها من مساعدات الذكاء الاصطناعي (ChatGPT وClaude وPerplexity وملخصات جوجل) بدلاً من الضغط على نتائج البحث. أغلب الأدوات التي تساعد المواقع على الظهور في هذه الإجابات مغلقة ومدفوعة، وتقريباً لا يوجد منها ما يتعامل مع المحتوى العربي بشكل صحيح.

هذه الإضافة تضيف أدوات مجانية يقدر أي موقع ووردبريس يقدمها لزواره أو يستخدمها لنفسه.

### الأدوات

- **محلل SEO و GEO:** يفحص أي رابط عام ويعطيه درجتين: 13 فحص SEO تقليدي، و10 فحوص GEO لمحركات الإجابة (وصول زواحف الذكاء الاصطناعي، llms.txt، البيانات المنظمة، الكاتب و E-E-A-T، حداثة المحتوى، العناوين بصيغة أسئلة، القوائم والجداول، الفقرات المختصرة، الأرقام والمصادر، الأسئلة الشائعة).
- **جدول وصول زواحف الذكاء الاصطناعي:** يقرأ robots.txt ويوضح هل GPTBot وClaudeBot وPerplexityBot وGoogle-Extended وغيرها مسموح لها بقراءة الصفحة، ويفرق بين روبوتات **البحث** وروبوتات **التدريب**.
- **مولّد llms.txt:** ملف `/llms.txt` تلقائي من صفحاتك ومقالاتك مع مقدمة تكتبها بنفسك.
- **معاينة نتيجة جوجل** للكمبيوتر والجوال.
- **مولّد Schema** لـ FAQPage وArticle وLocalBusiness وOrganization.
- **كثافة الكلمات المفتاحية** بدعم حقيقي للعربية: يحذف التشكيل والتطويل، ويوحّد أ/إ/آ و ى/ي و ة/ه، ويستبعد كلمات التوقف العربية والإنجليزية.

الواجهة متاحة بالعربية والإنجليزية وتدعم الاتجاه من اليمين لليسار.

### التثبيت

1. حمّل ملف ZIP من صفحة Releases أو انسخ المستودع داخل `wp-content/plugins/sharks-seo-geo`.
2. فعّل الإضافة من صفحة الإضافات.
3. اضبط الإعدادات من *الإعدادات ← أدوات SEO و GEO*.
4. أضف الكود المختصر `[sharks_seo_geo]` في أي صفحة.

### المساهمة

المساهمات مرحب بها: إصلاح أخطاء، فحوص جديدة، ترجمات. راجع [CONTRIBUTING.md](CONTRIBUTING.md).

</div>
