"""Build installable zips into dist/ and regenerate the Playground blueprints.

Usage:
  python3 tools/build.py                       # zips + blueprint.local.json
  python3 tools/build.py --base-url URL        # also blueprint.json pointing at URL/dist/*.zip
"""
import argparse, json, pathlib, zipfile

ROOT = pathlib.Path(__file__).resolve().parent.parent
DIST = ROOT / 'dist'
SKIP = {'.DS_Store', 'Thumbs.db'}


def zip_dir(src, zip_path, top):
    with zipfile.ZipFile(zip_path, 'w', zipfile.ZIP_DEFLATED) as z:
        for f in sorted(src.rglob('*')):
            if f.is_file() and f.name not in SKIP and 'tests' not in f.relative_to(src).parts[:1]:
                z.write(f, (top + '/' if top else '') + f.relative_to(src).as_posix())
    print(f'{zip_path.name}: {zip_path.stat().st_size // 1024} KB')


def steps(resource):
    return [
        {"step": "defineWpConfigConsts", "consts": {"WP_DEBUG": True, "WP_DEBUG_LOG": True, "WP_DEBUG_DISPLAY": False}},
        {"step": "installPlugin", "pluginData": {"resource": "wordpress.org/plugins", "slug": "woocommerce"}, "options": {"activate": True}},
        {"step": "setSiteLanguage", "language": "uk"},
        {"step": "installTheme", "themeData": resource('tysha.zip'), "options": {"activate": True}},
        {"step": "installPlugin", "pluginData": resource('ua-commerce-kit.zip'), "options": {"activate": True}},
        {"step": "unzip", "zipFile": resource('tysha-demo.zip'), "extractToPath": "/tmp/tysha-demo"},
        {"step": "runPHP", "code": "<?php require '/wordpress/wp-load.php'; require '/tmp/tysha-demo/import.php';"},
    ]


def blueprint(resource, landing='/'):
    return {
        "$schema": "https://playground.wordpress.net/blueprint-schema.json",
        "meta": {
            "title": "Tysha — WooCommerce demo shop (Nova Poshta + WayForPay sandbox)",
            "author": "Eduard Tsapenko",
            "description": "Custom block theme and plugin. Demo project: no real orders, payments in test mode.",
            "categories": ["WooCommerce", "Theme", "Plugin"],
        },
        "landingPage": landing,
        "preferredVersions": {"php": "8.3", "wp": "latest"},
        "features": {"networking": True},
        "login": True,
        "steps": steps(resource),
    }


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--base-url', help='Public base URL of the repository raw files, e.g. https://raw.githubusercontent.com/OWNER/REPO/main')
    args = parser.parse_args()

    DIST.mkdir(exist_ok=True)
    zip_dir(ROOT / 'theme/tysha', DIST / 'tysha.zip', 'tysha')
    zip_dir(ROOT / 'plugin/ua-commerce-kit', DIST / 'ua-commerce-kit.zip', 'ua-commerce-kit')
    zip_dir(ROOT / 'demo', DIST / 'tysha-demo.zip', '')

    local = blueprint(lambda name: {"resource": "vfs", "path": f"/dist/{name}"})
    (ROOT / 'blueprint.local.json').write_text(json.dumps(local, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')

    if args.base_url:
        base = args.base_url.rstrip('/')
        public = blueprint(lambda name: {"resource": "url", "url": f"{base}/dist/{name}"})
        (ROOT / 'blueprint.json').write_text(json.dumps(public, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')
        print('blueprint.json ->', base)


if __name__ == '__main__':
    main()
