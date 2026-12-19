# Disable Update Notices

A lightweight WordPress plugin that allows you to selectively disable update notices for plugins, themes, and WordPress core.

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

## Author

**Muhammad Ilham** — [LinkedIn](https://www.linkedin.com/in/muhammad-ilham-shogir/)

## License

This project is open source.
