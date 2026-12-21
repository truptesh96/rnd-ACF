/*
 * Build tasks (npm run …):
 *   sass   sass/style.scss → style.css (+ style.css.map)
 *   css    minify style.css + assets/css/**\/*.css → *.min.css next to each source
 *   js     minify assets/js/*.js → *.min.js next to each source
 *   build  sass, then css + js in parallel
 *   watch  build once, then rebuild whatever changes
 * The theme serves the .min twins automatically (leisured_asset_rel in inc/enqueue.php);
 * define SCRIPT_DEBUG in wp-config.php to serve the readable sources instead.
 */
const { src, dest, watch, series, parallel } = require('gulp');
const { Transform } = require('stream');
const gulpSass = require('gulp-sass')(require('sass'));
const CleanCSS = require('clean-css');
const { minify } = require('terser');

/* Minify each file's contents and rename foo.css → foo.min.css (no extra stream deps). */
function minifier(ext, run) {
  return new Transform({
    objectMode: true,
    async transform(file, _enc, cb) {
      try {
        if (file.isBuffer()) {
          file.contents = Buffer.from(await run(file.contents.toString(), file));
          file.extname = '.min' + ext;
        }
        cb(null, file);
      } catch (err) {
        cb(err);
      }
    },
  });
}

const minCss = () =>
  minifier('.css', (code, file) => {
    const out = new CleanCSS({ level: 1, rebase: false }).minify(code);
    if (out.errors.length) throw new Error(file.relative + ': ' + out.errors.join('; '));
    return out.styles;
  });

const minJs = () =>
  minifier('.js', async (code, file) => {
    const out = await minify(code, { compress: true, mangle: true, format: { comments: /^!|@license|@preserve/ } });
    if (!out.code && code.trim()) throw new Error(file.relative + ': empty minify result');
    return out.code || '';
  });

const notMin = (ext) => '!**/*.min.' + ext;

function sass() {
  return src('sass/style.scss', { sourcemaps: true })
    .pipe(gulpSass({ outputStyle: 'expanded' }).on('error', gulpSass.logError))
    .pipe(dest('.', { sourcemaps: '.' }));
}

function css() {
  return src(['style.css', 'assets/css/**/*.css', notMin('css')], { base: '.' })
    .pipe(minCss())
    .pipe(dest('.'));
}

function js() {
  return src(['assets/js/**/*.js', notMin('js')], { base: '.' })
    .pipe(minJs())
    .pipe(dest('.'));
}

const build = series(sass, parallel(css, js));

function watchAll() {
  watch('sass/**/*.scss', series(sass, css));
  watch(['assets/css/**/*.css', notMin('css')], css);
  watch(['assets/js/**/*.js', notMin('js')], js);
}

exports.sass = sass;
exports.css = css;
exports.js = js;
exports.build = build;
exports.watch = series(build, watchAll);
exports.default = build;
