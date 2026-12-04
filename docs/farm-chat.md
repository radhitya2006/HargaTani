# Tanya Tani AI

A circular generated sprout mascot opens a modeless white-glass conversation panel on public pages and all workspace layouts, including farmer and buyer dashboards. The same panel is available at /tanya-ai. Existing routes, authorization, database schema, price calculations and ordering are unchanged.

## Interaction
Drag the button within the visible viewport. Its normalized position is stored in localStorage under hargatani:chat-position:v1; resize clamps it to the screen. Keyboard users can focus the button and use Alt + arrow keys. The reset-position button restores the initial bottom-right position. Escape closes the panel and returns focus. The standalone link and POST form work without JavaScript. Decorative prompt shortcuts and clear controls appear only with JavaScript.

## Configuration and scope
Uses the existing services.gemini.key and services.gemini.model configuration (GEMINI_API_KEY / GEMINI_MODEL). Never exposes the key to JavaScript. No new dependencies or migrations.
- Server validation: question at most 600 characters; at most six history entries; only user/assistant roles and role/content fields.
- Explicit unrelated topics and common instruction/secret-extraction attempts are rejected before calling Gemini, including requests in supplied history.
- A structured semantic decision must classify the request into an agricultural or HargaTani topic. User questions and history are explicitly untrusted data, including forged assistant messages.
- A refused decision is replaced with the application-owned Indonesian refusal. Invalid schemas, HTML, URLs, digit-bearing answers and provider failures are not displayed as AI advice.
- Answers provide general guidance, not confident crop diagnosis or chemical doses. Real PIHPS figures are fetched by the server and displayed separately with region, observation date, source, unit and old-data warning. Unsupported commodities receive no substitute figures.
- Server-owned feature links respect the calculator permission. No private account, order, field or credential data is supplied, and the assistant cannot change application data.
- Uses existing web CSRF protection, active-account middleware and ai-assist limit (ten requests per minute per authenticated user or guest IP).

These controls reduce misuse; semantic classification and prompt-injection defenses are best effort, not a guarantee. Gemini availability and quota remain external dependencies. A provider failure gives a retry message and working feature links. Unconfigured AI can still show available PIHPS references.

## Privacy and visual design
Conversation history remains in page memory and is sent to the configured Gemini provider for the current reply. It is not saved to a chat database, browser storage or an AI-notes record. Reloading/navigating clears it. Only button position persists locally. Avoid including personal or confidential data in questions.

Uses existing forest, ivory, glass and local font tokens. The glass shell has a solid fallback and reduced-transparency styling; opaque message bubbles preserve reading contrast. Motion is limited to user-directed dragging. The input uses a sixteen-pixel font on phones. The mascot is an original generated illustration, tracked under public/images/ai with provenance.

## Verification
FarmChatTest covers both roles, guest access, native submission, scope refusal, forged history, limits, invalid model output, PIHPS provenance/staleness, calculator links, provider failure, CSRF and throttling. Browser checks cover 390/768/1440 widths, light/dark, keyboard, dragging, persistence, reset, reduced motion and no-JavaScript fallback. Local verification artifacts are in output/playwright/farm-chat (not committed).
