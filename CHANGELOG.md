# Changelog

All notable changes to `simple-blog` will be documented in this file.

## 0.10.0 - 2026-12-29

### Added

- Posts in more than one language, turned on by listing them in the new `locales` config (empty by default). Each extra language gets its own index, category pages and feed (`/blog/en`), and versions of the same post are linked to each other in the page and with `hreflang` tags. Requires the new `add_translations_to_blog_posts_table` migration; blogs with a single language can skip it.
- Language and "Same post in another language" fields in the post form, and a language badge in the admin list, when `locales` has two or more.
- API: `locale` and `translation_of` on create and update; `locale` and `translations` in responses and webhooks.
- `seo.site_name`, `blog_name`, `index_title` and `description` accept an array by locale.
- `Jessecruz\SimpleBlog\Support\Locales`, and the `x-blog::alternates` and `x-blog::languages` components.

### Changed

- The sitemap view receives `$listings` (index and categories, by language). Published copies that use `$categories` keep working, listing the default language only.

## 0.9.6 - 2026-11-20

### Fixed

- The mid-article CTA (`mid_cta_view`) never showed on systems with libxml 2.14 or newer, such as Ubuntu 26.04. Those versions parse HTML like HTML5 and keep the `<?xml encoding="utf-8" ?>` prefix the splitter adds as a comment rather than a processing instruction, so the splitter gave up on every post. It now skips the prefix in either form.

## 0.9.5 - 2026-11-20

Published by mistake: same code as 0.9.4, no changes.

## 0.9.4 - 2026-10-23

### Added

- Image uploads.
  - The post form has a new **Images** section that takes the cover and social (`og:image`) images either as a URL or as an upload, with a preview before saving.
  - An **Insert image** button above the body editor uploads an image right away and inserts its Markdown (`![file name](url)`) at the cursor.
  - Files go to the app's default disk (`FILESYSTEM_DISK`) in a `blog` folder, named after the post. When the default is Laravel's private `local` disk, `public` is used instead.
  - Configured by the new `images` block: `enabled`, `disk` (overrides the default disk), `directory` and `max_size`.
  - Only JPG, PNG, GIF and WebP are accepted, checked by content; SVG is refused.
- Uploads are stored as their path on the disk and read back as the disk's URL, so a new `APP_URL` or a CDN applies to every image. `$post->cover_image` and `$post->og_image`, the views, the feed and the API keep returning full URLs, and saving that URL back keeps the upload.
- An uploaded file is deleted once no post uses it as its cover, as its social image or in its body. That happens when it is replaced, removed, switched to a URL or taken out of the body, or when its post is deleted. Only files inside `images.directory` are ever deleted.
- `Jessecruz\SimpleBlog\Support\Images`.
- `simple-blog:install` reminds you to run `php artisan storage:link` when images go to the `public` disk and it isn't linked yet.

### Changed

- The cover image field moved out of **Publishing** and the og:image field out of **SEO**, both into the new **Images** section. Published `post-form.blade.php` copies keep working, with URLs only; republish the admin views to get uploads.
- An image field value that isn't a URL is now read as a path on the images disk. The admin and the API only ever accepted URLs.
- A post's social image (`og:image`, `twitter:image`, JSON-LD `image`, the feed's `media:content`) is always an absolute URL, including on disks that serve relative ones (`/storage/…`).

## 0.9.3 - 2026-10-23

### Fixed

- Every read of a post bumped its `updated_at`, so the sitemap's `<lastmod>`, the feed's `lastBuildDate`, the `article:modified_time` and JSON-LD `dateModified` tags and the API's `updated_at` changed on each visit, telling search engines the post had been edited. Views are now counted without touching `updated_at` or firing the model's `updating`/`updated` events. Posts already read keep the date of their last view until their next edit.

### Changed

- Views no longer count requests from bots (empty User-Agent, crawlers, link previews, AI agents, scripts), reloads of a post within the same visitor session, or `HEAD` requests. Set `views.ignore_bots` / `views.once_per_session` to `false` for the old behavior.

### Added

- `views` config block (`enabled`, `ignore_bots`, `once_per_session`).
- `Jessecruz\SimpleBlog\Support\ViewCounter`, which does the counting (`record($post, $request)`, `isBot($userAgent)`).

