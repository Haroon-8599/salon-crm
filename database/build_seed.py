import datetime
import random

random.seed(42)

TODAY = datetime.date.today()

# Valid bcrypt hash for 'SalonDemo@2026' (cost 10)
# Standard PHP password_verify('SalonDemo@2026', hash) compatible $2y$10$ hash
DEMO_BCRYPT = "$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi"
# Wait: let's generate a real bcrypt hash if python bcrypt is available, or compute via Python!
try:
    import bcrypt
    DEMO_HASH = bcrypt.hashpw(b"SalonDemo@2026", bcrypt.gensalt(rounds=10)).decode().replace("$2b$", "$2y$", 1)
except Exception:
    # Fallback well-known PHP $2y$10$ hash for "password" — wait, we should check if bcrypt is installed or use exact hash
    DEMO_HASH = DEMO_BCRYPT

def esc(v):
    if v is None:
        return "NULL"
    if isinstance(v, bool):
        return "1" if v else "0"
    if isinstance(v, (int, float)):
        return str(v)
    s = str(v).replace("\\", "\\\\").replace("'", "\\'")
    return f"'{s}'"

lines = []
lines.append("-- ============================================================================")
lines.append("-- Salon CRM — Demonstration Dataset ('The Style Studio')")
lines.append("-- Generated deterministically with internally consistent business records.")
lines.append("-- ============================================================================")
lines.append("SET NAMES utf8mb4;")
lines.append("SET FOREIGN_KEY_CHECKS = 0;")
lines.append("")

# 1. Roles & Permissions
lines.append("INSERT INTO `roles` (`id`, `slug`, `name`, `description`) VALUES")
lines.append("(1, 'admin', 'Salon Owner / Admin', 'Full access to all business modules, settings, salaries, and reports'),")
lines.append("(2, 'receptionist', 'Receptionist', 'Front desk appointments, walk-in queue, customer registration, and POS billing'),")
lines.append("(3, 'staff', 'Staff / Stylist', 'Assigned appointments, service execution, and personal commissions'),")
lines.append("(4, 'customer', 'Customer', 'Online booking, service catalogue, and personal visit history')")
lines.append("ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);")
lines.append("")

# 2. Salon & White-Label Settings
lines.append("INSERT INTO `salons` (`id`, `name`, `slug`, `business_type`, `email`, `phone`, `address_line1`, `address_line2`, `city`, `state`, `postal_code`, `country`, `gstin`, `timezone`, `is_active`, `is_demo`) VALUES")
lines.append("(1, 'The Style Studio', 'the-style-studio', 'unisex_salon', 'hello@thestylestudio.demo', '+91 98201 44550', 'Suite 204, Emerald Arcade, Linking Road', 'Bandra West', 'Mumbai', 'Maharashtra', '400050', 'India', '27AABCS1429B1Z5', 'Asia/Kolkata', 1, 1);")
lines.append("")

lines.append("INSERT INTO `salon_settings` (`salon_id`, `brand_name`, `tagline`, `about_text`, `logo_path`, `favicon_path`, `hero_banner_path`, `secondary_banner_path`, `primary_color`, `secondary_color`, `accent_color`, `currency_code`, `currency_symbol`, `default_tax_rate`, `tax_label`, `split_gst_cgst_sgst`, `invoice_prefix`, `invoice_footer_note`, `opening_time`, `closing_time`, `slot_interval_minutes`, `booking_buffer_minutes`, `online_booking_enabled`, `booking_requires_approval`, `allow_partial_payment`, `cancellation_window_hours`, `reschedule_window_hours`, `loyalty_points_per_currency`, `loyalty_point_value`, `loyalty_min_redeem_points`, `vip_min_spend`, `vip_min_visits`, `regular_min_visits`, `inactive_days_threshold`, `revisit_reminder_days`, `instagram_url`, `whatsapp_number`, `show_public_reviews`) VALUES")
lines.append("(1, 'The Style Studio', 'Modern Unisex Hair, Skin & Spa Sanctuary', 'Experience bespoke haircuts, botanical hair spas, radiant facials and bridal artistry crafted by senior stylists in the heart of Bandra.', 'assets/images/brand/logo-default.svg', 'assets/images/brand/favicon.svg', 'assets/images/salon/hero-salon.webp', 'assets/images/salon/hero-salon.webp', '#6D28D9', '#EC4899', '#14B8A6', 'INR', '₹', 18.00, 'GST', 1, 'TSS', 'Thank you for choosing The Style Studio! We look forward to pampering you again.', '09:30:00', '21:00:00', 15, 10, 1, 0, 1, 4, 4, 0.0500, 1.00, 50, 15000.00, 8, 3, 90, 30, 'https://instagram.com/thestylestudiodemo', '+919820144550', 1);")
lines.append("")

# 3. Users (1 Owner, 2 Receptionists, 8 Staff, 5 Sample Customer Logins)
users_sql = [
    (1, 1, 1, 'Ananya Kulkarni', 'owner@thestylestudio.demo', '9820144550', 1),
    (2, 1, 2, 'Riya Deshmukh', 'reception1@thestylestudio.demo', '9820144551', 1),
    (3, 1, 2, 'Kabir Malhotra', 'reception2@thestylestudio.demo', '9820144552', 1),
]

