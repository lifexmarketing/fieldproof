# Changelog

## 1.9.0

- New setting, **Top-level location pages**, for location pages that have no parent page. It is empty by default. Pages that match but have no area served are listed in Status and left alone.
- A location page for a whole state, such as "Decks in Ohio" at `/decks/ohio`, gets that state as its area served.
- The state can come from the title when the address has none, such as "Decks in Greer, SC" at `/decks/greer`. Both must still name the same place.

## 1.8.0

- Location page titles such as "Decks in Greer, SC", "Decks in Greer" and "Greer, SC" also give the area served. The address must still end with the same place and a state.
- Non-breaking spaces in a title no longer carry over into the area.

## 1.7.1

- Author suppression also covers the Beaver Builder theme's schema on custom post types, such as permit guides, where Rank Math already describes the entry.

## 1.7.0

- Location pages without an area served field get their area from the page title and address, when both name the same place. Status lists the areas found.
- An area is no longer doubled when the state field already includes the city or county.
- Child pages set to noindex, such as form confirmations, are no longer treated as location pages.

## 1.6.0

- Author suppression also covers the author data that PowerPack, Beaver Builder and its theme add to project sliders, blog lists and blog posts.

## 1.5.0

- WordPress users are left out of the schema on every page and post, and the business is named as the author. This is on by default, with a setting to turn it off.
- The state of a location page can come from its own field.

## 1.4.0

- Main service pages without a project category can be added, so they and their location pages get schema too.
- A project saved with a county instead of a city is described as a county.

## 1.3.1

- The Updates screen shows which WordPress version the plugin was tested with.

## 1.3.0

- New versions are offered on the Plugins and Updates screens, and install with one click.
- The settings page shows the installed version and a link to check for updates.

## 1.2.0

- Location page parents are shown in a table, like the service map.
- Added "How it fits together", a diagram of the schema and links, below Save Changes.

## 1.1.0

- Projects link to their main service pages, automatically or with `[lifex_project_services]`.

## 1.0.0

- First version: Service and CreativeWork schema connected to Rank Math's local business.
