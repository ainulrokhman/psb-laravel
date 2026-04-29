---
name: referral_system_skill
description: Understanding the Referral architecture and validations
---

# Referral System Skill

The project has a robust Referral System where existing students or agents can generate a code and share it. New registrants utilizing this code grant the referrer specific commissions or "Rewards".

## Core Tables & Models
- `user_referral_codes`: Stores the generated code per user.
- `referral_relationships`: Links a new user (`referred_user_id`) to the owner of the code (`referrer_id`).
- `referral_rewards`: Tracks the commission items, status (Pending, Approved, Rejected).
- `referral_activities`: A log tracking when relationships are made, or rewards are disbursed.

## Important Validation Contexts
1. **Guest vs Auth:**
   Validating a referral code happens on the **Registration Form** BEFORE a user is logged in. Thus, the route `referral/validate` must NOT be protected by `onlyMember` or `auth` middleware. It must be accessible to Guests.
2. **Reward Syncing:**
   Rewards are dynamically calculated. They might depend on the current term, specific promotion periods, or specific Jenjang costs. If the user asks to modify "Commission Logic", investigate `App\Http\Controllers\ReferralController.php` or `ReferralService`.
3. **Relationship Triggers:**
   When a user registers successfully with a valid code, the relationship is established. Ensure this hook is correctly bound to the Registration event or inside `UserController@doRegister`.