## 0.9.2 - 2026-10-22

### Fixed

- `/blog/feed` and `/blog/sitemap.xml` returned 500 (`ParseError: syntax error, unexpected identifier "version"`) on PHP with `short_open_tag=On`. Blade only compiles what PHP's tokenizer reads as HTML, and with short tags on, the `<?` of the XML declaration started a PHP tag, so the line was left uncompiled. The declaration is now built from split strings, and a test tokenizes every view in a `short_open_tag=On` PHP process to keep any literal `<?` out of the views. Republish `feed.blade.php` / `sitemap.blade.php` if you published them.

## 0.9.1 - 2026-10-22

### Added

- Heading anchors: every heading of a post body gets an id built from its text (`## Como começar` → `#como-comecar`, repeats get `-2`, `-3`, …), so sections can be linked to directly, plus a `#` permalink shown on hover (faintly visible on touch screens).
- Table of contents: posts with at least `toc.min_headings` headings (default 3) show a collapsible "In this article" list above the body with their sections and subsections (`toc.depth`, default 2). Levels count from the post's own top heading, so bodies written with `#` or starting at `###` work too.
- `toc` config block (`enabled`, `min_headings`, `depth`, `permalinks`).
- `x-blog::toc` component and `Jessecruz\SimpleBlog\Support\TableOfContents::render($post)`, which returns the body HTML and the table from the same render. The component is included in the `simple-blog-views-public` publish tag.
- `Post::renderedBody()` accepts extra CommonMark extensions; `Jessecruz\SimpleBlog\Support\HeadingAnchors` is the one behind the anchors.

### Changed

- Headings on the post page now render as `<h2 id="…">…<a class="blog-heading-anchor" …>#</a></h2>` instead of a bare `<h2>`. The RSS feed and `Post::renderedBody()` keep the plain headings. Published `show.blade.php` copies keep working unchanged, without anchors or table; republish or copy the new `TableOfContents::render()` call to get them.

## 0.9.0 - 2026-10-22

### Added