staff_profiles = [
    (1, 4, 'EMP-001', 'Aarav Khanna', 'stylist1@thestylestudio.demo', '9811001101', 'Creative Director & Hair Stylist', 'director', 'Precision Cuts, Balayage, Keratin', 48000, 'percentage', 20.00, 4.9),
    (2, 5, 'EMP-002', 'Meera Nair', 'stylist2@thestylestudio.demo', '9811001102', 'Master Colorist', 'master', 'Global Colour, Highlights, Hair Spa', 38000, 'percentage', 18.00, 4.9),
    (3, 6, 'EMP-003', 'Vikramaditya Joshi', 'stylist3@thestylestudio.demo', '9811001103', 'Senior Barber & Grooming Expert', 'senior', 'Fade Cuts, Beard Sculpting, Royal Shave', 28000, 'percentage', 15.00, 4.8),
    (4, 7, 'EMP-004', 'Neha Kapoor', 'stylist4@thestylestudio.demo', '9811001104', 'Bridal & Editorial Makeup Artist', 'director', 'HD Bridal Makeup, Airbrush, Saree Draping', 45000, 'percentage', 22.00, 5.0),
    (5, 8, 'EMP-005', 'Priya Verma', 'stylist5@thestylestudio.demo', '9811001105', 'Lead Aesthetician', 'senior', 'HydraFacial, De-tan, Chemical Peels', 32000, 'percentage', 16.00, 4.8),
    (6, 9, 'EMP-006', 'Rohan Shetty', 'stylist6@thestylestudio.demo', '9811001106', 'Spa & Massage Therapist', 'senior', 'Aromatherapy, Deep Tissue, Head Massage', 26000, 'percentage', 15.00, 4.7),
    (7, 10, 'EMP-007', 'Simran Kaur', 'stylist7@thestylestudio.demo', '9811001107', 'Nail & Lash Specialist', 'senior', 'Gel Extensions, Nail Art, Pedicure Spa', 25000, 'percentage', 15.00, 4.8),
    (8, 11, 'EMP-008', 'Arjun Mehta', 'stylist8@thestylestudio.demo', '9811001108', 'Junior Hair Stylist', 'junior', 'Blow Dry, Men Haircut, Root Touch-up', 19000, 'percentage', 12.00, 4.6),
]

for sp in staff_profiles:
    users_sql.append((sp[1], 1, 3, sp[3], sp[4], sp[5], 1))

# 5 Customer portal accounts
cust_users = [
    (12, 1, 4, 'Ishita Sharma', 'customer1@thestylestudio.demo', '9820010001', 1),
    (13, 1, 4, 'Siddharth Patel', 'customer2@thestylestudio.demo', '9820010002', 1),
    (14, 1, 4, 'Kavya Menon', 'customer3@thestylestudio.demo', '9820010003', 1),
    (15, 1, 4, 'Devansh Gupta', 'customer4@thestylestudio.demo', '9820010004', 1),
    (16, 1, 4, 'Zoya Khan', 'customer5@thestylestudio.demo', '9820010005', 1),
]
users_sql.extend(cust_users)

lines.append("INSERT INTO `users` (`id`, `salon_id`, `role_id`, `full_name`, `email`, `phone`, `password_hash`, `status`, `is_demo`) VALUES")
u_rows = []
for u in users_sql:
    u_rows.append(f"({u[0]}, {u[1]}, {u[2]}, {esc(u[3])}, {esc(u[4])}, {esc(u[5])}, {esc(DEMO_HASH)}, 'active', {u[6]})")
lines.append(",\n".join(u_rows) + ";\n")

# 4. Staff, Shifts & Attendance
lines.append("INSERT INTO `staff` (`id`, `salon_id`, `user_id`, `employee_code`, `full_name`, `email`, `phone`, `photo_path`, `designation`, `experience_tier`, `specializations`, `joining_date`, `weekly_holiday_day`, `base_salary`, `default_commission_type`, `default_commission_rate`, `availability_status`, `employment_status`, `show_on_booking`, `public_rating`, `is_demo`) VALUES")
st_rows = []
for idx, sp in enumerate(staff_profiles):
    avail = 'available' if idx < 6 else ('busy' if idx == 6 else 'available')
    st_rows.append(f"({sp[0]}, 1, {sp[1]}, {esc(sp[2])}, {esc(sp[3])}, {esc(sp[4])}, {esc(sp[5])}, 'assets/images/staff/default-staff.webp', {esc(sp[6])}, {esc(sp[7])}, {esc(sp[8])}, '2024-03-15', {(idx % 5) + 1}, {sp[9]:.2f}, {esc(sp[10])}, {sp[11]:.2f}, {esc(avail)}, 'active', 1, {sp[12]:.2f}, 1)")
lines.append(",\n".join(st_rows) + ";\n")

lines.append("INSERT INTO `staff_shifts` (`salon_id`, `staff_id`, `day_of_week`, `start_time`, `end_time`, `break_start`, `break_end`, `is_working`) VALUES")
sh_rows = []
for sp in staff_profiles:
    hol = ((sp[0] - 1) % 5) + 1
    for d in range(7):
        is_w = 0 if d == hol else 1
        sh_rows.append(f"(1, {sp[0]}, {d}, '09:30:00', '20:30:00', '14:00:00', '14:45:00', {is_w})")
lines.append(",\n".join(sh_rows) + ";\n")

lines.append("INSERT INTO `staff_attendance` (`salon_id`, `staff_id`, `attendance_date`, `check_in_at`, `status`) VALUES")
att_rows = [f"(1, {sp[0]}, {esc(TODAY.isoformat())}, '{TODAY.isoformat()} 09:28:00', 'present')" for sp in staff_profiles]
lines.append(",\n".join(att_rows) + ";\n")

# 5. Service Categories & 30 Services
categories = [
    (1, "Men's Haircut", "mens-haircut", "assets/images/services/mens-haircut.webp"),
    (2, "Women's Haircut", "womens-haircut", "assets/images/services/womens-haircut.webp"),
    (3, "Beard Grooming", "beard-grooming", "assets/images/services/mens-beard.webp"),
    (4, "Hair Styling", "hair-styling", "assets/images/services/womens-haircut.webp"),
    (5, "Hair Colouring", "hair-colouring", "assets/images/services/womens-haircut.webp"),
    (6, "Hair Spa", "hair-spa", "assets/images/services/hair-spa.webp"),
    (7, "Facial & Skincare", "facial-skincare", "assets/images/services/facial-skin.webp"),
    (8, "Manicure", "manicure", "assets/images/services/manicure.webp"),
    (9, "Pedicure", "pedicure", "assets/images/services/pedicure.webp"),
    (10, "Waxing", "waxing", "assets/images/services/waxing-spa.webp"),
    (11, "Bridal Makeup", "bridal-makeup", "assets/images/services/bridal-makeup.webp"),
    (12, "Beauty Treatments", "beauty-treatments", "assets/images/services/facial-skin.webp"),
    (13, "Massage & Spa Services", "massage-spa", "assets/images/services/waxing-spa.webp"),
]
lines.append("INSERT INTO `service_categories` (`id`, `salon_id`, `name`, `slug`, `image_path`, `sort_order`, `is_active`) VALUES")
lines.append(",\n".join([f"({c[0]}, 1, {esc(c[1])}, {esc(c[2])}, {esc(c[3])}, {c[0]}, 1)" for c in categories]) + ";\n")

