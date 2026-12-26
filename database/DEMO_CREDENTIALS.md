# Demonstration Environment Credentials

> **IMPORTANT**: These credentials belong strictly to the **demonstration dataset** (`database/seed.sql`, `is_demo = 1`) for the fictional salon **"The Style Studio"**.
> Do **not** import `database/seed.sql` into a live production salon, or purge demo data via **Admin -> Branding & Settings -> Remove Demonstration Data** and use `/install.php` for fresh owner onboarding.

All demonstration accounts share the demo password:

```text
SalonDemo@2026
```

## Role Accounts

| Role | Name | Email |
| :--- | :--- | :--- |
| **Admin / Salon Owner** | Ananya Kulkarni | `owner@thestylestudio.demo` |
| **Receptionist 1** | Riya Deshmukh | `reception1@thestylestudio.demo` |
| **Receptionist 2** | Kabir Malhotra | `reception2@thestylestudio.demo` |
| **Staff / Stylist 1** | Aarav Khanna (Creative Director) | `stylist1@thestylestudio.demo` |
| **Staff / Stylist 2** | Meera Nair (Master Colorist) | `stylist2@thestylestudio.demo` |
| **Customer Portal 1** | Ishita Sharma | `customer1@thestylestudio.demo` |
| **Customer Portal 2** | Siddharth Patel | `customer2@thestylestudio.demo` |

## Removing Demo Data Before Production

1. Set `APP_ENV=production` in `.env` (this disables the demo quick-fill helper on `/login`).
2. Sign in as the Owner and go to **Admin -> Branding & Settings -> Remove Demonstration Data**, enter your owner password, and click **Remove Demo Data** (or start with an empty DB importing only `database/schema.sql` and run `/install.php`).
