# Bible Study Platform

Bible Study Platform is a Nuxt-powered Bible reading application focused on clean reading, historical context, and church teaching side by side. The interface is built to feel calm and uninterrupted: changing books, chapters, or verses updates the page in place without breaking study flow.

## What The App Does

- Lets readers choose a Bible book and valid chapter from built-in canon metadata
- Displays the selected chapter in a central reading panel with serif scripture typography
- Loads historical context for the active verse in the left panel
- Loads teachings and interpretation notes for the active verse in the right panel
- Highlights the selected verse and updates the side panels dynamically
- Uses compact sticky sidebars with scrollable content for larger study notes
- Includes local sample study data for `John 3`, plus an older `John 1` demo sample
- Loads complete public-domain `Douay-Rheims` and `CPDV` Bible text from frontend chunks without calling the API
- Keeps `NRSV-CE` selectable, with a notice that its text is not bundled
- Uses local sample study data for supported demo passages when study APIs are unavailable
- Keeps existing content on screen while background refreshes complete

## SPA Behavior

This project is delivered through Nuxt with client-friendly reading behavior.

- There is no full-page reload when the user clicks a verse or changes a selection
- Data fetching is coordinated in app state, not inside the browser navigation flow
- Async requests are race-safe, so stale responses do not overwrite newer selections
- Loading indicators are only shown for first-load states; later updates happen in the background with lightweight status text
- Book and chapter changes automatically refresh the Bible text, historical context, and church teachings
- Verse selection updates contextual sidebars immediately

## Tech Stack

- Nuxt 4
- Vue 3
- Pinia
- Tailwind CSS v4
- Nuxt runtime config
- `ofetch`

## Project Structure

```text
src/
  app.vue         Nuxt app entry
  components/
    bible/        Reader UI and verse interactions
    common/       Shared empty/error/loading states
    layout/       App shell and top controls
    panels/       Historical and teaching side panels
  composables/    Shared reader orchestration
  layouts/        Nuxt layouts
  pages/          Nuxt pages
  services/       API access and local sample content
  stores/         Pinia stores for selection and fetched data
  utils/          Canon metadata, async helpers, bookmark persistence
nuxt.config.ts    Nuxt application configuration
tests/            Lightweight regression tests
```

## Requirements

- Node.js 22+ recommended
- npm 10+ recommended

## Getting Started

1. Install dependencies:

```bash
npm install
```

2. Start the development server:

```bash
npm run dev
```

3. Open the local Nuxt URL shown in the terminal.

## Environment Configuration

The frontend reads its API base URL from `NUXT_PUBLIC_API_BASE_URL`.

Example:

```bash
NUXT_PUBLIC_API_BASE_URL=http://localhost:3000
```

Backward-compatible fallback:

```bash
VITE_API_BASE_URL=http://localhost:3000
```

If no API base URL is set, the app uses local sample study data.

## API Response Cache

Browser API `GET` responses are cached in memory and IndexedDB. Cache keys include the API base URL, endpoint, and sorted query parameters, so Bible chapters are separated by book, chapter, language, and translation. Bible chapters stay fresh for seven days; history, teachings, combined study payloads, and public knowledge references stay fresh for one day.

Fresh cached responses return immediately. Older responses up to 30 days old are also shown immediately while a background request refreshes the cache. Responses older than 30 days are fetched from the API before being shown. Cache storage is limited to 400 entries in IndexedDB and 100 in memory, and storage errors do not prevent API requests.

Only `GET` responses use this cache. AI answers and feedback are `POST` requests and continue to call the API each time; private authenticated responses are not stored in the browser cache.

## Included Sample Data

The app ships with complete frontend Bible text for `Douay-Rheims` and `CPDV`. Study panel sample content is available for:

- `John 3`
- `John 1`
- Historical context entries tied to the chapter and selected verses
- Church teaching summaries tied to the chapter and selected verses

Bible text notes:

- Bible chapters are loaded from lazy frontend data chunks and do not call the Bible API endpoint
- `NRSV-CE` is selectable but has no bundled text; use a licensed source before enabling its content

## API Contract

The study panels use these API endpoints:

- `GET /history?book=<book>&chapter=<chapter>&verse=<verse>`
- `GET /teachings?book=<book>&chapter=<chapter>&verse=<verse>`

Bible chapters are loaded from frontend data and do not use `GET /bible`.

Expected response shapes:

```json
{
  "verses": [
    { "verse": 1, "text": "In the beginning..." }
  ]
}
```

```json
{
  "items": [
    "Historical note or teaching item"
  ]
}
```

## Available Scripts

Run the development server:

```bash
npm run dev
```

Run tests:

```bash
npm run test
```

Build for production:

```bash
npm run build
```

Run the full validation flow:

```bash
npm run check
```

Preview the production build:

```bash
npm run preview
```

## Testing

The project includes lightweight regression coverage for:

- Bible book metadata and chapter validation
- Bookmark parsing and persistence safety
- Async resource handling and stale-request protection

## Current UI Features

- Minimal top bar with compact `Book` and `Chapter` selectors
- Responsive 3-column study layout
- Continuous Bible reading flow instead of boxed verse cards
- Individually selectable verses with clear active-state highlighting
- Scrollable side panels for long historical and doctrinal content
- Clean white reading interface optimized for readability

## Notes For Future Development

- The routing layer is intentionally minimal and can later support deep-linked books, chapters, and verses
- Bookmark persistence is local-only today and can later be replaced with user accounts or server sync
- The app already separates fetching, presentation, and selection state, which should make future feature work easier
