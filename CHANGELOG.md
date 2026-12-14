# Changelog

All notable changes to this plugin are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the plugin uses
[Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-14

### Added
- Create issue statuses from the administration page: name, color, position ("right after …") and workflow
  transitions. The internal code and the numeric value are computed from the name and the position.
- Edit name, color and transitions of the statuses created by the plugin; delete them when no issue uses them
  (they are also removed from the workflow).
- Color picker for every status, including the ones defined in the configuration, saved with a single button.
  Statuses sharing an internal code share the color in MantisBT: the page says so.
- Status order strip, with the line from which statuses count as resolved.
- Labels and texts for new statuses (change-status page title and button, email title); default texts for
  configured statuses that lack them.
- Values and codes are checked against every project with its own status list.
- Compatible with MantisBT 2.0.0 and later; actions in `pages/config_update.php`, form tokens `plugin_CustomStatuses_*`.
- License (GPL-2.0), English README (Italian in `README.it.md`).
