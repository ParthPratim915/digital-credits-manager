# Developer notes

## Architecture
- `class-dcm-database.php`: schema installation and table naming.
- `class-dcm-credits.php`: append-only ledger and balance calculation.
- `class-dcm-services.php`: service catalogue CRUD.
- `class-dcm-cart.php`: logged-in customer cart in user meta.
- `class-dcm-orders.php`: checkout, order snapshots and status updates.
- `class-dcm-tracking.php`: order timeline events.
- `class-dcm-shortcodes.php`: customer-facing UI.
- `admin/class-dcm-admin.php`: WordPress admin screens.

## Credit model
Transactions are the source of truth. Positive amounts add credits; negative amounts consume credits. The latest `balance_after` is the current balance. Do not edit or delete ledger entries to correct a balance; append a compensating adjustment with a clear description.

## Extension points
This release does not yet expose a stable public PHP API or REST API. Avoid depending on internal class methods until the API contract is published.

## Manual customization
Edit `public/css/frontend.css` in a child deployment workflow or enqueue additional CSS from your theme. Do not modify the plugin core for routine visual changes.
