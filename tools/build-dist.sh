#!/usr/bin/env bash
# يبني نسخة جاهزة للرفع على استضافة عادية (cPanel / InfinityFree): الجذر فيه index.php و assets
set -e
cd "$(dirname "$0")/.."
OUT="dist/goldenpets"
rm -rf dist; mkdir -p "$OUT"
cp -r app config database tests "$OUT"/
mkdir -p "$OUT/storage/logs"
cp -r public/assets "$OUT"/
sed "s#require __DIR__ . '/../app/bootstrap.php';#require __DIR__ . '/app/bootstrap.php';#" public/index.php > "$OUT/index.php"
mkdir -p "$OUT/assets/img/uploads"
touch "$OUT/assets/img/uploads/.gitkeep"
cp .env.example README.md CREDITS.md "$OUT"/ 2>/dev/null || true
cat > "$OUT/.htaccess" <<'HT'
Options -Indexes
DirectoryIndex index.php

<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(app|config|storage|database|tests|tools)/ - [F,L]
    RewriteCond %{REQUEST_FILENAME} -f [OR]
    RewriteCond %{REQUEST_FILENAME} -d
    RewriteRule ^ - [L]
    RewriteRule ^ index.php [L]
</IfModule>

<FilesMatch "\.(sqlite|sqlite-wal|sqlite-shm|log|md|sql|example)$">
    Require all denied
</FilesMatch>
HT
find "$OUT" -name ".htaccess" -not -path "$OUT/.htaccess" -delete
echo "built: $OUT ($(du -sh "$OUT" | cut -f1))"
