# Video Player & YouTube Playlist Setup

## 1. The custom player

Every lesson uses a custom player built on the YouTube iframe API. The YouTube
iframe is covered by an opaque click-shield, so **none** of YouTube's own
overlay appears:

- No share icon
- No "Watch on YouTube" link
- No YouTube title bar
- No YouTube logo / watermark controls

What you get instead is our own control bar:

| Control | Behaviour |
|---|---|
| Big centre play button | Play / pause (hidden while playing) |
| Click anywhere on the video | Play / pause |
| Seek bar | Drag to any position |
| Time | Current time / total duration |
| Volume | Expanding 0–100 slider; the icon toggles mute and restores the last level |
| Quality | Gear → Quality: **Auto** + every level YouTube reports (1080p/720p/480p/360p). The checkmark follows the quality that is actually playing |
| Speed | Gear → Speed menu: 0.5× → 2× (including 1.25×, 1.5×, 1.75×) |
| Skip | −10 s / +10 s |
| **Fullscreen** | Real fullscreen on the whole player (works on desktop & mobile) |
| Keyboard | `Space`/`K` play, `←`/`→` ±10 s, `↑`/`↓` volume, `M` mute, `F` fullscreen, `0`–`9` seek, `Esc` menus |

> YouTube quality is a *suggestion* — the embed may only offer `auto`. The panel
> never claims a resolution that is not actually playing. True 480/720/1080
> selection needs self-hosted HLS or a provider like Vimeo/Mux/Bunny.

The lesson **starts playing on its own** — there is no press-play step. The embed
starts muted (browsers refuse to autoplay audible media) and the student's own
volume is restored the moment playback begins.

Progress is tracked automatically: only genuine forward playback counts, and a
lesson is marked **Completed** at ≥ 95 %. Nothing is stored if a student skips
ahead. The lesson page also shows a **Watch progress** bar that resumes from the
last saved percentage.

### When a video will not play

The message under the player says what actually went wrong, because
"the video could not load" hid the reason:

| Message | Cause |
|---|---|
| *This video is no longer available* | The video was deleted or made private (code 100) |
| *The owner of this video does not allow it to be played here* | Embedding is switched off for that video (codes 101 / 150) |
| *The video could not load because the request was not accepted* | The embed request was refused (code 153) |
| *The video could not load. Check your connection…* | The player API itself did not arrive |

"Mark as complete" always works, whatever the reason.

### Mark as complete (manual fallback)

Under every video there is a **Mark as complete** button.

- It marks the lesson completed immediately, even if the video cannot load
  (blocked network, restricted embed, student watched on another device, etc.).
- After it is used the button is replaced by a green **✓ Completed** badge and the
  progress bar is hidden.
- Watching to 95 % still completes the lesson automatically; the button is just a
  reliable safety net.

> Fullscreen is a native browser feature, so it must be triggered by a real
> click. The button works normally for students. (Automated test tools cannot
> trigger fullscreen because browsers require a genuine user gesture.)

---

## 2. Import a whole playlist in one click

No need to copy video IDs one by one.

1. Go to **Admin → Courses → (your course) → Edit**.
2. In the **"Import playlist → lessons"** gold box, paste the full playlist
   link, for example:
   ```
   https://www.youtube.com/playlist?list=PLxxxxxxxxxxxxxxxx
   ```
3. Click **Import playlist**.

Every video in the playlist becomes a lesson automatically, in playlist order,
with its title filled from YouTube. Re-running the import is safe: it updates
titles and adds new videos without duplicating or deleting anything you edited.

### Save the course

The import fills the lessons straight away. The **Save course** button in the
top bar then commits the whole course in one request — the title, price,
publishing state, the playlist link and every other field. The individual
fields still save themselves as you type, so the button is the explicit
"everything is done" action rather than the only way to save.

Right after an import the button is highlighted, so it is clear that this is
the next step.

Accepted inputs (all work):

- Full playlist link: `https://www.youtube.com/playlist?list=PL…`
- A watch link that contains the list: `https://www.youtube.com/watch?v=…&list=PL…`
- The bare playlist ID: `PL…`

### Requirements

- The playlist must be **Public** or **Unlisted** (never Private).
- **No API key is required** for playlists up to ~15 videos — the site reads the
  public playlist feed directly.
- For **longer playlists** (or to fill in exact durations), add a **YouTube Data API
  key** — it then fetches the full list through the official API. Set it at
  `Admin → Settings → stats.youtube_api_key` (or `YOUTUBE_API_KEY=` in `.env`).
  Create one free at <https://console.cloud.google.com> → enable **YouTube Data API v3**.
- If you use a key, the Unlisted playlist must belong to **the same Google account /
  Channel as the key**, otherwise YouTube hides it from the API (the feed fallback
  still works in that case).

If the playlist is private or the link is wrong, the admin screen shows a clear error
explaining the fix.

---

## 3. Add or fix a single video (one-click save)

Two ways to attach a single video without hunting for the ID:

- **Existing lesson row** — paste any YouTube link into the
  **"Paste a YouTube link here → one-click save"** box and click **Save ID**.
- **Add a new lesson** — type a title (or leave it blank to use the YouTube
  title), paste the link into the same style box, and click **Save ID + Add**.

Any of these formats work in every "Save ID" box and in the main lesson ID
field:

- `https://www.youtube.com/watch?v=VIDEOID`
- `https://youtu.be/VIDEOID`
- `https://www.youtube.com/embed/VIDEOID`
- `https://www.youtube.com/shorts/VIDEOID`
- a bare `VIDEOID`

The pasted ID is normalised to the bare 11-character ID automatically.

---

## 4. Nightly refresh (optional)

`php artisan youtube:sync` re-syncs every course that has a playlist ID. It runs
daily at 03:30 when the schedule is wired to a cPanel cron:

```
php /home/USER/domains/your-domain.com/artisan schedule:run
```

Set that as a **once-per-minute** cPanel cron job.
