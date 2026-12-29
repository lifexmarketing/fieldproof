# LifeX Project Schema

Connects gallery projects, service pages and location pages to the local business in Rank Math's schema.
It needs Rank Math (Schema and Local SEO modules) and the `project` post type from LifeX Project Gallery.

| Page | What it outputs |
| --- | --- |
| Main service page | One `Service`, provided by the business |
| Location page | One `Service` with `areaServed` |
| Project | One `CreativeWork`, provided by the business and `about` each mapped main service |

- Items are added to Rank Math's own schema block. On these pages they replace Rank Math's `Service` and project items as the page is displayed. Nothing saved in Rank Math changes, so deactivating the plugin brings the old items back.
- Projects show city, state and ZIP code. Never add a street address or coordinates: these are people's homes.
- Each project page also shows links to its main service pages, after the project text or wherever `[lifex_project_services]` is placed. Service and location pages never link back to projects.
- Nothing else visible changes, and author schema is not touched.

## Setup

1. Activate the plugin and open **Settings → LifeX Project Schema**.
2. Check the taxonomy, then match each category to its main service page or to "Not a service".
3. Save, and clear anything listed under **Status**.
4. Turn off any other plugin that prints service or project schema.
