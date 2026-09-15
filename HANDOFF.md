# Webform Reusable Content Module - Handoff Document

## Overview

A custom Drupal module that provides multiple reusable content elements for webforms. Content items are managed in a single location and dynamically appear as individual elements in the webform builder. Each item has a title and WYSIWYG content field, and appears under the "Reusable content" category when adding elements to a webform.

This module was created based on the [Webform Privacy Statement](https://github.com/razzie13/drupal-webform-privacy-statement) module and expanded to support multiple content items via a plugin deriver.

## Git Repository

- **Repo:** `https://github.com/razzie13/webform-reusable-content.git`
- **Location in project:** `/web/modules/custom/webform_reusable_content/`
- **Note:** This module has its own git repo, separate from the parent Drupal project. The parent project's `.gitignore` should exclude this module directory.

## Module Structure

```
webform_reusable_content/
├── config/
│   ├── install/
│   │   └── webform_reusable_content.settings.yml   # Default config (empty items, next_id: 1)
│   └── schema/
│       └── webform_reusable_content.schema.yml      # Config schema definition
├── src/
│   ├── Element/
│   │   └── ReusableContent.php                      # @FormElement render element
│   └── Plugin/
│       ├── Derivative/
│       │   └── ReusableContentDeriver.php            # Creates one WebformElement plugin per config item
│       └── WebformElement/
│           └── ReusableContent.php                   # @WebformElement plugin (base for derivatives)
├── webform_reusable_content.info.yml                 # Module definition (package: Webform)
├── webform_reusable_content.module                   # Config form UI, validation, and submit handlers
└── HANDOFF.md                                        # This file
```

## How It Works

### Content Management

- Content is managed at **`/admin/structure/webform/config`** under the **"Reusable content settings"** accordion (closed by default, appended at the bottom)
- Each item is a paired **Title** + **Content** (WYSIWYG `text_format`) field
- Existing items appear as collapsible fieldsets labeled with their title
- New items can be added via the **"Add another item"** AJAX button without needing to save between additions
- Items can be removed by checking the **"Remove this item"** checkbox
- Validation ensures both title and content are filled together — you cannot save one without the other
- Stored in config object: `webform_reusable_content.settings` (items keyed as `item_1`, `item_2`, etc.)

### Plugin Deriver

- `ReusableContentDeriver` reads the config items and creates one `@WebformElement` plugin derivative per item
- Each derivative uses the item's title as its label in the element picker
- When items are saved, the plugin cache is cleared so derivatives update immediately

### Webform Element

- All derivatives appear in the **"Reusable content"** category in the element picker
- Each item shows with its configured title as the label in the picker
- The **Type** column on the webform build page always shows **"Reusable content"** (via route-aware `getPluginLabel()`)
- The **"Change" type button** is hidden (via `getRelatedTypes()` returning empty) — users should add/remove elements from the element picker instead
- The element edit form shows:
  - **"Reusable content source"** — displays the configured title with a link to the config page
  - **Title field** — pre-populated with the configured title but customizable per webform
  - **Required checkbox** — hidden (display-only element)
- Elements are **display-only** — no input, no form submission data

### Rendering

- `prepare()` remaps `#type` from the derivative ID (e.g., `reusable_content:item_1`) to `reusable_content` and passes the item ID via `#reusable_content_id`
- The `@FormElement` pre-render callback looks up the correct content item from config and renders it as `processed_text`
- Missing or deleted config items render gracefully (empty output, no errors)

### Key Design Decisions

- **Plugin deriver** instead of a single element with a dropdown — each content item appears as its own element in the picker, matching the user's mental model
- **`@FormElement` ("reusable_content")** is shared across all derivatives — `prepare()` sets `#type` before Form API processes it
- **`getRelatedTypes()` returns `[]`** — prevents the "Change" button since type switching between reusable content items should go through the element picker
- **`getPluginLabel()` is route-aware** — returns item-specific titles in the element picker but generic "Reusable content" on the build page Type column
- **`defineDefaultProperties()` sets default title** — pre-populates the element title from config so users don't have to re-enter it
- **`type: ignore`** in config schema for items — allows dynamic keys without strict schema (note: would need proper schema definitions for config translation support)
- **No explicit `#weight`** on the config accordion — naturally appends to the bottom of the config page
- **`package: 'Webform'`** in `.info.yml` — groups with other webform modules on `/admin/modules`

### Config Structure

```yaml
next_id: 3
items:
  item_1:
    title: 'Privacy statement'
    content:
      value: '<p>Your privacy statement content...</p>'
      format: basic_html
  item_2:
    title: 'Terms of service'
    content:
      value: '<p>Your terms content...</p>'
      format: basic_html
```

## DDEV Commands

- **Enable module:** `ddev drush en webform_reusable_content`
- **Clear cache (required after code changes):** `ddev drush cr`
- **Uninstall module:** `ddev drush pm:uninstall webform_reusable_content`
- **View config:** `ddev drush config:get webform_reusable_content.settings`
- **Export config:** `ddev drush config:export`

## Dependencies

- Drupal 10 or 11
- Webform module (`webform:webform`)

## Known Limitations / Future Considerations

- **Config translation:** The `type: ignore` schema shortcut means config translation won't automatically discover translatable strings. For multilingual support, the schema would need proper definitions, or the module could be refactored to use config entities.
- **No reordering:** Items appear in the element picker in the order they were created. There is no drag-and-drop reordering in the config UI.
- **No machine name field:** Item IDs are auto-generated (`item_1`, `item_2`, etc.). Titles are the user-facing identifier.
