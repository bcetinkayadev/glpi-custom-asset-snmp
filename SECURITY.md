# Security

The public preview of Custom Asset SNMP is maintained on `main`. Historical imports and reconstructed patches are provided for comparison. Apply fixes to the current version and test in isolation before rollout.

Do not post production logs, authentication data, internal hostnames, user records, camera paths or inventory exports to issues. Use a private security advisory when enabled, or arrange a private channel with the maintainer first. Include the affected version, required privileges, expected behavior and a minimal example using synthetic data.

Keep SNMP credentials in GLPI. Review other plugins that replace the same inventory method before enabling them together. Remove this plugin’s targets from scheduled tasks before uninstalling. This version creates no plugin tables.
