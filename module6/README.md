# Module 6 - Admin "Edit Post Settings" (postTypes.php?action=edit&data_id=N)

Frontend replica of the live BD admin Edit Post Type page. Entry: `postTypes.php` -> `module6/render.php::m6_render_edit_page($dataId)`.
Saving still goes to `save-post-type.php` (untouched).

## Files
| File | Purpose |
|---|---|
| `render.php` | Page shell (top bar, sidebar, build bar, tabs, Save), picks preset, includes partials |
| `lib.php` | Helpers + preset engine (`m6_preset`, `m6_on`, `m6_sv`, `m6_merge`), field/code-group renderers, option lists |
| `presets.php` | **DATA ONLY** - one entry per post type (this is the only file to edit for a new type) |
| `rows.php` | Renderers for the "Additional Settings" accordion rows (keyed, shared by all types) |
| `partials/tab_general|profile|search|detail.php` | Tab markup; fully driven by the preset (no per-type code) |
| `module6.css`, `shell-sidebar.css`, `module6.js` | Styles / behaviour (CodeMirror light theme 400px, revision bar, select2 look-alike) |

## Preset API (presets.php)
Each entry is merged over `_base` (`m6_merge`): associative arrays merge key by key, **lists replace** the base list wholesale.

```php
'_ids'          => [ <data_id> => '<preset key>' ],     // used by m6_preset_key_for()
'_system_names' => [ '<data_categories.system_name>' => '<preset key>' ],
'<key>' => [
  'label'           => 'Event',            // informational
  'icon'            => 'fa-calendar',      // FA4 class used when the saved icon is empty
  'restore_default' => '155',              // preselected master data_id in "Restore Default Code" (157 Classified, 148 Community Article, 156 Coupon, 173 Discussion, 155 Event, 154 Job Listing, 147 Member Listings)
  'form_label'      => 'Feature - Events', // prefix of the form picker text: "<form_label> [<form_name>]" (live shows the form title; ours is not in DB)
  'tabs' => [
    'general' => [
      'rows'           => ['protect','permalink','icon','form','photo_form','categories'], // any subset; order is fixed by the partial
      'protect_search' => true,            // false: hide the "Protect Search Results" checkbox (detail-only types)
      'additional'     => ['post_approval','recurring','price_slider','photo_videos','map','global_search','webhook'],
    ],
    'profile' => [ 'rows' => ['tab_title','tab_order','per_page','code'] ],
    'search'  => [
      'rows'       => ['h1','h2','per_page','code'],
      'additional' => ['keyword','pagination','order_by','cache','priority','sidebar','module','mobile_position','photo_slider','map','start_view','expired'],
    ],
    'detail'  => [ 'rows' => ['code','allow_links','sidebar','comments_code'] ],
  ],
  'defaults' => [ '<db/form field name>' => '<value used when nothing saved>', ... ],   // see _base.defaults for every key
  'options'  => [
    'order_by'      => [ ['publish-desc','Date Posted (Earliest Date Last)'], ... ],   // LIST of [value,label] (replaces base)
    'search_module' => 'Bootstrap Theme - Module - Property Search',                  // listed first in "Sidebar Search Module"
  ],
],
```
Empty list = row/accordion hidden (an empty `additional` list removes the whole accordion). Unknown keys are ignored.

### Helpers
- `m6_preset($key)` -> merged array (`$P`, also `$P['key']`); `m6_preset_key_for($dataId, $S)` resolves id / system_name / form name.
- `m6_on($P, $tab, $row)` - is a row enabled. `m6_sv($S, $P, $field, $aliases=[], $fallback='')` - saved value, else preset default, else fallback.
- `m6_additional_rows($tab, $S, $P, $cls)` (rows.php) renders the accordion from the preset list. Row keys: general = `post_approval recurring price_slider photo_videos map global_search webhook`; search = `keyword pagination order_by cache priority sidebar module mobile_position photo_slider map start_view expired`.

### Add a new post type (no partial change)
1. Add the id to `_ids` and system name to `_system_names`.
2. Add an entry, e.g. a detail-only "Sub Account":
```php
'sub_account' => [
  'label' => 'Sub Account', 'icon' => 'fa-users', 'form_label' => 'Feature - Sub Account',
  'tabs' => [
    'general' => ['rows' => ['protect','form'], 'protect_search' => false, 'additional' => []],
    'profile' => ['rows' => ['tab_title','tab_order']],
    'search'  => ['rows' => ['h1','h2'], 'additional' => ['sidebar','module']],
    'detail'  => ['rows' => ['code','sidebar']],
  ],
],
```
3. Only if a type needs a brand-new control (not in the lists above) add a `case` in `rows.php` (accordion) or a row `if` in the relevant partial - then it becomes available to every preset.
4. Compare against the live page (`postTypes.php?...&myid=N&method=Edit`) tab by tab.

## Known gaps (backend-bound)
- `save-post-type.php` ignores `photo_form_name, photo_gallery_videos, search_results_photo_slider, search_results_layout, comments_code, allow_post_links, profile_sidebar, search_results_start_view, show_expire_post`.
- Local DB has no code templates (CodeMirror boxes empty) and some settings differ from the live site data (e.g. Property keyword filter / search priority).

## Module 6B - per-type preset files (presets/)
`presets.php` keeps `_base`, `event`, `property`, then auto-loads every `module6/presets/[!_]*.php` (each returns `['_ids'=>[id=>key], '<key>'=>[...]]`; keys merge into the main array, `_ids` / `_system_names` are unioned).
`presets/_lists.php` holds shared helpers: `m6p_order_single()` / `m6p_order_group()` ("Order Results By" lists incl. Advanced + Random) and `m6p_type([...])`, a tiny builder for the common skeleton (price slider / per-photo form / photo slider rows are switched on by `price`, `photo`, `group`).
Types: `soundcloud`(5) `classified`(6) `coupon`(7) `job`(9) `photoalbum`(10) `product`(11) `video`(13) `blog`(14) `article`(15) `discussion`(71) `subaccount`(72) `digital`(73).

Extra preset keys used by 6B:
- `blank_ok => ['category_sidebar', 'profile_sidebar', 'sidebar_search_module']` - columns that are genuinely empty for this type (Sub Account, Digital Product module) and must not fall back to the Member-Listings defaults hard-coded in `getSavedSettings()`.
- `defaults.photo_form_name` - preselected "Per-Photo Custom Fields Form".

Engine changes (generic): `m6_overlay_saved()` in `lib.php` (called from `render.php`) overlays `users_meta` (database=data_categories) keys the settings loader does not map (search_priority_flag, photo_form_name, photo_gallery_videos, ...) and applies the preset default when a type has neither a meta row nor a column value; the "priority" row no longer trusts the hard-coded legacy `category_ignore_search_priority`; the "module" row renders an empty first option when no module is chosen; the General tab renders `categories` before `photo_form`, and the photo-form row gets the live "Edit Form" link + "Currently Using" optgroup when a form is selected.