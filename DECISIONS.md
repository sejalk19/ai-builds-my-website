# Architecture decisions

## Structure

- Laravel MVC routes and controllers handle workflows; PDF extraction, Gemini, and search use separate services.
- MySQL stores businesses, sources, files, facts, generated websites, and ordered sections with foreign keys.
- Website output is a constrained set of section records rendered by one Blade template. AI JSON is validated as data and never executed as HTML.
- User-facing project pages are scoped to the signed-in owner. Public routes are restricted to published slugs.
- Uploaded files use private storage; image-serving routes check either project ownership or published status.

## Fact safety

- Owner-entered facts begin as `owner_confirmed`; extracted PDF facts are `unverified` with their document source and confidence.
- AI receives only `verified` and `owner_confirmed` business facts for site generation and section regeneration.
- Conflicting values are surfaced by field. Generated content is not considered confirmed until the owner reviews and publishes the site.
- Each visible section must be explicitly reviewed by its owner before publishing. Changes to facts or page sections return a live site to draft until it is reviewed and published again.
- Unsupported customer reviews, prices, hours, contact information, and services are prohibited in generation instructions.

## Technology choices

- Laravel 13 is the current stable framework and requires PHP 8.3+; MySQL is the production database.
- `smalot/pdfparser` handles PDF text extraction. Gemini is accessed through Laravel's HTTP client with a JSON response mode.
- Search uses a configurable Google Custom Search, SerpAPI, or compatible custom HTTP adapter. Results and snippets are attributed and shown as leads, never promoted automatically to verified facts.
- Bootstrap 5 and custom CSS provide a responsive SaaS dashboard without introducing a JavaScript application framework.

## Implemented

- Account registration/login/logout, business intake, protected document uploads, photo uploads, basic PDF extraction, source records, fact review, conflict display, structured AI generation, section editor/regeneration, preview, slugs, and publish/unpublish.
- Duplicate projects are blocked per owner for a normalized business name and city; a database identity key also enforces that constraint.
- Configured search runs are stored as attributable result records and shown with snippets. Owners can create unverified candidates from search results.

## Cut or incomplete

- Automatic crawling of social profiles and Google Business is omitted because access, platform policy, authentication, and rate limits vary. Submitted links are recorded and search references are retained without claiming successful analysis.
- Search result candidates are shown with their source links and snippets; owners may manually copy a detail into an unverified fact.
- Drag-and-drop section sorting is replaced by editable numeric positions. Owners can choose uploaded photos for individual sections.
- Email verification, password reset delivery, asynchronous jobs, billing, custom domains, and production observability are not configured.

## Known limitations and next steps

- Run Composer install and migrations in a PHP/MySQL environment, then execute the test suite.
- Add SQLite test configuration if desired, API-mocked feature tests, richer PDF extraction tests, and end-to-end browser tests.
- Add a production queue for large source files and a configurable official integration for social and Google Business APIs when appropriate credentials are available.
- Review source matching with real businesses to reduce mistaken identity before enabling automatic research extraction.