- `Jessecruz\SimpleBlog\Events\PostPublished` event, dispatched once per post when it goes live — published right away or reaching its scheduled date — with the post's category and author loaded.
- `simple-blog:announce` command that detects posts that went live and fires the event. The package schedules it on the host's scheduler (`publishing.schedule`, default every minute; `null` to schedule it yourself). Posts are claimed before dispatch, so overlapping runs never announce twice; a failing listener is reported and doesn't block the other posts. Posts that went live more than `publishing.announce_window` hours ago (default 24) are marked without firing, so imports and scheduler outages don't flood listeners.
- Webhooks: every announcement is POSTed as JSON (`{"event": "post.published", "post": {…}}`, the JSON API's post shape) to the URLs in `publishing.webhooks` (`BLOG_WEBHOOK_URLS`), through the queue with 3 attempts, signed with `X-Simple-Blog-Signature: sha256=…` when `publishing.webhook_secret` (`BLOG_WEBHOOK_SECRET`) is set.
- `publishing` config block (`schedule`, `announce_window`, `webhooks`, `webhook_secret`).

### Upgrading

- New migration adding `blog_posts.announced_at`: run `php artisan vendor:publish --tag=simple-blog-migrations` and `php artisan migrate`. Posts already live are backfilled as announced, so nothing is re-sent. Until it runs, `simple-blog:announce` exits with an error explaining this instead of failing on SQL.
- Keep the Laravel scheduler running (`schedule:run` cron or `schedule:work`) for scheduled posts to be announced.

## 0.8.8 - 2026-10-22

### Added

- RSS 2.0 feed at `/blog/feed` (route `blog.feed`) with the latest published posts: title, link, date, author, category, excerpt and cover image (`media:content`), optionally the full rendered body (`content:encoded`). Advertised on every public page with `<link rel="alternate">`. Configured by the new `feed` block (`enabled`, `limit`, `full_content`).
- XML sitemap at `/blog/sitemap.xml` (route `blog.sitemap`) with the index, categories that have published posts and every published post, each with `lastmod`. Configured by the new `sitemap` block (`enabled`).
- `feed.blade.php` and `sitemap.blade.php` views, included in the `simple-blog-views-public` publish tag.
- `Seo::lastModified($post)`: the later of a post's last edit and its publication date.
- `feed` is a reserved post slug (`Post::RESERVED_SLUGS`), rejected by the admin and the API because `/blog/feed` would shadow the post. Rename any existing post with that slug.
- Pagination on the public index and category pages, sized by the new `per_page` config (default 12), with newer/older links and a "Page X of Y" indicator. Posts published at the same time are ordered by id so pages never overlap. Pages past the last one return 404.
- `Seo::canonicalUrl()`: the default public layout's canonical and `og:url` now keep `?page=N` on paginated pages and drop any other query string (e.g. `utm_*`).
- The admin form estimates the reading time from the body (200 words/minute, same as the API) for new posts, until the field is edited by hand. Existing posts keep their stored value. The estimate lives in `Post::estimateReadingTime()`.
- Translated admin notices (post created/updated/deleted, category created/updated/deleted, "category still has posts") and fallback author name ("Equipe"/"Equipo").

### Changed

- **The index subtitle now comes from `seo.description`** instead of the `index_blurb` lang string, which shipped niche copy ("Practical tips on scheduling, clients, WhatsApp…") to every blog. Without `seo.description`, no subtitle is rendered. Set `seo.description` to keep one; it is also the index meta description. The `index_blurb` key was removed.
- Admin validation messages come from the host app's validation translations (the components no longer override them with hardcoded English); field names use the form labels in the current locale.
- The default public layout no longer emits `<meta name="robots" content="index, follow">`, which is the default anyway.

### Fixed

- A post saved before its scheduled date reported a `dateModified` (JSON-LD) and `article:modified_time` earlier than its publication date; both now use `Seo::lastModified()`.
- The admin preview of drafts and scheduled posts was indexable (`index, follow` from the layout). It now sends `X-Robots-Tag: noindex, nofollow` and a `noindex` meta tag.
- The index and category pages loaded and rendered every published post at once.

## 0.8.7 - 2026-10-22

### Fixed

- API dates with an offset were stored by their wall-clock time, ignoring the offset: `2026-10-22T10:00:00-03:00` was saved as 10:00 in a UTC app (3 hours early), and `…13:00:00Z` as 13:00 in an `America/Sao_Paulo` app (3 hours late). `Post` now converts dates to the app timezone before saving, which also covers host code assigning a Carbon in another timezone. Dates without an offset are still read in `app.timezone`.
- The scheduled-post preview notice showed an English month and format on pt_BR/es blogs ("agendado para December 5, 2026 at 09:00"); it now uses the new `datetime_format` lang string ("5 de dezembro de 2026, 09:00").

### Added

- `timezone` config: the timezone editors type publish dates in and readers see them in, while the database stays in `app.timezone`. `null` (default) keeps the previous behavior. Fixes apps running in UTC scheduling posts hours off and showing the next day's date for late-evening posts.
- The admin "Publish at" field shows the timezone it uses (e.g. "Timezone: America/Sao_Paulo (UTC-03:00)").
- `Support\Dates` helper (`timezone()`, `format()`, `local()`, `toInput()`, `fromInput()`) for published views.
- `datetime_format`, `datetime_short_format` and `timezone_hint` lang strings (en, pt_BR, es).

### Changed

- The admin post list formats dates per locale through `datetime_short_format`: `d/m/Y H:i` on pt_BR/es (was the US `m/d/Y H:i` everywhere; en is unchanged).
- Published copies of `index`, `show` and the admin views keep their old date code; republish or switch them to `Dates::format()` to get the timezone conversion.

## 0.8.6 - 2026-10-22

### Added

- `share` config (`networks`, `x_via`): choose which share buttons appear on published posts and in what order. Available: `whatsapp`, `x`, `linkedin`, `facebook`, `telegram`, `email`, `copy` (copy link to clipboard) and `native` (device share sheet via the Web Share API, hidden where unsupported). An empty `networks` array hides the block. Default: `whatsapp`, `x`, `linkedin`, `facebook`, `copy`, `native`.
- `<x-blog::share :post="$post" />` component, backed by the new `Support\Share` resolver, so published views can place the share block anywhere. Included in the `simple-blog-views-public` publish tag.
- Translated `aria-label`s on every share button and a screen-reader announcement when the link is copied (en, pt_BR, es).
- Facebook, Telegram, envelope, link, check and share icons.

### Changed

- The post footer's hardcoded WhatsApp and X links were replaced by the configurable share block; with the default config it also shows LinkedIn, Facebook, copy link and native share. Set `share.networks` to `['whatsapp', 'x']` to keep the previous set.
- The post footer now wraps on narrow screens instead of squeezing the share buttons next to the "More in …" link.
- Share buttons are no longer rendered on the admin preview of drafts and scheduled posts.

## 0.8.5 - 2026-10-06

### Changed

- Post article column widened to `max-w-[680px]` with explicit `text-left` (was `max-w-2xl`) so the reading column is less of a thin strip on desktop.
- Public meta rows (author / date / reading time) and the post footer's "Mais em …" link use stronger contrast (`text-zinc-700 dark:text-zinc-200`) — 0.8.4's `zinc-600` was still weak on light backgrounds.

## 0.8.4 - 2026-10-06

### Added

- `index_blurb` lang string (pt_BR/en/es) shown as the index header subtitle when no category is active — an audience-oriented blurb (agenda, clientes, WhatsApp, gestão para quem atende). Category pages still prefer the category description.
- `mid_cta_view` config: optional host view inserted once inside the post body, between top-level blocks — before the second `<h2>` when the post has two or more, otherwise after the block ending nearest ~40% of the content. Skipped for short posts (fewer than 4 top-level blocks). Receives `$post`; independent from `cta_view`. Backed by the new `Support\ContentSplitter`.
- `date_format` lang string controlling public meta dates: `j \d\e F \d\e Y` for pt_BR and es ("5 de março de 2026"), `M j, Y` for en.

### Changed

- The index listing is now a responsive grid (1 column on mobile, 2 on `md`, 3 on `xl`) inside a `max-w-6xl` container, replacing the narrow single-column list. Posts render as bordered, rounded tiles: cover on top, category eyebrow, title, 2-line excerpt and meta pinned to the bottom. Category chips stay above the grid.
- Listing covers are now full-width 16:10 media (`aspect-[16/10]`, lazy-loaded) instead of 96×96 squares, with `alt` set to the post title.
- `latest_posts` moved to the mono eyebrow above the index title (trailing period dropped); subtitle contrast bumped.
- Meta rows on the index and post pages use `text-zinc-600 dark:text-zinc-300` for better contrast.

### Fixed

- Related ("Relacionados") links on the post page could render invisible or washed out in host apps whose Tailwind build doesn't scan the package views. They now use common high-contrast classes (`text-gray-900 dark:text-gray-100`) with an always-visible emerald underline. Hosts should still add the package views to their Tailwind `content` paths.
- The index header dot pattern no longer depends on the arbitrary `opacity-[0.05]` utility (now an inline style), so a missing utility can't wash out the header.
- Posts without a `cover_image` no longer drop the media slot on the index; a neutral placeholder keeps the listing rhythm aligned.
- Public meta dates showed English month names on pt_BR/es blogs because Carbon's locale isn't synced by `app()->setLocale()`; dates are now formatted with the current app locale.

## 0.8.3 - 2026-09-28

### Added

- Opt-in JSON API under `/api/blog` (`blog.api.*` routes) to list/create categories and list/show/create/update posts, for automations that publish content. Disabled by default: set `BLOG_API_ENABLED=true`.
- `api` config block (`enabled`, `prefix`, `middleware`, `token`, `per_page`).
- `Jessecruz\SimpleBlog\Http\Middleware\ValidateApiToken` — default API guard that checks `Authorization: Bearer {blog.api.token}` and rejects everything while no token is set. Replace it through `api.middleware` to use Sanctum or any other auth.
- Posts created without `published_at` are drafts; `slug` and `reading_time` are derived from the payload when omitted.

## 0.8.2 - 2026-09-28

### Security

- Raised the `league/commonmark` floor to `^2.10`. Earlier 2.x releases are affected by several denial-of-service advisories in the core parser (crafted code fences, reference links, quadratic-time parsing), reachable through `Post::renderedBody()` by any post author.
- Raised the `livewire/livewire` floor to `^3.8.3||^4.3.4`, excluding releases affected by the DOM-based XSS advisory in client-side state handling (Livewire ≤ 3.8.2 and ≤ 4.3.3), which touches the admin panel.

No API or behavior changes. Supported PHP / Laravel / Livewire majors are unchanged; hosts on older Livewire or CommonMark versions will have them upgraded alongside the package.

## 0.8.1 - 2026-09-06

### Changed

- Docs only: the `seo` example in `config/blog.php` and the README now uses Hoot (usehoot.app) as the sample site.

## 0.8.0 - 2026-09-06

### Added

- `seo` config block (`site_name`, `blog_name`, `index_title`, `description`, `image`, `publisher_logo`) feeding titles, meta descriptions, Open Graph tags and the Article JSON-LD on the public pages. Everything is optional; defaults derive from `config('app.name')`.
- `Jessecruz\SimpleBlog\Support\Seo` — resolves those values (`indexTitle()`, `categoryTitle()`, `postTitle()`, `postImage()`, `articleSchema()`, …) so custom views can reuse the same fallbacks.
- Index and category pages now emit a meta description (category description → `seo.description`), `og:description`, and a default `og:image` / Twitter card when `seo.image` is set.
- Post pages fall back to the cover image for `og:image`, emit `article:modified_time`, and the Article JSON-LD now carries `author`, `publisher` (with optional logo), `image`, `dateModified`, `inLanguage` and a full `mainEntityOfPage`.
- Default public layout emits `og:site_name` and `og:locale`.

### Fixed

- Public pages rendered two `<title>` tags: the layout's `@yield('title', 'Blog')` plus the one each view pushes into the `head` stack. The layout no longer emits a `<title>`; every page now has exactly one, and index/category pages get real titles (`{blog_name}`, `{Category} | {blog_name}`) instead of a bare "Blog".
- Post titles are suffixed with the blog name (`{Post} | {blog_name}`) instead of standing alone.

### Changed

- `@stack('head')` moved to the top of the default public layout's `<head>`, before the fixed canonical/robots/OG tags.
- **Custom layouts:** remove any `<title>` from your own public layout — the package pushes one for every page. Layouts that kept `<title>@yield('title', …)</title>` from the old README example will otherwise render two titles.

## 0.7.5 - 2026-06-11

### Added

- `public_back_url` config key — where the "Back to site" link on the public blog index points. Defaults to `'/'` (previous hardcoded behavior); set to `null` to hide the link, mirroring `admin_back_url`.

### Fixed

- `author_model => null` (the default) no longer fatals on the public pages. `Post::author()` used to fall back to the abstract `Illuminate\Database\Eloquent\Model`, which crashed as soon as a view touched the relation; it now binds to a concrete model with an always-false constraint, so the relation stays callable and simply resolves to no author (name falls back to "Team", avatar to `null`).
- Eager-load the `author` relation on the public index and category listings, removing an N+1 introduced when the templates started rendering author name/avatar per post.

### Changed

- `orchestra/testbench` dev constraint now allows `^11.0`, matching the Laravel 13 entry already exercised in CI.

## 0.7.0 - 2026-06-11

### Added

- `<x-blog::squiggle />` component — a hand-drawn SVG underline accent. It inherits its color from `text-*` classes (`currentColor`), so host apps can retheme it with a single utility class.
- **Breaking**: the `Author` contract gained `getBlogAuthorAvatarUrl(): ?string`, surfaced in the templates through `Post::authorAvatarUrl()`. Host models implementing the contract must add the method (returning `null` is fine — the templates fall back to an initials badge).

### Changed

- Redesigned the default public templates (`index`, `show`) with a more editorial layout while keeping the neutral zinc/emerald palette and dark mode support: serif-italic display title with a squiggle accent on the index, category navigation as bordered chips, mono uppercase category eyebrows, mono meta lines with ✦ separators, thick accent underline on hovered titles, serif-italic excerpt lede on the post page, and accent-underlined links, accent blockquotes and list markers in the post body typography. Apps that published the views (`vendor:publish --tag="simple-blog-views-public"`) are unaffected; republish to adopt the new defaults.

### Documentation

- Republished release carrying the `0.6.0` changelog entry. The `0.6.0` feature code (the `simple-blog:install` command) is unchanged; this patch only adds its changelog entry, which landed after `0.6.0` was already tagged. No functional changes.

## 0.6.0 - 2026-06-09

### Added

- `simple-blog:install` command. One idempotent command publishes the config and migrations, registers the Tailwind v4 source by injecting `@import '../../vendor/ojessecruz/simple-blog/resources/css/simple-blog.css';` into `resources/css/app.css` (right after the `@import "tailwindcss";` line, or prepended when absent), and offers to run the migrations. A clean install is now `composer require` → `php artisan simple-blog:install` → `npm run build` instead of hand-editing CSS. Re-running is safe — it never duplicates the import — and when `resources/css/app.css` is missing it prints the line to add manually.

## 0.5.1 - 2026-06-09

### Added

- Tailwind v4 CSS source entrypoint at `resources/css/simple-blog.css`. It registers the package views via `@source`, so a consuming app enables the package's styling with a single `@import '../../vendor/ojessecruz/simple-blog/resources/css/simple-blog.css';` from its main stylesheet instead of hardcoding the vendor path. Without it, Tailwind v4 never scans the package and the blog renders unstyled. The `@source` path is resolved relative to the package file, so it survives host-app restructuring.

### Documentation

- The Tailwind setup step moved into the Installation section (was buried under "Customizing the layout"), since it affects every install — the default styling renders broken without it. The README now documents both the Tailwind v4 (`@import`) and v3 (`tailwind.config.js` `content`) wiring.

## 0.5.0 - 2026-06-08

### Added

- Livewire 4 support. The `livewire/livewire` constraint widens to `^3.5||^4.0`, so the package installs cleanly alongside either major version. The full test suite passes against the Livewire 3.5 floor (with Laravel 11) and against Livewire 4.3 (with Laravel 12).

### Fixed

- Admin Livewire components are now registered under dotted names (`blog.admin.post-index`, `blog.admin.post-form`, `blog.admin.category-index`) instead of `blog::admin.*`. Livewire 4 reserves `::` for namespace resolution and would fail to resolve the `::`-style names, throwing `ComponentNotFoundException`. The new names resolve identically on Livewire 3 and 4. Routing is unaffected (admin routes reference the component classes directly).
- `Post::published()` scope now uses the `scopePublished()` naming convention instead of the `#[Scope]` attribute. The attribute (`Illuminate\Database\Eloquent\Attributes\Scope`) only exists in Laravel 12+, so on Laravel 11 the scope threw `ArgumentCountError`. This is the version range declared in `composer.json` (`illuminate/contracts: ^11.0`) but was never exercised in CI, which only ran Laravel 12/13. The conventional `scopePublished()` works across Laravel 11/12/13.

## 0.4.3 - 2026-05-04

### Fixed

- "Mark as draft" checkbox and label now follow dark mode: explicit `text-zinc-900 dark:text-zinc-100` on the label and `bg-white dark:bg-zinc-900` on the checkbox so it stops rendering as a bright white square against the dark card.

## 0.4.2 - 2026-05-04

### Changed

- Post form now uses `max-w-7xl` to match the post index, giving the split-view editor and preview panes enough horizontal room on wide screens.

## 0.4.1 - 2026-05-04

### Fixed

- Dark mode text color on form controls and ghost-style buttons across the admin views (status filter, search, post form fields, "Categorias" / "Ver" / "Cancel" buttons). User-agent stylesheets and inconsistent preflight loading were leaving these elements with black text on the dark background.

## 0.4.0 - 2026-05-04

### Added

- Dark mode support across all public and admin views via Tailwind `dark:` variants. The host app's Tailwind config controls the strategy (`media` or `class`).
- Translation support with built-in `en`, `pt_BR`, and `es` locales. New `locale` config key in `config/blog.php` — `null` follows `app()->getLocale()`, a string pins the blog to that locale. Custom translations can be added via `vendor:publish --tag="simple-blog-lang"`.
- Split-view toggle in the post form: two icon buttons switch between Markdown-only editing and a side-by-side editor + live preview. The preview renders through the same `Str::markdown()` pipeline as the published post and uses inline styles, so it does not depend on the `@tailwindcss/typography` plugin in the host app.

### Changed

- Medium-style cover image on the post page: edge-to-edge on mobile, breakout past the prose column on desktop, and a fixed 16:9 aspect ratio so covers render consistently regardless of source dimensions.
