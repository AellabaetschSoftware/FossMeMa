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
