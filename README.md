# CustomStatuses

MantisBT plugin to add issue statuses and pick status colors from the administration page, without editing
`config_inc.php` or `custom_strings_inc.php`.

To show some users a different status than the real one, see the companion plugin
[StatusMapper](https://github.com/FedDam/StatusMapper). The two plugins are independent.

## Requirements

MantisBT 2.0.0 or later. Tested on 2.0.0, 2.28.3 and 2.29.0 (PHP 7.0 to 8.3; the code is PHP 5.6 compatible).

## Installation

1. Copy the `CustomStatuses` folder into MantisBT's `plugins/` directory.
2. Install it from *Manage → Manage Plugins*.
3. Open its configuration page (requires `manage_plugin_threshold`, administrator by default).

## Setup guide

Step by step, with the screens of MantisBT 2.29.

### 1. Install the plugin

1. Copy the `CustomStatuses` folder into the `plugins/` folder of MantisBT (or unzip the release you downloaded there).
2. Sign in as administrator and open **Manage → Manage Plugins**. Under *Available Plugins* click **Install** in the row of **Custom statuses**.

![Available plugins](docs/images/en/manage_plugins_available.png)

3. The plugin now appears under *Installed Plugins*. Click its name to open its settings.

![Installed plugins](docs/images/en/manage_plugins_installed.png)

### 2. See the statuses you have

The settings page lists every status: its ID, its internal code, its name as people see it and its color. Statuses that MantisBT already has are marked as system ones and can be renamed or recolored with **Edit**.

![List of statuses](docs/images/en/cs_list.png)

### 3. Create a status

Click **New status**.

1. **Name and color.** Type the name, then pick the color with the square next to it: the pill shows the result as you go.
2. **Where does it go?** Choose the position ("Right after …"). The order of the statuses decides the order in drop-downs and filters; from the *resolved* status on, statuses count as resolved. The position cannot be changed afterwards.
3. **Advanced** (optional): which statuses lead to the new one and where it leads, when your workflow has transitions. With a free workflow the new status appears everywhere.

![New status](docs/images/en/cs_new_status.png)

Press **Create status**.

### 4. Check the result

The new statuses are in the list, in the position you chose, and in the order strip at the bottom of the page. They are now available in the issue pages, drop-downs and filters.

![List after creating two statuses](docs/images/en/cs_list_after.png)

To show some users a different status from the real one (for example "In review" as "In progress" for customers), use [StatusMapper](https://github.com/FedDam/StatusMapper).

## Usage

- **New status:** name, color, position ("right after …") or your own numeric ID (1-999), and workflow. Position and ID
  exclude each other. The internal code is computed from the name; the ID of every status is shown in the list; statuses from `bug_resolved_status_threshold` on count as resolved.
- **Workflow:** when transitions are configured, choose in the same form which statuses lead to the new one and
  where it leads. When the workflow is free (no transitions), the new status shows up everywhere at once.
- **Colors:** every status, including the ones defined in the configuration, has a color picker; one button saves
  them all. Statuses sharing the same internal code share the color in MantisBT: the page says so.
- **Delete:** only when no issue is in that status; the status is also removed from the workflow.
- **Texts:** the plugin provides the status label, the change-status page title and button, and the email title.
  For statuses defined only in the configuration and lacking those strings it adds defaults, never overriding
  existing ones.

## Before installing

- `status_enum_string`, `status_colors` and `status_enum_workflow` are written to the database configuration
  (all projects, plus every project with its own list). From then on the database value wins over
  `config_inc.php`. Check *Manage → Configuration → Configuration Report* first.
- Uninstalling keeps statuses and colors (they live in the configuration) but drops the labels and texts provided
  by the plugin: copy them to `custom_strings_inc.php`.

## License

See [LICENSE](LICENSE).
