-- Non-destructive update of existing service image mappings, alt text, and kids audience
UPDATE `service_categories` SET `image_path` = 'assets/images/services/mens-haircut.webp' WHERE `slug` = 'mens-haircut';
UPDATE `service_categories` SET `image_path` = 'assets/images/services/womens-haircut.webp' WHERE `slug` IN ('womens-haircut','hair-styling','hair-colouring');
UPDATE `service_categories` SET `image_path` = 'assets/images/services/mens-beard.webp' WHERE `slug` = 'beard-grooming';
UPDATE `service_categories` SET `image_path` = 'assets/images/services/manicure.webp' WHERE `slug` = 'manicure';
UPDATE `service_categories` SET `image_path` = 'assets/images/services/pedicure.webp' WHERE `slug` = 'pedicure';
UPDATE `service_categories` SET `image_path` = 'assets/images/services/waxing-spa.webp' WHERE `slug` IN ('waxing','massage-spa');

UPDATE `services` SET `image_path` = 'assets/images/services/mens-haircut.webp', `thumbnail_path` = 'assets/images/services/mens-haircut.webp', `image_alt` = CONCAT(`name`, ' - Men haircut service')
WHERE `gender_target` = 'men' AND `category_id` != 3;

UPDATE `services` SET `image_path` = 'assets/images/services/mens-beard.webp', `thumbnail_path` = 'assets/images/services/mens-beard.webp', `image_alt` = CONCAT(`name`, ' - Men beard grooming')
WHERE `category_id` = 3;

UPDATE `services` SET `gender_target` = 'kids', `is_popular` = 1, `image_path` = 'assets/images/services/kids-haircut.webp', `thumbnail_path` = 'assets/images/services/kids-haircut.webp', `image_alt` = 'Child receiving a professional kids haircut in salon'
WHERE `name` LIKE '%Kids%';

UPDATE `services` SET `image_path` = 'assets/images/services/womens-haircut.webp', `thumbnail_path` = 'assets/images/services/womens-haircut.webp', `image_alt` = CONCAT(`name`, ' - Women hair service')
WHERE `category_id` IN (2, 4, 5) AND `id` != 14;

UPDATE `services` SET `image_path` = 'assets/images/services/hair-spa.webp', `thumbnail_path` = 'assets/images/services/hair-spa.webp', `image_alt` = CONCAT(`name`, ' - Hair spa treatment')
WHERE `category_id` = 6 OR `id` = 14;

UPDATE `services` SET `image_path` = 'assets/images/services/manicure.webp', `thumbnail_path` = 'assets/images/services/manicure.webp', `image_alt` = CONCAT(`name`, ' - Manicure nail care')
WHERE `category_id` = 8;

UPDATE `services` SET `image_path` = 'assets/images/services/pedicure.webp', `thumbnail_path` = 'assets/images/services/pedicure.webp', `image_alt` = CONCAT(`name`, ' - Pedicure foot care')
WHERE `category_id` = 9;

UPDATE `services` SET `image_path` = 'assets/images/services/waxing-spa.webp', `thumbnail_path` = 'assets/images/services/waxing-spa.webp', `image_alt` = CONCAT(`name`, ' - Salon spa & waxing treatment')
WHERE `category_id` IN (10, 13);
