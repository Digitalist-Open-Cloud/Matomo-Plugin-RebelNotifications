# Matomo Rebel Notifications Plugin

[![PHPCS check](https://github.com/Digitalist-Open-Cloud/Matomo-Plugin-RebelNotifications/actions/workflows/phpcs.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/Matomo-Plugin-RebelNotifications/actions/workflows/phpcs.yaml)
[![Semgrep OSS scan](https://github.com/Digitalist-Open-Cloud/Matomo-Plugin-RebelNotifications/actions/workflows/semgrep.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/Matomo-Plugin-RebelNotifications/actions/workflows/semgrep.yaml)
[![Test plugin with Matomo](https://github.com/Digitalist-Open-Cloud/Matomo-Plugin-RebelNotifications/actions/workflows/matomo.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/Matomo-Plugin-RebelNotifications/actions/workflows/matomo.yaml)
[![PHPStan check](https://github.com/Digitalist-Open-Cloud/Matomo-Plugin-RebelNotifications/actions/workflows/phpstan.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/Matomo-Plugin-RebelNotifications/actions/workflows/phpstan.yaml)
[![Check spelling](https://github.com/Digitalist-Open-Cloud/Matomo-Plugin-RebelNotifications/actions/workflows/spelling.yaml/badge.svg)](https://github.com/Digitalist-Open-Cloud/Matomo-Plugin-RebelNotifications/actions/workflows/spelling.yaml)

- **Requires**: Matomo >= 5.0.0
- **License**: GPL v3+

With an API-first approach with Rebel Notifications you could easily automate notifications in your Matomo-instances. You could also display many notifications at once, use HTML with notifications, etc.

Tests is done with [Matomo GitHub Action Tests](https://github.com/Digitalist-Open-Cloud/Matomo-github-action-tests), which tests the plugin with Integration-tests against the least (8.3) and highest (8.5) supported PHP-version together with the least (5.0.0) and highest available version of Matomo.

## What is Rebel?

Rebel is short for RebelMetrics. RebelMetrics is Matomo on super charged batteries from Digitalist Open Cloud, with pre-configured dashboards, SQL-lab and more. We offer 1 month free trial for organizations and companies. If you are interested, email us at <cloud@digitalist.com> to book a demo.

## Description

With Rebel Notifications you can add notifications to your users, with a range of settings:

- Who sees it: users with a role, users of some websites, or named users
- From when until when it is shown
- How it looks and how it is shown: stays until closed, shown once, or shown for a few seconds
- Limited HTML (bold, italic, links, headings)
- Priority

Rebel Notifications are using the built in Notifications in Matomo and adds a UI to it to create custom notifications.

## Inspiration

This plugin was inspired by the [Admin Notification](https://plugins.matomo.org/AdminNotification) plugin by [Josh Brule](https://github.com/jbrule).

## Installation

Install the plugin as you normally install any Matomo plugin.

## Usage

After installation, a new menu item is visible in the admin part of Matomo - "Rebel Notifications".
At "Manage" you can add, edit and delete notifications.

"Preview" shows what is in the form as a notification at the top of the page, to you only, without saving it.

### Who sees a notification

Leave role, websites and users empty to show it to everybody. A user has to match all that are filled in:

- **Role**: view access or more, write access or more, admin access, or super users only.
- **Websites**: the user has that role (view access when no role is picked) on one of the websites.
- **Users**: the usernames, with commas between.

Super users see every notification that is not limited to named users.

### When it is shown

"From" and "Until" are in UTC. A notification is shown to a user who logs in between them. With the setting to check when a page is opened it appears on the first page opened after its start, and is taken away on the first page opened after its end. Without it, one that stays until it is closed stays after its end for those who have it already.

By default notifications are looked for when a user logs in, so a user who is logged in sees a new one after the next login.

With the setting "Check for notifications when a page is opened" (Administration, General settings, RebelNotifications), a user sees a new or changed notification on the next page they open, and one that is over, disabled or deleted is taken away. A notification the user closed stays closed until it is changed or the user logs in again.

## Using Rebel Notifications with the console

### Create a notification

```sh
./console rebelnotifications:create --enabled --raw --title="My title" --message="This is the message in <strong>bold</strong>" --context=warning --priority=50 --type=persistent
```

#### Options

- `--enabled` - Set notification as enabled
- `--raw` - Allow limited HTML input in message (see allowed tags below)
- `--title` - Notification title (required)
- `--message` - Notification message (required)
- `--context` - Context: warning, info, success, error (required)
- `--priority` - Priority number, 1 to 100 (required)
- `--type` - Type: persistent, transient, toast (required)

The console creates notifications for everybody, without a start and an end. Use the page or the API for the rest.

### List notifications

#### All notifications

```sh
./console rebelnotifications:list
```

#### Enabled notifications only

```sh
./console rebelnotifications:list --enabled
```

## Using RebelNotifications with Matomo API

Examples with curl.

### Create a notification

```sh
curl -X POST "https://MATOMO.URL/index.php" \
     -d "module=API" \
     -d "method=RebelNotifications.insertNotification" \
     -d "enabled=1" \
     -d "title=bar" \
     -d "message=foo is bar" \
     -d "context=warning" \
     -d "priority=25" \
     -d "type=persistent" \
     -d "raw=0" \
     -d "sites=1,3" \
     -d "role=write" \
     -d "logins=" \
     -d "starts=2026-01-31 08:00" \
     -d "ends=2026-02-01" \
     -d "token_auth=A_SECURE_TOKEN" \
     -d "format=JSON"
```

`sites`, `role`, `logins`, `starts` and `ends` can be left out. `role` is `view`, `write`, `admin` or `superuser`, and the times are in UTC. When a notification is edited, the ones left out are emptied.

### Edit a notification

```sh
curl -X POST "https://MATOMO.URL/index.php" \
     -d "module=API" \
     -d "method=RebelNotifications.updateNotification" \
     -d "id=24" \
     -d "enabled=1" \
     -d "title=bar" \
     -d "message=Changing the message" \
     -d "context=warning" \
     -d "priority=25" \
     -d "type=persistent" \
     -d "raw=0" \
     -d "token_auth=A_SECURE_TOKEN" \
     -d "format=JSON"
```

### Delete a notification

```sh
curl -X POST "https://MATOMO.URL/index.php" \
     -d "module=API" \
     -d "method=RebelNotifications.deleteNotification" \
     -d "id=24" \
     -d "token_auth=A_SECURE_TOKEN" \
     -d "format=JSON"
```

### List enabled notifications

```sh
curl -X POST "https://MATOMO.URL/index.php" \
     -d "module=API" \
     -d "method=RebelNotifications.getEnabledNotifications" \
     -d "token_auth=A_SECURE_TOKEN" \
     -d "format=JSON"
```

### List disabled notifications

```sh
curl -X POST "https://MATOMO.URL/index.php" \
     -d "module=API" \
     -d "method=RebelNotifications.getDisabledNotifications" \
     -d "token_auth=A_SECURE_TOKEN" \
     -d "format=JSON"
```

### List all notifications

```sh
curl -X POST "https://MATOMO.URL/index.php" \
     -d "module=API" \
     -d "method=RebelNotifications.getAllNotifications" \
     -d "token_auth=A_SECURE_TOKEN" \
     -d "format=JSON"
```

## API Methods

The plugin provides the following API methods:

| Method | Description |
|--------|-------------|
| `RebelNotifications.insertNotification` | Create a new notification |
| `RebelNotifications.updateNotification` | Update an existing notification |
| `RebelNotifications.deleteNotification` | Delete a notification |
| `RebelNotifications.getEnabledNotifications` | Get all enabled notifications |
| `RebelNotifications.getDisabledNotifications` | Get all disabled notifications |
| `RebelNotifications.getAllNotifications` | Get all notifications |

### Parameter Reference

| Parameter | Type | Description |
|-----------|------|-------------|
| `enabled` | int | 1 = enabled, 0 = disabled |
| `title` | string | Notification title |
| `message` | string | Notification message (supports HTML if raw=1) |
| `context` | string | warning, info, success, error |
| `priority` | int | Priority number, 1 to 100 (higher = more important) |
| `type` | string | persistent, transient or toast |
| `raw` | int | 1 = allow HTML (see allowed tags below), 0 = show the message as plain text |
| `sites` | string | IDs of websites with commas between: the users with access to one of them. Empty = all |
| `role` | string | view, write, admin or superuser: the least role a user has. Empty = any |
| `logins` | string | Usernames with commas between. Empty = all users |
| `starts` | string | From when it is shown, in UTC: `2026-01-31` or `2026-01-31 08:00`. Empty = at once |
| `ends` | string | Until when it is shown, in UTC. Empty = until it is disabled |

### Allowed HTML tags when using raw input

When `raw=1` (or `--raw` flag), the following HTML tags are allowed in the message:

- `<b>`, `<strong>` - Bold text
- `<i>`, `<em>` - Italic text
- `<a>` - Links
- `<h1>`, `<h2>`, `<h3>`, `<h4>`, `<h5>`, `<h6>` - Headings

All other HTML tags (including `<script>`, `<iframe>`, `<object>`, etc.) are removed, and so are all attributes. A link keeps its `href` when it is an `http`, `https` or `mailto` address.

The API methods are for super users.

## License

Copyright (C) Digitalist Open Cloud <cloud@digitalist.com>

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version.

This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the GNU General Public License for more details.

You should have received a copy of the GNU General Public License along with this program.  If not, see <https://www.gnu.org/licenses/>.