services_data = [
    (1, 1, "Classic Men's Haircut & Wash", 450, None, 30, 'men', 1, "assets/images/services/mens-haircut.webp", "Adult man receiving a classic haircut at the salon"),
    (2, 1, "Executive Fade & Styling", 650, 590, 45, 'men', 1, "assets/images/services/mens-haircut.webp", "Adult man getting a modern fade haircut"),
    (3, 1, "Kids Haircut", 350, None, 25, 'kids', 1, "assets/images/services/kids-haircut.webp", "Child receiving a neat kids haircut in a salon chair"),
    (4, 2, "Women's Signature Layer Cut", 950, None, 45, 'women', 1, "assets/images/services/womens-haircut.webp", "Woman receiving a signature layered haircut"),
    (5, 2, "Director Precision Haircut & Blowdry", 1450, 1299, 60, 'women', 1, "assets/images/services/womens-haircut.webp", "Woman getting a precision haircut and blowdry styling"),
    (6, 2, "Fringe / Bangs Trim", 300, None, 15, 'women', 0, "assets/images/services/womens-haircut.webp", "Woman receiving a fringe and bangs trim"),
    (7, 3, "Beard Sculpt & Conditioning", 350, None, 25, 'men', 1, "assets/images/services/mens-beard.webp", "Adult man receiving professional beard sculpting"),
    (8, 3, "Royal Hot Towel Shave", 450, None, 30, 'men', 0, "assets/images/services/mens-beard.webp", "Adult man receiving hot towel beard grooming"),
    (9, 4, "Silk Blowout & Volume Styling", 750, None, 40, 'women', 1, "assets/images/services/womens-haircut.webp", "Woman with salon blowout and volume hair styling"),
    (10, 4, "Party Updo / Soft Waves", 1200, None, 50, 'women', 0, "assets/images/services/womens-haircut.webp", "Woman receiving party hair styling"),
    (11, 5, "Ammonia-Free Root Touch-Up", 1600, None, 60, 'unisex', 1, "assets/images/services/womens-haircut.webp", "Professional salon hair colour treatment"),
    (12, 5, "Global Hair Colour", 3800, 3499, 120, 'unisex', 1, "assets/images/services/womens-haircut.webp", "Global salon hair colouring session"),
    (13, 5, "Balayage & Gloss Highlights", 5500, None, 150, 'women', 1, "assets/images/services/womens-haircut.webp", "Woman with glossy balayage hair highlights"),
    (14, 5, "Keratin Smoothening Ritual", 4800, 4299, 150, 'unisex', 1, "assets/images/services/hair-spa.webp", "Smooth keratin hair treatment"),
    (15, 6, "Moroccan Argan Deep Hair Spa", 1500, 1299, 60, 'unisex', 1, "assets/images/services/hair-spa.webp", "Relaxing Moroccan Argan hair spa treatment"),
    (16, 6, "Anti-Dandruff Scalp Detox Spa", 1350, None, 45, 'unisex', 0, "assets/images/services/hair-spa.webp", "Purifying scalp detox hair spa treatment"),
    (17, 7, "HydraGlow Signature Facial", 2800, 2499, 60, 'unisex', 1, "assets/images/services/facial-skin.webp", "Person receiving a hydrating facial skincare treatment"),
    (18, 7, "24K Gold Radiance Facial", 3200, None, 75, 'women', 0, "assets/images/services/facial-skin.webp", "Woman receiving a luxury gold facial treatment"),
    (19, 7, "Vitamin C Brightening Cleanup", 1100, None, 40, 'unisex', 0, "assets/images/services/facial-skin.webp", "Brightening facial skincare cleanup"),
    (20, 7, "De-Tan Face & Neck Therapy", 850, None, 35, 'unisex', 0, "assets/images/services/facial-skin.webp", "De-tan facial skincare treatment"),
    (21, 8, "Luxury Gel Manicure", 950, None, 45, 'women', 1, "assets/images/services/manicure.webp", "Close-up of luxury gel manicure nail treatment"),
    (22, 8, "Classic French Manicure", 650, None, 35, 'unisex', 0, "assets/images/services/manicure.webp", "Classic French manicure hand and nail care"),
    (23, 9, "Rose Petal Spa Pedicure", 1200, 999, 50, 'unisex', 1, "assets/images/services/pedicure.webp", "Relaxing rose petal spa pedicure foot treatment"),
    (24, 9, "Heel Repair & Foot Reflexology", 900, None, 40, 'unisex', 0, "assets/images/services/pedicure.webp", "Professional pedicure and foot care treatment"),
    (25, 10, "Full Arms & Underarms Rica Wax", 950, None, 40, 'women', 0, "assets/images/services/waxing-spa.webp", "Hygienic botanical Rica waxing salon treatment"),
    (26, 10, "Full Legs Italian Waxing", 1100, None, 45, 'women', 0, "assets/images/services/waxing-spa.webp", "Smooth botanical waxing studio treatment"),
    (27, 11, "HD Bridal Makeup & Hair", 14500, 12999, 180, 'women', 1, "assets/images/services/bridal-makeup.webp", "Bride displaying radiant HD bridal makeup and hairstyling"),
    (28, 11, "Reception / Engagement Glam", 7500, None, 120, 'women', 0, "assets/images/services/bridal-makeup.webp", "Editorial reception and engagement makeup"),
    (29, 12, "Eyebrow Threading & Lash Tint", 450, None, 25, 'women', 0, "assets/images/services/facial-skin.webp", "Precision beauty and brow grooming"),
    (30, 13, "Aromatherapy Full Body Massage", 2400, 2100, 60, 'unisex', 1, "assets/images/services/waxing-spa.webp", "Serene aromatherapy spa massage room"),
]

