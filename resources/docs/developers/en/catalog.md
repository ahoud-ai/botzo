# Catalog and documents (what Mochi knows)

Mochi answers from your own information. This page shows how your system sends it automatically instead of entering it by hand:

| Part | What you send | What Mochi can do then |
| --- | --- | --- |
| **Catalog** | Every property, product or course you have, and its updates | "Any apartments in Al Narjis?" and it suggests the available ones, each with its **link** |
| **Documents** | Policies, terms and FAQs as text | "How much is the deposit?" or "Is there a commission?" from your text only |
| **What the user is viewing** | The item open now, when the conversation opens | "How much is it?" about the page the chat was opened from. See the [Mochi API](/developers/assistant#context) |

## The whole picture

```text
Your server                                          Botzo
  │  Once:            POST /catalog/items/bulk  ─────▶  stores every item
  │  Once:            PUT  /knowledge/documents ─────▶  stores and reads the policies
  │  On every change: PUT / DELETE /catalog/items/{id} ▶ updates the item
  │
  │  A customer opens the chat from an item page:
  │  POST /assistant/conversations + context ────────▶  Mochi knows what they view
  │  POST /assistant/conversations/{id}/messages ────▶  Mochi searches and answers with links
```

**Key:** the same secret key, "Full access" or "Mochi only". A public `pk_` key **cannot** write here, so never put a key in your website for this. These requests come from your server only.

## Catalog

| Request | When to use it |
| --- | --- |
| <span class="method post">POST</span> `/api/v1/catalog/items/bulk` | First time: send the whole list, 100 per request |
| <span class="method put">PUT</span> `/api/v1/catalog/items/{id}` | Something was added or changed (price, status, photos…) |
| <span class="method delete">DELETE</span> `/api/v1/catalog/items/{id}` | Something was removed from your site |
| <span class="method get">GET</span> `/api/v1/catalog/items` | Review what we have (100 per page, `?page=2`, and `?status=sold`) |
| <span class="method get">GET</span> `/api/v1/catalog/items/{id}` | One item |

`{id}` is **the item's id in your own system**. You never need to store an id of ours.

### Item fields

| Field | Type | Required | Limit | Description |
| --- | --- | --- | --- | --- |
| `id` | string | yes (in bulk) | 100 | Its id in your system |
| `title` | string | yes | 200 | The title as your site shows it |
| `type` | string | no | 60 | The type: apartment, villa, land… |
| `status` | string | no | | `available` (default), `reserved`, `sold`, `rented`, `unavailable` |
| `price` | number | no | | The price as a number, like `850000` |
| `currency` | string | no | 8 | Defaults to `SAR` |
| `city` | string | no | 100 | City |
| `district` | string | no | 100 | District |
| `url` | string | no | 500 | Its page on your site (`https://`). **Important:** Mochi sends it to the customer |
| `image` | string | no | 500 | Main image link |
| `description` | string | no | 2000 | Short description |
| `details` | object | no | 30 fields | Any details as `"label": "value"`: area, bedrooms, bathrooms, purpose (sale or rent)… |

- **Never** send owner details or phone numbers. Only the public data your site already shows.
- `PUT` replaces the **whole** item: a field you leave out is cleared. Send the full item every time.
- Mochi suggests **available** items only. Reserved and sold ones are never shown to a customer.

### 1) First time: send everything

<span class="method post">POST</span> `/api/v1/catalog/items/bulk`

```bash
curl -X POST {{BASE_URL}}/api/v1/catalog/items/bulk \
  -H "Authorization: Bearer $BOTZO_KEY" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{
    "items": [
      {
        "id": "P-12345",
        "title": "3-bedroom apartment in Al Narjis",
        "type": "apartment",
        "status": "available",
        "price": 850000,
        "city": "Riyadh",
        "district": "Al Narjis",
        "url": "https://example.com/property/12345",
        "image": "https://example.com/img/12345.jpg",
        "description": "New first-floor apartment close to services",
        "details": {"Area": "180 m²", "Bedrooms": "3", "Bathrooms": "2", "Purpose": "For sale"}
      }
    ]
  }'
```

```json
{ "statusCode": 200, "created": 1, "updated": 0 }
```

- Up to **100 items** per request. More? Split them over several requests.
- All or nothing: if one item is wrong you get `400` with its place, like `items.3.url`, and nothing is saved.
- Sending the same `id` again **updates** it, never duplicates it, so you can resend the whole list at any time.

### What to send on each event in your system

| Event on your side | Request |
| --- | --- |
| A new item was published | `PUT /api/v1/catalog/items/{id}` |
| Price, description or photos changed | `PUT /api/v1/catalog/items/{id}` |
| The item was reserved | `PUT` with `"status": "reserved"` |
| The item was sold or rented | `PUT` with `"status": "sold"` or `"rented"` |
| The item was removed from your site | `DELETE /api/v1/catalog/items/{id}` |

### 2) Something changed or was added

<span class="method put">PUT</span> `/api/v1/catalog/items/{id}`

```bash
curl -X PUT {{BASE_URL}}/api/v1/catalog/items/P-12345 \
  -H "Authorization: Bearer $BOTZO_KEY" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"title": "3-bedroom apartment in Al Narjis", "type": "apartment", "status": "sold", "price": 850000, "city": "Riyadh", "district": "Al Narjis", "url": "https://example.com/property/12345"}'
```

Returns `201` when new and `200` when it existed and was updated, with the item as saved.

### 3) Something was removed

<span class="method delete">DELETE</span> `/api/v1/catalog/items/{id}`

```json
{ "statusCode": 200, "deleted": true }
```

**Sold or removed?** If the item still shows on your site as "sold", use `PUT` with `"status": "sold"`. If it is gone from your site, use `DELETE`. Either way Mochi never suggests it.

### How Mochi uses it

With every customer message Mochi searches the catalog for the words they wrote (type, district, city, title and details), reads the closest **available** items, then:

- Suggests up to **3** that fit what the customer asked, each with its title, price and **link** on your site.
- If you send `context.id` with the id of a catalog item, Mochi knows which item the customer is viewing and offers it first.
- If nothing matches, it asks about type, place and budget, and knows which types and cities you have.
- It **never invents** a property, price or link that is not in the catalog.

**Tip:** write `type` and `district` in the words your customers use, and put the purpose in `details` (for sale, for rent), so Mochi finds them faster.

## Documents (policies and terms)

| Request | Description |
| --- | --- |
| <span class="method put">PUT</span> `/api/v1/knowledge/documents` | Add a document, or update the text of the document with the **same title** |
| <span class="method get">GET</span> `/api/v1/knowledge/documents` | All documents (from the API and the dashboard) |
| <span class="method delete">DELETE</span> `/api/v1/knowledge/documents/{id}` | Delete a document by its `id` (from the responses above) |

| Field | Type | Required | Limit | Description |
| --- | --- | --- | --- | --- |
| `title` | string | yes | 128 | The document's title, and its **key**: same title = same document |
| `content` | string | yes | 30,000 characters | The text. Separate paragraphs with an empty line |

```bash
curl -X PUT {{BASE_URL}}/api/v1/knowledge/documents \
  -H "Authorization: Bearer $BOTZO_KEY" \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"title": "Booking and deposit policy", "content": "The deposit is 5,000 SAR and is deducted from the price.\n\nIt is refunded in full if the booking is cancelled within 7 days."}'
```

```json
{
  "statusCode": 201,
  "result": "created",
  "document": { "id": "9c1f…", "title": "Booking and deposit policy", "source": "api", "characters": 128, "updated_at": "2026-12-08T12:00:00+03:00" }
}
```

- `result`: `created` new, `updated` the text changed, `unchanged` same text (nothing changed), so you can send all your documents daily.
- A document takes a few seconds to read (depending on its length); once you get the response Mochi answers from it.
- The same documents show in the dashboard under AI assistant → Knowledge base, and uploading them by hand there works the same way.
- **Good here:** booking terms, deposit, commission, rental steps, payment methods, FAQs. **Not here:** property lists (those go in the catalog).

## Errors

| Status | `code` | Cause |
| --- | --- | --- |
| 400 | `validation_error` | A field is missing or over its limit, unknown `status`, a link that is not `https://`, or more than 100 items |
| 403 | `api_key_scope_denied` | A public `pk_` key or a "send only" key |
| 404 | `item_not_found` / `document_not_found` | The id does not exist in your organization |
| 422 | `ai_key_missing` | Your account's AI assistant has no key to read documents. Contact Botzo support |
| 503 | `document_not_indexed` | The document could not be read now. Try again in a minute; the previous text stays in place |

Limit: **120 requests per minute** per organization, like the rest of the API.

## Checklist before launch

1. Send 3 test items with `bulk`: two `available` and one `sold`.
2. Open the chat and write "Any apartments in a district name?". Expected: only the available ones, with their links.
3. Open the chat from an item page with `context` and ask "How much is it?".
4. Change an item's price with `PUT` and ask again. Expected: the new price.
5. Delete an item with `DELETE`. Expected: Mochi no longer suggests it.
6. Send a policy document and ask about it, for example "How much is the deposit?".
7. Write "I want to talk to someone". Expected: the conversation goes to your team.

Any problem? Send us the error text with the `request_id` from the response.

## Suggested integration plan

1. **Once:** send all items with `bulk` (100 per request) and every document with `PUT`.
2. **On every change in your system:** `PUT` when something is added, edited or changes status, `DELETE` when it is removed.
3. **Optional, nightly:** resend the whole list with `bulk` (safe, no duplicates), and delete what you no longer have by comparing with `GET /api/v1/catalog/items`.
