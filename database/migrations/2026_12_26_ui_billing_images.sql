-- Non-destructive, MySQL 8 & MariaDB compatible migration
ALTER TABLE `services`
    MODIFY COLUMN `gender_target` ENUM('unisex','men','women','kids') NOT NULL DEFAULT 'unisex';

SET @col1 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'image_alt');
SET @sql1 = IF(@col1 = 0, 'ALTER TABLE `services` ADD COLUMN `image_alt` VARCHAR(200) NULL AFTER `image_path`, ADD COLUMN `thumbnail_path` VARCHAR(255) NULL AFTER `image_alt`', 'SELECT 1');
PREPARE s1 FROM @sql1; EXECUTE s1; DEALLOCATE PREPARE s1;

SET @col2 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'salon_settings' AND COLUMN_NAME = 'prices_include_tax');
SET @sql2 = IF(@col2 = 0, 'ALTER TABLE `salon_settings` ADD COLUMN `prices_include_tax` TINYINT(1) NOT NULL DEFAULT 0 AFTER `split_gst_cgst_sgst`', 'SELECT 1');
PREPARE s2 FROM @sql2; EXECUTE s2; DEALLOCATE PREPARE s2;

SET @col3 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'invoices' AND COLUMN_NAME = 'service_subtotal');
SET @sql3 = IF(@col3 = 0, 'ALTER TABLE `invoices` ADD COLUMN `service_subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `subtotal`, ADD COLUMN `product_subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER `service_subtotal`', 'SELECT 1');
PREPARE s3 FROM @sql3; EXECUTE s3; DEALLOCATE PREPARE s3;
