#!/bin/bash
#
# Build SQLite DB beside the live file, recreate schema, run full import, replace the live file on success.
#

cd "$(dirname "$0")" && exec php migrate.php
