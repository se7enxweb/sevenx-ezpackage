<!-- @copyright Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All rights reserved. -->

# Share metadata

xrowmetadata decides which title, description and image a page announces when
someone shares its link: the Open Graph tags (`og:*`, used by Mastodon,
Bluesky, LinkedIn, messengers) and the Twitter card tags (`twitter:*`). One
resolver reads the content once, applies a configurable fallback order and
hands the result to one head template, so every design prints the same tags
the same way.

## What is printed

`design:xrowmetadata/share_head.tpl` prints, each once: `og:site_name`,
`og:type`, `og:title`, `og:description` (only when not empty), `og:url`,
`og:locale`, `og:image` with `secure_url`, `type`, `width`, `height` and
`alt`, for the type `article` also `article:published_time` and
`article:modified_time`, and `twitter:card`, `twitter:title`,
`twitter:description`, `twitter:image`. All values are washed. With
`Enabled` not set to `enabled` the template prints nothing.

The values come from `share_metadata( $node, hash( 'page_title', $page_title ) )`
(the template operator); without a node it returns the site defaults.

## Configuration

Everything is set in `xrowmetadata.ini`, section `[ShareSettings]`. The package
default is in `extension/xrowmetadata/settings/xrowmetadata.ini.append.php`; a
design overrides it in its own `settings/xrowmetadata.ini.append.php`, an
installation in `settings/override` or a siteaccess.

| Key | Meaning |
|---|---|
| `Enabled` | `enabled`: the head template prints the tags; anything else: nothing |
| `TitleSources[]` | where the title comes from, first non-empty wins |
| `DescriptionSources[]` | where the description comes from (same rules) |
| `ImageSources[]` | where the image comes from, in this order |
| `ImageAlias` | the image alias printed (an existing alias, scaled down to 1200 wide) |
| `MinImageWidth` | images narrower than this (pixels) are skipped |
| `DefaultImage` | a design image path (`images/...`) used when no source has an image |
| `DefaultImageWidth` | width of `DefaultImage` |
| `DefaultImageHeight` | height of `DefaultImage` |
| `DefaultImageType` | MIME type of `DefaultImage` |
| `DefaultImageRemoteID` | or: the image attribute of the object with this remote id |
| `DefaultImageRemoteIDSetting` | or: `file;section;key` of an INI value holding that remote id |
| `DefaultImageAttribute` | the attribute of the default object that holds the image |
| `ArticleClasses[]` | `og:type` is `article` for these class identifiers, `website` otherwise |
| `MaxTitleLength` | the preview warns above this many characters |
| `MaxDescriptionLength` | the preview warns above this; the printed description is cut there |
| `TwitterCard` | `summary_large_image` or `summary` |
| `Networks[]` | the share links offered, in this order |

### Sources and tokens

A source is an attribute identifier of the shown class or one of these tokens:

- `metadata.title`, `metadata.description`, `metadata.image`: the metadata
  attribute (the image is its own image or its class default)
- `name`: the object name
- `page_title`: the value the design passes to the operator
- `site.name`: `site.ini [SiteSettings] SiteName`
- `site.description`: `[SiteSettings] MetaDataArray[description]`, else
  `SiteDescription`

Any token made of `a-z`, `0-9` and `_` counts as an attribute identifier.
Text is read from `ezstring`, `eztext`, `ezxmltext` and `ezrichtext`
attributes as plain text: tags removed, entities decoded, whitespace
collapsed; other datatypes are skipped. An `ezimage` attribute is an image, in
the alias `ImageAlias`. An object relation or relation list gives the image of
the first related object that the visitor may read and that has an `ezimage`
attribute; the image's alt text falls back to that object's name. The object
behind `metadata.image` is subject to the same read check. An unknown token or
a missing attribute is skipped, never an error.

### Per-class sections

A section `[ShareClass_<class identifier>]` replaces the list of the same name
for that class only:

```
[ShareClass_article]
TitleSources[]
TitleSources[]=share_title
TitleSources[]=metadata.title
TitleSources[]=name
```

### Image rules

1. The sources of `ImageSources[]` are tried in order; an image narrower than
   `MinImageWidth`, or one without a known width, is skipped.
2. If none is left, the default image applies: `DefaultImage` (design file;
   it wins when both are set) or the object of `DefaultImageRemoteID` /
   `DefaultImageRemoteIDSetting` with its `DefaultImageAttribute` (default
   `site_opengraph_image`). The default image is a site setting: it is not
   checked with `can_read`. `ImageAlias` defaults to `opengraph`.
