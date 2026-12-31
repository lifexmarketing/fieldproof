# LifeX Project Schema

Connects gallery projects, service pages and location pages to the local business in Rank Math's schema.
It needs Rank Math (Schema and Local SEO modules) and the `project` post type from LifeX Project Gallery.

| Page | What it outputs |
| --- | --- |
| Main service page | One `Service`, provided by the business |
| Location page | One `Service` with `areaServed`, from its field or else from its title and address |
| Project | One `CreativeWork`, provided by the business and `about` each mapped main service |

- Items are added to Rank Math's own schema block. On these pages they replace Rank Math's `Service` and project items as the page is displayed. Nothing saved in Rank Math changes, so deactivating the plugin brings the old items back.
- Projects show city (or county), state and ZIP code. Never add a street address or coordinates: these are people's homes.
- Each project page also shows links to its main service pages, after the project text or wherever `[lifex_project_services]` is placed. Service and location pages never link back to projects.
- A location page without an area served field gets its area from the page itself: the place that ends its title ("Decks – Greer") and the state that ends its address (`/decks/greer-sc`). If the address has no state, the title must name it ("Decks in Greer, SC" at `/decks/greer`). Both must name the same place, or the area is left out and the page is listed in Status. US states only.
- A page whose address is only a state (`/decks/ohio`) and whose title ends with the same state is for the whole state. A city named like a state must have its state in the address (`/decks/new-york-ny`), or it counts as the state.
- Location pages are child pages of a main service page, or of another parent chosen in the settings. Pages without a parent count only if their address starts with a line in **Top-level location pages** and they have an area served.
- Child pages that Rank Math sets to noindex, such as form confirmations, are not location pages.
- WordPress users are left out of the schema on every page and post, and the business is named as the author. This covers Rank Math, PowerPack's Content Grid and Beaver Builder's Posts module. The Beaver Builder theme can't change only the author, so its own schema is turned off on blog posts, and on custom post types where Rank Math already describes the entry. Turn this off under **Authors** if the client's own staff write the posts. Customers named in reviews are kept.
- Nothing else visible changes.

## Setup

1. Activate the plugin and open **Settings → LifeX Project Schema**.
2. Check the taxonomy, then match each category to its main service page or to "Not a service".
3. Under **Services without a project category**, add any other main service pages.
4. If location pages have no parent page, enter how their addresses start under **Top-level location pages**.
5. Save, and clear anything listed under **Status**.
6. Turn off any other plugin that prints service or project schema.

## Updates

Sites look for new releases about twice a day and offer them on the normal Plugins and Updates screens. Nothing installs until someone clicks Update. **Check for updates** at the bottom of the settings page looks right away.

- The repo must stay public. Sites read the latest release without a key and send nothing about themselves.
- The plugin must be in the `lifex-project-schema` folder. Install it from `lifex-project-schema.zip` on the Releases page, not GitHub's "Download ZIP".
- Versions before 1.3.0 can't update themselves, so those sites need one upload by hand.

**To publish a release:**

1. Change the version in the plugin header (and "Tested up to" after testing with a newer WordPress), and add a section for it to `CHANGELOG.md`.
2. Push to `main`. Ordinary commits never reach client sites.
3. Push a tag: `git tag vX.Y.Z`, then `git push origin vX.Y.Z`.

`.github/workflows/release.yml` then checks the versions and the PHP, and publishes the release. Any problem stops it.

Anyone who can push a `v*` tag or edit a release can run code on every site that updates. Keep two-factor sign-in on, and limit who has write access.