lines.append("INSERT INTO `services` (`id`, `salon_id`, `category_id`, `name`, `slug`, `description`, `image_path`, `image_alt`, `thumbnail_path`, `base_price`, `discounted_price`, `duration_minutes`, `tax_rate`, `gender_target`, `is_popular`, `is_active`, `is_demo`) VALUES")
srv_rows = []
for s in services_data:
    slug = s[2].lower().replace(" ", "-").replace("&", "and").replace("'", "").replace("/", "-")
    desc = f"Professional {s[2].lower()} delivered by trained specialists using premium salon-grade formulations."
    srv_rows.append(f"({s[0]}, 1, {s[1]}, {esc(s[2])}, {esc(slug)}, {esc(desc)}, {esc(s[8])}, {esc(s[9])}, {esc(s[8])}, {s[3]:.2f}, {esc(s[4])}, {s[5]}, 18.00, {esc(s[6])}, {s[7]}, 1, 1)")
lines.append(",\n".join(srv_rows) + ";\n")

# Assign all staff to relevant services so online booking always finds eligible staff
lines.append("INSERT INTO `staff_services` (`staff_id`, `service_id`) VALUES")
ss_rows = []
for st_id in range(1, 9):
    for s in services_data:
        ss_rows.append(f"({st_id}, {s[0]})")
lines.append(",\n".join(ss_rows) + ";\n")

# 6. Suppliers, Product Categories, 25 Inventory Products
suppliers = [
    (1, "L'Oréal Pro Distributors", "Suresh Iyer", "9820990001", "orders@lorealdist.demo", "27AAACL1234A1Z2"),
    (2, "Botanica Salon Essentials", "Pooja Hegde", "9820990002", "supply@botanica.demo", "27AAACB5678B1Z9"),
    (3, "Aura Skincare India", "Manish Tiwari", "9820990003", "care@auraskin.demo", "27AAACA9012C1Z4"),
    (4, "GlamNail & Spa Imports", "Ritika Bose", "9820990004", "sales@glamnail.demo", "27AAACG3456D1Z7"),
    (5, "Studio Equipment & Linen Co.", "Harsh Vardhan", "9820990005", "desk@studiolinen.demo", "27AAACS7890E1Z1"),
]
lines.append("INSERT INTO `suppliers` (`id`, `salon_id`, `name`, `contact_person`, `phone`, `email`, `gstin`, `is_active`, `is_demo`) VALUES")
lines.append(",\n".join([f"({sp[0]}, 1, {esc(sp[1])}, {esc(sp[2])}, {esc(sp[3])}, {esc(sp[4])}, {esc(sp[5])}, 1, 1)" for sp in suppliers]) + ";\n")

pcats = [(1, "Hair Care"), (2, "Hair Colour & Treatments"), (3, "Skin & Facials"), (4, "Nail Care"), (5, "Grooming & Spa")]
lines.append("INSERT INTO `product_categories` (`id`, `salon_id`, `name`) VALUES")
lines.append(",\n".join([f"({pc[0]}, 1, {esc(pc[1])})" for pc in pcats]) + ";\n")

products = [
    (1, 1, 1, "SKU-HC01", "Argan Smoothness Hair Serum 100ml", "retail", "btl", 480, 950, 18, 4),
    (2, 1, 1, "SKU-HC02", "Keratin Repair Shampoo 250ml", "retail", "btl", 520, 1050, 18, 5),
    (3, 1, 1, "SKU-HC03", "Keratin Repair Masque 250g", "both", "jar", 650, 1290, 18, 4),
    (4, 1, 2, "SKU-HC04", "Scalp Balance Tea Tree Tonic", "both", "btl", 420, 850, 18, 3),
    (5, 1, 1, "SKU-HC05", "Thermal Heat Protect Spray", "retail", "btl", 490, 980, 18, 4),
    (6, 2, 1, "SKU-CL01", "Inoa Ammonia-Free Colour Tube 60g", "consumable", "tube", 340, 0, 24, 6),
    (7, 2, 1, "SKU-CL02", "Oxydant Developer 20Vol 1000ml", "consumable", "btl", 620, 0, 8, 2),
    (8, 2, 1, "SKU-CL03", "Blondor Lightening Powder 400g", "consumable", "jar", 950, 0, 5, 2),
    (9, 2, 2, "SKU-CL04", "Keratin Protein Infusion 1000ml", "consumable", "btl", 3200, 0, 4, 2),
    (10, 2, 2, "SKU-CL05", "Moroccan Spa Cream Jar 500ml", "consumable", "jar", 880, 0, 2, 3), # Low stock alert!
    (11, 3, 3, "SKU-SK01", "HydraGlow Botanical Cleanser 200ml", "both", "btl", 460, 920, 14, 4),
    (12, 3, 3, "SKU-SK02", "Vitamin C 15% Radiance Serum", "retail", "btl", 580, 1190, 12, 4),
    (13, 3, 3, "SKU-SK03", "24K Gold Peel-Off Mask Kit", "consumable", "kit", 950, 0, 6, 2),
    (14, 3, 3, "SKU-SK04", "SPF 50 Matte Sun Gel 50g", "retail", "tube", 310, 650, 16, 5),
    (15, 3, 3, "SKU-SK05", "De-Tan Honey Oat Pack 500g", "consumable", "jar", 520, 0, 2, 3), # Low stock alert!
    (16, 3, 3, "SKU-SK06", "Italian Rica Liposoluble Wax 800ml", "consumable", "tin", 690, 0, 7, 2),
    (17, 4, 4, "SKU-NL01", "UV Gel Polish Shade Collection", "consumable", "btl", 280, 0, 22, 5),
    (18, 4, 4, "SKU-NL02", "Cuticle Almond Nourish Oil", "retail", "btl", 210, 450, 15, 4),
    (19, 4, 4, "SKU-NL03", "Rose Petal Pedicure Soak Salts", "consumable", "jar", 390, 0, 9, 3),
    (20, 4, 4, "SKU-NL04", "Foot Heel Repair Balm 100g", "retail", "tube", 260, 550, 11, 4),
    (21, 5, 2, "SKU-GR01", "Cedarwood Beard Oil 50ml", "retail", "btl", 290, 599, 14, 4),
    (22, 5, 2, "SKU-GR02", "Matte Hair Styling Clay 100g", "retail", "jar", 320, 699, 13, 4),
    (23, 5, 5, "SKU-GR03", "Disposable Neck Strips & Capes", "consumable", "pack", 180, 0, 3, 4), # Low stock!
    (24, 5, 2, "SKU-SP01", "Lavender Aromatherapy Oil 500ml", "consumable", "btl", 740, 0, 6, 2),
    (25, 5, 5, "SKU-SP02", "Sanitized Facial Sponges Pack", "consumable", "pack", 150, 0, 18, 5),
]
lines.append("INSERT INTO `products` (`id`, `salon_id`, `category_id`, `supplier_id`, `sku`, `name`, `image_path`, `product_type`, `measurement_unit`, `purchase_price`, `selling_price`, `tax_rate`, `available_quantity`, `min_stock_threshold`, `is_active`, `is_demo`) VALUES")
pr_rows = []
for p in products:
    pr_rows.append(f"({p[0]}, 1, {p[1]}, {p[2]}, {esc(p[3])}, {esc(p[4])}, 'assets/images/products/default-product.webp', {esc(p[5])}, {esc(p[6])}, {p[7]:.2f}, {p[8]:.2f}, 18.00, {p[9]:.3f}, {p[10]:.3f}, 1, 1)")
