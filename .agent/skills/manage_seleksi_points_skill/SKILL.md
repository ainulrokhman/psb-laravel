---
name: manage_seleksi_points_skill
description: How to correctly handle selection point calculation and evaluation jobs
---

# Manage Seleksi Points Skill

The "Poin Seleksi" (Selection Points) system in this project calculates candidate scores based on multiple criteria (Tryout, Wawancara, Rapor, Sibling info, etc.) which helps administrators declare whether a student passes or fails the entrance tests.

## Core Services & Jobs
When requested to interact with, calculate, or display Selection Points, always refer to:
- `App\Services\SeleksiPointService.php`: Contains the core logic for translating criteria into points based on configuration (`seleksi_point_rules`).
- `App\Jobs\EvaluateJenjangPointsJob.php`: A queued job used to recalculate all points for a specific `jenjang_id`.

## Guidelines
1. **Never Call Evaluator on Display Routes:** DO NOT trigger `EvaluateJenjangPointsJob` merely when an admin opens the Selection Reports view (`LaporanPoinSeleksiController@getData`). This causes massive database locks and heavy queue loads unnecessarily.
2. **Scheduled or Event-Based Triggering:** Point evaluation should only be triggered:
   - When an Admin explicitly clicks an "Evaluate Categories" button.
   - Or when point configurations/rules are updated via `Admin\SeleksiPointController`.
3. **Point Categorization:** 
   Points belong to specific dynamically generated categories (`seleksi_point_categories`). If you add a new category type (e.g. SPP Amount), ensure you add the mapping logic inside the `SeleksiPointService@calculatePoints` method and ensure the `User` or `Students` model has the respective relations loaded (like `keuangan`, `rapor_grades`, etc).
4. **Error Handling in Jobs:** Since jobs run asynchronously, make sure instances of `PDOException` or concurrent `pdo_pgsql` errors are handled correctly. Ensure the connection is persistent or properly recycled, though Laravel 10 handles this mostly well.
