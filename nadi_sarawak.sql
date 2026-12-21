-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: sql306.infinityfree.com
-- Generation Time: Dec 21, 2026 at 11:25 AM
-- Server version: 11.8.10-MariaDB
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_43709296_swkroots`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `Log_ID` int(11) NOT NULL,
  `User_ID` int(11) NOT NULL,
  `Action` varchar(100) NOT NULL,
  `Description` text DEFAULT NULL,
  `Created_At` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`Log_ID`, `User_ID`, `Action`, `Description`, `Created_At`) VALUES
(1, 5, 'ORDER_STATUS_UPDATE', 'Order #8: Confirmed -> Processing', '2026-12-21 00:35:02'),
(2, 5, 'ORDER_STATUS_UPDATE', 'Order #5: Confirmed -> Processing', '2026-12-21 00:35:20'),
(3, 5, 'ORDER_STATUS_UPDATE', 'Order #9: Confirmed -> Processing', '2026-12-21 00:48:46'),
(4, 5, 'ORDER_STATUS_UPDATE', 'Order #9: Processing -> Completed', '2026-12-21 00:48:58'),
(5, 5, 'UPDATE_PRODUCT', 'Updated product #16 (Traditional Wooden Figurine) | Price: RM60.00 -> RM65.00, Stock: 11 -> 12', '2026-12-21 01:46:45'),
(6, 5, 'ORDER_STATUS_UPDATE', 'Order #5: Processing -> Completed', '2026-12-21 01:48:59');

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `Carts_ID` int(11) NOT NULL,
  `User_ID` int(11) NOT NULL,
  `Created_At` datetime DEFAULT current_timestamp(),
  `Updated_At` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `carts`
--

INSERT INTO `carts` (`Carts_ID`, `User_ID`, `Created_At`, `Updated_At`) VALUES
(1, 1, '2026-12-20 00:49:17', '2026-12-21 07:00:24'),
(2, 2, '2026-12-20 05:46:31', '2026-12-20 05:46:31'),
(3, 4, '2026-12-20 05:49:47', '2026-12-20 09:05:36'),
(4, 7, '2026-12-21 00:32:40', '2026-12-21 04:18:04'),
(5, 8, '2026-12-21 00:46:48', '2026-12-21 00:46:48'),
(6, 5, '2026-12-21 06:45:17', '2026-12-21 06:56:31');

-- --------------------------------------------------------

--
-- Table structure for table `carts_item`
--

CREATE TABLE `carts_item` (
  `Carts_Item_ID` int(11) NOT NULL,
  `Carts_ID` int(11) NOT NULL,
  `Product_ID` int(11) DEFAULT NULL,
  `Quantity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `carts_item`
--

INSERT INTO `carts_item` (`Carts_Item_ID`, `Carts_ID`, `Product_ID`, `Quantity`) VALUES
(17, 6, 17, 1);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `Category_ID` int(11) NOT NULL,
  `Category_Name` varchar(100) NOT NULL,
  `Description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`Category_ID`, `Category_Name`, `Description`) VALUES
(1, 'Pua Kumbu', 'Traditional woven textiles from Sarawak.'),
(2, 'Beadwork', 'Traditional Sarawakian handmade bead accessories.'),
(3, 'Rattan Products', 'Handmade products crafted from rattan.'),
(4, 'Wood Carvings', 'Traditional wooden handicrafts and decorations.'),
(5, 'Pottery', 'Handmade ceramic and pottery products.');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `Order_ID` int(11) NOT NULL,
  `User_ID` int(11) NOT NULL,
  `Order_Date` datetime DEFAULT current_timestamp(),
  `Total_Amount` decimal(10,2) NOT NULL,
  `Subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Delivery_Fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `Order_Status` varchar(30) DEFAULT 'Pending',
  `Delivery_Address` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`Order_ID`, `User_ID`, `Order_Date`, `Total_Amount`, `Subtotal`, `Delivery_Fee`, `Order_Status`, `Delivery_Address`) VALUES
