# 0259. Link preview robots read a booking link's card from the API

- Date: 2026-12-07
- Type: architecture
- Status: Accepted
- Implemented by: `apps/front/infra/functions/release.js.tftpl`, `apps/front/infra/cloudfront.tf`, `App\Booking\Controller\ConsultPublicBookingCardController`, `apps/api/templates/booking/link-preview.html.twig`, `apps/storage/src/BookingCards.php`, `apps/storage/infra/bucket.tf`

## Context

LinkedIn, Slack, WhatsApp and the other link preview robots read a link's raw HTML. They do not run the SPA's
JavaScript. The SPA's `index.html` holds the site's card, the same for every page. A member who shares their
booking link wants a card that presents them: their name, picture and organization, the duration and the channels.
One build serves every instance (ADR 0066), so these tags cannot be written into the build.

The storage resizes pictures with Imagick, but its Imagick has no FreeType, so it cannot write text.

## Decision

- The front's CloudFront Function recognizes the main preview robots by their User-Agent: LinkedInBot,
  facebookexternalhit, Twitterbot, Slackbot, WhatsApp, Discordbot, TelegramBot, SkypeUriPreview and Googlebot.
  On a booking page's public link (`/booking/<code>`), and only there, it sends them to the API by the same path. The
  API is the distribution's second origin, reached with the edge's secret. A browser, and a robot on any other path,
  get the `index.html` and its site card.
- The API answers `GET /booking/{code}` with a small HTML page that it renders with Twig. The page holds the Open Graph and
  Twitter tags and a link to the SPA's page. An open page shows its host's card. A closed page or an unknown code
  shows the site's card and names nobody. Anyone reads it without signing in. It is limited by its code and capped
  by its route, as the public booking page (ADR 0151, 0153), and kept 5 minutes.
- This page is the API's only exception to its rules. It is HTML, not JSON. It lives outside `/api/` and its
  firewall. It is not in the OpenAPI contract, and no MCP tool adapts it.
- The storage paints the card's picture (1200 × 630 PNG) when the API asks for it (`POST /booking-cards`, on its
  internal entry). It uses Bref's GD extra layer and TrueType fonts (Inter, under the OFL). The picture's key digests
  what the card shows, so its address changes with the host's name, picture, organization, account logo, duration or
  channels.
- An S3 lifecycle rule removes a card 30 days after it was painted. The storage paints it again on the next request.

## Consequences

- A shared booking link presents its host on the platforms that preview links.
- The host's name, organization and picture are shown to anyone holding the link, as the public booking page
  already shows them. A copy of their picture lives in the card for 30 days at most.
- The storage Lambda gets one more layer.
- A new robot appears in the list only by changing the function.
- On a new instance, the front's first apply knows no API yet (ADR 0069). Robots get the site's card until the front is
  applied again after the API.
- The robots' readings count against the same per-link limit as the visitors' readings of the public page.

## Alternatives considered

- The maintainer weighed painting the card in the API's Lambda with a pure-PHP font renderer (php-font-lib). It was
  dropped: the storage already owns the pictures and their bucket, and the API's Lambdas stay without an image
  library.
- The maintainer weighed keeping every card until it is replaced. It was dropped for the expiry rule, which forgets
  the cards of hosts who changed or left without the storage tracking them.
- Sending the robots to the API on every path was weighed. It was dropped: the other pages need a sign-in, and the
  `index.html` already holds the site's card.

## Revisit when

Another public page needs its own card, or a platform's robot is missed by its User-Agent.
