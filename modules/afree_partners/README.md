# afree_partners

Afree-ERP business module generated from the module contract.

Add this directory as a Composer `path` repository in the root `composer.json`,
require `afree/partners:0.1.0`, then run `composer update afree/partners`.
Validate and install the module with:

```bash
php artisan afree:modules:validate
php artisan afree:modules:install afree_partners
php artisan afree:modules:activate afree_partners
```

Run pending module migrations after upgrading its package with:

```bash
php artisan afree:modules:update afree_partners
```
