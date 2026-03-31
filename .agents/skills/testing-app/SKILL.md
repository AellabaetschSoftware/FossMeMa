# FossMeMa Testing

## Local Environment Setup

1. Install dependencies: `composer install && npm install`
2. Build assets: `npm run build`
3. Run migrations: `php artisan migrate`
4. Seed database: `php artisan db:seed`
5. Start dev server: `php artisan serve --host=0.0.0.0 --port=8000`
6. Access app at: http://localhost:8000

## Test Credentials

- **Admin**: `admin@fossmema.local` / `password` — has all permissions
- **Readonly**: Create via Benutzer > Neuer Benutzer, assign `readonly` role — has no permissions by default

## Running Tests

- **PHPUnit**: `php artisan test`
- **Lint (Pint)**: `./vendor/bin/pint`
- **Pint check only**: `./vendor/bin/pint --test`

## Key Testing Flows

### Mitglieder (Members)
- CRUD at `/members`
- IBAN validation (jschaedl/iban-validation) — invalid IBANs rejected
- IBAN masked on detail page (DE89 **** **** **** **30 00)
- Department assignment with cascading fee structure dropdowns (Alpine.js)
- Soft delete — member removed from list but data preserved

### Abrechnung (Billing)
- Workflow: Draft → Preview → Confirmed → Executed
- One-time fees at `/one-time-fees`
- SEPA export requires club IBAN/BIC/Glaeubiger-ID in Vereinsdaten
- SEPA XML: pain.008.001.02 format via Sephpa library
- FRST/RCUR sequence type based on mandate_first_used_at

### Korrespondenz (Correspondence)
- Templates at `/templates` with contenteditable WYSIWYG editor
- Placeholders: click-to-insert from sidebar
- Letter PDF: DomPDF, one A4 page per recipient
- Email: Laravel mail, logged to correspondence_log

### Audit-Log
- Automatic via AuditObserver on 9 models
- View at `/audit-logs` (requires audit.view permission)
- Filters: Aktion, Objekttyp, Benutzer, Datum von/bis
- Sensitive fields excluded: password, IBAN, BIC

### Dokumente (Documents)
- Upload on member detail page (`/members/{id}`)
- Max 10 MB, whitelisted types: pdf,doc,docx,xls,xlsx,csv,txt,jpg,jpeg,png,gif,zip
- Stored in `storage/app/documents/members/{id}/`

### Dashboard
- Chart.js via CDN (requires internet)
- Member growth line chart (12 months)
- Department distribution bar chart
- Financial overview (billing runs, billed amount, SEPA)
- Recent activity feed (last 10 audit entries)

## Permission Enforcement

- All routes use Spatie Permission middleware
- Readonly user should get 403 on protected routes
- Nav links hidden via @can directives
- Test by creating readonly user and accessing protected URLs directly

## Common Issues

- **Seeder can't re-run**: Permissions already exist error. Use tinker to add new permissions: `Permission::firstOrCreate(['name' => 'perm.name', 'guard_name' => 'web'])`
- **Port 8000 in use**: Previous server still running. Check with `lsof -i :8000`
- **Blade ParseError**: Complex expressions in @json() may fail. Move to @php block first.
- **Carbon mutation**: Always use `$date->copy()->endOfMonth()` not `$date->endOfMonth()` in loops
# FossMeMa Testing & Development

## Dev Server Setup

```bash
cd /home/ubuntu/repos/FossMeMa
php artisan serve --host=0.0.0.0 --port=8000 &
```

## Database Reset & Seed

```bash
php artisan migrate:fresh --seed
```

This seeds:
- Admin user: `admin@fossmema.local` / `password` (role: admin)
- 4 roles: admin, vorstand, abteilungsleiter, readonly
- 5 departments, 9 fee structures, 5 members (4 active + 1 exited)
- 5 template examples

## Creating Test Users

```bash
php artisan tinker --execute="
\$user = \App\Models\User::create([
    'name' => 'Readonly Test',
    'email' => 'readonly@fossmema.local',
    'password' => bcrypt('password'),
]);
\$user->assignRole('readonly');
"
```

## Lint & Tests

```bash
./vendor/bin/pint      # Code style (Laravel Pint)
php artisan test       # PHPUnit tests
```

## Common Bug Patterns

### Form Selectors with Multiple Forms
Laravel Breeze navigation includes a logout `<form>`. Using `document.querySelector('form')` will select the logout form instead of the page form. Always use specific form IDs: `document.getElementById('my-form')`.

### Checkbox Handling
Browsers don't send unchecked checkboxes. Always add a hidden input before checkboxes:
```html
<input type="hidden" name="is_active" value="0">
<input type="checkbox" name="is_active" value="1">
```
And use `$request->boolean('field')` without a default in the controller.

### Contenteditable Editor Sync
When using `contenteditable` with a hidden textarea, sync on form submit:
```javascript
document.getElementById('my-form').addEventListener('submit', function() {
    document.getElementById('body-hidden').value = document.getElementById('editor').innerHTML;
});
```

### Placeholder Insertion with Cursor Position
When inserting text into a contenteditable editor from external buttons, use `mousedown` + `preventDefault()` to prevent the editor from losing focus, then save/restore selection on blur.

## Mail Testing
Mail driver is set to `log` in `.env`. Emails are logged to `storage/logs/laravel.log`. Verify with:
```bash
rg -c "Subject" storage/logs/laravel.log
```

## PDF Verification
PDFs are stored at `storage/app/private/correspondence/`. Verify content with:
```python
import fitz  # pymupdf
doc = fitz.open('path/to/file.pdf')
for page in doc:
    print(page.get_text())
```

## Route Debugging
```bash
php artisan route:list --name=correspondence
php artisan route:list --name=templates
```

## Key URLs
- Dashboard: http://localhost:8000/dashboard
- Templates: http://localhost:8000/templates
- Correspondence: http://localhost:8000/correspondence
- Members: http://localhost:8000/members
- Departments: http://localhost:8000/departments
- Billing Runs: http://localhost:8000/billing-runs
- Club Settings: http://localhost:8000/club
