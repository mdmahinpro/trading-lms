# Project Specification — Trading Education Platform (LMS)

> **Internal engineering brief.** This is the original product spec, adapted for the repo:
> commercial figures (budget, quotes, client names, reference-site comparisons) were removed
> because this repository is public. Business details live with the project owner.

**Reviewed:** 10 December 2026 · **Status:** build in progress

---

## 1. Overview

A forex/binary trading education platform: public marketing site, student LMS area, and
admin back office. Black & gold theme. English content, mobile-first (most traffic is mobile).

**Audience:** beginner → intermediate traders (Bangladesh + international).

---

## 2. Sitemap

| # | Page | Purpose |
|---|------|---------|
| 1 | **Home** | Landing page with all sections (Section 3) |
| 2 | **Courses & Services** | Course listing with prices + per-course enroll |
| 3 | **Contact Us** | Contact + support ticket portal + community links |
| 4 | **Support Portal** | Ticket list + new ticket conversation |
| 5 | **VIP Status Check** | Broker + Account ID + email check |
| 6 | **Footer pages** | About, Terms & Policies, Privacy |

Top nav: **Home | Courses & Services | Contact Us** + gold **Join Now** (→ Telegram community).

---

## 3. Home page sections

### 3.1 Header
Logo left; sticky on scroll; hamburger on mobile. **No Enroll button in header.**

### 3.2 Hero
- Headline + subtext.
- **No Enroll button** — hero CTA links to Courses.
- **Next-batch countdown** (Days / Hours / Mins / Secs), date editable in admin.
- Four pills: Premium Monthly Rewards / Live Market Analysis / Dedicated Premium Support / Meet Your Mentor.

### 3.3 Academy
Description + mentor photo cards with badges + **2 academy videos** (future: Forex, Crypto, Binary account-opening tutorials).

### 3.4 VIP member status checker *(core feature)*
Form: **broker** dropdown, **Account ID**, **email of trading account**, gold **Check My Status**.
Backend checks Account ID + email against the VIP members table; returns only *active / not found*.
Never a public signup. Admin adds/removes members (manual or CSV import).

### 3.5 Stats bar
4 animated counters (subscribers, active traders, active students, years) — values editable in admin.

### 3.6 Services (3 cards; free course first)
1. **Forex Trading Advance Course** — beginner→advanced masterclass. Price set per course by admin.
2. **Premium Live Trade Support** — live analysis & trade guidance (free tier available).
3. **Trading Consultation** — personalised forex & stock guidance.
Enroll buttons live **only on the course detail page**.

### 3.7 Quote / career section
Mentor quote + photo.

### 3.8 Mentor section
Profile card, verified badge, stats; account-setup explainer; **must keep risk disclaimer** ("Trading involves risk…"), no profit guarantees.

### 3.9 Open your trading account (affiliate)
Broker selector (default Exness) + **New Registration** / **Change Partner** actions.
Broker cards: **Exness, Quotex, Binance, Pocket Option** — each with the owner's affiliate link.
Show the broker matching the trading type (Forex → Exness, Binary → Quotex, plus Binance).

### 3.10 Connect with us
Telegram, YouTube, Facebook, TikTok, Instagram cards with handle + follow button.

### 3.11 Inside the Academy
Embedded video + checklist (personalised experience, proven strategies, multiple topics).

### 3.12 Testimonials
Big stat + cards (photo, name, 5 stars, review). **Real testimonials only.**

### 3.13 FAQ (7 questions, accordion)
Must include: *Does the course guarantee profit?* → **No; trading involves risk.**

### 3.14 Get in touch
Email Us, Support Ticket, live chat. **No phone number anywhere on the site (client instruction).**
Support portal: "Your conversations live here."

### 3.15 Community
2 Telegram channels (live signals + official), plus public/personal IDs and group — QR codes where supplied.

### 3.16 Footer
Logo, about text, About/Terms/Privacy, response-time note + "available 24/7".

### 3.17 Chat widget
Floating bottom-right on all pages (support chat / ticketing / AI chat).

---

## 4. Functional requirements

| Feature | Detail |
|---|---|
| Admin panel | Edit batch date, stats, courses & prices, services, testimonials, FAQs, socials, broker links, mentor |
| VIP checker | VIP table (broker, Account ID, email, status); admin CRUD + CSV import; public check returns status only |
| Enrollment | Per-course price; enroll on detail page; **payment verified before approval** |
| Support tickets | User submits → admin replies → user sees thread; email notify admin |
| Contact form | Emails owner + stored in admin |
| Countdown | Reads batch date from admin, ticks each second |
| Registration | New accounts **pending** until admin approves; approval email; cannot log in before |
| Enrollment approval | Approved courses appear in *My Courses*; nothing visible before approval |
| My Courses | Enrolled courses, lessons, progress |
| Video + progress | Lessons play in custom player; lesson marked complete on finish/≥95% |
| RAG AI chat | Answers **only** from one knowledge-base document (Section 13) |
| Video hosting | YouTube unlisted playlist + Data API (Section 14) |
| Animations | Client-side only — works on shared hosting (Section 15) |
| New course | Admin creates course + playlist; lessons auto-sync |
| Player share OFF | No share / Watch on YouTube / suggestions (Section 14) |
| Responsive | Mobile-first, tested on phones |
| SEO | Titles, meta, Open Graph, sitemap, fast load |
| Analytics | GA / Meta Pixel if IDs supplied |

