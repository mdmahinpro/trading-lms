# AI Assistant & Knowledge Base

The chat widget (bottom-right of every page) has two tabs:

- **Support** — raises a support ticket (visible in Admin → Support Tickets).
- **AI Assistant** — answers questions **only** from your knowledge-base document.

It never invents facts. If a question is not covered by the document, it replies with
your configured fallback message (default: *"I don't have that information in the course
guide — please contact support."*).

---

## 1. Add or replace the document

Admin → **AI Assistant** (`/admin/rag`).

Two ways to add content:

1. **Paste text** (easiest) — type a title, paste the course guide / FAQ, click **Save & index**.
2. **Upload a file** — `.txt`, `.md`, `.csv` or `.json` (max 10 MB).

Whichever you use becomes the **active** document and replaces the previous one. The full
past document is archived in the history list.

> On a fresh install the site loads a starter guide from
> `docs/KNOWLEDGE-BASE-STARTER.txt` automatically on the first visit to Admin → AI Assistant,
> so the widget answers out of the box. Replace it with your own content when ready.

The document is split into topical passages (about 320 characters each, split on headings
and line breaks). Edit `App\Services\RagService::chunk()` if you want different sizing.

---

## 2. Two modes (works with or without an API key)

| | No API key | With API key |
|---|---|---|
| How it finds answers | Keyword matching in PHP | Embeddings + LLM |
| Cost | Free | Pay per token (OpenAI etc.) |
| Setup | None | Paste key in Admin → AI Assistant |

Both modes are grounded in the same document and both fall back for off-topic questions.
The current mode is shown as a badge on the settings card.

**Which should you use?**

- Keyword mode is fine for a course guide / FAQ of a few pages and costs nothing.
- AI mode gives smoother, conversational answers and better handling of reworded questions.
  Use it if you have an OpenAI (or compatible) key.

---

## 3. AI mode settings

On Admin → AI Assistant:

| Field | Default | Notes |
|---|---|---|
| **API key** | *(empty)* | Leave blank for keyword mode. Blank keeps the saved key; tick "Remove" to clear it. |
| **Base URL** | `https://api.openai.com/v1` | Any OpenAI-compatible endpoint: OpenRouter, Groq, Together, a local server, etc. |
| **Chat model** | `gpt-4o-mini` | Must exist on your provider. |
| **Embedding model** | `text-embedding-3-small` | Only used in AI mode. |
| **Fallback message** | *(see above)* | Shown when the answer is not in the document. |

### After changing the key or embedding model

Re-save the document (Paste or Upload again). The index is rebuilt with the new embeddings.
Switch back to keyword mode at any time by clearing the key.

### Example: OpenRouter

- Base URL: `https://openrouter.ai/api/v1`
- Chat model: a model id from your OpenRouter dashboard, e.g. `openai/gpt-4o-mini`
- Embedding model: an embedding model your provider supports, or use keyword mode.

---

## 4. Developer notes

- Service: `app/Services/RagService.php`
  - `reindex($document, $text)` — chunk + embed.
  - `answer($question)` — returns `[answer, sources]`; routes to keyword mode when no key is set.
- Widget endpoint: `POST /chat/ai` (`App\Http\Controllers\ChatController@askAi`), throttled 20/min.
- Admin: `App\Http\Controllers\Admin\RagController` (`index`, `store`, `storeText`, `updateSettings`).
- Settings stored under `rag.*` (`enabled`, `openai_key`, `base_url`, `chat_model`,
  `embedding_model`, `fallback`).
- Tests: `tests/Feature/LessonProgressAndRagTest.php` (grounded answer + fallback + settings save).

---

## 5. HTTPS / SSL note (Windows local server)

Playlist import and AI mode make outbound HTTPS calls. If PHP reports
`cURL error 60: SSL certificate ... unable to get local issuer certificate`, set both
`curl.cainfo` and `openssl.cafile` in `php.ini` to a CA bundle. This project includes one at
`certs/cacert.pem`:

```ini
[curl]
curl.cainfo = "D:\TradingWebsite\certs\cacert.pem"

[openssl]
openssl.cafile = "D:\TradingWebsite\certs\cacert.pem"
```

Restart the web server afterwards. On normal shared hosting this is already configured.