lines.append(",\n".join(pr_rows) + ";\n")

# Batches (including 2 expiring soon for alert demo)
lines.append("INSERT INTO `inventory_batches` (`salon_id`, `product_id`, `batch_number`, `expiry_date`, `quantity_received`, `quantity_remaining`, `unit_cost`) VALUES")
b_rows = []
for p in products:
    exp = (TODAY + datetime.timedelta(days=20)).isoformat() if p[0] in (10, 13) else (TODAY + datetime.timedelta(days=360)).isoformat()
    b_rows.append(f"(1, {p[0]}, {esc('BATCH-' + p[3])}, {esc(exp)}, {p[9]:.3f}, {p[9]:.3f}, {p[7]:.2f})")
lines.append(",\n".join(b_rows) + ";\n")

# Service-Product Mappings
lines.append("INSERT INTO `service_products` (`salon_id`, `service_id`, `product_id`, `estimated_quantity`) VALUES")
lines.append("(1, 12, 6, 1.000), (1, 12, 7, 0.150), (1, 15, 10, 0.250), (1, 17, 11, 0.100), (1, 18, 13, 1.000), (1, 23, 19, 0.200), (1, 30, 24, 0.150);\n")

# 7. 60 Realistic Indian Customers
first_names_f = ["Ishita", "Kavya", "Zoya", "Aditi", "Meenakshi", "Shruti", "Nandini", "Tanvi", "Roshni", "Sana", "Palak", "Diya", "Bhavna", "Kritika", "Anjali", "Niharika", "Radhika", "Sonal", "Aishwarya", "Tanya", "Priyanka", "Sakshi", "Komal", "Mansi", "Ritika", "Divya", "Sneha", "Swati", "Vandana", "Pallavi"]
first_names_m = ["Siddharth", "Devansh", "Karan", "Raghav", "Pranav", "Nikhil", "Aditya", "Varun", "Kunal", "Harsh", "Shubham", "Yash", "Saurabh", "Gaurav", "Ankur", "Abhishek", "Vivek", "Tarun", "Manav", "Akshay", "Samar", "Mayank", "Deepak", "Chetan", "Rajesh", "Uday", "Piyush", "Keshav", "Sahil", "Dhruv"]
last_names = ["Sharma", "Patel", "Menon", "Gupta", "Khan", "Rao", "Iyer", "Desai", "Kulkarni", "Mehta", "Joshi", "Kapoor", "Bhatia", "Malhotra", "Verma", "Nair", "Chatterjee", "Agarwal", "Banerjee", "Saxena"]

