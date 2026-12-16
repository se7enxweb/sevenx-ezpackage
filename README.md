# sevenx-ezpackage

The source of the 7x site packages of Exponential: one folder per package, unpacked. The setup wizard, the
kickstarter and `exp:install` download the built archives (`.ezpkg`) from the package server,
[exponential.packages.exponential.earth](https://exponential.packages.exponential.earth/exponential/6.0/6.0.15/index.xml);
this repository is where they are made.

The packages are built and tested for **Exponential 6.0.15**.

## What is in it

`packages/` holds 14 packages.

| Package | Type | What it brings |
|---|---|---|
| `sevenx_multisite` | site | The default site package: two public websites in one installation, Fit & Healthy (`site`) and Bold Agency (`bold`, `bold_ger`), plus the `admin` and `editor` siteaccesses. Its installer (`settings/`) writes the siteaccesses, the active extensions, roles and the post-install fixes |
| `sevenx_multisite_clean` | site | The same installer, with the site structure, forms and legal pages and no demo articles, recipes or images |
| `sevenx_multisite_democontent` | contentobject | The content classes of the media site (`ng_*`) and the demo content of both websites, with its images |
| `sevenx_multisite_democontent_clean` | contentobject | The same classes and only the structure, forms and legal pages |
| `sevenx_classes` | contentclass | The general content classes (article, folder, image, product ...) every 7x site package requires |
| `sevenx_site` | site | 7x Simple Website Interface, a single website with the classic website interface design |
| `sevenx_site_clean` | site | The same without demo content |
| `sevenx_democontent`, `sevenx_democontent_clean`, `sevenx_banners` | contentobject | Content of `sevenx_site` and `sevenx_site_clean` |
| `sevenx_design_blue`, `sevenx_design_cleangray`, `sevenx_design_gray` | sitestyle | The three site styles of `sevenx_site` |
| `sevenx_extension` | extension | The extensions `sevenx_site` installs: `ezwebin`, `sevenx_themes_simple`, `xrowmetadata` and `bcwebshop` |

Each folder has a `package.xml` (name, version, dependencies, install items), a `documents/LICENCE` and the files
the package installs.

### Dependencies

| Package | Requires |
|---|---|
| `sevenx_multisite` | `sevenx_classes`, `sevenx_multisite_democontent` |
| `sevenx_multisite_clean` | `sevenx_classes`, `sevenx_multisite_democontent_clean` |
| `sevenx_site` | `sevenx_extension`, `sevenx_classes`, `sevenx_banners`, `sevenx_democontent`, the three `sevenx_design_*` styles. expwt (the website sidebar, in place of ezwt), ezstarrating, ezgmaplocation and ezpaypal are not packages: Composer installs them, the installer activates them and their tables come from each extension's `share/db_schema.dba` |
| `sevenx_site_clean` | as `sevenx_site`, with `sevenx_democontent_clean` and without `sevenx_banners` |

The page layouts of the two multisite websites are not in these packages. The installer seeds them from the
`share/*.dba` files of the `sevenx_themes_media` and `explayouts` extensions, which the Exponential installation
must have.

`cjw_multisite`, the CJW starter site, also requires `sevenx_classes` from here; its own source is
[se7enxweb/cjw_multisite-ezpackage](https://github.com/se7enxweb/cjw_multisite-ezpackage).

## Installing

You do not need this repository to install a site. Choose the package in the setup wizard, or install it from
the command line (`exp:install --package`, or `Site_package` in `kickstart.ini` for the kickstarter); both
download it from the package server. The help pages of an Exponential installation describe every way, including
an offline install from a local `index.xml`: `doc/help/site-packages/`.

### Building the site from a site spec

The multisite installers (`sevenx_multisite`, `sevenx_multisite_clean`, `sevenx_multisite_react`) can build a
site from a site spec right after the installation: a JSON file with a content tree, layouts, the rules that show
them and a few site settings (`extension/explayouts_core/doc/SITE_SPEC.md`). It is the last step of the installer
(`postInstallApplySiteSpec`); without a spec it does nothing. No AI provider is needed; an assistant may write the
file, and every spec is checked the same way.

**Without a spec the step does nothing**: no `EXP_SITE_SPEC` and no `[site_spec] File=` means the site is installed
exactly as before. A spec is never applied unless you name one.

Each of the three packages ships an example, `site-spec/example.json`: an "Example site" folder below the home
page of the main website (Fit & Healthy, `"parent": { "remote_id": "media-o-1177" }`, so the pages are part of
the `site` siteaccess and get its URLs, such as `/site/example-site`) with a News folder, two articles and an
About page, one layout and the rule that shows it on the new folder. The layout (`example_home`, type `layout_2`)
has a title, a rich text block and a list of the latest news in its main zone, and takes the header, the footer
and the pre-footer from the site's shared layouts ("Header / Footer" and "Prefooter") through zone links, as the
site's own pages do. It uses only the `folder` and `article` classes of `sevenx_classes` and the standard
blocks, so it applies to a fresh installation of any of the three packages. Name it to try the step:

```bash
EXP_SITE_SPEC=site-spec/example.json ./console exp:install --package=sevenx_multisite --apply
```

A relative path is read from the root of the installation first; when there is no such file there, it is read
from the imported site package, which is where `site-spec/example.json` is. An absolute path is read as it is. To
build your own site, copy the example, change it (the format, every key and the field values per datatype are in
`SITE_SPEC.md`; the JSON Schema is `extension/explayouts_core/share/spec/site-spec-1.schema.json`), check it with
`./console exp:layouts:spec validate <file>` on an installation, and name your file instead.

or in `kickstart.ini` for the kickstarter:

```ini
[site_spec]
# the spec file; a relative path is read from the root of the installation, else from the site package
File=site-spec/example.json
# true (default): content and layouts are published and rules enabled; false: drafts only
Publish=true
# the user the site is built as (default: the administrator of the installation)
#User=admin
# the siteaccess the spec's settings go to (default: the site's user siteaccess)
#Siteaccess=site
```

The variables `EXP_SITE_SPEC_PUBLISH`, `EXP_SITE_SPEC_USER` and `EXP_SITE_SPEC_SITEACCESS` do the same as `Publish`,
`User` and `Siteaccess`. The whole spec is checked before anything is written; an invalid spec is reported in the
setup log and the site stays as installed. Every change is logged in `var/log/site-spec.log`. The same spec can be
applied (or applied again: a second run changes nothing) at any time with `./console exp:layouts:spec apply <file>
--publish`.

### Anonymous install report

The installer of the multisite packages (`settings/install-scripts.php`) reports each install anonymously to
`https://install.exponential.earth/api/v1/telemetry`, so the project can count installs per version and see how many
fail. It prints one line when the install starts. Each install is reported twice under one random run id, so it is
counted once: at its start and with its result (success, or failure when the post-install stops or the run ends
before it). Each report is one request with a two-second timeout; an error is ignored, so the install never waits
long and never fails because of it.

What is sent, and nothing else (`kind` `run`, schema 2 of
[telemetry.schema.json](https://install.exponential.earth/schema/telemetry.schema.json), `channel` `cjw`): the run
id, the Exponential version, PHP major.minor, the database type, whether the install replaces an existing site,
whether it is a test or automation run (`internal`), and the events (`start`, `result.success` or `result.failure`).
No host name, address, path, site name, user name or e-mail is sent, and the receiver keeps no address.

Turn it off with any of:

- the environment variable `EXP_SETUP_TELEMETRY=0` (also `off`, `no`, `false`, `disabled`);
- the environment variable `DO_NOT_TRACK=1`;
- the command line flag `--no-telemetry`;
- `site.ini` `[SetupSettings] Telemetry=disabled`, the setting of the setup wizard's own report.

Automated installs (CI, demo rebuilds, test installs) set `EXP_TELEMETRY_CHANNEL_INTERNAL=1`; their runs are counted
on their own line, never in the public figures. A caller that already reports the install (the Exponential
Installer, the kickstarter) hands its run id over in `EXP_TELEMETRY_RUN`, and the installer reports under that id;
it passes the id and the channel on in `EXP_TELEMETRY_RUN` and `EXP_TELEMETRY_CHANNEL`.

## Building

```bash
cd packages
./build.sh
```

`build.sh` packs every folder of `packages/` into `<folder>.ezpkg` next to it. It leaves out version control
folders and files (`.git`, `.gitignore`, `.svn` ...), editor and system leftovers (`.DS_Store`, `.idea`, `*~`,
`*.swp`), backup copies (`*.bak`, `*.bak.*`) and `node_modules`. The built archives are not committed here.

`bin/pack.sh --output-dir=<dir>` does the same into another folder; `bin/repack_extension.sh` rebuilds
`sevenx_extension` from an installation, and `ant/createzpkg.sh` packs a single folder.

To publish a new build, copy the changed `.ezpkg` files into `exponential/6.0/6.0.15/` of
[se7enxweb/exponential.packages.exponential.earth](https://github.com/se7enxweb/exponential.packages.exponential.earth)
and commit them there. Test a package by importing and installing it in a throwaway installation first.

## Changing a package

- Keep the `md5sum` attributes in `package.xml` equal to the files they name.
- Keep the PHP files in `settings/` of `sevenx_multisite` and `sevenx_multisite_clean` byte-identical; only their
  `package.xml` differs. The same goes for `sevenx_site` and `sevenx_site_clean`.
- The version of each package is in its `package.xml` (`<number>6.0</number>`, `<release>15-stable</release>` for
  the site packages). The package server's `index.xml` lists a site package with the same text
  (`version="6.0-15-stable"`), so the setup wizard sees an imported copy as current.
- Commit subjects start with `Added:`, `Updated:`, `Removed:` or `Renamed:`.

## Demo content

The demo content packages carry pictures and texts for demonstration. Where a piece came from a third party, its
credit is part of the content object (the recipe credits, for example). Replace the demo content before you
publish a site built from it, or use a `_clean` package.

## License

GNU General Public License, version 2 or (at your option) any later version. The full text is in
[LICENSE](LICENSE); every package states the same in its `package.xml` (`<licence>GPL</licence>`) and in
`documents/LICENCE`. The extensions bundled in `sevenx_extension` are under the same license.

## Problems and contributions

Report problems in the issues of this repository. Pull requests are welcome; how to submit a site package of your
own to the package server is described in the
[contributing guide of the package server](https://github.com/se7enxweb/exponential.packages.exponential.earth/blob/master/CONTRIBUTING.md).
