-- ============================================================================
-- Salon CRM & Management System — Complete MySQL 8 / MariaDB Schema
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. Multi-Tenant Salons & White-Label Settings
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `salons` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL DEFAULT 'Salon CRM',
    `slug` VARCHAR(120) NOT NULL,
    `business_type` ENUM('unisex_salon','beauty_parlour','spa','barbershop','salon_chain') NOT NULL DEFAULT 'unisex_salon',
    `email` VARCHAR(180) NOT NULL,
    `phone` VARCHAR(25) NOT NULL,
    `address_line1` VARCHAR(255) NULL,
    `address_line2` VARCHAR(255) NULL,
    `city` VARCHAR(100) NULL,
    `state` VARCHAR(100) NULL,
    `postal_code` VARCHAR(20) NULL,
    `country` VARCHAR(80) NOT NULL DEFAULT 'India',
    `gstin` VARCHAR(20) NULL,
    `timezone` VARCHAR(64) NOT NULL DEFAULT 'Asia/Kolkata',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_salons_slug` (`slug`),
    INDEX `idx_salons_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `salon_settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `brand_name` VARCHAR(150) NOT NULL DEFAULT 'Salon CRM',
    `tagline` VARCHAR(255) NULL,
    `about_text` TEXT NULL,
    `logo_path` VARCHAR(255) NULL,
    `favicon_path` VARCHAR(255) NULL,
    `hero_banner_path` VARCHAR(255) NULL,
    `secondary_banner_path` VARCHAR(255) NULL,
    `primary_color` VARCHAR(16) NOT NULL DEFAULT '#6D28D9',
    `secondary_color` VARCHAR(16) NOT NULL DEFAULT '#EC4899',
    `accent_color` VARCHAR(16) NOT NULL DEFAULT '#14B8A6',
    `currency_code` VARCHAR(10) NOT NULL DEFAULT 'INR',
    `currency_symbol` VARCHAR(10) NOT NULL DEFAULT '₹',
    `default_tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
    `tax_label` VARCHAR(40) NOT NULL DEFAULT 'GST',
    `split_gst_cgst_sgst` TINYINT(1) NOT NULL DEFAULT 1,
    `prices_include_tax` TINYINT(1) NOT NULL DEFAULT 0,
    `invoice_prefix` VARCHAR(20) NOT NULL DEFAULT 'INV',
    `invoice_footer_note` TEXT NULL,
    `invoice_terms` TEXT NULL,
    `opening_time` TIME NOT NULL DEFAULT '09:30:00',
    `closing_time` TIME NOT NULL DEFAULT '21:00:00',
    `working_days` VARCHAR(60) NOT NULL DEFAULT '1,2,3,4,5,6,0',
    `slot_interval_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    `booking_buffer_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    `online_booking_enabled` TINYINT(1) NOT NULL DEFAULT 1,
    `booking_requires_approval` TINYINT(1) NOT NULL DEFAULT 0,
    `advance_payment_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `advance_payment_percent` DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    `allow_partial_payment` TINYINT(1) NOT NULL DEFAULT 1,
    `cancellation_window_hours` SMALLINT UNSIGNED NOT NULL DEFAULT 4,
    `reschedule_window_hours` SMALLINT UNSIGNED NOT NULL DEFAULT 4,
    `cancellation_policy_text` TEXT NULL,
    `loyalty_points_per_currency` DECIMAL(8,4) NOT NULL DEFAULT 0.0500,
    `loyalty_point_value` DECIMAL(8,2) NOT NULL DEFAULT 1.00,
    `loyalty_min_redeem_points` INT UNSIGNED NOT NULL DEFAULT 50,
    `vip_min_spend` DECIMAL(12,2) NOT NULL DEFAULT 15000.00,
    `vip_min_visits` INT UNSIGNED NOT NULL DEFAULT 8,
    `regular_min_visits` INT UNSIGNED NOT NULL DEFAULT 3,
    `inactive_days_threshold` INT UNSIGNED NOT NULL DEFAULT 90,
    `revisit_reminder_days` INT UNSIGNED NOT NULL DEFAULT 30,
    `instagram_url` VARCHAR(255) NULL,
    `facebook_url` VARCHAR(255) NULL,
    `whatsapp_number` VARCHAR(25) NULL,
    `google_maps_url` VARCHAR(500) NULL,
    `show_public_reviews` TINYINT(1) NOT NULL DEFAULT 1,
    `whatsapp_api_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `sms_api_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_salon_settings_salon` (`salon_id`),
    CONSTRAINT `fk_salon_settings_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. RBAC, Users, Security & Audit
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(50) NOT NULL,
    `name` VARCHAR(80) NOT NULL,
    `description` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(80) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `module` VARCHAR(60) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_permissions_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
    `role_id` INT UNSIGNED NOT NULL,
    `permission_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`role_id`, `permission_id`),
    CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `role_id` INT UNSIGNED NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(180) NOT NULL,
    `phone` VARCHAR(25) NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `avatar_path` VARCHAR(255) NULL,
    `status` ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
    `last_login_at` DATETIME NULL,
    `last_login_ip` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_salon_email` (`salon_id`, `email`),
    INDEX `idx_users_salon_role` (`salon_id`, `role_id`),
    INDEX `idx_users_email` (`email`),
    CONSTRAINT `fk_users_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NOT NULL,
    `token_hash` CHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_prt_token_hash` (`token_hash`),
    INDEX `idx_prt_user` (`user_id`),
    CONSTRAINT `fk_prt_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_prt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `ip_address` VARCHAR(45) NOT NULL,
    `identifier` VARCHAR(180) NOT NULL,
    `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `was_successful` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    INDEX `idx_la_ip_id_time` (`ip_address`, `identifier`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(80) NOT NULL,
    `entity_id` BIGINT UNSIGNED NULL,
    `old_values` JSON NULL,
    `new_values` JSON NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_audit_salon_created` (`salon_id`, `created_at`),
    INDEX `idx_audit_entity` (`salon_id`, `entity_type`, `entity_id`),
    CONSTRAINT `fk_audit_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Staff, Shifts, Attendance & Leaves
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `staff` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NULL,
    `employee_code` VARCHAR(30) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(180) NULL,
    `phone` VARCHAR(25) NOT NULL,
    `photo_path` VARCHAR(255) NULL,
    `designation` VARCHAR(100) NOT NULL DEFAULT 'Stylist',
    `experience_tier` ENUM('junior','senior','master','director') NOT NULL DEFAULT 'senior',
    `specializations` VARCHAR(255) NULL,
    `bio` TEXT NULL,
    `joining_date` DATE NOT NULL,
    `weekly_holiday_day` TINYINT UNSIGNED NULL COMMENT '0=Sun..6=Sat',
    `base_salary` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `default_commission_type` ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
    `default_commission_rate` DECIMAL(8,2) NOT NULL DEFAULT 15.00,
    `availability_status` ENUM('available','busy','on_break','off_duty') NOT NULL DEFAULT 'available',
    `employment_status` ENUM('active','on_leave','resigned','archived') NOT NULL DEFAULT 'active',
    `show_on_booking` TINYINT(1) NOT NULL DEFAULT 1,
    `public_rating` DECIMAL(3,2) NOT NULL DEFAULT 4.80,
    `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_staff_salon_code` (`salon_id`, `employee_code`),
    UNIQUE KEY `uk_staff_user` (`user_id`),
    INDEX `idx_staff_salon_status` (`salon_id`, `employment_status`, `availability_status`),
    CONSTRAINT `fk_staff_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_staff_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `staff_shifts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `staff_id` INT UNSIGNED NOT NULL,
    `day_of_week` TINYINT UNSIGNED NOT NULL COMMENT '0=Sun..6=Sat',
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `break_start` TIME NULL,
    `break_end` TIME NULL,
    `is_working` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_shift_staff_day` (`staff_id`, `day_of_week`),
    INDEX `idx_shift_salon` (`salon_id`),
    CONSTRAINT `fk_shift_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_shift_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `staff_attendance` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `staff_id` INT UNSIGNED NOT NULL,
    `attendance_date` DATE NOT NULL,
    `check_in_at` DATETIME NULL,
    `check_out_at` DATETIME NULL,
    `status` ENUM('present','late','half_day','absent','on_leave') NOT NULL DEFAULT 'present',
    `notes` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_att_staff_date` (`staff_id`, `attendance_date`),
    INDEX `idx_att_salon_date` (`salon_id`, `attendance_date`),
    CONSTRAINT `fk_att_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_att_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `staff_leaves` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `staff_id` INT UNSIGNED NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `leave_type` ENUM('casual','sick','earned','unpaid') NOT NULL DEFAULT 'casual',
    `reason` VARCHAR(255) NULL,
    `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    `approved_by` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_leave_salon_dates` (`salon_id`, `staff_id`, `start_date`, `end_date`),
    CONSTRAINT `fk_leave_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_leave_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_leave_approver` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Services, Categories, Packages & Staff-Service Assignments
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `service_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(120) NOT NULL,
    `description` VARCHAR(255) NULL,
    `image_path` VARCHAR(255) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_srv_cat_salon_slug` (`salon_id`, `slug`),
    INDEX `idx_srv_cat_salon` (`salon_id`, `is_active`),
    CONSTRAINT `fk_srv_cat_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `services` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `slug` VARCHAR(160) NOT NULL,
    `description` TEXT NULL,
    `image_path` VARCHAR(255) NULL,
    `image_alt` VARCHAR(200) NULL,
    `thumbnail_path` VARCHAR(255) NULL,
    `base_price` DECIMAL(10,2) NOT NULL,
    `discounted_price` DECIMAL(10,2) NULL,
    `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
    `commission_type` ENUM('default','percentage','fixed') NOT NULL DEFAULT 'default',
    `commission_value` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    `gender_target` ENUM('unisex','men','women','kids') NOT NULL DEFAULT 'unisex',
    `is_popular` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `archived_at` DATETIME NULL,
    `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_services_salon_slug` (`salon_id`, `slug`),
    INDEX `idx_services_salon_cat` (`salon_id`, `category_id`, `is_active`),
    CONSTRAINT `fk_services_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_services_cat` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `staff_services` (
    `staff_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NOT NULL,
    `custom_price` DECIMAL(10,2) NULL,
    `custom_duration_minutes` SMALLINT UNSIGNED NULL,
    PRIMARY KEY (`staff_id`, `service_id`),
    CONSTRAINT `fk_ss_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ss_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `staff_service_pricing` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NOT NULL,
    `experience_tier` ENUM('junior','senior','master','director') NOT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_ssp_service_tier` (`service_id`, `experience_tier`),
    CONSTRAINT `fk_ssp_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ssp_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_packages` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `image_path` VARCHAR(255) NULL,
    `package_price` DECIMAL(10,2) NOT NULL,
    `regular_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    `valid_until` DATE NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_pkg_salon` (`salon_id`, `is_active`),
    CONSTRAINT `fk_pkg_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_package_items` (
    `package_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NOT NULL,
    `quantity` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`package_id`, `service_id`),
    CONSTRAINT `fk_spi_pkg` FOREIGN KEY (`package_id`) REFERENCES `service_packages` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_spi_srv` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Customers, Notes, Consents & Photos
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `customers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NULL,
    `customer_code` VARCHAR(30) NOT NULL,
    `full_name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(25) NOT NULL,
    `phone_normalized` VARCHAR(20) NOT NULL,
    `email` VARCHAR(180) NULL,
    `gender` ENUM('female','male','other','prefer_not_to_say') NULL,
    `date_of_birth` DATE NULL,
    `anniversary_date` DATE NULL,
    `address` VARCHAR(255) NULL,
    `avatar_path` VARCHAR(255) NULL,
    `preferred_staff_id` INT UNSIGNED NULL,
    `preferred_services` VARCHAR(255) NULL,
    `service_preferences` TEXT NULL,
    `segment` ENUM('new','regular','vip','inactive') NOT NULL DEFAULT 'new',
    `total_visits` INT UNSIGNED NOT NULL DEFAULT 0,
    `lifetime_spend` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `loyalty_points` INT NOT NULL DEFAULT 0,
    `last_visit_at` DATETIME NULL,
    `status` ENUM('active','archived') NOT NULL DEFAULT 'active',
    `archived_at` DATETIME NULL,
    `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_cust_salon_code` (`salon_id`, `customer_code`),
    UNIQUE KEY `uk_cust_salon_phone` (`salon_id`, `phone_normalized`),
    INDEX `idx_cust_salon_segment` (`salon_id`, `segment`, `status`),
    INDEX `idx_cust_salon_name` (`salon_id`, `full_name`),
    INDEX `idx_cust_user` (`user_id`),
    CONSTRAINT `fk_cust_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cust_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_cust_pref_staff` FOREIGN KEY (`preferred_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_consents` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `consent_type` ENUM('treatment_notes','before_after_photos','marketing_whatsapp','marketing_sms','marketing_email') NOT NULL,
    `is_granted` TINYINT(1) NOT NULL DEFAULT 0,
    `granted_at` DATETIME NULL,
    `revoked_at` DATETIME NULL,
    `captured_by` INT UNSIGNED NULL,
    `notes` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_consent_cust_type` (`customer_id`, `consent_type`),
    INDEX `idx_consent_salon` (`salon_id`),
    CONSTRAINT `fk_consent_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_consent_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_consent_user` FOREIGN KEY (`captured_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_notes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `created_by` INT UNSIGNED NULL,
    `note_type` ENUM('general','treatment','allergy','preference') NOT NULL DEFAULT 'general',
    `is_sensitive` TINYINT(1) NOT NULL DEFAULT 0,
    `note` TEXT NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_cn_cust` (`salon_id`, `customer_id`),
    CONSTRAINT `fk_cn_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cn_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cn_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_photos` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `appointment_id` BIGINT UNSIGNED NULL,
    `photo_type` ENUM('before','after','profile') NOT NULL DEFAULT 'after',
    `file_path` VARCHAR(255) NOT NULL,
    `caption` VARCHAR(255) NULL,
    `consent_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `uploaded_by` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_cp_cust` (`salon_id`, `customer_id`),
    CONSTRAINT `fk_cp_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cp_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cp_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Appointments & Walk-In Queue
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `appointments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `booking_ref` VARCHAR(30) NOT NULL,
    `idempotency_key` VARCHAR(64) NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `primary_staff_id` INT UNSIGNED NULL,
    `appointment_date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `total_duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    `estimated_total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `booking_source` ENUM('online','walk_in','phone','reception') NOT NULL DEFAULT 'reception',
    `status` ENUM('booked','confirmed','checked_in','waiting','in_service','completed','cancelled','no_show') NOT NULL DEFAULT 'booked',
    `approval_status` ENUM('approved','pending','rejected') NOT NULL DEFAULT 'approved',
    `advance_required` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `advance_paid` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `notes` TEXT NULL,
    `cancellation_reason` VARCHAR(255) NULL,
    `checked_in_at` DATETIME NULL,
    `started_at` DATETIME NULL,
    `completed_at` DATETIME NULL,
    `created_by` INT UNSIGNED NULL,
    `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_appt_salon_ref` (`salon_id`, `booking_ref`),
    UNIQUE KEY `uk_appt_salon_idem` (`salon_id`, `idempotency_key`),
    INDEX `idx_appt_salon_date` (`salon_id`, `appointment_date`, `status`),
    INDEX `idx_appt_staff_date` (`salon_id`, `primary_staff_id`, `appointment_date`),
    INDEX `idx_appt_customer` (`salon_id`, `customer_id`),
    CONSTRAINT `fk_appt_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_appt_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_appt_staff` FOREIGN KEY (`primary_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_appt_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appointment_services` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `appointment_id` BIGINT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NOT NULL,
    `staff_id` INT UNSIGNED NULL,
    `service_name` VARCHAR(150) NOT NULL,
    `unit_price` DECIMAL(10,2) NOT NULL,
    `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
    `duration_minutes` SMALLINT UNSIGNED NOT NULL,
    `status` ENUM('pending','in_progress','completed','cancelled') NOT NULL DEFAULT 'pending',
    `started_at` DATETIME NULL,
    `completed_at` DATETIME NULL,
    `notes` TEXT NULL,
    `delay_reported` TINYINT(1) NOT NULL DEFAULT 0,
    `delay_reason` VARCHAR(255) NULL,
    `reassignment_requested` TINYINT(1) NOT NULL DEFAULT 0,
    `reassignment_reason` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_as_appt` (`appointment_id`),
    INDEX `idx_as_staff` (`salon_id`, `staff_id`, `status`),
    CONSTRAINT `fk_as_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_as_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_as_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_as_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `appointment_status_history` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `appointment_id` BIGINT UNSIGNED NOT NULL,
    `old_status` VARCHAR(30) NULL,
    `new_status` VARCHAR(30) NOT NULL,
    `changed_by` INT UNSIGNED NULL,
    `remarks` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_ash_appt` (`appointment_id`),
    CONSTRAINT `fk_ash_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ash_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ash_user` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `walkin_queue` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `queue_date` DATE NOT NULL,
    `token_number` INT UNSIGNED NOT NULL,
    `token_display` VARCHAR(20) NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `appointment_id` BIGINT UNSIGNED NULL,
    `requested_service_ids` JSON NULL,
    `assigned_staff_id` INT UNSIGNED NULL,
    `priority` ENUM('normal','high','vip') NOT NULL DEFAULT 'normal',
    `estimated_wait_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    `queue_position` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `status` ENUM('waiting','checked_in','in_service','completed','cancelled') NOT NULL DEFAULT 'waiting',
    `checked_in_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `started_at` DATETIME NULL,
    `completed_at` DATETIME NULL,
    `notes` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_wq_salon_date_token` (`salon_id`, `queue_date`, `token_number`),
    INDEX `idx_wq_salon_date_status` (`salon_id`, `queue_date`, `status`),
    CONSTRAINT `fk_wq_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_wq_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_wq_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_wq_staff` FOREIGN KEY (`assigned_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Inventory, Suppliers, Purchases, Batches & Service Consumption
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `product_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_pcat_salon_name` (`salon_id`, `name`),
    CONSTRAINT `fk_pcat_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `suppliers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `contact_person` VARCHAR(120) NULL,
    `phone` VARCHAR(25) NOT NULL,
    `email` VARCHAR(180) NULL,
    `gstin` VARCHAR(20) NULL,
    `address` VARCHAR(255) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_sup_salon` (`salon_id`, `is_active`),
    CONSTRAINT `fk_sup_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    `supplier_id` INT UNSIGNED NULL,
    `sku` VARCHAR(60) NOT NULL,
    `barcode` VARCHAR(80) NULL,
    `name` VARCHAR(150) NOT NULL,
    `description` TEXT NULL,
    `image_path` VARCHAR(255) NULL,
    `product_type` ENUM('retail','consumable','both') NOT NULL DEFAULT 'both',
    `measurement_unit` VARCHAR(30) NOT NULL DEFAULT 'pcs',
    `purchase_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `selling_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
    `available_quantity` DECIMAL(12,3) NOT NULL DEFAULT 0.000,
    `min_stock_threshold` DECIMAL(12,3) NOT NULL DEFAULT 5.000,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_prod_salon_sku` (`salon_id`, `sku`),
    INDEX `idx_prod_salon_type` (`salon_id`, `product_type`, `is_active`),
    INDEX `idx_prod_low_stock` (`salon_id`, `available_quantity`, `min_stock_threshold`),
    CONSTRAINT `fk_prod_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_prod_sup` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchases` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `supplier_id` INT UNSIGNED NOT NULL,
    `purchase_number` VARCHAR(40) NOT NULL,
    `purchase_date` DATE NOT NULL,
    `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `notes` VARCHAR(255) NULL,
    `created_by` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_purch_salon_num` (`salon_id`, `purchase_number`),
    INDEX `idx_purch_salon_date` (`salon_id`, `purchase_date`),
    CONSTRAINT `fk_purch_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_purch_sup` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_purch_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `purchase_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `purchase_id` BIGINT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `quantity` DECIMAL(12,3) NOT NULL,
    `unit_cost` DECIMAL(10,2) NOT NULL,
    `line_total` DECIMAL(12,2) NOT NULL,
    `batch_number` VARCHAR(60) NULL,
    `expiry_date` DATE NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_pi_purch` (`purchase_id`),
    CONSTRAINT `fk_pi_purch` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pi_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_batches` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `batch_number` VARCHAR(60) NOT NULL,
    `expiry_date` DATE NULL,
    `quantity_received` DECIMAL(12,3) NOT NULL,
    `quantity_remaining` DECIMAL(12,3) NOT NULL,
    `unit_cost` DECIMAL(10,2) NOT NULL,
    `received_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_ib_salon_prod_exp` (`salon_id`, `product_id`, `expiry_date`),
    CONSTRAINT `fk_ib_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ib_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_movements` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `batch_id` BIGINT UNSIGNED NULL,
    `movement_type` ENUM('purchase','retail_sale','service_consumption','adjustment_in','adjustment_out','return','expired_writeoff') NOT NULL,
    `quantity_change` DECIMAL(12,3) NOT NULL,
    `quantity_before` DECIMAL(12,3) NOT NULL,
    `quantity_after` DECIMAL(12,3) NOT NULL,
    `unit_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `reference_type` VARCHAR(60) NULL,
    `reference_id` BIGINT UNSIGNED NULL,
    `notes` VARCHAR(255) NULL,
    `created_by` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_im_salon_prod` (`salon_id`, `product_id`, `created_at`),
    INDEX `idx_im_ref` (`salon_id`, `reference_type`, `reference_id`),
    CONSTRAINT `fk_im_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_im_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_im_batch` FOREIGN KEY (`batch_id`) REFERENCES `inventory_batches` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_im_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `estimated_quantity` DECIMAL(10,3) NOT NULL DEFAULT 1.000,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_sp_srv_prod` (`service_id`, `product_id`),
    CONSTRAINT `fk_sp_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sp_srv` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sp_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `service_consumption` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `appointment_id` BIGINT UNSIGNED NULL,
    `appointment_service_id` BIGINT UNSIGNED NULL,
    `invoice_id` BIGINT UNSIGNED NULL,
    `product_id` INT UNSIGNED NOT NULL,
    `staff_id` INT UNSIGNED NULL,
    `quantity` DECIMAL(10,3) NOT NULL,
    `unit_cost` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `inventory_movement_id` BIGINT UNSIGNED NULL,
    `recorded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_sc_appt` (`salon_id`, `appointment_id`),
    INDEX `idx_sc_as` (`appointment_service_id`),
    CONSTRAINT `fk_sc_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_sc_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_sc_as` FOREIGN KEY (`appointment_service_id`) REFERENCES `appointment_services` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_sc_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_sc_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_sc_im` FOREIGN KEY (`inventory_movement_id`) REFERENCES `inventory_movements` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Memberships & Loyalty Ledger
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `membership_plans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `tier_badge` VARCHAR(40) NOT NULL DEFAULT 'Silver',
    `description` TEXT NULL,
    `image_path` VARCHAR(255) NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `validity_days` SMALLINT UNSIGNED NOT NULL DEFAULT 180,
    `service_discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    `product_discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
    `complimentary_sessions` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `max_usage_limit` SMALLINT UNSIGNED NULL COMMENT 'NULL = unlimited discounts within validity',
    `terms_conditions` TEXT NULL,
    `accent_color` VARCHAR(16) NOT NULL DEFAULT '#6D28D9',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_mp_salon` (`salon_id`, `is_active`),
    CONSTRAINT `fk_mp_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `membership_plan_services` (
    `plan_id` INT UNSIGNED NOT NULL,
    `service_id` INT UNSIGNED NOT NULL,
    `included_sessions` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`plan_id`, `service_id`),
    CONSTRAINT `fk_mps_plan` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mps_srv` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_memberships` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `plan_id` INT UNSIGNED NOT NULL,
    `membership_code` VARCHAR(40) NOT NULL,
    `amount_paid` DECIMAL(10,2) NOT NULL,
    `start_date` DATE NOT NULL,
    `end_date` DATE NOT NULL,
    `remaining_sessions` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `usage_count` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('active','expired','cancelled','exhausted') NOT NULL DEFAULT 'active',
    `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_cm_salon_code` (`salon_id`, `membership_code`),
    INDEX `idx_cm_cust_status` (`salon_id`, `customer_id`, `status`, `end_date`),
    CONSTRAINT `fk_cm_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cm_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cm_plan` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `membership_usage` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `customer_membership_id` BIGINT UNSIGNED NOT NULL,
    `invoice_id` BIGINT UNSIGNED NULL,
    `service_id` INT UNSIGNED NULL,
    `sessions_used` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `discount_given` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `used_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_mu_cm` (`customer_membership_id`),
    CONSTRAINT `fk_mu_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mu_cm` FOREIGN KEY (`customer_membership_id`) REFERENCES `customer_memberships` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mu_srv` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `loyalty_transactions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `transaction_type` ENUM('earn','redeem','referral_bonus','adjustment','reversal','expire') NOT NULL,
    `points` INT NOT NULL COMMENT 'Positive for credit, negative for debit',
    `balance_after` INT NOT NULL,
    `reference_type` VARCHAR(50) NULL,
    `reference_id` BIGINT UNSIGNED NULL,
    `description` VARCHAR(255) NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_lt_cust` (`salon_id`, `customer_id`, `created_at`),
    UNIQUE KEY `uk_lt_idempotent_ref` (`salon_id`, `customer_id`, `transaction_type`, `reference_type`, `reference_id`),
    CONSTRAINT `fk_lt_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_lt_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. POS Billing, Invoices, Payments, Refunds & Expenses
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `invoices` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `invoice_number` VARCHAR(40) NOT NULL,
    `idempotency_key` VARCHAR(64) NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `appointment_id` BIGINT UNSIGNED NULL,
    `customer_membership_id` BIGINT UNSIGNED NULL,
    `invoice_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `service_subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `product_subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `membership_discount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `loyalty_points_redeemed` INT UNSIGNED NOT NULL DEFAULT 0,
    `loyalty_discount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `tax_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `cgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `sgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `tip_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `refunded_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `balance_due` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `payment_status` ENUM('unpaid','partial','paid','refunded','partially_refunded','cancelled') NOT NULL DEFAULT 'unpaid',
    `status` ENUM('draft','finalized','cancelled') NOT NULL DEFAULT 'finalized',
    `is_gst_invoice` TINYINT(1) NOT NULL DEFAULT 1,
    `customer_gstin` VARCHAR(20) NULL,
    `notes` VARCHAR(255) NULL,
    `created_by` INT UNSIGNED NULL,
    `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_inv_salon_num` (`salon_id`, `invoice_number`),
    UNIQUE KEY `uk_inv_salon_idem` (`salon_id`, `idempotency_key`),
    INDEX `idx_inv_salon_date` (`salon_id`, `invoice_date`, `payment_status`),
    INDEX `idx_inv_cust` (`salon_id`, `customer_id`),
    INDEX `idx_inv_appt` (`appointment_id`),
    CONSTRAINT `fk_inv_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_inv_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_inv_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inv_cm` FOREIGN KEY (`customer_membership_id`) REFERENCES `customer_memberships` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inv_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `invoice_id` BIGINT UNSIGNED NOT NULL,
    `item_type` ENUM('service','product','membership','package') NOT NULL,
    `service_id` INT UNSIGNED NULL,
    `product_id` INT UNSIGNED NULL,
    `staff_id` INT UNSIGNED NULL,
    `item_name` VARCHAR(160) NOT NULL,
    `quantity` DECIMAL(10,3) NOT NULL DEFAULT 1.000,
    `unit_price` DECIMAL(10,2) NOT NULL,
    `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
    `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `line_total` DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_ii_inv` (`invoice_id`),
    INDEX `idx_ii_staff` (`salon_id`, `staff_id`),
    CONSTRAINT `fk_ii_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ii_inv` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ii_srv` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_ii_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_ii_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `invoice_id` BIGINT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `payment_method` ENUM('cash','upi','debit_card','credit_card','bank_transfer','online_gateway') NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `reference_number` VARCHAR(80) NULL,
    `payment_status` ENUM('pending','verified','failed') NOT NULL DEFAULT 'verified',
    `paid_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `received_by` INT UNSIGNED NULL,
    `notes` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_pay_salon_date` (`salon_id`, `paid_at`, `payment_method`),
    INDEX `idx_pay_inv` (`invoice_id`),
    CONSTRAINT `fk_pay_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pay_inv` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pay_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_pay_user` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `refunds` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `invoice_id` BIGINT UNSIGNED NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `refund_method` ENUM('cash','upi','card','store_credit') NOT NULL DEFAULT 'cash',
    `reason` VARCHAR(255) NOT NULL,
    `processed_by` INT UNSIGNED NULL,
    `refunded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_ref_salon_date` (`salon_id`, `refunded_at`),
    CONSTRAINT `fk_ref_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ref_inv` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_ref_user` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cash_reconciliations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `reconciliation_date` DATE NOT NULL,
    `opening_cash` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `cash_sales` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `cash_refunds` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `cash_expenses` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `expected_closing_cash` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `actual_counted_cash` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `variance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `notes` VARCHAR(255) NULL,
    `reconciled_by` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_cr_salon_date` (`salon_id`, `reconciliation_date`),
    CONSTRAINT `fk_cr_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cr_user` FOREIGN KEY (`reconciled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `expenses` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `category` VARCHAR(80) NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `expense_date` DATE NOT NULL,
    `payment_method` ENUM('cash','upi','bank_transfer','card') NOT NULL DEFAULT 'cash',
    `vendor_name` VARCHAR(120) NULL,
    `notes` TEXT NULL,
    `recorded_by` INT UNSIGNED NULL,
    `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_exp_salon_date` (`salon_id`, `expense_date`, `category`),
    CONSTRAINT `fk_exp_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_exp_user` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Commissions & Settlements
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `commission_rules` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `staff_id` INT UNSIGNED NULL COMMENT 'NULL = applies to all staff unless overridden',
    `item_type` ENUM('service','product') NOT NULL DEFAULT 'service',
    `service_id` INT UNSIGNED NULL,
    `product_id` INT UNSIGNED NULL,
    `rule_type` ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
    `rule_value` DECIMAL(8,2) NOT NULL,
    `apply_after_discount` TINYINT(1) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_comr_lookup` (`salon_id`, `item_type`, `staff_id`, `service_id`, `product_id`, `is_active`),
    CONSTRAINT `fk_comr_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_comr_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_comr_srv` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_comr_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `commission_settlements` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `staff_id` INT UNSIGNED NOT NULL,
    `settlement_number` VARCHAR(40) NOT NULL,
    `period_start` DATE NOT NULL,
    `period_end` DATE NOT NULL,
    `total_commission` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `incentive_bonus` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `deductions` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `net_payable` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('pending','approved','paid') NOT NULL DEFAULT 'pending',
    `payment_method` ENUM('cash','bank_transfer','upi') NULL,
    `paid_at` DATETIME NULL,
    `approved_by` INT UNSIGNED NULL,
    `notes` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_cs_salon_num` (`salon_id`, `settlement_number`),
    INDEX `idx_cs_staff` (`salon_id`, `staff_id`, `status`),
    CONSTRAINT `fk_cs_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_cs_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_cs_user` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `commission_transactions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `staff_id` INT UNSIGNED NOT NULL,
    `invoice_id` BIGINT UNSIGNED NOT NULL,
    `invoice_item_id` BIGINT UNSIGNED NOT NULL,
    `settlement_id` BIGINT UNSIGNED NULL,
    `rule_type` ENUM('percentage','fixed') NOT NULL,
    `rule_rate` DECIMAL(8,2) NOT NULL,
    `base_amount` DECIMAL(12,2) NOT NULL,
    `commission_amount` DECIMAL(12,2) NOT NULL,
    `incentive_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('pending','approved','paid','reversed') NOT NULL DEFAULT 'pending',
    `earned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_ct_item` (`invoice_item_id`),
    INDEX `idx_ct_staff_status` (`salon_id`, `staff_id`, `status`, `earned_at`),
    CONSTRAINT `fk_ct_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ct_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_ct_inv` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ct_ii` FOREIGN KEY (`invoice_item_id`) REFERENCES `invoice_items` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ct_settle` FOREIGN KEY (`settlement_id`) REFERENCES `commission_settlements` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Marketing, Templates, Notifications & Feedback
-- ----------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `message_templates` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `code` VARCHAR(60) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `channel` ENUM('whatsapp','sms','email','in_app') NOT NULL DEFAULT 'whatsapp',
    `subject` VARCHAR(180) NULL,
    `body` TEXT NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_mt_salon_code` (`salon_id`, `code`),
    CONSTRAINT `fk_mt_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `marketing_campaigns` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `campaign_type` ENUM('birthday','anniversary','membership_expiry','revisit','inactive_winback','festival','feedback','promotional') NOT NULL DEFAULT 'promotional',
    `template_id` INT UNSIGNED NULL,
    `message_body` TEXT NOT NULL,
    `target_segment` ENUM('all','new','regular','vip','inactive','expiring_membership','birthday_month') NOT NULL DEFAULT 'all',
    `channel` ENUM('whatsapp','sms','email') NOT NULL DEFAULT 'whatsapp',
    `scheduled_at` DATETIME NULL,
    `sent_at` DATETIME NULL,
    `status` ENUM('draft','scheduled','processing','completed','cancelled') NOT NULL DEFAULT 'draft',
    `recipient_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `delivered_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_by` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_mc_salon_status` (`salon_id`, `status`, `scheduled_at`),
    CONSTRAINT `fk_mc_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mc_mt` FOREIGN KEY (`template_id`) REFERENCES `message_templates` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_mc_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `campaign_recipients` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `campaign_id` BIGINT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `destination` VARCHAR(180) NOT NULL,
    `status` ENUM('pending','simulated','sent','failed','skipped_no_consent') NOT NULL DEFAULT 'pending',
    `sent_at` DATETIME NULL,
    `error_message` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_cr_camp_cust` (`campaign_id`, `customer_id`),
    CONSTRAINT `fk_crec_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_crec_camp` FOREIGN KEY (`campaign_id`) REFERENCES `marketing_campaigns` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_crec_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `user_id` INT UNSIGNED NULL,
    `customer_id` INT UNSIGNED NULL,
    `category` VARCHAR(60) NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `message` TEXT NOT NULL,
    `link_url` VARCHAR(255) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_notif_user_read` (`salon_id`, `user_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_notif_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_notif_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notification_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NULL,
    `event_type` VARCHAR(80) NOT NULL,
    `dedup_key` VARCHAR(120) NULL,
    `channel` ENUM('whatsapp','sms','email','in_app') NOT NULL,
    `recipient` VARCHAR(180) NOT NULL,
    `message_body` TEXT NOT NULL,
    `delivery_mode` ENUM('live','simulation') NOT NULL DEFAULT 'simulation',
    `status` ENUM('queued','sent','simulated','failed','skipped') NOT NULL DEFAULT 'simulated',
    `provider_response` VARCHAR(255) NULL,
    `sent_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_nl_dedup` (`salon_id`, `dedup_key`),
    INDEX `idx_nl_salon_date` (`salon_id`, `sent_at`),
    CONSTRAINT `fk_nl_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_nl_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `customer_feedback` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `salon_id` INT UNSIGNED NOT NULL,
    `customer_id` INT UNSIGNED NOT NULL,
    `appointment_id` BIGINT UNSIGNED NULL,
    `staff_id` INT UNSIGNED NULL,
    `rating` TINYINT UNSIGNED NOT NULL,
    `review_text` TEXT NULL,
    `is_public` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_fb_salon_public` (`salon_id`, `is_public`, `rating`),
    INDEX `idx_fb_staff` (`salon_id`, `staff_id`),
    CONSTRAINT `fk_fb_salon` FOREIGN KEY (`salon_id`) REFERENCES `salons` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_fb_cust` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_fb_appt` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_fb_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
