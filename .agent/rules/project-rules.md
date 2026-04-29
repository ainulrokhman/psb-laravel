# PSB Laravel AI Agent Rules

You are assisting a developer in maintaining and expanding the "PSB (Penerimaan Santri Baru)" Laravel system.

## General Project Conventions
- **Framework:** Laravel 10.
- **Frontend Stack:** UI uses Blade Templates, Vanilla JS, jQuery, and DataTables (`yajra/laravel-datatables`). The UI is built using the **Metronic Template**. Ensure any UI changes or new pages utilize Metronic's component structure, CSS classes, and Javascript plugins (e.g., standard Metronic modals, cards, form inputs, and buttons). Assets are compiled via Vite (`npm run dev` / `npm run build`). Do NOT suggest React, Vue, Livewire, or Alpine.js unless explicitly requested.
- **Service Pattern Focus:** For complex business logic (e.g., Selection Point calculations, Dynamic Form/Biodata field mapping, WhatsApp integrations, Referral systems), ONLY use `App\Services\`. Do not clutter Controllers. Controllers should only handle requests, responses, and authorization.
- **Background Processes:** Use Laravel Jobs for asynchronous tasks (e.g., WhatsApp Blasts, Point Evaluation). Always add thorough error handling, particularly catching PDO PostgreSQL connection issues.
- **API Responses:** For any AJAX/API endpoints consumed by internal admin dashboards, always return a properly formatted JSON response (e.g., `['status' => 'success', 'message' => '...', 'data' => ...]`).
- **Configuration & Secrets:** Never hardcode credentials (Midtrans, BSI, WhatsApp API keys). Always use `config('...')` or environment variables.

## When writing or modifying code:
1. Always follow standard Laravel PSR-12 coding styles.
2. Provide exact file paths when making modification plans.
3. In migrations, always prefer creating a new migration rather than altering an existing one if the system is already in production.
4. When editing models, make sure `$fillable` or `$guarded` is correctly set.
5. **Page Titles:** When creating a new feature with a user interface, the page title MUST ONLY come from the Controller by passing it to the view using `compact('page_title')`. Do NOT use the Blade `@section('title')` directive in individual views.
6. **Robustness & Future-Proofing:** Actively anticipate edge cases, handle exceptions (e.g., using `try-catch` blocks and DB Transactions for critical operations), and write defensive code to prevent future bugs.
7. **Database Structure Awareness:** Always pay close attention to the existing database relationships, foreign key constraints, and indexing. Ensure any new queries or data manipulations respect the integrity of the existing schema, and evaluate database query performance before proposing changes.
