-- Database Import File for Pharmacy POS Testing
-- This file contains mock data for medicines and batches to test POS features including drug interactions.

-- 1. Insert Medicines
INSERT INTO `medicines` (`id`, `sku`, `name`, `generic_name`, `dosage_form`, `strength`, `manufacturer`, `reorder_level`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'MED-001', 'Paracetamol', 'Acetaminophen', 'Tablet', '500mg', 'PharmaCorp', 50, 1, NOW(), NOW()),
(2, 'MED-002', 'Amoxicillin', 'Amoxicillin Trihydrate', 'Capsule', '250mg', 'HealthMakers', 30, 1, NOW(), NOW()),
(3, 'MED-003', 'Vitamin C', 'Ascorbic Acid', 'Chewable', '1000mg', 'NutriLife', 100, 1, NOW(), NOW()),
(4, 'MED-004', 'Sildenafil', 'Sildenafil Citrate', 'Tablet', '50mg', 'VitaPharm', 10, 1, NOW(), NOW()),
(5, 'MED-005', 'Nitroglycerin', 'Nitroglycerin', 'Sublingual', '0.4mg', 'HeartCare', 5, 1, NOW(), NOW());

-- 2. Insert Inventory Batches
INSERT INTO `batches` (`id`, `medicine_id`, `batch_number`, `quantity_received`, `quantity_remaining`, `purchase_price`, `selling_price`, `expiry_date`, `created_at`, `updated_at`) VALUES
(1, 1, 'BATCH-1001', 500, 500, 2.50, 5.00, '2028-12-31', NOW(), NOW()),
(2, 2, 'BATCH-1002', 300, 300, 8.00, 15.00, '2027-06-30', NOW(), NOW()),
(3, 3, 'BATCH-1003', 1000, 1000, 1.00, 3.50, '2029-01-01', NOW(), NOW()),
(4, 4, 'BATCH-1004', 100, 100, 12.00, 25.00, '2026-11-15', NOW(), NOW()),
(5, 5, 'BATCH-1005', 50, 50, 15.00, 30.00, '2026-08-20', NOW(), NOW());
