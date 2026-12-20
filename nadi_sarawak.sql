-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: sql306.infinityfree.com
-- Generation Time: Dec 20, 2026 at 05:50 AM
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
(1, 1, '2026-12-20 00:49:17', '2026-12-20 00:49:17');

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
(1, 1, '2026-12-20 00:53:03', 60.00, 50.00, 10.00, 'Cancelled', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG, 98677, Kuching, Sarawak');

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
(1, 1, 20, 1, 50.00, 50.00);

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
(3, 1, 'Confirmed', 'Cancelled', 1, '2026-12-20 01:05:36');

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
(1, 1, 'TXN-20261220-DC068D', 'FPX Online Banking', 60.00, 'Success', '2026-12-20 00:53:16');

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
(1, 1, 'Traditional Pua Kumbu Cloth', 'Traditional handwoven Pua Kumbu textile.', 250.00, 10, NULL, 'Available'),
(2, 1, 'Pua Kumbu Wall Hanging', 'Decorative traditional Pua Kumbu wall textile.', 180.00, 8, NULL, 'Available'),
(3, 1, 'Pua Kumbu Table Runner', 'Handwoven table runner with traditional patterns.', 85.00, 15, NULL, 'Available'),
(4, 1, 'Pua Kumbu Cushion Cover', 'Decorative cushion cover with Pua Kumbu patterns.', 65.00, 12, NULL, 'Available'),
(5, 2, 'Traditional Beaded Necklace', 'Handmade necklace with traditional bead patterns.', 75.00, 15, NULL, 'Available'),
(6, 2, 'Beaded Bracelet', 'Traditional handmade colourful bead bracelet.', 25.00, 20, NULL, 'Available'),
(7, 2, 'Traditional Beaded Earrings', 'Handcrafted earrings with traditional beadwork.', 35.00, 18, NULL, 'Available'),
(8, 2, 'Beaded Handbag', 'Handmade handbag decorated with colourful beads.', 120.00, 7, NULL, 'Available'),
(9, 3, 'Traditional Rattan Basket', 'Handwoven basket made from natural rattan.', 55.00, 12, NULL, 'Available'),
(10, 3, 'Woven Rattan Mat', 'Traditional woven mat made from rattan.', 90.00, 10, NULL, 'Available'),
(11, 3, 'Rattan Handbag', 'Handcrafted handbag made from natural rattan.', 80.00, 9, NULL, 'Available'),
(12, 3, 'Rattan Decorative Tray', 'Handwoven decorative serving tray.', 45.00, 14, NULL, 'Available'),
(13, 4, 'Traditional Wooden Mask', 'Hand-carved decorative traditional wooden mask.', 150.00, 6, NULL, 'Available'),
(14, 4, 'Wooden Decorative Sculpture', 'Handcrafted wooden decorative sculpture.', 110.00, 8, NULL, 'Available'),
(15, 4, 'Carved Wooden Wall Panel', 'Traditional carved wooden wall decoration.', 200.00, 5, NULL, 'Available'),
(16, 4, 'Traditional Wooden Figurine', 'Small handmade wooden decorative figurine.', 60.00, 12, NULL, 'Available'),
(17, 5, 'Traditional Ceramic Vase', 'Handmade decorative ceramic vase.', 95.00, 10, NULL, 'Available'),
(18, 5, 'Handmade Pottery Bowl', 'Handcrafted pottery bowl for decoration or use.', 40.00, 15, NULL, 'Available'),
(19, 5, 'Decorative Ceramic Jar', 'Handmade ceramic jar with decorative patterns.', 85.00, 8, NULL, 'Available'),
(20, 5, 'Handmade Ceramic Plate', 'Handcrafted decorative ceramic plate.', 50.00, 12, NULL, 'Available');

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
(1, 'Atan Farhan', 'danishfarhan04@gmail.com', '0123234554', 'LORONG MERDANG GAYAM KAMPUNG MERANEK MUARA TUANG BUNTAL SANTUBONG  SAMARIANG', '98677', 'Kuching', 'Sarawak', '$2y$12$nfZalq/neHDHj7Kib5gKa.U9GZ.nEuTMjE8lSHtsTaI2gMYwSi5xO', 'member');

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
  MODIFY `Log_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `Carts_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `carts_item`
--
ALTER TABLE `carts_item`
  MODIFY `Carts_Item_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `Category_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `Order_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `orders_item`
--
ALTER TABLE `orders_item`
  MODIFY `Order_Item_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `order_status_history`
--
ALTER TABLE `order_status_history`
  MODIFY `Order_Status_History_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `Payment_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `Product_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `User_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`Order_ID`) REFERENCES `orders` (`Order_ID`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`Category_ID`) REFERENCES `categories` (`Category_ID`);



--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `Reset_ID` int(11) NOT NULL AUTO_INCREMENT,
  `User_ID` int(11) NOT NULL,
  `Token_Hash` char(64) NOT NULL,
  `Expires_At` datetime NOT NULL,
  `Used_At` datetime DEFAULT NULL,
  `Created_At` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`Reset_ID`),
  UNIQUE KEY `Token_Hash` (`Token_Hash`),
  KEY `idx_password_reset_user` (`User_ID`),
  CONSTRAINT `fk_password_reset_user`
    FOREIGN KEY (`User_ID`) REFERENCES `user` (`User_ID`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
