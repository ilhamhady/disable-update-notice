# Disable Update Notices

A lightweight WordPress plugin that allows you to selectively disable update notices for plugins, themes, and WordPress core.

**Current version:** 1.5.2

## Features

- **Plugin Updates** — Hide update notices for selected plugins
- **Theme Updates** — Hide update notices for selected themes
- **WordPress Core Updates** — Disable core, major, minor, and translation update notices individually
- **Hide Plugins** — Hide selected plugins (including must-use plugins) completely from the Plugins list
- **MU-Plugins** — Install must-use plugins by uploading a `.php` or `.zip` file, and uninstall them with one click

## Installation

1. Download or clone this repository into your `wp-content/plugins/` directory
2. Activate the plugin through the **Plugins** menu in WordPress
3. Go to **Settings > Disable Update Notices** to configure

## Usage

Navigate to **Settings > Disable Update Notices** where you'll find five tabs:

- **Plugin Updates** — Check the plugins you want to hide update notices for
- **Theme Updates** — Check the themes you want to hide update notices for
- **WordPress Updates** — Toggle core, major, minor, and translation update notices
- **Hide Plugins** — Check the plugins or must-use plugins to remove from the Plugins list (they keep running, and their update notices are hidden too)
- **MU-Plugins** — See installed must-use plugins, upload a `.php` file or `.zip` archive to install one (folder-based plugins get a loader file automatically), or uninstall (delete) one. Requires the `install_plugins` / `delete_plugins` capabilities, so it's unavailable when `DISALLOW_FILE_MODS` is set

Select the items you want to suppress and click **Save Changes**.

## Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher

## Changelog

### 1.5.2 — 2026-12-19
- Restored the 1.5.0 status label style, with smaller text and padding
- Inactive label is more greyed out

### 1.5.1 — 2026-12-19
- Fixed status labels showing as plain text: the stylesheet is now versioned so browsers and caches load the latest styles
- Restyled status labels as small, colored, rounded badges (green active, red inactive, blue network active)
- Stylesheet now loads only on the plugin's settings page

### 1.5.0 — 2026-12-19
- Added Active / Inactive status labels to every plugin and theme list (Plugin Updates, Theme Updates, Hide Plugins and MU-Plugins tabs)
- Plugins active network-wide show **Network Active**; the parent of an active child theme shows **Active (parent theme)**; must-use plugins show **Active (must-use)**

### 1.4.0 — 2026-12-19
- Added `.zip` upload support for must-use plugins
- Zips with loose `.php` files install each file; zips with a plugin folder install the folder plus a generated loader file
- Uninstalling a zip-installed plugin removes both its loader and its folder

### 1.3.0 — 2026-12-19
- Added **MU-Plugins** tab to install (upload a `.php` file) and uninstall must-use plugins
- Creates the mu-plugins directory if it doesn't exist

### 1.2.0 — 2026-12-19
- Added **Hide Plugins** tab to hide selected plugins, including must-use plugins, from the Plugins list
- Hidden plugins' update notices are suppressed as well

### 1.1.2 — 2023-05-21
- Further code optimization

### 1.1.1 — 2023-05-21
- Code optimization, internationalization, and more code comments

### 1.1 — 2023-05-21
- Added disabling of update notices for themes and WordPress core (core, major, minor, translation)

### 1.0.3 — 2023-05-20
- Repositioned the Repo link and added a Contact link on the Plugins screen

### 1.0.2 — 2023-05-12
- Added a Settings link on the Plugins screen

### 1.0.1 — 2023-05-12
- Minor updates

### 1.0 — 2023-05-12
- Initial release: disable update notices for selected plugins

## Author

**Muhammad Ilham** — [LinkedIn](https://www.linkedin.com/in/muhammad-ilham-shogir/)

## License

This project is open source.