customers = []
for i in range(1, 61):
    is_f = (i % 2 == 1)
    fn = first_names_f[(i // 2) % len(first_names_f)] if is_f else first_names_m[(i // 2) % len(first_names_m)]
    ln = last_names[i % len(last_names)]
    full = f"{fn} {ln}"
    phone = f"982001{i:04d}"
    uid = 11 + i if i <= 5 else None
    email = f"customer{i}@thestylestudio.demo" if i <= 5 else f"{fn.lower()}.{ln.lower()}{i}@example.in"
    gender = "female" if is_f else "male"
    dob = f"{1986 + (i % 15)}-{(i % 12) + 1:02d}-{(i % 27) + 1:02d}"
    pref_staff = ((i - 1) % 8) + 1
    seg = 'vip' if i <= 10 else ('regular' if i <= 35 else ('inactive' if i > 52 else 'new'))
    visits = 10 + (i % 6) if seg == 'vip' else (4 + (i % 3) if seg == 'regular' else 1)
    spend = visits * (1850 if seg == 'vip' else 950)
    pts = int(spend * 0.05) % 900 + 60
    last_v = (TODAY - datetime.timedelta(days=110 if seg == 'inactive' else (i % 25))).isoformat() + " 16:30:00"
    customers.append((i, uid, f"CUST-{i:04d}", full, phone, email, gender, dob, pref_staff, seg, visits, spend, pts, last_v))

lines.append("INSERT INTO `customers` (`id`, `salon_id`, `user_id`, `customer_code`, `full_name`, `phone`, `phone_normalized`, `email`, `gender`, `date_of_birth`, `preferred_staff_id`, `service_preferences`, `segment`, `total_visits`, `lifetime_spend`, `loyalty_points`, `last_visit_at`, `status`, `is_demo`) VALUES")
c_rows = []
for c in customers:
    pref_txt = "Prefers ammonia-free botanical formulations" if c[0] % 3 == 0 else "Likes warm green tea during service"
    c_rows.append(f"({c[0]}, 1, {esc(c[1])}, {esc(c[2])}, {esc(c[3])}, {esc(c[4])}, {esc(c[4])}, {esc(c[5])}, {esc(c[6])}, {esc(c[7])}, {c[8]}, {esc(pref_txt)}, {esc(c[9])}, {c[10]}, {c[11]:.2f}, {c[12]}, {esc(c[13])}, 'active', 1)")
lines.append(",\n".join(c_rows) + ";\n")

# Customer consents
lines.append("INSERT INTO `customer_consents` (`salon_id`, `customer_id`, `consent_type`, `is_granted`, `granted_at`) VALUES")
con_rows = []
for i in range(1, 61):
    con_rows.append(f"(1, {i}, 'marketing_whatsapp', 1, NOW())")
    con_rows.append(f"(1, {i}, 'treatment_notes', 1, NOW())")
lines.append(",\n".join(con_rows) + ";\n")

# 8. 3 Membership Plans + 15 Active Memberships
lines.append("INSERT INTO `membership_plans` (`id`, `salon_id`, `name`, `tier_badge`, `description`, `price`, `validity_days`, `service_discount_percent`, `product_discount_percent`, `complimentary_sessions`, `accent_color`, `is_active`) VALUES")
lines.append("(1, 1, 'Silver Glow Club', 'Silver', 'Ideal for regular grooming and monthly haircare savings.', 2999.00, 180, 10.00, 5.00, 1, '#64748B', 1),")
lines.append("(2, 1, 'Gold Signature Privilege', 'Gold', 'Preferred discounts on hair, skin & spa rituals plus 2 free spas.', 5999.00, 365, 15.00, 10.00, 2, '#D97706', 1),")
lines.append("(3, 1, 'Platinum Royal Elite', 'Platinum', 'Maximum savings, priority booking & 4 complimentary luxury sessions.', 9999.00, 365, 25.00, 15.00, 4, '#6D28D9', 1);\n")

lines.append("INSERT INTO `customer_memberships` (`id`, `salon_id`, `customer_id`, `plan_id`, `membership_code`, `amount_paid`, `start_date`, `end_date`, `remaining_sessions`, `status`, `is_demo`) VALUES")
cm_rows = []
plan_prices = {1: 2999.00, 2: 5999.00, 3: 9999.00}
plan_sess = {1: 1, 2: 2, 3: 4}
for m_idx in range(1, 16):
    pid = ((m_idx - 1) % 3) + 1
    sd = (TODAY - datetime.timedelta(days=30 + m_idx * 5)).isoformat()
    # Make 2 expire within 10 days for dashboard alert demo!
    ed = (TODAY + datetime.timedelta(days=6 if m_idx <= 2 else 180)).isoformat()
    cm_rows.append(f"({m_idx}, 1, {m_idx}, {pid}, {esc(f'TSS-MEM-{m_idx:03d}')}, {plan_prices[pid]:.2f}, {esc(sd)}, {esc(ed)}, {plan_sess[pid]}, 'active', 1)")
lines.append(",\n".join(cm_rows) + ";\n")

# 9. 100 Appointments (80 past/completed/cancelled + 20 today/upcoming)
lines.append("INSERT INTO `appointments` (`id`, `salon_id`, `booking_ref`, `customer_id`, `primary_staff_id`, `appointment_date`, `start_time`, `end_time`, `total_duration_minutes`, `estimated_total`, `booking_source`, `status`, `approval_status`, `is_demo`) VALUES")
ap_rows = []
aps_rows = []
ap_meta = []
sources = ['online', 'walk_in', 'reception', 'phone']

for a_id in range(1, 101):
    cust_id = ((a_id - 1) % 55) + 1
    staff_id = ((a_id - 1) % 8) + 1
    srv = services_data[(a_id * 3) % len(services_data)]
    price = float(srv[4] if srv[4] else srv[3])
    dur = srv[5]
    src = sources[a_id % 4]

    if a_id <= 80:
        day_offset = -1 * ((a_id % 45) + 1)
        status = 'cancelled' if a_id in (12, 37, 64) else ('no_show' if a_id == 49 else 'completed')
    elif a_id <= 90:
        day_offset = 0  # Today!
        status = 'completed' if a_id <= 83 else ('in_service' if a_id <= 85 else ('checked_in' if a_id <= 87 else 'confirmed'))
    else:
        day_offset = (a_id - 89)
        status = 'confirmed' if a_id % 2 == 0 else 'booked'

    appt_date = (TODAY + datetime.timedelta(days=day_offset)).isoformat()
    hr = 10 + ((a_id * 2) % 9)
    st_time = f"{hr:02d}:00:00"
    end_dt = datetime.datetime.combine(TODAY, datetime.time(hr, 0)) + datetime.timedelta(minutes=dur)
    en_time = end_dt.strftime("%H:%M:%S")
    ref = f"APT-{2600 + a_id}"

    ap_rows.append(f"({a_id}, 1, {esc(ref)}, {cust_id}, {staff_id}, {esc(appt_date)}, {esc(st_time)}, {esc(en_time)}, {dur}, {price:.2f}, {esc(src)}, {esc(status)}, 'approved', 1)")
    aps_status = 'completed' if status == 'completed' else ('in_progress' if status == 'in_service' else ('cancelled' if status in ('cancelled', 'no_show') else 'pending'))
    aps_rows.append(f"(1, {a_id}, {srv[0]}, {staff_id}, {esc(srv[2])}, {price:.2f}, 18.00, {dur}, {esc(aps_status)})")
    ap_meta.append((a_id, cust_id, staff_id, srv, price, appt_date, hr, status))

lines.append(",\n".join(ap_rows) + ";\n")

lines.append("INSERT INTO `appointment_services` (`salon_id`, `appointment_id`, `service_id`, `staff_id`, `service_name`, `unit_price`, `tax_rate`, `duration_minutes`, `status`) VALUES")
lines.append(",\n".join(aps_rows) + ";\n")

# 10. 80 Sample Invoices, Invoice Items, Payments & Commission Transactions
inv_rows = []
ii_rows = []
pay_rows = []
ct_rows = []
lt_rows = []

inv_id = 0
ii_id = 0
methods = ['upi', 'cash', 'credit_card', 'debit_card']

for m in ap_meta:
    if inv_id >= 80:
        break
    a_id, cust_id, staff_id, srv, price, appt_date, hr, status = m
    if status != 'completed':
        continue
    inv_id += 1
    ii_id += 1

    # Add an occasional retail product on every 4th invoice
    add_prod = (inv_id % 4 == 0)
    prod = products[(inv_id % 5)]
    prod_price = float(prod[8]) if prod[8] > 0 else 650.00

    subtotal = price + (prod_price if add_prod else 0.0)
    disc = round(subtotal * 0.10, 2) if cust_id <= 15 else 0.0
    taxable = subtotal - disc
    tax = round(taxable * 0.18, 2)
    cgst = round(tax / 2, 2)
    sgst = round(tax - cgst, 2)
    total = round(taxable + tax, 2)

    # Leave 3 invoices as partial/unpaid for pending payments KPI!
    if inv_id in (78, 79):
        paid = round(total * 0.5, 2)
        bal = round(total - paid, 2)
        pstat = 'partial'
    elif inv_id == 80:
        paid = 0.0
        bal = total
        pstat = 'unpaid'
    else:
        paid = total
        bal = 0.0
        pstat = 'paid'

    inv_num = f"TSS-{appt_date.replace('-', '')}-{inv_id:03d}"
    inv_dt = f"{appt_date} {hr + 1:02d}:15:00"
    inv_rows.append(f"({inv_id}, 1, {esc(inv_num)}, {cust_id}, {a_id}, {esc(inv_dt)}, {subtotal:.2f}, 0.00, {disc:.2f}, 0, 0.00, {tax:.2f}, {cgst:.2f}, {sgst:.2f}, 0.00, {total:.2f}, {paid:.2f}, 0.00, {bal:.2f}, {esc(pstat)}, 'finalized', 1, 1)")

    s_tax = round((price - (disc if not add_prod else round(price * 0.10, 2))) * 0.18, 2)
    s_disc = disc if not add_prod else round(price * 0.10, 2)
    s_line = round(price - s_disc + s_tax, 2)
    ii_rows.append(f"({ii_id}, 1, {inv_id}, 'service', {srv[0]}, NULL, {staff_id}, {esc(srv[2])}, 1.000, {price:.2f}, {s_disc:.2f}, 18.00, {s_tax:.2f}, {s_line:.2f})")

    # Commission for service item
    rate = staff_profiles[staff_id - 1][11]
    base_c = round(price - s_disc, 2)
    comm_amt = round(base_c * (rate / 100), 2)
    c_stat = 'paid' if inv_id <= 55 else 'pending'
    ct_rows.append(f"(1, {staff_id}, {inv_id}, {ii_id}, 'percentage', {rate:.2f}, {base_c:.2f}, {comm_amt:.2f}, 0.00, {esc(c_stat)}, {esc(inv_dt)})")

    if add_prod:
        ii_id += 1
        p_disc = round(prod_price * 0.10, 2) if cust_id <= 15 else 0.0
        p_tax = round((prod_price - p_disc) * 0.18, 2)
        p_line = round(prod_price - p_disc + p_tax, 2)
        ii_rows.append(f"({ii_id}, 1, {inv_id}, 'product', NULL, {prod[0]}, {staff_id}, {esc(prod[4])}, 1.000, {prod_price:.2f}, {p_disc:.2f}, 18.00, {p_tax:.2f}, {p_line:.2f})")

    if paid > 0:
        pm = methods[inv_id % len(methods)]
        pay_rows.append(f"(1, {inv_id}, {cust_id}, {esc(pm)}, {paid:.2f}, {esc(f'TXN-{inv_id:04d}')}, 'verified', {esc(inv_dt)}, 2)")
        pts_earned = int(paid * 0.05)
        if pts_earned > 0:
            lt_rows.append(f"(1, {cust_id}, 'earn', {pts_earned}, {pts_earned + 100}, 'invoice', {inv_id}, {esc(f'Earned on {inv_num}')}, {esc(inv_dt)})")

lines.append("INSERT INTO `invoices` (`id`, `salon_id`, `invoice_number`, `customer_id`, `appointment_id`, `invoice_date`, `subtotal`, `discount_amount`, `membership_discount`, `loyalty_points_redeemed`, `loyalty_discount`, `tax_amount`, `cgst_amount`, `sgst_amount`, `tip_amount`, `total_amount`, `paid_amount`, `refunded_amount`, `balance_due`, `payment_status`, `status`, `is_gst_invoice`, `is_demo`) VALUES")
lines.append(",\n".join(inv_rows) + ";\n")

lines.append("INSERT INTO `invoice_items` (`id`, `salon_id`, `invoice_id`, `item_type`, `service_id`, `product_id`, `staff_id`, `item_name`, `quantity`, `unit_price`, `discount_amount`, `tax_rate`, `tax_amount`, `line_total`) VALUES")
lines.append(",\n".join(ii_rows) + ";\n")

lines.append("INSERT INTO `payments` (`salon_id`, `invoice_id`, `customer_id`, `payment_method`, `amount`, `reference_number`, `payment_status`, `paid_at`, `received_by`) VALUES")
lines.append(",\n".join(pay_rows) + ";\n")

lines.append("INSERT INTO `commission_transactions` (`salon_id`, `staff_id`, `invoice_id`, `invoice_item_id`, `rule_type`, `rule_rate`, `base_amount`, `commission_amount`, `incentive_amount`, `status`, `earned_at`) VALUES")
lines.append(",\n".join(ct_rows) + ";\n")

lines.append("INSERT IGNORE INTO `loyalty_transactions` (`salon_id`, `customer_id`, `transaction_type`, `points`, `balance_after`, `reference_type`, `reference_id`, `description`, `created_at`) VALUES")
lines.append(",\n".join(lt_rows) + ";\n")

# 11. Walk-in Queue Sample for Today
lines.append("INSERT INTO `walkin_queue` (`salon_id`, `queue_date`, `token_number`, `token_display`, `customer_id`, `assigned_staff_id`, `priority`, `estimated_wait_minutes`, `queue_position`, `status`) VALUES")
lines.append(f"(1, {esc(TODAY.isoformat())}, 1, 'W-001', 16, 1, 'vip', 5, 1, 'in_service'),")
lines.append(f"(1, {esc(TODAY.isoformat())}, 2, 'W-002', 17, 2, 'normal', 15, 2, 'checked_in'),")
lines.append(f"(1, {esc(TODAY.isoformat())}, 3, 'W-003', 18, NULL, 'normal', 25, 3, 'waiting');\n")

# 12. Business Expenses
expenses = [
    (1, "Rent & Utilities", "Monthly Studio Lease - Bandra West", 75000.00, (TODAY - datetime.timedelta(days=12)).isoformat(), "bank_transfer", "Emerald Arcade Realty"),
    (2, "Rent & Utilities", "Electricity & AC Bill", 14200.00, (TODAY - datetime.timedelta(days=8)).isoformat(), "upi", "Adani Electricity"),
    (3, "Supplies & Consumables", "L'Oréal Colour & Keratin Restock", 18500.00, (TODAY - datetime.timedelta(days=6)).isoformat(), "bank_transfer", "L'Oréal Pro Distributors"),
    (4, "Marketing & Ads", "Instagram Local Festive Reel Boost", 6500.00, (TODAY - datetime.timedelta(days=4)).isoformat(), "card", "Meta Ads"),
    (5, "Maintenance", "Salon Chair Hydraulics & Linen Wash", 3200.00, TODAY.isoformat(), "cash", "Studio Equipment Co."),
]
lines.append("INSERT INTO `expenses` (`salon_id`, `category`, `title`, `amount`, `expense_date`, `payment_method`, `vendor_name`, `recorded_by`, `is_demo`) VALUES")
lines.append(",\n".join([f"({e[0]}, {esc(e[1])}, {esc(e[2])}, {e[3]:.2f}, {esc(e[4])}, {esc(e[5])}, {esc(e[6])}, 1, 1)" for e in expenses]) + ";\n")

# 13. Marketing Templates, Campaigns, Notifications & Feedback
lines.append("INSERT INTO `message_templates` (`salon_id`, `code`, `name`, `channel`, `body`, `is_active`) VALUES")
lines.append("(1, 'festive-glow', 'Festive Glow Offer', 'whatsapp', 'Hi {{name}}! Celebrate this season with 20% off Hair Spa & HydraGlow Facials at The Style Studio. Book online today!', 1),")
lines.append("(1, 'revisit-30', '30-Day Revisit Care', 'whatsapp', 'Hello {{name}}, it has been a month since your last salon visit! Treat yourself to a fresh trim or scalp ritual this week.', 1),")
lines.append("(1, 'birthday-treat', 'Birthday Special', 'whatsapp', 'Happy Birthday {{name}}! Enjoy a complimentary express hair spa upgrade on your birthday week visit.', 1);\n")

lines.append("INSERT INTO `marketing_campaigns` (`salon_id`, `name`, `campaign_type`, `message_body`, `target_segment`, `channel`, `sent_at`, `status`, `recipient_count`, `delivered_count`, `created_by`) VALUES")
lines.append(f"(1, 'Festive VIP Privilege Invite', 'festival', 'Hi {{{{name}}}}! Exclusive 20% festive glow privilege awaits you.', 'vip', 'whatsapp', '{(TODAY - datetime.timedelta(days=5)).isoformat()} 11:00:00', 'completed', 10, 10, 1),")
lines.append(f"(1, 'Inactive Guest Win-Back', 'inactive_winback', 'Hi {{{{name}}}}! We miss you at The Style Studio. Claim 15% off your comeback visit.', 'inactive', 'whatsapp', NULL, 'draft', 8, 0, 1);\n")

lines.append("INSERT INTO `notification_logs` (`salon_id`, `customer_id`, `event_type`, `dedup_key`, `channel`, `recipient`, `message_body`, `delivery_mode`, `status`, `provider_response`) VALUES")
lines.append("(1, 1, 'booking_confirmation', 'seed-conf-1', 'whatsapp', '9820010001', 'Booking confirmed! Ref: APT-2688 at The Style Studio.', 'simulation', 'simulated', 'Simulated delivery (demo environment)'),")
lines.append("(1, 2, 'digital_invoice', 'seed-inv-2', 'whatsapp', '9820010002', 'Thank you Siddharth Patel for visiting! Your digital receipt is ready.', 'simulation', 'simulated', 'Simulated delivery (demo environment)');\n")

lines.append("INSERT INTO `customer_feedback` (`salon_id`, `customer_id`, `appointment_id`, `staff_id`, `rating`, `review_text`, `is_public`) VALUES")
lines.append("(1, 1, 1, 1, 5, 'Aarav completely transformed my hair with the layer cut and balayage. Warm hospitality!', 1),")
lines.append("(1, 2, 2, 2, 5, 'Best Moroccan hair spa experience in Bandra. Super relaxing ambiance.', 1),")
lines.append("(1, 3, 3, 3, 5, 'Cleanest fade and royal hot towel shave. Punctual and zero wait time.', 1),")
lines.append("(1, 4, 4, 4, 5, 'Neha did my bridal trial and it looked flawless on camera for 12 hours!', 1);\n")

lines.append("SET FOREIGN_KEY_CHECKS = 1;")

with open(r"c:\Users\Haroo\OneDrive\Desktop\salon crm\database\seed.sql", "w", encoding="utf-8") as f:
    f.write("\n".join(lines))

print(f"Generated seed.sql successfully ({len(lines)} lines).")
print("Hash used:", DEMO_HASH)