(1, 1, '2026-12-20 00:53:03', 60.00, 50.00, 10.00, 'Cancelled', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG, 98677, Kuching, Sarawak'),
(2, 2, '2026-12-20 05:47:32', 45.00, 35.00, 10.00, 'Confirmed', 'Taman Pertama Satu,\r\nJalan Silam,, 91100, Lahad Datu, Sabah'),
(3, 4, '2026-12-20 05:49:59', 100.00, 90.00, 10.00, 'Cancelled', 'Rumah Bunyau Nangga Entabai Julau, 96600, Julau, Sarawak'),
(4, 1, '2026-12-20 07:39:45', 95.00, 85.00, 10.00, 'Failed', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG, 98677, Kuching, Sarawak'),
(5, 4, '2026-12-20 09:05:51', 120.00, 110.00, 10.00, 'Completed', 'Rumah Bunyau Nangga Entabai Julau, 96600, Julau, Sarawak'),
(6, 1, '2026-12-20 10:35:21', 105.00, 95.00, 10.00, 'Confirmed', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG, 98677, Kuching, Sarawak'),
(7, 1, '2026-12-20 11:46:04', 680.00, 680.00, 0.00, 'Confirmed', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG, 98677, Kuching, Sarawak'),
(8, 7, '2026-12-21 00:32:46', 2400.00, 2400.00, 0.00, 'Processing', 'no satu dua tiga empat lima enam tujuh, 93000, kuching, Sarawak'),
(9, 8, '2026-12-21 00:47:00', 70.00, 60.00, 10.00, 'Completed', 'no15 Jalan taman merpati, 98000, Miri, Sarawak'),
(10, 1, '2026-12-21 04:12:55', 200.00, 190.00, 10.00, 'Confirmed', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG, 98677, Kuching, Sarawak'),
(11, 7, '2026-12-21 04:18:21', 105.00, 95.00, 10.00, 'Confirmed', 'no satu dua tiga empat lima enam tujuh, 93000, kuching, Sarawak'),
(12, 5, '2026-12-21 06:45:35', 105.00, 95.00, 10.00, 'Failed', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG, 98677, Kuching, Sarawak'),
(13, 1, '2026-12-21 07:00:28', 160.00, 150.00, 10.00, 'Cancelled', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG, 98677, Kuching, Sarawak');

-- --------------------------------------------------------

--
-- Table structure for table `orders_item`
--

CREATE TABLE `orders_item` (
  `Order_Item_ID` int(11) NOT NULL,
  `Order_ID` int(11) NOT NULL,
  `Product_ID` int(11) NOT NULL,
  `Quantity` int(11) NOT NULL,
  `Unit_Price` decimal(10,2) NOT NULL,
  `Subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders_item`
--

INSERT INTO `orders_item` (`Order_Item_ID`, `Order_ID`, `Product_ID`, `Quantity`, `Unit_Price`, `Subtotal`) VALUES
(1, 1, 20, 1, 50.00, 50.00),
(2, 2, 7, 1, 35.00, 35.00),
(3, 3, 10, 1, 90.00, 90.00),
(4, 4, 19, 1, 85.00, 85.00),
(5, 5, 14, 1, 110.00, 110.00),
(6, 6, 17, 1, 95.00, 95.00),
(7, 7, 19, 8, 85.00, 680.00),
(8, 8, 1, 6, 250.00, 1500.00),
(9, 8, 18, 10, 40.00, 400.00),
(10, 8, 20, 10, 50.00, 500.00),
(11, 9, 16, 1, 60.00, 60.00),
(12, 10, 17, 2, 95.00, 190.00),
(13, 11, 17, 1, 95.00, 95.00),
(14, 12, 17, 1, 95.00, 95.00),
(15, 13, 13, 1, 150.00, 150.00);

-- --------------------------------------------------------

--
-- Table structure for table `order_status_history`
--

CREATE TABLE `order_status_history` (
  `Order_Status_History_ID` int(11) NOT NULL,
  `Order_ID` int(11) NOT NULL,
  `Old_Status` varchar(30) DEFAULT NULL,
  `New_Status` varchar(30) DEFAULT NULL,
  `Changed_By` int(11) DEFAULT NULL,
  `Change_At` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_status_history`
--

INSERT INTO `order_status_history` (`Order_Status_History_ID`, `Order_ID`, `Old_Status`, `New_Status`, `Changed_By`, `Change_At`) VALUES
(1, 1, NULL, 'Pending Payment', 1, '2026-12-20 00:53:03'),
(2, 1, 'Pending Payment', 'Confirmed', 1, '2026-12-20 00:53:16'),
(3, 1, 'Confirmed', 'Cancelled', 1, '2026-12-20 01:05:36'),
(4, 2, NULL, 'Pending Payment', 2, '2026-12-20 05:47:32'),
(5, 2, 'Pending Payment', 'Confirmed', 2, '2026-12-20 05:47:38'),
(6, 3, NULL, 'Pending Payment', 4, '2026-12-20 05:49:59'),
(7, 3, 'Pending Payment', 'Confirmed', 4, '2026-12-20 05:50:04'),
(8, 3, 'Confirmed', 'Cancelled', 4, '2026-12-20 05:55:06'),
(9, 4, NULL, 'Pending Payment', 1, '2026-12-20 07:39:45'),
(10, 4, 'Pending Payment', 'Failed', 1, '2026-12-20 07:39:48'),
(11, 5, NULL, 'Pending Payment', 4, '2026-12-20 09:05:51'),
(12, 5, 'Pending Payment', 'Confirmed', 4, '2026-12-20 09:05:53'),
(13, 6, NULL, 'Pending Payment', 1, '2026-12-20 10:35:21'),
(14, 6, 'Pending Payment', 'Confirmed', 1, '2026-12-20 10:35:24'),
(15, 7, NULL, 'Pending Payment', 1, '2026-12-20 11:46:04'),
(16, 7, 'Pending Payment', 'Confirmed', 1, '2026-12-20 11:46:05'),
(17, 8, NULL, 'Pending Payment', 7, '2026-12-21 00:32:46'),
(18, 8, 'Pending Payment', 'Confirmed', 7, '2026-12-21 00:32:50'),
(19, 8, 'Confirmed', 'Processing', 5, '2026-12-21 00:35:02'),
(20, 5, 'Confirmed', 'Processing', 5, '2026-12-21 00:35:20'),
(21, 9, NULL, 'Pending Payment', 8, '2026-12-21 00:47:00'),
(22, 9, 'Pending Payment', 'Confirmed', 8, '2026-12-21 00:47:03'),
(23, 9, 'Confirmed', 'Processing', 5, '2026-12-21 00:48:46'),
(24, 9, 'Processing', 'Completed', 5, '2026-12-21 00:48:58'),
(25, 5, 'Processing', 'Completed', 5, '2026-12-21 01:48:59'),
(26, 10, NULL, 'Pending Payment', 1, '2026-12-21 04:12:55'),
(27, 10, 'Pending Payment', 'Confirmed', 1, '2026-12-21 04:12:57'),
(28, 11, NULL, 'Pending Payment', 7, '2026-12-21 04:18:21'),
(29, 11, 'Pending Payment', 'Confirmed', 7, '2026-12-21 04:18:23'),
(30, 12, NULL, 'Pending Payment', 5, '2026-12-21 06:45:35'),
(31, 12, 'Pending Payment', 'Failed', 5, '2026-12-21 06:45:37'),
(32, 13, NULL, 'Pending Payment', 1, '2026-12-21 07:00:28'),
(33, 13, 'Pending Payment', 'Confirmed', 1, '2026-12-21 07:00:30'),
(34, 13, 'Confirmed', 'Cancelled', 1, '2026-12-21 07:06:11');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `Reset_ID` int(11) NOT NULL,
  `User_ID` int(11) NOT NULL,
  `Token_Hash` varchar(64) NOT NULL,
  `Expires_At` datetime NOT NULL,
  `Used_At` datetime DEFAULT NULL,
  `Created_At` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`Reset_ID`, `User_ID`, `Token_Hash`, `Expires_At`, `Used_At`, `Created_At`) VALUES
(1, 1, '7de3f29b4951996bc27c695040e0041ba6d4a6bc10ada7099f39c50fbf3a7ea8', '2026-12-21 16:02:07', '2026-12-21 15:07:50', '2026-12-21 07:06:29');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `Payment_ID` int(11) NOT NULL,
  `Order_ID` int(11) NOT NULL,
  `Transaction_Ref` varchar(50) DEFAULT NULL,
  `Payment_Method` varchar(50) DEFAULT NULL,
  `Amount` decimal(10,2) NOT NULL,
  `Payment_Status` varchar(30) DEFAULT NULL,
  `Payment_DATE` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`Payment_ID`, `Order_ID`, `Transaction_Ref`, `Payment_Method`, `Amount`, `Payment_Status`, `Payment_DATE`) VALUES
(1, 1, 'TXN-20261220-DC068D', 'FPX Online Banking', 60.00, 'Success', '2026-12-20 00:53:16'),
(2, 2, 'TXN-20261220-8EA2E1', 'FPX Online Banking', 45.00, 'Success', '2026-12-20 05:47:38'),
(3, 3, 'TXN-20261220-02216B', 'FPX Online Banking', 100.00, 'Success', '2026-12-20 05:50:04'),
(4, 4, 'TXN-20261220-5B1CF9', 'FPX Online Banking', 95.00, 'Failed', '2026-12-20 07:39:48'),
(5, 5, 'TXN-20261220-7F8841', 'FPX Online Banking', 120.00, 'Success', '2026-12-20 09:05:53'),
(6, 6, 'TXN-20261220-F272DA', 'FPX Online Banking', 105.00, 'Success', '2026-12-20 10:35:24'),
(7, 7, 'TXN-20261220-9149C1', 'FPX Online Banking', 680.00, 'Success', '2026-12-20 11:46:05'),
(8, 8, 'TXN-20261221-9D244F', 'FPX Online Banking', 2400.00, 'Success', '2026-12-21 00:32:51'),
(9, 9, 'TXN-20261221-40BEB8', 'FPX Online Banking', 70.00, 'Success', '2026-12-21 00:47:03'),
(10, 10, 'TXN-20261221-6C88AF', 'FPX Online Banking', 200.00, 'Success', '2026-12-21 04:12:57'),
(11, 11, 'TXN-20261221-D69691', 'FPX Online Banking', 105.00, 'Success', '2026-12-21 04:18:23'),
(12, 12, 'TXN-20261221-65B74C', 'FPX Online Banking', 105.00, 'Failed', '2026-12-21 06:45:37'),
(13, 13, 'TXN-20261221-CB5880', 'FPX Online Banking', 160.00, 'Success', '2026-12-21 07:00:30');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `Product_ID` int(11) NOT NULL,
  `Category_ID` int(11) NOT NULL,
  `Product_Name` varchar(100) NOT NULL,
  `Description` text DEFAULT NULL,
  `Price` decimal(10,2) NOT NULL,
  `Stock` int(11) NOT NULL,
  `Image` varchar(255) DEFAULT NULL,
  `Availability` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`Product_ID`, `Category_ID`, `Product_Name`, `Description`, `Price`, `Stock`, `Image`, `Availability`) VALUES
(1, 1, 'Traditional Pua Kumbu Cloth', 'Traditional handwoven Pua Kumbu textile.', 250.00, 4, 'bajupuakumbu.png', 'Out of Stock'),
(2, 1, 'Pua Kumbu Wall Hanging', 'Decorative traditional Pua Kumbu wall textile.', 180.00, 8, 'wallhanging.jpeg', 'Available'),
(3, 1, 'Pua Kumbu Table Runner', 'Handwoven table runner with traditional patterns.', 85.00, 15, 'tablerunner.jpeg', 'Available'),
(4, 1, 'Pua Kumbu Cushion Cover', 'Decorative cushion cover with Pua Kumbu patterns.', 65.00, 12, 'cusionpuakumbu.jpeg', 'Available'),
(5, 2, 'Traditional Beaded Necklace', 'Handmade necklace with traditional bead patterns.', 75.00, 15, 'beadednecklace.png', 'Available'),
(6, 2, 'Beaded Bracelet', 'Traditional handmade colourful bead bracelet.', 25.00, 20, 'bracelet.png', 'Available'),
(7, 2, 'Traditional Beaded Earrings', 'Handcrafted earrings with traditional beadwork.', 35.00, 17, 'beadworkearrings.jpeg', 'Available'),
(8, 2, 'Beaded Handbag', 'Handmade handbag decorated with colourful beads.', 120.00, 7, 'beadedhandbag.png', 'Available'),
(9, 3, 'Traditional Rattan Basket', 'Handwoven basket made from natural rattan.', 55.00, 12, 'rattanbasket.jpg', 'Available'),
(10, 3, 'Woven Rattan Mat', 'Traditional woven mat made from rattan.', 90.00, 10, 'rattanmat.jpg', 'Available'),
(11, 3, 'Rattan Handbag', 'Handcrafted handbag made from natural rattan.', 80.00, 9, 'rattanhandbag.png', 'Available'),
(12, 3, 'Rattan Decorative Tray', 'Handwoven decorative serving tray.', 45.00, 14, 'rattantray.png', 'Available'),
(13, 4, 'Traditional Wooden Mask', 'Hand-carved decorative traditional wooden mask.', 150.00, 6, 'woodmask.jpg', 'Available'),
(14, 4, 'Wooden Decorative Sculpture', 'Handcrafted wooden decorative sculpture.', 110.00, 7, 'decorativewood.jpg', 'Available'),
(15, 4, 'Carved Wooden Wall Panel', 'Traditional carved wooden wall decoration.', 200.00, 5, 'woodenwall.jpg', 'Available'),
(16, 4, 'Traditional Wooden Figurine', 'Small handmade wooden decorative figurine.', 65.00, 12, 'woodenfigurine.jpg', 'Available'),
(17, 5, 'Traditional Ceramic Vase', 'Handmade decorative ceramic vase.', 95.00, 6, 'vase.jpg', 'Available'),
(18, 5, 'Handmade Pottery Bowl', 'Handcrafted pottery bowl for decoration or use.', 40.00, 5, 'bowl.jpg', 'Out of Stock'),
(19, 5, 'Decorative Ceramic Jar', 'Handmade ceramic jar with decorative patterns.', 85.00, 0, 'ceramicjar.jpg', 'Out of Stock'),
(20, 5, 'Handmade Ceramic Plate', 'Handcrafted decorative ceramic plate.', 50.00, 2, 'ceramicplate.jpg', 'Out of Stock');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `User_ID` int(11) NOT NULL,
  `Full_name` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Contact_Number` varchar(15) DEFAULT NULL,
  `Delivery_Address` varchar(200) DEFAULT NULL,
  `Postcode` varchar(5) DEFAULT NULL,
  `City` varchar(50) DEFAULT NULL,
  `State` varchar(50) DEFAULT NULL,
  `Password` varchar(255) NOT NULL,
  `Role` varchar(20) DEFAULT 'member'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`User_ID`, `Full_name`, `Email`, `Contact_Number`, `Delivery_Address`, `Postcode`, `City`, `State`, `Password`, `Role`) VALUES
(1, 'Atan Farhan', 'danishfarhan04@gmail.com', '0123234554', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG', '98677', 'Kuching', 'Sarawak', '$2y$12$SbweFnUKkG0eSKxknySkj.vmACHHjyRig5KewIo78Iqxn/fwAKkpS', 'member'),
(2, 'ALIFF SHAHBIL BIN MOHD NAJIM', 'aliffshahbil@gmail.com', '0134146517', 'Taman Pertama Satu,\r\nJalan Silam,', '91100', 'Lahad Datu', 'Sabah', '$2y$12$EB8pCcj01qnDQdtd0hrf6OaTUSoqyi0cszX5DM473J7lwqYZLwDdu', 'member'),
(3, 'Atan Admin', 'atanadmin@gmail.com', '0124242322', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG', '98677', 'Atan Farhan', 'Sarawak', '$2y$12$hAHsvwDml.E9wPKCod8TXuemKR0euw7toj6ReuVh/vHdZqW8wnT5O', 'admin'),
(4, 'Abhen Junior', 'abin0401@gmail.com', '01131451492', 'Rumah Bunyau Nangga Entabai Julau', '96600', 'Julau', 'Sarawak', '$2y$12$ObYoYSJSCcgkesVnbC.fienbd3U5B6wstEub3ruTTTPR7rNdLjqd6', 'member'),
(5, 'Admin', 'admin@gmail.com', '0125439786', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG', '98677', 'Kuching', 'Sarawak', '$2y$12$lnZuxEVzLH7lr3TzL4QykuPmwcNH7FWH87JmfOi3ztAHoieDfycGy', 'admin'),
(6, 'Jayden Aaric anak Pita', 'jayaaric@gmail.com', '01121891469', 'LOT 5033, NO.103A, LORONG 5A2,\r\nTAMAN DESA BUMIKO,JLN BATU KAWA', '93250', 'KUCHING', 'Sarawak', '$2y$12$7ryf.0nf4eoMAWUnhO6.9OSRxqXWCniWKnWBQTQOmBaKbFEERzKIe', 'member'),
(7, 'Haziq Zikri', 'jiqzikri@gmail.com', '0123456789', 'no satu dua tiga empat lima enam tujuh', '93000', 'kuching', 'Sarawak', '$2y$12$i6l8u82Mu6waVanlXEnePeQQI01gq9EPcDAleIpd29.lzxRpv6wmW', 'member'),
(8, 'muqhree', 'muqhreezainal@gmail.com', '0123456789', 'no15 Jalan taman merpati', '98000', 'Miri', 'Sarawak', '$2y$12$x6Q.448oEDz1IgYTBoEDhu3U3LK/bKtxQtmnwjEvxxumxwWMOhSyy', 'member'),
(9, 'MUHAMAD HANIS AKMAL BIN ROSMAN', 'hanisakml7@gmail.com', '0123367991', '78 TAMAN PELANGI MATANG\r\nJALAN MATANG', '93050', 'KUCHING', 'Sarawak', '$2y$12$Ux4BSzcZfwAHvv.PALLAS.A5GU69u6K21tvzFTH.Mh5EE3JUFyFUS', 'member');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`Log_ID`),
  ADD KEY `User_ID` (`User_ID`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`Carts_ID`),
  ADD KEY `User_ID` (`User_ID`);

--
-- Indexes for table `carts_item`
--
ALTER TABLE `carts_item`
  ADD PRIMARY KEY (`Carts_Item_ID`),
  ADD KEY `Carts_ID` (`Carts_ID`),
  ADD KEY `Product_ID` (`Product_ID`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`Category_ID`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`Order_ID`),
  ADD KEY `User_ID` (`User_ID`);

--
-- Indexes for table `orders_item`
--
ALTER TABLE `orders_item`
  ADD PRIMARY KEY (`Order_Item_ID`),
  ADD KEY `Order_ID` (`Order_ID`),
  ADD KEY `Product_ID` (`Product_ID`);

--
-- Indexes for table `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD PRIMARY KEY (`Order_Status_History_ID`),
  ADD KEY `Order_ID` (`Order_ID`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`Reset_ID`),
  ADD KEY `idx_token` (`Token_Hash`),
  ADD KEY `idx_user` (`User_ID`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`Payment_ID`),
  ADD KEY `Order_ID` (`Order_ID`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`Product_ID`),
  ADD KEY `Category_ID` (`Category_ID`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`User_ID`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `Log_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `Carts_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `carts_item`
--
ALTER TABLE `carts_item`
  MODIFY `Carts_Item_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `Category_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `Order_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `orders_item`
--
ALTER TABLE `orders_item`
  MODIFY `Order_Item_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `order_status_history`
--
ALTER TABLE `order_status_history`
  MODIFY `Order_Status_History_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `Reset_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `Payment_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `Product_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `User_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `user` (`User_ID`);

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `carts_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `user` (`User_ID`);

--
-- Constraints for table `carts_item`
--
ALTER TABLE `carts_item`
  ADD CONSTRAINT `carts_item_ibfk_1` FOREIGN KEY (`Carts_ID`) REFERENCES `carts` (`Carts_ID`),
  ADD CONSTRAINT `carts_item_ibfk_2` FOREIGN KEY (`Product_ID`) REFERENCES `products` (`Product_ID`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`User_ID`) REFERENCES `user` (`User_ID`);

--
-- Constraints for table `orders_item`
--
ALTER TABLE `orders_item`
  ADD CONSTRAINT `orders_item_ibfk_1` FOREIGN KEY (`Order_ID`) REFERENCES `orders` (`Order_ID`),
  ADD CONSTRAINT `orders_item_ibfk_2` FOREIGN KEY (`Product_ID`) REFERENCES `products` (`Product_ID`);

--
-- Constraints for table `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD CONSTRAINT `order_status_history_ibfk_1` FOREIGN KEY (`Order_ID`) REFERENCES `orders` (`Order_ID`);

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_user_fk` FOREIGN KEY (`User_ID`) REFERENCES `user` (`User_ID`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`Order_ID`) REFERENCES `orders` (`Order_ID`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`Category_ID`) REFERENCES `categories` (`Category_ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