---

## 5. Payments (open item)
Course price is **admin-set per course**; payment is verified **before** enrollment approval.
Method (manual bKash/Nagad vs SSLCommerz/Stripe/Paddle) is **still to be confirmed**.

---

## 6. Tech stack
**Laravel 12 + MySQL/MariaDB + Blade/Alpine/Tailwind** — runs on shared hosting, VPS, or own PC server.
(Next.js ruled out: needs a VPS. WordPress only if budget is tight.)
Production target: **shared hosting (Hostinger)**; own PC server for staging.

---

## 7. Content needed from owner
Brand/logo · mentor name/photo/bio · course names/prices/bullets · broker affiliate links ·
initial VIP CSV · batch date · real stats · real testimonials · final FAQ · Telegram links + QR ·
social links · academy video · contact/support email · payment choice + account details ·
RAG source document · YouTube playlists + API key · approval-email wording · hosting/domain ·
giveaway details · thumbnails.

---

## 8. Confirmed decisions

| # | Decision |
|---|---|
| C1 | Black & gold theme site-wide |
| C2 | Pages: Home, Courses, Services, Contacts |
| C3 | Free course listed first on Courses |
| C4 | Renamed hero pills (above) |
| C5 | Monthly giveaways section (winners picked in Telegram) |
| C6 | Next-batch countdown kept |
| C7 | Brokers by trading type (Exness / Quotex / Binance / Pocket Option) |
| C8 | VIP checker = broker + Account ID + email |
| C9 | 2 academy videos + future tutorials |
| C10 | 2 Telegram channels + IDs |
| C11 | Socials: YouTube, Facebook, TikTok, Instagram |
| C12 | Telegram in contact section |
| C13 | **No phone number anywhere** |
| C14 | Footer response time + 24/7 note |
| C15 | Support tickets — *undecided by client*; keep as option |
| C16 | Real testimonials only |
| C17 | Comments — future, not v1 |
| C18 | Clean, simple, sharp design; admin can add courses |
| C19 | Mentor verified card (Forex, Futures, Stocks, Options) |
| C20 | Keep hooks for future premium/VIP launch |
| C21 | **Enroll only on course detail pages** |
| C22 | Registration + admin approval before login |
| C23 | My Courses panel with completion marks |
| C24 | Enrollment approval gates visibility |
| C25 | RAG chat grounded in one document |
| C26 | YouTube unlisted playlist for video hosting |
| C27 | VIP list managed in admin |
| C28 | Admin can add new courses anytime |
| C29 | **Player share OFF** |
| C30 | Buy → approve → My Courses |
| C31 | Shared-hosting compatible |
| C32 | MySQL on same server |
| C33 | Per-course price set by admin |
| C34 | Production on shared hosting |
| C35 | Animations client-side only |

**Open:** payment method · final support-ticket yes/no · giveaway details.

---

## 9. Delivery checklist
Responsive on mobile+desktop · VIP checker tested (real + fake) · countdown date correct ·
payment flow end-to-end · all links verified · ticket flow tested · SEO + sitemap + SSL ·
admin walkthrough recorded · **no third-party branding copied** · giveaway correct ·
**no phone number** · real testimonials only · **player share OFF verified** ·
admin can add course + playlist → appears after approval · DB backup tested.

---

## 10. LMS flow

1. Register → account **PENDING**.
2. Admin approves/rejects; approval email; login blocked until approved.
3. Browse courses → open detail page → **Enroll / Buy** (payment verified here for paid courses).
4. Admin approves enrollment → course appears in **My Courses**.
5. Play lessons → completion marks; per-course progress (e.g. 3/10).

Admin: users, enrollments, courses/lessons/playlists, VIP list, progress view.

---

## 11. AI chat (RAG)
One source document → chunked → embedded → vector store. Answers **only** from retrieved chunks.
If the document lacks the answer, reply "I don't have that information — please contact support."
Admin uploads/replaces the document; index rebuilds automatically.
Suggested: OpenAI embeddings + small chat model, or Gemini free tier to start.

---

## 12. Video hosting
- One **unlisted** YouTube playlist per course; `playlistItems.list` + `videos.list` for structure/duration.
- Free YouTube Data API quota is ample for syncing.
- Unlisted is **not piracy-proof** (a video ID can be extracted). Paywall = login + enrollment gate.
- For stronger protection later: Bunny Stream / Vimeo Pro (domain-restricted, signed URLs).
  Keep the player provider-agnostic.
- Player: IFrame API, `controls=0`, `rel=0`, `youtube-nocookie`, custom controls.
  Autoplay starts muted (`autoplay=1`, `mute=1`) and the volume is restored on `PLAYING`.

---

## 13. Hosting
Shared hosting (production) · VPS (if traffic grows) · own PC (staging).
Animations are browser-side, so shared hosting does not affect them.
Home-server risk: power cuts, changing IP, security, no automatic backup.

---

## 14. Database
**MySQL/MariaDB on the same server** — free, no pause, no limits that matter here.
(Free managed alternatives often pause on idle; avoid for this project.)
