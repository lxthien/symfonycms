'use strict';

const crypto = require('crypto');
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
const PUBLIC_DIR = path.join(ROOT, 'public');
const BUILD_DIR = path.join(PUBLIC_DIR, 'build');
const BUILD_CSS_DIR = path.join(BUILD_DIR, 'css');
const BUILD_FRONT_JS_DIR = path.join(BUILD_DIR, 'js', 'front');
const BUILD_FONTS_DIR = path.join(BUILD_DIR, 'fonts');
const SRC_FRONT_JS_DIR = path.join(PUBLIC_DIR, 'assets', 'js', 'front');
const SRC_FONTS_DIR = path.join(PUBLIC_DIR, 'assets', 'fonts');
const MANIFEST_PATH = path.join(BUILD_DIR, 'manifest.json');

const FRONT_JS_FILES = [
    'nav.js',
    'home.js',
    'landing.js',
    'post.js',
    'calculator.js',
    'build-age.js',
    'build-density.js',
    'mini-calc.js',
    'activity-gallery.js',
];

const isProd = process.argv.includes('--prod');

function ensureDir(dir) {
    fs.mkdirSync(dir, { recursive: true });
}

function contentHash8(buffer) {
    return crypto.createHash('sha256').update(buffer).digest('hex').slice(0, 8);
}

function readManifest() {
    if (!fs.existsSync(MANIFEST_PATH)) {
        return {};
    }
    try {
        return JSON.parse(fs.readFileSync(MANIFEST_PATH, 'utf8')) || {};
    } catch (e) {
        return {};
    }
}

function writeManifest(manifest) {
    ensureDir(BUILD_DIR);
    const sorted = {};
    Object.keys(manifest)
        .sort()
        .forEach((k) => {
            sorted[k] = manifest[k];
        });
    fs.writeFileSync(MANIFEST_PATH, JSON.stringify(sorted, null, 2) + '\n', 'utf8');
}

function removeMatchingFiles(dir, regex) {
    if (!fs.existsSync(dir)) return;
    for (const file of fs.readdirSync(dir)) {
        if (regex.test(file)) {
            fs.unlinkSync(path.join(dir, file));
        }
    }
}

function copyDirRecursive(srcDir, destDir, relPrefix, manifest) {
    if (!fs.existsSync(srcDir)) return 0;
    ensureDir(destDir);
    let count = 0;
    for (const entry of fs.readdirSync(srcDir, { withFileTypes: true })) {
        const srcPath = path.join(srcDir, entry.name);
        const destPath = path.join(destDir, entry.name);
        const relPath = `${relPrefix}/${entry.name}`;
        if (entry.isDirectory()) {
            count += copyDirRecursive(srcPath, destPath, relPath, manifest);
        } else if (entry.isFile()) {
            fs.copyFileSync(srcPath, destPath);
            manifest[relPath] = `/${relPath}`;
            count += 1;
        }
    }
    return count;
}

const manifest = readManifest();

// 1. Version public/build/css/home.css
ensureDir(BUILD_CSS_DIR);
removeMatchingFiles(BUILD_CSS_DIR, /^home\.[0-9a-f]{8}\.css$/i);

const plainHomeCssPath = path.join(BUILD_CSS_DIR, 'home.css');
if (isProd) {
    if (!fs.existsSync(plainHomeCssPath)) {
        console.error('[version-front-assets] Missing public/build/css/home.css. Run Tailwind build first.');
        process.exit(1);
    }
    const cssBuf = fs.readFileSync(plainHomeCssPath);
    const cssHash = contentHash8(cssBuf);
    const versionedCssName = `home.${cssHash}.css`;
    fs.writeFileSync(path.join(BUILD_CSS_DIR, versionedCssName), cssBuf);
    fs.unlinkSync(plainHomeCssPath);
    manifest['build/css/home.css'] = `/build/css/${versionedCssName}`;
    console.log(`[version] build/css/home.css -> /build/css/${versionedCssName}`);
} else {
    manifest['build/css/home.css'] = '/build/css/home.css';
}

// 2. Version public/assets/js/front/*.js into public/build/js/front/<name>.<hash>.js
if (isProd) {
    ensureDir(BUILD_FRONT_JS_DIR);
    for (const filename of FRONT_JS_FILES) {
        const srcPath = path.join(SRC_FRONT_JS_DIR, filename);
        if (!fs.existsSync(srcPath)) continue;

        const baseName = filename.replace(/\.js$/i, '');
        const safeRegex = new RegExp(`^${baseName.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\.[0-9a-f]{8}\\.js$`, 'i');
        removeMatchingFiles(BUILD_FRONT_JS_DIR, safeRegex);

        const jsBuf = fs.readFileSync(srcPath);
        const jsHash = contentHash8(jsBuf);
        const versionedJsName = `${baseName}.${jsHash}.js`;
        fs.writeFileSync(path.join(BUILD_FRONT_JS_DIR, versionedJsName), jsBuf);

        const manifestKey = `assets/js/front/${filename}`;
        manifest[manifestKey] = `/build/js/front/${versionedJsName}`;
        console.log(`[version] ${manifestKey} -> /build/js/front/${versionedJsName}`);
    }
} else {
    removeMatchingFiles(BUILD_FRONT_JS_DIR, /\.[0-9a-f]{8}\.js$/i);
    for (const filename of FRONT_JS_FILES) {
        delete manifest[`assets/js/front/${filename}`];
    }
}

// 3. Bundle self-hosted fonts into public/build/fonts/ so public/build/ is self-contained
const fontCount = copyDirRecursive(SRC_FONTS_DIR, BUILD_FONTS_DIR, 'build/fonts', manifest);
if (fontCount > 0) {
    console.log(`[bundle] Copied ${fontCount} font files -> /build/fonts/`);
}

writeManifest(manifest);
