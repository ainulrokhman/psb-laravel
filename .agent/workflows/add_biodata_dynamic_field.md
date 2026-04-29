---
description: Add a new dynamic Biodata or Profile field
---

# Workflow: Add Biodata Dynamic Field

This project uses dynamic form configurations stored in config tables (`biodata_field_configs`, `profile_field_configs`) rather than strictly adding columns to the users/santri tables for every single piece of information. Follow these steps.

## 1. Verify Field Type
Determine if the field should be a static column (e.g. core auth data like name, email, phone) or a dynamic field.
If it's dynamic, it belongs in the EAV (Entity-Attribute-Value) tables like `user_biodata_fields` or `user_profile_fields`.

## 2. Update Configuration Services
1. Locate `App\Services\BiodataFieldService.php` or related dynamic form services.
2. This service centralizes field mapping logic. If the system translates static forms or standardizes data outputs for reports, map the new dynamic field `field_name` slug here. 

## 3. Configure via Admin Panel (or Database Seeder)
Usually, fields are added via the "Admin Biodata Config" or "Admin Profile Config" UI dashboard (`BiodataConfigController`). If the AI must manually configure it:
1. Insert a new record into `biodata_field_configs` or `profile_field_configs`.
2. Make sure you map the correct `step_id`, `field_name` (slug format), `field_type` (text, select, radio, etc.), and `jenjang_id` (if specific).

## 4. Ensure Controller Compatibility
1. Check `App\Http\Controllers\BiodataController.php` or `ProfileCompletionController.php`.
2. Standard data saves iterate over `$request->all()` and match against configured fields. Ensure any specific validation rules required are handled nicely via the generic validator or added as specific overrides if complex (e.g. file uploads).

## 5. File Upload Considerations
If the field is a file upload (`image`, `pdf`):
- Ensure the `BiodataController@store` method correctly catches the `file()` instance and stores it in the customized local storage path. Storage uses descriptive paths, check existing logic.
