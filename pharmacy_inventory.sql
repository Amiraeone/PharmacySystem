-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 25, 2026 at 09:39 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pharmacy_inventory`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `generate_test_data` ()   BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE j INT;
    DECLARE med_id INT;
    DECLARE batch_count INT;
    
    -- ایجاد جدول‌های موقت
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_names (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100));
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_categories (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100));
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_forms (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100));
    CREATE TEMPORARY TABLE IF NOT EXISTS temp_suppliers (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100));

    -- پر کردن نام‌های دارو
    INSERT INTO temp_names (name) VALUES
    ('Amoxicillin'),('Paracetamol'),('Ibuprofen'),('Azithromycin'),('Ciprofloxacin'),
    ('Doxycycline'),('Metronidazole'),('Omeprazole'),('Losartan'),('Atorvastatin'),
    ('Metformin'),('Gabapentin'),('Tramadol'),('Prednisone'),('Albuterol'),
    ('Furosemide'),('Spironolactone'),('Warfarin'),('Clopidogrel'),('Digoxin'),
    ('Levothyroxine'),('Amlodipine'),('Lisinopril'),('Simvastatin'),('Pantoprazole'),
    ('Cetirizine'),('Loratadine'),('Fexofenadine'),('Fluticasone'),('Mometasone'),
    ('Acyclovir'),('Valacyclovir'),('Famciclovir'),('Amantadine'),('Oseltamivir'),
    ('Zolpidem'),('Eszopiclone'),('Ramelteon'),('Suvorexant'),('Doxepin'),
    ('Sertraline'),('Fluoxetine'),('Paroxetine'),('Citalopram'),('Escitalopram'),
    ('Venlafaxine'),('Duloxetine'),('Desvenlafaxine'),('Levomilnacipran'),('Vilazodone'),
    ('Aripiprazole'),('Quetiapine'),('Olanzapine'),('Risperidone'),('Ziprasidone'),
    ('Lamotrigine'),('Levetiracetam'),('Topiramate'),('Zonisamide'),('Pregabalin'),
    ('Rivastigmine'),('Donepezil'),('Galantamine'),('Memantine'),('Carbidopa'),
    ('Levodopa'),('Ropinirole'),('Pramipexole'),('Selegiline'),('Rasagiline'),
    ('Entacapone'),('Tolcapone'),('Benztropine'),('Trihexyphenidyl'),('Baclofen'),
    ('Tizanidine'),('Dantrolene'),('Diazepam'),('Clonazepam'),('Lorazepam'),
    ('Alprazolam'),('Oxazepam'),('Temazepam'),('Chlordiazepoxide'),('Buspirone'),
    ('Hydroxyzine'),('Meprobamate'),('Propranolol'),('Atenolol'),('Metoprolol'),
    ('Bisoprolol'),('Carvedilol'),('Nebivolol'),('Labetalol'),('Enalapril'),
    ('Ramipril'),('Perindopril'),('Quinapril'),('Fosinopril'),('Valsartan'),
    ('Candesartan'),('Irbesartan'),('Telmisartan'),('Olmesartan'),('Nifedipine'),
    ('Diltiazem'),('Verapamil'),('Nimodipine'),('Nitroglycerin'),('Isosorbide'),
    ('Mononitrate'),('Hydralazine'),('Minoxidil'),('Clonidine'),('Methyldopa'),
    ('Prazosin'),('Doxazosin'),('Terazosin'),('Finasteride'),('Dutasteride'),
    ('Tamsulosin'),('Alfuzosin'),('Silodosin'),('Oxybutynin'),('Tolterodine'),
    ('Propiverine'),('Solifenacin'),('Fesoterodine'),('Mirabegron'),('Flavoxate'),
    ('Dicyclomine'),('Hyoscyamine'),('Propantheline'),('Mesalamine'),('Sulfasalazine'),
    ('Balsalazide'),('OlSalazine'),('Budesonide'),('Hydrocortisone'),('Methylprednisolone'),
    ('Dexamethasone'),('Betamethasone'),('Triamcinolone'),('Beclomethasone'),('Ciclesonide'),
    ('Montelukast'),('Zafirlukast'),('Zileuton'),('Theophylline'),('Aminophylline'),
    ('Omalizumab'),('Mepolizumab'),('Reslizumab'),('Benralizumab'),('Dupilumab'),
    ('Adalimumab'),('Etanercept'),('Infliximab'),('Certolizumab'),('Golimumab'),
    ('Tocilizumab'),('Sarilumab'),('Anakinra'),('Rilonacept'),('Canakinumab'),
    ('Alendronate'),('Risedronate'),('Ibandronate'),('Zoledronic Acid'),('Denosumab'),
    ('Calcitonin'),('Teriparatide'),('Abaloparatide'),('Romosozumab'),('Vitamin D'),
    ('Calcium'),('Magnesium'),('Zinc'),('Iron'),('Folic Acid'),
    ('Vitamin B12'),('Vitamin C'),('Vitamin E'),('Vitamin K'),('Biotin');

    -- پر کردن دسته‌بندی‌ها
    INSERT INTO temp_categories (name) VALUES
    ('Antibiotic'),('Analgesic'),('Antifungal'),('Antiviral'),('Antiparasitic'),
    ('Cardiovascular'),('Antihypertensive'),('Diuretic'),('Anticoagulant'),('Antiplatelet'),
    ('Respiratory'),('Antihistamine'),('Corticosteroid'),('Bronchodilator'),
    ('Gastrointestinal'),('Antiemetic'),('Laxative'),('Antidiarrheal'),
    ('Neurological'),('Antidepressant'),('Anxiolytic'),('Antipsychotic'),('Anticonvulsant'),
    ('Endocrine'),('Diabetes'),('Thyroid'),('Hormone'),('Vitamins'),('Mineral'),
    ('Supplement'),('Nutritional'),('Other');

    -- پر کردن اشکال دارویی
    INSERT INTO temp_forms (name) VALUES
    ('Tablet'),('Capsule'),('Syrup'),('Suspension'),('Drops'),('Injection'),
    ('Inhaler'),('Spray'),('Ointment'),('Cream'),('Gel'),('Lotion'),
    ('Solution'),('Emulsion'),('Suppository'),('Enema'),('Patch'),
    ('Implant'),('Insert'),('Chewable'),('Effervescent'),('Sublingual'),('Topical');

    -- پر کردن تأمین‌کنندگان
    INSERT INTO temp_suppliers (name) VALUES
    ('PharmaSupplier'),('MedDistributor'),('HealthSupply'),('DrugMaster'),('GlobalPharma'),
    ('SafeMed'),('MediCorp'),('PharmaTech'),('HealthCare'),('MediStore'),
    ('CityPharma'),('GreenMed'),('LifePharma'),('TrustMed'),('ReliableDrugs'),
    ('FastMed'),('PrimePharma'),('QualityDrugs'),('FirstMed'),('BestPharma');

    -- ایجاد ۵۰۰ دارو
    SET i = 1;
    WHILE i <= 500 DO
        SELECT name INTO @drug_name FROM temp_names ORDER BY RAND() LIMIT 1;
        SELECT name INTO @category FROM temp_categories ORDER BY RAND() LIMIT 1;
        SELECT name INTO @form FROM temp_forms ORDER BY RAND() LIMIT 1;
        SELECT name INTO @supplier FROM temp_suppliers ORDER BY RAND() LIMIT 1;
        
        SET @strength = CONCAT(FLOOR(10 + RAND() * 1000), 'mg');
        SET @threshold = FLOOR(10 + RAND() * 40);
        SET @shelf_capacity = FLOOR(20 + RAND() * 80);
        
        INSERT INTO `medicines` (
            `name`, `name_fa`, `generic_name`, `category`, `dosage_form`, 
            `strength`, `unit`, `threshold`, `shelf_capacity`
        ) VALUES (
            @drug_name, NULL, @drug_name, @category, @form,
            @strength, 'box', @threshold, @shelf_capacity
        );
        
        SET med_id = LAST_INSERT_ID();
        
        SET batch_count = FLOOR(1 + RAND() * 3);
        SET j = 1;
        
        WHILE j <= batch_count DO
            SET @expiry_date = DATE_ADD(CURDATE(), INTERVAL FLOOR(30 + RAND() * 1000) DAY);
            SET @qty = FLOOR(10 + RAND() * 490);
            SET @purchase = FLOOR(1000 + RAND() * 50000);
            SET @selling = @purchase + FLOOR(1000 + RAND() * 20000);
            
            -- ✅ شماره بچ یکتا با استفاده از medicine_id و RAND()
            SET @batch_num = CONCAT(
                UPPER(SUBSTRING(@drug_name, 1, 3)),
                '-',
                med_id,
                '-',
                LPAD(FLOOR(RAND() * 8999 + 1000), 4, '0')
            );
            
            INSERT INTO `batches` (
                `medicine_id`, `batch_number`, `quantity`, `expiry_date`,
                `purchase_price`, `selling_price`, `supplier`
            ) VALUES (
                med_id, @batch_num, @qty, @expiry_date,
                @purchase, @selling, @supplier
            );
            
            INSERT INTO `inventory_logs` (
                `medicine_id`, `batch_id`, `location`, `action`, `quantity`,
                `previous_quantity`, `new_quantity`, `note`, `performed_by`
            ) VALUES (
                med_id, LAST_INSERT_ID(), 'warehouse', 'add', @qty,
                0, @qty, CONCAT('افزودن بچ ', @batch_num), 1
            );
            
            SET j = j + 1;
        END WHILE;
        
        SET @shelf_qty = FLOOR(RAND() * (@shelf_capacity + 1));
        INSERT INTO `shelf_inventory` (`medicine_id`, `quantity`) 
        VALUES (med_id, @shelf_qty)
        ON DUPLICATE KEY UPDATE `quantity` = @shelf_qty;
        
        SET i = i + 1;
    END WHILE;

    DROP TEMPORARY TABLE IF EXISTS temp_names;
    DROP TEMPORARY TABLE IF EXISTS temp_categories;
    DROP TEMPORARY TABLE IF EXISTS temp_forms;
    DROP TEMPORARY TABLE IF EXISTS temp_suppliers;

END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `batches`
--

CREATE TABLE `batches` (
  `id` int(11) NOT NULL,
  `medicine_id` int(11) NOT NULL,
  `batch_number` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL,
  `expiry_date` date NOT NULL,
  `supplier` varchar(150) DEFAULT NULL,
  `location` enum('warehouse') NOT NULL DEFAULT 'warehouse',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `batches`
--

INSERT INTO `batches` (`id`, `medicine_id`, `batch_number`, `quantity`, `expiry_date`, `supplier`, `location`, `created_at`) VALUES
(1, 1, 'B-AC-2025-001', 60, '2026-12-31', 'Darou Pakhsh', 'warehouse', '2026-07-17 16:08:45'),
(2, 2, 'B-IB-2025-001', 50, '2026-10-31', 'Abidi', 'warehouse', '2026-07-17 16:08:45'),
(3, 3, 'B-AM-2025-001', 125, '2026-08-31', 'Loghman', 'warehouse', '2026-07-17 16:08:45'),
(4, 4, 'B-CE-2025-001', 100, '2026-09-30', 'Alborz Darou', 'warehouse', '2026-07-17 16:08:45'),
(5, 5, 'B-OM-2025-001', 20, '2027-01-31', 'Pars Darou', 'warehouse', '2026-07-17 16:08:45'),
(12, 7, 'B-AC-3582', 5, '2026-07-31', NULL, 'warehouse', '2026-07-24 07:11:15'),
(15, 7, 'B-7-15', 25, '2029-08-22', NULL, 'warehouse', '2026-07-24 15:18:10'),
(16, 8, 'B-8-16', 30, '2029-08-22', NULL, 'warehouse', '2026-07-24 15:34:57'),
(17, 4, 'B-4-17', 20, '2026-07-29', NULL, 'warehouse', '2026-07-24 15:51:07');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_logs`
--

