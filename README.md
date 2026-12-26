# security-audit: step 1

## Scanner (Python 3.10+, no packages)
    cd workers
    python test_scan.py
    python scan.py https://your-site.example/          # first run saves a baseline
    python scan.py https://your-site.example/          # later runs report changes
    python scan.py https://your-site.example/ --approve

Scan only sites you own or have permission to check.

## API
    composer create-project laravel/laravel laravel-tmp
    cp -rn laravel-tmp/. api/ && rm -rf laravel-tmp
    cd api    # set MySQL details in .env
    php artisan migrate

## Not yet covered
- Scripts added by JavaScript, and checkout pages that need a cart (needs a headless browser)
- Deeper TLS tests (testssl.sh)

## Next
Login, add site, ownership check, then Redis queue and email alerts, then the React dashboard.