3. Without any image the card is `summary` and no `og:image` is printed.

### Overriding one value for one page

Add an attribute to the class (for example `share_title`,
`share_description`, `share_image`) and list it first in the class section,
in the list of the same name (`TitleSources[]`, `DescriptionSources[]`,
`ImageSources[]`; a class section replaces the whole list, so repeat the
fallbacks after it, e.g. `ImageSources[]=share_image` then
`ImageSources[]=metadata.image`). Fill it for that page. When it is empty the next source applies.
The metadata attribute (`metadata.title`, `metadata.description`) is the
second place to override a page without changing the class.

## Cutting and warnings

The printed description is cut on a word boundary, ends with "…" and is at
most `MaxDescriptionLength` characters; the title is never cut. The preview
tab shows one warning per code: `no_image`, `default_image` (the default image
is used), `no_description`, `title_too_long`, `description_too_long`.

## Preview tab in admin4

The full view of a node in admin4 has a tab "Share preview" (part of
`content/read`, no extra access check). It shows the large card and the small
card as `share_metadata()` resolves them, the language of the shown view, and
the cut title and description. Each warning of the page is listed once:

| Code | Meaning | Fix |
|---|---|---|
| `no_image` | no image found and no default image set | add an image attribute or set a default image |
| `default_image` | the default image is used | add an image to this page |
| `no_description` | no description found | fill the summary or description attribute |
| `title_too_long` | the title was cut | shorten the title |
| `description_too_long` | the description was cut | shorten the text |

## Canonical URL and language

`og:url` is the canonical URL of the metadata attribute when it is an absolute
http(s) URL, else the main node's URL alias made absolute on
`[SiteSettings] SiteURL`. `og:locale` follows the language of the shown
translation (`de-DE` becomes `de_DE`).

## Including the template in a design

Include the template once in the page head:

```
{include uri='design:xrowmetadata/share_head.tpl'
         node=$node
         page_title=$site_title}
```

`node` is a node object or a node id; `node` and `page_title` are optional
(without a node the tags carry the site defaults). A design must not print `og:` or
`twitter:` lines of its own next to it. `opengraph_image.tpl` stays for
designs outside the bundle.

## Share links

`design:xrowmetadata/share_links.tpl` prints a plain list of share links for the
page. Include it where the links should appear:

```
{include uri='design:xrowmetadata/share_links.tpl'
         node=$node
         page_title=$site_title}
```

The bundled designs do not include it; an installation adds it where it wants the
links. The template loads `xrowmetadata_share.js` itself (`ezscript_require`), so no
extra script tag is needed. `node` (a node object or node id) and `page_title` are optional. The title
and URL come from the same resolver as the head tags, so a shared link and its
preview always agree.

### Networks

`[ShareSettings] Networks[]` sets which links appear and in which order.
Unknown names are skipped. The shipped list is:

| Name | What it does |
|---|---|
| `email` | `mailto:` link with title and URL in the body |
| `mastodon` | button, hidden without JavaScript; asks for the instance (see below) |
| `bluesky` | link to `bsky.app/intent/compose` |
| `linkedin` | link to `linkedin.com/sharing/share-offsite` |
| `copy` | button, hidden without JavaScript; copies the URL |

No third-party script, image or request is loaded when the page is viewed:
the links are ordinary `href`s and nothing leaves the browser before the
visitor clicks a target.

### Mastodon: the instance stays in the browser

Mastodon has no single share address. The first time, the script
`xrowmetadata_share.js` shows a small form asking for the visitor's
instance (for example `mastodon.social`), checks that it is a lowercase host
name and opens `https://<instance>/share?text=…` in a new tab with
`noopener`. The instance is kept in `localStorage` under the key
`xrowmetadataShareMastodon` in this browser only; the server never sees it.
With a stored instance, a click opens that share address directly, without the
form. Shift-click on the Mastodon button shows the form again, filled with the
stored instance, to change it. A name that is not a host name gives the
message "Invalid instance name".
Without JavaScript the Mastodon and copy buttons stay hidden.

### Copy link (messengers such as Matrix)

Messengers like Matrix have no web share address. The `copy` button puts the
URL on the clipboard (`navigator.clipboard`, with a read-only input fallback)
and announces "Link copied" or "Copy failed" in a polite live region, so the
visitor can paste it into any messenger.

The button texts are translatable in the context
`extension/xrowmetadata/share`.
