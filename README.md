# Custom Asset SNMP for GLPI

**English** · [Türkçe](README.tr.md)

Expose eligible custom network and printer asset definitions as SNMP targets for GLPI Inventory.

[Download ZIP](https://github.com/bcetinkayadev/glpi-custom-asset-snmp/releases/download/v1.0.3/glpi-custom-asset-snmp-1.0.3.zip) · [SHA-256](https://github.com/bcetinkayadev/glpi-custom-asset-snmp/releases/download/v1.0.3/glpi-custom-asset-snmp-1.0.3.zip.sha256) · [Release history](CHANGELOG.md)

| Release | Plugin directory | Integration environment |
| --- | --- | --- |
| `1.0.3` · Preview | `fusinvcustomassets` | GLPI 12.0.2 · PHP 8.4 · MariaDB 11.8 |

## In GLPI

![Custom SNMP targets in GLPI Inventory](docs/images/snmp.png)

Open **Targets** in a network inventory job. This example adds the custom camera, label printer and access point types alongside the standard targets.

*GLPI 12.0.2 · Turkish interface · Demo data*

## First run

Set the inventory main asset to `GenericNetworkAsset` or `GenericPrinterAsset`. In a Network Inventory task, check for the custom class in the target selector. Start with one managed device. This extension has no settings page. Computer-type assets use the normal Agent workflow.

## Installation

GLPI Inventory 1.7.0 enabled first, an inventory-capable custom asset, a managed agent and a GLPI SNMP credential.

1. Back up the GLPI database and files. Start with a staging instance.
2. Download `glpi-custom-asset-snmp-1.0.3.zip` from the release assets and check its SHA-256 digest against the accompanying file.
3. Extract into GLPI’s `plugins/` directory. Check for `plugins/fusinvcustomassets/setup.php` with a single enclosing folder.
4. Install and activate the plugin in GLPI. The current interface is in Turkish.

## Operational notes

Keep SNMP credentials in GLPI. Review other plugins that replace the same inventory method before enabling them together. Remove this plugin’s targets from scheduled tasks before uninstalling. This version creates no plugin tables.

## Upgrade and rollback

Disable the plugin and keep a copy of its directory. Extract a clean package under the same key. Run the GLPI update action when prompted and reactivate. To roll back, restore the matching database snapshot and files together.

A previous installation under a different plugin key requires a separate migration. Check table names and configuration on a copy before removing the original plugin. The `archive/` tags are historical comparisons.

## Verification

Installation and activation were checked in an isolated GLPI environment with empty inventory. Check any device, directory, session or mail integration in a controlled deployment. To run the focused checks and build the installable ZIP from this checkout, use the following commands.

```sh
php tests/run.php
python3 scripts/build.py
```

[Change history](CHANGELOG.md) · [Security](SECURITY.md) · [Contributing](https://github.com/bcetinkayadev/glpi-custom-asset-snmp/blob/main/CONTRIBUTING.md) · [GPL-3.0-or-later](LICENSE)
