# Create2be – Divi Dynamic Content

**[⬇ Download the plugin (ZIP)](https://github.com/Create2be/create2be-divi-dynamic-content/releases/latest/download/create2be-divi-dynamic-content.zip)** — do not use the green **Code** button, which does not provide an installable version.

Adds dynamic fields to Divi 5 loops and displays projects grouped by category.

**Version** 1.4.0 · **WordPress** 5.7 or later · **PHP** 7.4 or later · **Divi** 5

## Installation

1. Download the ZIP with the link above.
2. In WordPress, go to **Plugins → Add Plugin → Upload Plugin**.
3. Select the ZIP, install it, then activate the plugin.

Do not use GitHub's **Code → Download ZIP** button: the folder it contains has a different name, and WordPress would install it as a separate plugin.

## Updates

From version 1.3.0, new versions appear in **Dashboard → Updates** like any other plugin, and in tools that rely on WordPress update data, such as MainWP. The plugin must be active and the site must run WordPress 5.8 or later.

### From a version earlier than 1.4.0

The plugin folder was named `c2b-divi-projects`. WordPress identifies a plugin by its folder, so version 1.4.0 is installed next to the previous one:

1. Upload the new ZIP and activate the plugin. The previous copy is deactivated automatically, and the fields keep working.
2. Delete the previous copy, listed under the same name with an earlier version number.

Do not use the update button to go from 1.3.0 to 1.4.0: WordPress would replace the folder and leave the plugin inactive. If this happens, activate it again on the Plugins page. Layouts are not affected.

### How updates are detected

The site reads a small file attached to the latest GitHub release, when WordPress checks for updates. The plugin sends neither the site address nor any other information about the site; as with any request, GitHub sees the server's IP address. A new version can take up to 12 hours to appear: use **Check again** on the Updates page to see it sooner.

## Background

Divi 5 loops display lists of content from a single template. This plugin covers two needs:

- displaying event details from [The Events Calendar](https://wordpress.org/plugins/the-events-calendar/) in a loop;
- listing each project category followed by its own projects, using two nested loops.

## Dynamic fields

The fields appear in the **Create2be** group of the loop custom field selector. Their labels are in French.

| Field | Content |
|---|---|
| `c2b_content` | Full post content, as HTML |
| `c2b_tec_description` | Event description, as HTML |
| `c2b_tec_start_date`, `c2b_tec_end_date` | Full start and end dates |
| `c2b_tec_start_time`, `c2b_tec_end_time` | Start and end times, empty for all-day events |
| `c2b_tec_day`, `c2b_tec_month`, `c2b_tec_year` | Day, month and year of the start date |
| `c2b_tec_period` | Period in words, for example "Du 3 au 5 mai 2027" |
| `c2b_tec_venue`, `c2b_tec_address`, `c2b_tec_city` | Venue, address and city |
| `c2b_tec_price` | Price with currency |
| `c2b_tec_url` | Event website |

The `c2b_tec_*` fields are available only when The Events Calendar is active. Values are computed on display: nothing is written to the database.

Content that is not public or is password-protected returns an empty value. HTML is sanitized and shortcodes are removed.

### Names used up to 1.1.2

Field names were in French before version 1.2.0. They still work, so existing layouts do not need to change, but they no longer appear in the selector.

| Former name | Current name |
|---|---|
| `c2b_contenu` | `c2b_content` |
| `c2b_tec_date_debut` | `c2b_tec_start_date` |
| `c2b_tec_date_fin` | `c2b_tec_end_date` |
| `c2b_tec_heure_debut` | `c2b_tec_start_time` |
| `c2b_tec_heure_fin` | `c2b_tec_end_time` |
| `c2b_tec_jour` | `c2b_tec_day` |
| `c2b_tec_mois` | `c2b_tec_month` |
| `c2b_tec_annee` | `c2b_tec_year` |
| `c2b_tec_periode` | `c2b_tec_period` |
| `c2b_tec_lieu` | `c2b_tec_venue` |
| `c2b_tec_adresse` | `c2b_tec_address` |
| `c2b_tec_ville` | `c2b_tec_city` |
| `c2b_tec_prix` | `c2b_tec_price` |

## Projects by category

1. Create a first loop on the `project_category` taxonomy.
2. Inside it, create a second loop on the `project` post type.
3. In the second loop, add a custom field condition: key `c2b_parent_term`, value `project_category`.

Each category then lists only the projects assigned directly to it, without those of its subcategories. If the parent category cannot be determined, no project is shown on the site.

## Limitations

- **The exact preview in the Visual Builder is limited to Divi 5.21.0.** For that version, the plugin adapts an editor script on the fly, after checking its hash, without modifying any Divi file. With any other version this step is skipped, and the editor may show an unfiltered sample of projects. Filtering on the public site does not depend on it.
- The `c2b_tec_period` field is written in French only.

## Changelog

- **1.4.0**: the plugin folder is now named `create2be-divi-dynamic-content`, like the plugin. See Updates for the transition.
- **1.3.0**: new versions are offered in WordPress and MainWP.
- **1.2.0**: field names are now in English; the former French names remain supported.
- **1.1.2**: previous version.

## Automated tests

[GitHub Actions](https://github.com/Create2be/create2be-divi-dynamic-content/actions) tests the plugin every week, and on every code change, with the current versions of WordPress and The Events Calendar, as well as with the upcoming version of WordPress. Divi is a commercial product and is not part of these tests: try the plugin on a staging site first, and again after every major Divi update.

## Publishing a new version

1. Change `Version` in `create2be-divi-dynamic-content.php`, and `Tested up to`, `Requires at least` or `Requires PHP` if needed. Update this README.
2. Push to `main` and wait for the tests to pass.
3. Publish a GitHub release whose tag is the bare version number. Do not mark it as a pre-release.

The release workflow then attaches the ZIP and `update.json`, which announces the version to the sites. Every site with the plugin will be offered this version: test it on a staging site first. If a release is faulty, publish a corrected version with a higher number.

## License

[GPL v2 or later](LICENSE). Provided without warranty.

Developed by [Create2be](https://create2.be). Independent project, not affiliated with Elegant Themes or The Events Calendar.
