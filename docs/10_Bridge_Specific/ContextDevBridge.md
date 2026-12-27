# ContextDevBridge

Follow a search topic in your feed reader. The bridge sends the query to
[Context.dev Web Search](https://docs.context.dev/search/web) and returns up to ten
results with links, descriptions and publication dates when available. It does
not fetch the linked pages.

## Setup

Only configure this bridge on a private or access-controlled instance. Anyone who
can request a feed can spend the operator's credits. The query is visible in the
feed URL, so avoid sensitive terms. Never put the key in the feed URL.

Set `RSSBRIDGE_ContextDevBridge_api_key` on the server or add this to `config.ini.php`:

```ini
[ContextDevBridge]
api_key = "<your key>"
```

Leave `[http] retries = 0` (the default). The bridge refuses to send a paid request
when automatic retries are enabled. Open **Context.dev Web Search**, enter a query
of up to 500 characters, and subscribe to the desired format.

## Request budget

Each uncached feed request makes one search, including automatic reader refreshes.
[Pricing](https://docs.context.dev/account/credits) is 1 credit per 10 web results.
The bridge does not request highlights or follow API redirects. Its default feed
cache lifetime is six hours, not a spending limit: different URLs, formats, cache
eviction or simultaneous requests can incur additional charges. Disable cache-busting
query parameters (such as a changing `_` value) in your reader and leave custom cache
timeouts disabled to avoid repeated charges. The instance HTTP timeout applies.
