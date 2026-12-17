#!/usr/bin/env bash
#
# Build the AMD JavaScript modules for qtype_jigsaw.
#
# Moodle's grunt pipeline needs Node >= 22.11. The system node is too old, so
# this script points PATH at the nvm-installed v22 before running grunt.
#
# Usage:  ./build-amd.sh
#
set -euo pipefail

# Node version to build with (must satisfy Moodle's Gruntfile engine range).
NODE_VERSION="v22.22.3"
NODE_BIN="$HOME/.nvm/versions/node/$NODE_VERSION/bin"

# Moodle web root (the dir containing Gruntfile.js).
MOODLE_ROOT="/var/www/mdl52"

# This plugin's path relative to MOODLE_ROOT.
PLUGIN_ROOT="public/question/type/jigsaw"

if [[ ! -x "$NODE_BIN/node" ]]; then
    echo "Node $NODE_VERSION not found at $NODE_BIN" >&2
    echo "Installed versions:" >&2
    ls "$HOME/.nvm/versions/node/" 2>/dev/null >&2 || true
    exit 1
fi

export PATH="$NODE_BIN:$PATH"
echo "Using node $(node -v)"

cd "$MOODLE_ROOT"
npx grunt amd --root="$PLUGIN_ROOT"
