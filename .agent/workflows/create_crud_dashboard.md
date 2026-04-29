---
description: Create Standard CRUD Dashboard
---

# Workflow: Create Standard CRUD Dashboard

Use this workflow to generate a new standard CRUD (Create, Read, Update, Delete) module for the Master Data section in the Administrator Dashboard.

## 1. Database & Model Preparation
1. Create a migration file via artisan: `php artisan make:migration create_table_name_table`.
2. Check `2024_01`... up to the latest migrations for naming conventions. Fill in the schema. Do not change existing tables unless required.
3. Run the migration: `php artisan migrate`.
4. Create or update the relevant Model in `app/Models/`.
5. Ensure `$fillable` properties match the newly created schema.

## 2. Controller Setup
1. Create a Controller in `app/Http/Controllers/Admin/`.
   `php artisan make:controller Admin/YourModelController`
2. Implement standard methods: `index`, `getData` (for DataTables via AJAX), `store`, `show`, `update`, `destroy`.
3. In controller methods returning views, always define `$page_title = 'Your Module Name';` and pass it via `compact('page_title')`.
4. If returning AJAX for datatables, utilize `yajra/laravel-datatables`.
   
## 3. View Creation
1. Create a new directory in `resources/views/admin/your-model/`.
2. Create:
   - `index.blade.php`: The main layout containing the DataTable structure inside a standard **Metronic Card** component (`card`, `card-header`, `card-body`), and triggers for **Metronic Modals** or a redirect to a create page.
   - Use modals with jQuery/AJAX for form submissions if appropriate (standard behavior in this project for simple entities). Ensure form inputs use Metronic's form control classes (`form-control`, `form-select`).
   
## 4. Route Registration
1. In `routes/web.php`, inside the `Route::middleware('onlyMember:Administrator')->group(...)` section.
2. Group the routes efficiently using `Route::controller()`. Add auto-filtering `AdminJenjangMiddleware` if the data relates to a specific school branch (`jenjang_id`).

```php
Route::prefix('admin/your-module')->middleware(\App\Http\Middleware\AdminJenjangMiddleware::class)->name('admin.your-module.')->group(function () {
    Route::controller(YourModelController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/get-data', 'getData')->name('get-data'); // For DataTables
        // ... store, update, destroy
    });
});
```