CREATE TABLE `inventory_logs` (
  `id` int(11) NOT NULL,
  `medicine_id` int(11) NOT NULL,
  `batch_id` int(11) DEFAULT NULL,
  `location` enum('warehouse','shelf') NOT NULL,
  `action` enum('add','sale','manual_deduct','expired_remove','transfer_to_shelf') NOT NULL,
  `quantity` int(11) NOT NULL,
  `previous_quantity` int(11) NOT NULL,
  `new_quantity` int(11) NOT NULL,
  `note` text DEFAULT NULL,
  `performed_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_logs`
--

INSERT INTO `inventory_logs` (`id`, `medicine_id`, `batch_id`, `location`, `action`, `quantity`, `previous_quantity`, `new_quantity`, `note`, `performed_by`, `created_at`) VALUES
(1, 1, NULL, 'shelf', 'sale', 2, 40, 38, 'ثبت نسخه: RX-100', 1, '2026-07-17 16:15:12'),
(2, 3, NULL, 'shelf', 'sale', 1, 60, 59, 'ثبت نسخه: RX-100', 1, '2026-07-17 16:15:12'),
(3, 5, NULL, 'shelf', 'sale', 1, 30, 29, 'ثبت نسخه: RX-100', 1, '2026-07-17 16:15:12'),
(4, 8, NULL, 'warehouse', 'transfer_to_shelf', 9, 9, 0, 'انتقال هوشمند به قفسه', 1, '2026-07-22 15:10:39'),
(5, 10, NULL, 'warehouse', 'transfer_to_shelf', 30, 36, 6, 'انتقال هوشمند به قفسه', 1, '2026-07-22 15:15:26'),
(6, 1, NULL, 'shelf', 'manual_deduct', 38, 38, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:27:37'),
(7, 1, 1, 'warehouse', 'transfer_to_shelf', 30, 120, 90, 'افزودن داروی جدید به قفسه', 1, '2026-07-22 15:29:09'),
(8, 1, NULL, 'shelf', 'manual_deduct', 30, 30, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:29:16'),
(9, 10, NULL, 'shelf', 'manual_deduct', 30, 30, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:29:19'),
(10, 3, NULL, 'shelf', 'manual_deduct', 59, 59, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:29:21'),
(11, 7, NULL, 'shelf', 'manual_deduct', 80, 80, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:29:24'),
(12, 8, NULL, 'shelf', 'manual_deduct', 29, 29, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:29:27'),
(13, 4, NULL, 'shelf', 'manual_deduct', 35, 35, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:29:29'),
(14, 2, NULL, 'shelf', 'manual_deduct', 25, 25, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:29:32'),
(15, 6, NULL, 'shelf', 'manual_deduct', 45, 45, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:31:14'),
(16, 5, NULL, 'shelf', 'manual_deduct', 29, 29, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:39:32'),
(17, 10, NULL, 'warehouse', 'transfer_to_shelf', 6, 6, 0, 'افزودن داروی جدید به قفسه', 1, '2026-07-22 15:43:05'),
(18, 10, NULL, 'shelf', 'manual_deduct', 6, 6, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:43:46'),
(19, 7, NULL, 'warehouse', 'transfer_to_shelf', 30, 200, 170, 'افزودن داروی جدید به قفسه', 1, '2026-07-22 15:44:32'),
(20, 7, NULL, 'warehouse', 'transfer_to_shelf', 2, 170, 168, 'انتقال به قفسه', 1, '2026-07-22 15:51:14'),
(21, 7, NULL, 'shelf', 'manual_deduct', 32, 32, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 15:57:56'),
(22, 1, 1, 'warehouse', 'transfer_to_shelf', 30, 90, 60, 'انتقال به قفسه', 1, '2026-07-22 15:59:24'),
(23, 2, 2, 'warehouse', 'transfer_to_shelf', 30, 80, 50, 'افزودن داروی جدید به قفسه', 1, '2026-07-22 16:04:21'),
(24, 1, NULL, 'shelf', 'manual_deduct', 30, 30, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 16:05:05'),
(25, 1, NULL, 'shelf', '', 0, 0, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-22 16:14:23'),
(26, 7, NULL, 'warehouse', 'transfer_to_shelf', 5, 168, 163, 'افزودن داروی جدید به قفسه', 1, '2026-07-22 16:15:30'),
(27, 7, NULL, 'shelf', 'sale', 1, 5, 4, 'ثبت نسخه: RX-101', 2, '2026-07-22 18:06:09'),
(28, 2, NULL, 'shelf', 'sale', 3, 30, 27, 'ثبت نسخه: RX-101', 2, '2026-07-22 18:06:09'),
(29, 7, NULL, 'shelf', 'sale', 3, 4, 1, 'ثبت نسخه: RX-102', 2, '2026-07-22 18:41:33'),
(30, 2, NULL, 'shelf', 'sale', 2, 27, 25, 'ثبت نسخه: RX-102', 2, '2026-07-22 18:41:33'),
(31, 7, NULL, 'shelf', 'sale', 1, 1, 0, 'ثبت نسخه: RX-103', 2, '2026-07-24 07:03:10'),
(32, 2, NULL, 'shelf', 'sale', 2, 25, 23, 'ثبت نسخه: RX-103', 2, '2026-07-24 07:03:10'),
(33, 2, NULL, 'shelf', 'sale', 1, 23, 22, 'ثبت نسخه: RX-104', 2, '2026-07-24 07:04:43'),
(34, 7, NULL, 'warehouse', 'transfer_to_shelf', 25, 163, 138, 'انتقال به قفسه', 1, '2026-07-24 07:09:56'),
(35, 2, NULL, 'shelf', '', 22, 22, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-24 07:39:23'),
(36, 7, NULL, 'shelf', '', 25, 25, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-24 07:39:25'),
(37, 7, 12, 'warehouse', 'transfer_to_shelf', 22, 100, 78, 'افزودن داروی جدید به قفسه', 1, '2026-07-24 07:39:44'),
(38, 6, NULL, 'warehouse', 'transfer_to_shelf', 10, 110, 100, 'افزودن داروی جدید به قفسه', 1, '2026-07-24 07:39:53'),
(39, 5, 5, 'warehouse', 'transfer_to_shelf', 30, 90, 60, 'افزودن داروی جدید به قفسه', 1, '2026-07-24 07:40:02'),
(40, 7, 12, 'warehouse', 'transfer_to_shelf', 3, 78, 75, 'انتقال به قفسه', 1, '2026-07-24 07:40:57'),
(41, 7, 12, 'warehouse', 'transfer_to_shelf', 25, 75, 50, 'افزودن داروی جدید به قفسه', 1, '2026-07-24 07:59:54'),
(42, 7, NULL, 'shelf', '', 25, 25, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-24 08:10:06'),
(43, 6, NULL, 'warehouse', 'transfer_to_shelf', 25, 100, 75, 'افزودن داروی جدید به قفسه', 1, '2026-07-24 08:10:22'),
(44, 6, NULL, 'warehouse', 'transfer_to_shelf', 5, 75, 70, 'انتقال به قفسه', 1, '2026-07-24 09:00:33'),
(45, 6, NULL, 'shelf', '', 30, 30, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-24 09:14:08'),
(46, 7, 12, 'warehouse', 'transfer_to_shelf', 20, 50, 30, 'افزودن داروی جدید به قفسه', 1, '2026-07-24 09:14:17'),
(47, 7, 12, 'warehouse', 'transfer_to_shelf', 5, 30, 25, 'انتقال به قفسه', 1, '2026-07-24 09:17:05'),
(48, 7, NULL, 'shelf', '', 25, 25, 0, 'حذف کامل دارو از قفسه', 1, '2026-07-24 09:44:50'),
(49, 7, 12, 'warehouse', 'transfer_to_shelf', 2, 25, 23, 'افزودن داروی جدید به قفسه', 1, '2026-07-24 09:44:59'),
(50, 6, NULL, 'warehouse', 'transfer_to_shelf', 30, 70, 40, 'افزودن داروی جدید به قفسه', 1, '2026-07-24 09:45:07'),
(51, 5, 5, 'warehouse', 'transfer_to_shelf', 20, 60, 40, 'افزودن داروی جدید به قفسه', 1, '2026-07-24 09:45:12'),
(52, 7, 12, 'warehouse', 'transfer_to_shelf', 18, 23, 5, 'انتقال به قفسه', 1, '2026-07-24 16:01:34'),
(53, 3, 3, 'warehouse', 'transfer_to_shelf', 25, 150, 125, 'افزودن داروی جدید به قفسه', 1, '2026-07-24 16:02:32'),
(54, 7, NULL, 'shelf', 'sale', 2, 20, 18, 'ثبت نسخه: RX-105', 2, '2026-07-24 16:55:10'),
(55, 7, NULL, 'shelf', '', 2, 18, 20, 'برگشت موجودی بابت حذف نسخه شماره: RX-105', 2, '2026-07-24 16:55:19'),
(56, 6, NULL, 'shelf', 'sale', 2, 30, 28, 'ثبت نسخه: RX-106', 2, '2026-07-24 17:00:39'),
(57, 6, NULL, 'shelf', '', 2, 28, 30, 'برگشت موجودی بابت حذف نسخه شماره: RX-106', 2, '2026-07-24 17:00:49'),
(58, 7, NULL, 'shelf', 'sale', 1, 20, 19, 'ثبت نسخه: RX-107', 2, '2026-07-24 17:09:15'),
(59, 5, NULL, 'shelf', 'sale', 2, 20, 18, 'ثبت نسخه: RX-107', 2, '2026-07-24 17:09:15'),
(60, 6, NULL, 'shelf', 'sale', 2, 30, 28, 'ثبت نسخه: RX-107', 2, '2026-07-24 17:09:15'),
(61, 7, NULL, 'shelf', '', 1, 19, 20, 'برگشت موجودی بابت حذف نسخه شماره: RX-107', 2, '2026-07-24 17:10:46'),
(62, 5, NULL, 'shelf', '', 2, 18, 20, 'برگشت موجودی بابت حذف نسخه شماره: RX-107', 2, '2026-07-24 17:10:46'),
(63, 6, NULL, 'shelf', '', 2, 28, 30, 'برگشت موجودی بابت حذف نسخه شماره: RX-107', 2, '2026-07-24 17:10:46'),
(64, 5, NULL, 'shelf', 'sale', 4, 20, 16, 'ثبت نسخه: RX-108', 2, '2026-07-25 06:34:25'),
(65, 7, NULL, 'shelf', 'sale', 5, 20, 15, 'ثبت نسخه: RX-108', 2, '2026-07-25 06:34:25');

-- --------------------------------------------------------

--
-- Table structure for table `medicines`
--

CREATE TABLE `medicines` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `name_fa` varchar(150) DEFAULT NULL,
  `generic_name` varchar(150) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `unit` varchar(50) DEFAULT 'box',
  `price` int(11) NOT NULL DEFAULT 0,
  `threshold` int(11) DEFAULT 20,
  `shelf_capacity` int(11) DEFAULT 30,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medicines`
--

INSERT INTO `medicines` (`id`, `name`, `name_fa`, `generic_name`, `category`, `unit`, `price`, `threshold`, `shelf_capacity`, `is_active`, `created_at`) VALUES
(1, 'Acetaminophen 500mg', 'استامینوفن ۵۰۰', 'Acetaminophen', 'Painkiller', 'tablet', 12000, 20, 30, 1, '2026-07-17 16:03:42'),
(2, 'Ibuprofen 400mg', 'ایبوپروفن ۴۰۰', 'Ibuprofen', 'Painkiller', 'tablet', 18000, 22, 30, 1, '2026-07-17 16:03:42'),
(3, 'Amoxicillin 500mg', 'آموکسی‌سیلین ۵۰۰', 'Amoxicillin', 'Antibiotic', 'capsule', 25000, 10, 30, 1, '2026-07-17 16:03:42'),
(4, 'Cetirizine 10mg', 'ستیریزین ۱۰', 'Cetirizine', 'Antihistamine', 'tablet', 10000, 20, 30, 1, '2026-07-17 16:03:42'),
(5, 'Omeprazole 20mg', 'امپرازول ۲۰', 'Omeprazole', 'Gastrointestinal', 'capsule', 22000, 25, 30, 1, '2026-07-17 16:03:42'),
(6, 'Metformin 500mg', 'متفورمین ۵۰۰', 'Metformin', 'Diabetes', 'tablet', 16000, 50, 30, 1, '2026-07-17 16:03:42'),
(7, 'Aspirin 80mg', 'آسپرین ۸۰', 'Aspirin', 'Cardiovascular', 'tablet', 9000, 20, 20, 1, '2026-07-17 16:03:42'),
(8, 'Azithromycin 250mg', 'آزیترومایسین ۲۵۰', 'Azithromycin', 'Antibiotic', 'tablet', 30000, 10, 30, 1, '2026-07-17 16:03:42'),
(10, 'amoxciciline', 'اموکسی سیلینگ', 'amoxc', 'antibutic', 'box', 0, 30, 30, 0, '2026-07-21 12:27:09');

-- --------------------------------------------------------

--
-- Table structure for table `prescriptions`
--

CREATE TABLE `prescriptions` (
  `id` int(11) NOT NULL,
  `prescription_number` varchar(100) NOT NULL,
  `patient_name` varchar(255) NOT NULL,
  `patient_national_id` varchar(10) NOT NULL,
  `technician_id` int(11) NOT NULL,
  `prescription_date` date NOT NULL,
  `total_amount` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

--
-- Dumping data for table `prescriptions`
--

INSERT INTO `prescriptions` (`id`, `prescription_number`, `patient_name`, `patient_national_id`, `technician_id`, `prescription_date`, `total_amount`, `created_at`) VALUES
(100, 'RX-100', 'Ali Ahmadi', '0012345678', 1, '2026-07-17', 71000, '2026-07-17 16:15:12'),
(101, 'RX-101', 'امیرحسین', '1586886123', 2, '2026-07-22', 63000, '2026-07-22 18:06:09'),
(102, 'RX-102', 'برهان', '1298320928', 2, '2026-07-22', 63000, '2026-07-22 18:41:33'),
(103, 'RX-103', 'سیامک جاوید', '8798798464', 2, '2026-07-24', 45000, '2026-07-24 07:03:10'),
(104, 'RX-104', 'سام', '2389237479', 2, '2026-07-24', 18000, '2026-07-24 07:04:43'),
(108, 'RX-108', 'اکبر عبدی', '3218649856', 2, '2026-07-25', 133000, '2026-07-25 06:34:25');

-- --------------------------------------------------------

--
-- Table structure for table `prescription_items`
--

CREATE TABLE `prescription_items` (
  `id` int(11) NOT NULL,
  `prescription_id` int(11) NOT NULL,
  `medicine_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` int(11) NOT NULL,
  `subtotal` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `prescription_items`
--

INSERT INTO `prescription_items` (`id`, `prescription_id`, `medicine_id`, `quantity`, `unit_price`, `subtotal`) VALUES
(1, 100, 1, 2, 12000, 24000),
(2, 100, 3, 1, 25000, 25000),
(3, 100, 5, 1, 22000, 22000),
(4, 101, 7, 1, 9000, 9000),
(5, 101, 2, 3, 18000, 54000),
(6, 102, 7, 3, 9000, 27000),
(7, 102, 2, 2, 18000, 36000),
(8, 103, 7, 1, 9000, 9000),
(9, 103, 2, 2, 18000, 36000),
(10, 104, 2, 1, 18000, 18000),
(16, 108, 5, 4, 22000, 88000),
(17, 108, 7, 5, 9000, 45000);

-- --------------------------------------------------------

--
-- Table structure for table `shelf_inventory`
--

CREATE TABLE `shelf_inventory` (
  `id` int(11) NOT NULL,
  `medicine_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shelf_inventory`
--

INSERT INTO `shelf_inventory` (`id`, `medicine_id`, `quantity`, `last_updated`) VALUES
(887, 7, 15, '2026-07-25 06:34:25'),
(888, 6, 30, '2026-07-24 17:10:46'),
(889, 5, 16, '2026-07-25 06:34:25'),
(890, 3, 25, '2026-07-24 16:02:32');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `role` enum('admin','technician') NOT NULL DEFAULT 'technician',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$10$McVzO2ytwa3Fp.H6/aFmc.GFZS8CuDois2ZOPNzhRxT1Sdmp3N/8C', 'امیرحسین صادقی', 'admin', '2026-07-14 14:26:22'),
(2, 'tech', '$2y$10$UDpA1Ewfxot17QgIQJEoheLBeezvR80fKxM37fQMnLOS2jKAEZznC', 'اشکان یونسی', 'technician', '2026-07-14 14:26:22');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `batches`
--
ALTER TABLE `batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `batch_number` (`batch_number`),
  ADD KEY `fk_batches_medicine` (`medicine_id`),
  ADD KEY `idx_batches_location` (`location`),
  ADD KEY `idx_batches_expiry` (`expiry_date`);

--
-- Indexes for table `inventory_logs`
--
ALTER TABLE `inventory_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `performed_by` (`performed_by`),
  ADD KEY `idx_inventory_logs_medicine` (`medicine_id`),
  ADD KEY `idx_inventory_logs_batch` (`batch_id`),
  ADD KEY `idx_inventory_logs_location` (`location`);

--
-- Indexes for table `medicines`
--
ALTER TABLE `medicines`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_medicine_identity` (`name`) USING BTREE;

--
-- Indexes for table `prescriptions`
--
ALTER TABLE `prescriptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_unique_prescription_num` (`prescription_number`),
  ADD KEY `idx_prescriptions_date` (`prescription_date`),
  ADD KEY `idx_prescriptions_technician` (`technician_id`);

--
-- Indexes for table `prescription_items`
--
ALTER TABLE `prescription_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `prescription_id` (`prescription_id`),
  ADD KEY `medicine_id` (`medicine_id`);

--
-- Indexes for table `shelf_inventory`
--
ALTER TABLE `shelf_inventory`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_medicine` (`medicine_id`),
  ADD KEY `idx_shelf_medicine` (`medicine_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `batches`
--
ALTER TABLE `batches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `inventory_logs`
--
ALTER TABLE `inventory_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `medicines`
--
ALTER TABLE `medicines`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `prescriptions`
--
ALTER TABLE `prescriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=109;

--
-- AUTO_INCREMENT for table `prescription_items`
--
ALTER TABLE `prescription_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `shelf_inventory`
--
ALTER TABLE `shelf_inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=891;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `batches`
--
ALTER TABLE `batches`
  ADD CONSTRAINT `fk_batches_medicine` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `inventory_logs`
--
ALTER TABLE `inventory_logs`
  ADD CONSTRAINT `inventory_logs_ibfk_1` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`),
  ADD CONSTRAINT `inventory_logs_ibfk_2` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `inventory_logs_ibfk_3` FOREIGN KEY (`performed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `prescriptions`
--
ALTER TABLE `prescriptions`
  ADD CONSTRAINT `fk_prescriptions_technician` FOREIGN KEY (`technician_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `prescription_items`
--
ALTER TABLE `prescription_items`
  ADD CONSTRAINT `prescription_items_ibfk_1` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `prescription_items_ibfk_2` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`);

--
-- Constraints for table `shelf_inventory`
--
ALTER TABLE `shelf_inventory`
  ADD CONSTRAINT `shelf_inventory_ibfk_1` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
