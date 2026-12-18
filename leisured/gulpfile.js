/**
 * leisured build
 *
 *   npm run dev     compile once, then watch (default `gulp`)
 *   npm run build   compile once and exit
 *   npm run styles  sass/style.scss -> style.css (+ style.css.map)
 *   npm run blocks  regenerate bundled per-page layout CSS (uploads/css/post-*.css)
 *
 * Source of truth is sass/style.scss: never edit style.css by hand.
 * Other css/js/php files are served directly (versioned by file mtime), nothing to build.
 */
const fs = require('fs');
const path = require('path');
const { spawn } = require('child_process');
const { src, dest, watch, series, parallel } = require('gulp');
const sass = require('gulp-sass')(require('sass'));

const paths = {
  scss: 'sass/**/*.scss',
  entry: 'sass/style.scss',
  blocks: 'assets/css/blocks/*.css',
};

/* ---------- SCSS -> style.css ---------- */
function styles() {
  return src(paths.entry, { sourcemaps: true })
    .pipe(sass({ style: 'expanded' }).on('error', sass.logError))
    .pipe(dest('.', { sourcemaps: '.' }));
}

/* ---------- Bundled block CSS (wraps bin/regen-css.php) ---------- */
function findPhp() {
  if (process.env.PHP_BIN) return process.env.PHP_BIN;
  const base = '/Applications/MAMP/bin/php';
  try {
    const v = fs.readdirSync(base).filter((d) => d.startsWith('php')).sort().pop();
    if (v) return path.join(base, v, 'bin/php');
  } catch (e) { /* fall through to PATH php */ }
  return 'php';
}

function blocks(done) {
  const sock = process.env.MYSQL_SOCK || '/Applications/MAMP/tmp/mysql/mysql.sock';
  const args = ['-d', `mysqli.default_socket=${sock}`, '-d', `pdo_mysql.default_socket=${sock}`, path.join(__dirname, 'bin/regen-css.php')];
  const p = spawn(findPhp(), args, { stdio: 'inherit' });
  p.on('close', (code) => done(code === 0 ? undefined : new Error(`regen-css.php exited ${code}`)));
}

/* ---------- Watch ---------- */
function watcher() {
  watch(paths.scss, { delay: 200 }, styles);
  watch(paths.blocks, { delay: 300 }, blocks);
  console.log('Watching sass/**/*.scss and assets/css/blocks/*.css ... (Ctrl+C to stop)');
}

exports.styles = styles;
exports.blocks = blocks;
exports.build = parallel(styles, blocks);
exports.watch = watcher;
exports.default = series(parallel(styles, blocks), watcher);
