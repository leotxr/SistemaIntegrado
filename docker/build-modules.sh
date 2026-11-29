#!/usr/bin/env sh
set -eu

npm ci --no-audit --no-fund
npm run build

MODULE_ASSETS=${DOCKER_MODULE_ASSETS:-"Administrativo Gestao"}

for module in $MODULE_ASSETS; do
    package="Modules/$module/package.json"
    [ -f "$package" ] || continue
    directory=${package%/package.json}
    echo "Building assets in $directory"

    cd "/app/$directory"
    if [ -f package-lock.json ]; then
        npm ci --no-audit --no-fund
    else
        npm install --no-audit --no-fund
    fi

    if grep -R -q "Resources/assets/css/app.scss" vite.config.js 2>/dev/null \
        && [ -f Resources/assets/sass/app.scss ] \
        && [ ! -f Resources/assets/css/app.scss ]; then
        mkdir -p Resources/assets/css
        cp Resources/assets/sass/app.scss Resources/assets/css/app.scss
    fi

    missing_packages=$(node -e "
const fs = require('fs');
const path = require('path');
const packages = new Set();

function visit(directory) {
    for (const entry of fs.readdirSync(directory, { withFileTypes: true })) {
        const file = path.join(directory, entry.name);
        if (entry.isDirectory()) visit(file);
        else if (/\\.(js|ts|jsx|tsx)$/.test(entry.name)) {
            const source = fs.readFileSync(file, 'utf8');
            const matches = source.matchAll(/(?:\\bfrom\\s+|\\bimport\\s*|\\brequire\\s*\\(\\s*)['\"]([^'\"]+)['\"]/g);
            for (const match of matches) packages.add(match[1]);
        }
    }
}

if (fs.existsSync('Resources/assets')) visit('Resources/assets');
for (const specifier of packages) {
    if (!specifier.startsWith('.') && !specifier.startsWith('/')) {
        const packageName = specifier.startsWith('@')
            ? specifier.split('/').slice(0, 2).join('/')
            : specifier.split('/')[0];
        console.log(packageName);
    }
}
" | sort -u | while IFS= read -r package; do
    if [ -n "$package" ] && [ ! -d "node_modules/$package" ]; then
        printf '%s ' "$package"
    fi
done)

    if [ -n "$missing_packages" ]; then
        npm install --no-audit --no-fund --no-save --no-package-lock $missing_packages
    fi

    npm run build
    cd /app
done
