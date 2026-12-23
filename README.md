# WhatsApp API

A Laravel 13 service for sending WhatsApp messages through the official
[WhatsApp Cloud API (Meta)](https://developers.facebook.com/docs/whatsapp/cloud-api).
Your other systems call a REST API to send messages and check their status. A webhook
receives incoming messages and delivery/read updates from Meta, and a browser console at
`/console` lets you try all of it.

> **AI replies:** not built yet. The code has room for an AI layer (for example Claude or
> OpenAI) that writes replies or drafts outgoing messages. See [Roadmap](#roadmap).

## How it works

```
Your system ──POST /api/v1/messages──▶ Laravel ──(queue)──▶ SendWhatsAppMessage job ──▶ Meta Graph API ──▶ WhatsApp user
                     ◀── 202 + message id ──┘
Meta ──POST /api/webhooks/whatsapp──▶ Laravel ──▶ stores incoming messages, updates status to delivered | read | failed
Your system ──GET /api/v1/messages[/{id}]──▶ messages in both directions, with their status
```

| Part | File |
| --- | --- |
| API routes | `routes/api.php` |
| API key check | `app/Http/Middleware/EnsureApiKeyIsValid.php` |
| Validation | `app/Http/Requests/SendMessageRequest.php` |
| Controller | `app/Http/Controllers/Api/V1/MessageController.php` |
| Queued sender | `app/Jobs/SendWhatsAppMessage.php` |
| Meta Graph API client | `app/Services/WhatsApp/WhatsAppClient.php` |
| Webhook endpoint | `app/Http/Controllers/WhatsAppWebhookController.php` |
| Webhook signature check | `app/Http/Middleware/VerifyWhatsAppSignature.php` |
| Webhook payload handling | `app/Services/WhatsApp/WebhookProcessor.php` |
| Test console page | `resources/views/console.blade.php` |
| Message log (`whatsapp_messages` table, both directions) | `app/Models/WhatsAppMessage.php` |

## Requirements

- PHP 8.4 or newer (the dependencies don't install on PHP 8.3)
- Composer
- A Meta developer app with the WhatsApp product added

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

Fill in these values in `.env`:

```dotenv
# The key your callers send in the X-API-Key header. Generate one with: php -r "echo bin2hex(random_bytes(32));"
API_KEY=

# From Meta: developers.facebook.com → your app → WhatsApp → API Setup
WHATSAPP_ACCESS_TOKEN=
WHATSAPP_PHONE_NUMBER_ID=
WHATSAPP_API_VERSION=v23.0
# Your business number, digits only. Stored as the "to" of incoming messages.
WHATSAPP_DISPLAY_PHONE_NUMBER=

# Webhook: any random string (you type the same one in Meta), and Meta's app secret
# (developers.facebook.com → your app → App settings → Basic → App secret)
WHATSAPP_VERIFY_TOKEN=
WHATSAPP_APP_SECRET=

# true = don't call Meta: every message is marked sent with a fake ID. For local testing only.
WHATSAPP_FAKE=false
```

The temporary token on Meta's API Setup page stops working after 24 hours. For production,
create a **System User** in Meta Business Settings, give it the `whatsapp_business_messaging`
permission, and use its permanent token.

## Running

Messages are sent by a queue worker, so run both processes:

```bash
php artisan serve
php artisan queue:work
```

Or run `composer run dev` to start Laravel's dev processes together. Check that a queue worker is among them.

## Test console

Open <http://localhost:8000/console> (`/` redirects there) and enter your `API_KEY`. From there you can:

- send text and template messages
- see all messages, incoming and outgoing, refreshed every 5 seconds, and filter by phone number
- click a message to see its full API response
- **simulate** an incoming message, or a `delivered` / `read` / `failed` update for a sent message

The simulations run fake Meta payloads through the same code as the real webhook, so you can
test without a Meta account: set `WHATSAPP_FAKE=true` and use the console on its own. The page
also shows which settings are missing and the webhook URL to give Meta.

The console calls the same API as your other systems, and the key is kept only in the browser
tab (`sessionStorage`). The simulation endpoints aren't registered when `APP_ENV=production`.

## Webhook (incoming messages and status updates)

1. Set `WHATSAPP_VERIFY_TOKEN` (any random string) and `WHATSAPP_APP_SECRET` in `.env`.
2. Meta must reach the app over public HTTPS. For local work, start a tunnel (for example
   `ngrok http 8000`) and set `APP_URL` to the tunnel URL.
3. In developers.facebook.com → your app → WhatsApp → Configuration → Webhook, enter:
   - **Callback URL:** `https://<your-domain>/api/webhooks/whatsapp`
   - **Verify token:** the value of `WHATSAPP_VERIFY_TOKEN`
4. Under webhook fields, subscribe to **messages**.

What the webhook does:

- `GET` answers Meta's verification challenge if the verify token matches.
- `POST` is accepted only if its `X-Hub-Signature-256` header matches the request body signed
  with `WHATSAPP_APP_SECRET`. Without that secret every call is refused.
- Incoming messages are stored with `direction: inbound` and `status: received`. Meta may
  send the same message more than once, so each is stored only once. Text, media captions,
  button replies, reactions and locations are turned into a readable `body`; the full message
  from Meta is kept in the `payload` column.
- Status updates move an outgoing message to `delivered`, `read` or `failed`. They can arrive
  out of order, so a late `delivered` never replaces `read`.
- If `WHATSAPP_PHONE_NUMBER_ID` is set, events for other phone numbers on the same Meta
  account are ignored.

## API

Send the key in an `X-API-Key: <API_KEY>` header or as `Authorization: Bearer <API_KEY>`.
Each key can make up to 60 requests a minute.

### Send a text message

```bash
curl -X POST http://localhost:8000/api/v1/messages \
  -H "X-API-Key: $API_KEY" -H "Content-Type: application/json" \
  -d '{"to": "+250788123456", "body": "Hello from Laravel"}'
```

`to` is a phone number in international format. Spaces, dashes and a leading `+` are removed.
A `body` can be up to 4096 characters.

> WhatsApp only delivers a free-form text message if the person messaged your number in the
> last 24 hours. To start a conversation, use an approved template.

### Send a template message

```bash
curl -X POST http://localhost:8000/api/v1/messages \
  -H "X-API-Key: $API_KEY" -H "Content-Type: application/json" \
  -d '{
        "to": "250788123456",
        "type": "template",
        "template": {
          "name": "hello_world",
          "language": "en_US",
          "components": []
        }
      }'
```

`components` uses the
[same format as the Graph API](https://developers.facebook.com/docs/whatsapp/cloud-api/guides/send-message-templates)
and is passed to it unchanged.

### Response (`202 Accepted`)

```json
{
  "data": {
    "id": "019b4a5e-7c1d-7000-8a2b-3f4e5d6c7b8a",
    "direction": "outbound",
    "from": null,
    "to": "250788123456",
    "contact_name": null,
    "type": "text",
    "body": "Hello from Laravel",
    "template": null,
    "status": "queued",
    "whatsapp_message_id": null,
    "error": null,
    "sent_at": null,
    "delivered_at": null,
    "read_at": null,
    "created_at": "2026-12-23T09:00:00.000000Z"
  }
}
```

### Check a message's status

```bash
curl http://localhost:8000/api/v1/messages/{id} -H "X-API-Key: $API_KEY"
```

| `status` | Meaning |
| --- | --- |
| `queued` | Waiting for the queue worker, or waiting to retry |
| `sent` | Meta accepted the message. `whatsapp_message_id` holds its `wamid` |
| `delivered` | The webhook reported it reached the phone |
| `read` | The webhook reported the recipient read it |
| `failed` | Meta rejected the message (`error` says why), every retry failed, or the webhook reported a failure |
| `received` | An incoming message (`direction: inbound`) |

### List messages

```bash
curl "http://localhost:8000/api/v1/messages?phone=250788123456&direction=inbound" -H "X-API-Key: $API_KEY"
```

Newest first, 50 per page (`per_page` up to 100), paginated with `links` and `meta`.
`phone` matches either side of the conversation; `direction` is `inbound` or `outbound`.

### Simulation endpoints (not in production)

| Endpoint | Body |
| --- | --- |
| `POST /api/v1/simulate/incoming` | `{"from": "250788123456", "body": "Hi", "contact_name": "Aline"}` |
| `POST /api/v1/simulate/messages/{id}/status` | `{"status": "delivered"}`: `sent`, `delivered`, `read` or `failed` (with optional `error`) |

**Retries:** if Meta rate-limits the request (429) or returns a server error, the job tries
again up to 5 times, waiting 10s, 30s, 60s, then 120s. Any other error from Meta (such as an
invalid number or an unknown template) marks the message `failed` at once.

## Testing

```bash
php artisan test --compact
```

The tests fake every call to Meta and sign webhook payloads with a test secret, so they don't
send real messages.

## Roadmap

These can be added later without changing the existing API:

- **AI replies.** Add an AI provider (Claude, OpenAI, …) that answers incoming messages or
  writes outgoing ones from a prompt. Put it in a service next to `WhatsAppClient`, and have it
  produce `WhatsAppMessage` records that go through the same queue.
  Incoming messages already arrive through the webhook, so an AI reply can start from
  `WebhookProcessor` (for example by dispatching a job after an incoming message is stored).
- **Media messages:** send images, documents and audio, and download incoming media
  (its media ID is already stored in `payload`).
- **Several API clients**, each with its own key, instead of one shared `API_KEY`.
