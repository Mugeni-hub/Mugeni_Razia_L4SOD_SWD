-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 05, 2026 at 08:01 PM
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
-- Database: `psms_db`
--

-- --------------------------------------------------------

--
-- Stand-in structure for view `daily_parking_report`
-- (See below for the actual view)
--
CREATE TABLE `daily_parking_report` (
`RecordNumber` int(11)
,`EntryDate` date
,`EntryTime` time
,`ExitDate` date
,`ExitTime` time
,`PlateNumber` varchar(20)
,`OwnerName` varchar(100)
,`VehicleType` varchar(50)
,`PackageName` varchar(50)
,`TotalAmount` decimal(10,2)
,`Status` enum('Active','Completed','Cancelled')
,`PaymentNumber` int(11)
,`PaymentMethod` enum('Cash','Card','Mobile Money')
);

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `PackageNumber` int(11) NOT NULL,
  `PackageName` varchar(50) NOT NULL,
  `PackageDescription` text DEFAULT NULL,
  `Duration_hours` int(11) NOT NULL,
  `Price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`PackageNumber`, `PackageName`, `PackageDescription`, `Duration_hours`, `Price`) VALUES
(1, 'Hourly', 'Pay per hour parking', 1, 500.00),
(2, 'Half Day', 'Up to 6 hours parking', 6, 2000.00),
(3, 'Full Day', '24 hours parking', 24, 3500.00),
(4, 'Weekly', '7 days parking', 168, 15000.00),
(5, 'Monthly', '30 days parking', 720, 45000.00);

-- --------------------------------------------------------

--
-- Table structure for table `parking_records`
--

CREATE TABLE `parking_records` (
  `RecordNumber` int(11) NOT NULL,
  `EntryDate` date NOT NULL,
  `EntryTime` time NOT NULL,
  `ExitDate` date DEFAULT NULL,
  `ExitTime` time DEFAULT NULL,
  `PlateNumber` varchar(20) NOT NULL,
  `PackageNumber` int(11) NOT NULL,
  `TotalAmount` decimal(10,2) DEFAULT NULL,
  `Status` enum('Active','Completed','Cancelled') DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `parking_records`
--

INSERT INTO `parking_records` (`RecordNumber`, `EntryDate`, `EntryTime`, `ExitDate`, `ExitTime`, `PlateNumber`, `PackageNumber`, `TotalAmount`, `Status`) VALUES
(1, '2026-03-05', '08:30:00', '2026-03-05', '12:45:00', 'RDF123A', 2, 2000.00, 'Completed'),
(2, '2026-03-05', '09:15:00', NULL, NULL, 'RDF456B', 1, NULL, 'Active'),
(3, '2026-03-04', '14:20:00', '2026-03-04', '16:30:00', 'RDF789C', 1, 1000.00, 'Completed'),
(4, '2026-03-03', '10:00:00', '2026-03-03', '18:00:00', 'RAA001X', 2, 2000.00, 'Completed'),
(5, '2026-03-05', '11:30:00', NULL, NULL, 'RAB002Y', 3, NULL, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `PaymentNumber` int(11) NOT NULL,
  `AmountPaid` decimal(10,2) NOT NULL,
  `PaymentDate` date NOT NULL,
  `PaymentTime` time NOT NULL,
  `RecordNumber` int(11) DEFAULT NULL,
  `PaymentMethod` enum('Cash','Card','Mobile Money') DEFAULT 'Cash'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`PaymentNumber`, `AmountPaid`, `PaymentDate`, `PaymentTime`, `RecordNumber`, `PaymentMethod`) VALUES
(1, 2000.00, '2026-03-05', '12:50:00', 1, 'Cash'),
(2, 1000.00, '2026-03-04', '16:35:00', 3, 'Card'),
(3, 2000.00, '2026-03-03', '18:15:00', 4, 'Mobile Money');

-- --------------------------------------------------------

--
-- Stand-in structure for view `revenue_report`
-- (See below for the actual view)
--
CREATE TABLE `revenue_report` (
`PaymentDate` date
,`TotalTransactions` bigint(21)
,`DailyRevenue` decimal(32,2)
,`AverageTransaction` decimal(14,6)
);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `UserID` int(11) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `FullName` varchar(100) DEFAULT NULL,
  `UserRole` enum('Admin','Manager','Attendant','User') DEFAULT 'User',
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`UserID`, `Username`, `Password`, `FullName`, `UserRole`, `CreatedAt`) VALUES
(1, 'admin', '0192023a7bbd73250516f069df18b500', 'System Administrator', 'Admin', '2026-03-05 17:50:09'),
(2, 'manager', '0795151defba7a4b5dfa89170de46277', 'Operations Manager', 'Manager', '2026-03-05 17:50:09'),
(3, 'attendant', 'e453c660fd0f1de5c5e361b7422decc3', 'Parking Attendant', 'Attendant', '2026-03-05 17:50:09'),
(4, 'user', '42f749ade7f9e195bf475f37a44cafcb', 'Test', 'User', '2026-03-05 18:28:38');

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `PlateNumber` varchar(20) NOT NULL,
  `VehicleType` varchar(50) NOT NULL,
  `VehicleSize` enum('Small','Medium','Large','Extra Large') NOT NULL,
  `OwnerName` varchar(100) NOT NULL,
  `PhoneNumber` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`PlateNumber`, `VehicleType`, `VehicleSize`, `OwnerName`, `PhoneNumber`) VALUES
('RAA001X', 'Hyundai Tucson', 'Medium', 'Alice Brown', '0788333444'),
('RAB002Y', 'Ford Ranger', 'Extra Large', 'Charlie Wilson', '0788777666'),
('RDF123A', 'Toyota Camry', 'Medium', 'John Doe', '0788123456'),
('RDF456B', 'Honda CR-V', 'Large', 'Jane Smith', '0788987654'),
('RDF789C', 'Suzuki Swift', 'Small', 'Bob Johnson', '0788555123');

-- --------------------------------------------------------

--
-- Structure for view `daily_parking_report`
--
DROP TABLE IF EXISTS `daily_parking_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `daily_parking_report`  AS SELECT `pr`.`RecordNumber` AS `RecordNumber`, `pr`.`EntryDate` AS `EntryDate`, `pr`.`EntryTime` AS `EntryTime`, `pr`.`ExitDate` AS `ExitDate`, `pr`.`ExitTime` AS `ExitTime`, `v`.`PlateNumber` AS `PlateNumber`, `v`.`OwnerName` AS `OwnerName`, `v`.`VehicleType` AS `VehicleType`, `pkg`.`PackageName` AS `PackageName`, `pr`.`TotalAmount` AS `TotalAmount`, `pr`.`Status` AS `Status`, `pay`.`PaymentNumber` AS `PaymentNumber`, `pay`.`PaymentMethod` AS `PaymentMethod` FROM (((`parking_records` `pr` join `vehicles` `v` on(`pr`.`PlateNumber` = `v`.`PlateNumber`)) join `packages` `pkg` on(`pr`.`PackageNumber` = `pkg`.`PackageNumber`)) left join `payments` `pay` on(`pr`.`RecordNumber` = `pay`.`RecordNumber`)) ORDER BY `pr`.`EntryDate` DESC, `pr`.`EntryTime` DESC ;

-- --------------------------------------------------------

--
-- Structure for view `revenue_report`
--
DROP TABLE IF EXISTS `revenue_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `revenue_report`  AS SELECT cast(`p`.`PaymentDate` as date) AS `PaymentDate`, count(distinct `p`.`RecordNumber`) AS `TotalTransactions`, sum(`p`.`AmountPaid`) AS `DailyRevenue`, avg(`p`.`AmountPaid`) AS `AverageTransaction` FROM `payments` AS `p` GROUP BY cast(`p`.`PaymentDate` as date) ORDER BY cast(`p`.`PaymentDate` as date) DESC ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`PackageNumber`);

--
-- Indexes for table `parking_records`
--
ALTER TABLE `parking_records`
  ADD PRIMARY KEY (`RecordNumber`),
  ADD KEY `PlateNumber` (`PlateNumber`),
  ADD KEY `PackageNumber` (`PackageNumber`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`PaymentNumber`),
  ADD UNIQUE KEY `RecordNumber` (`RecordNumber`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`PlateNumber`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `PackageNumber` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `parking_records`
--
ALTER TABLE `parking_records`
  MODIFY `RecordNumber` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `PaymentNumber` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `parking_records`
--
ALTER TABLE `parking_records`
  ADD CONSTRAINT `parking_records_ibfk_1` FOREIGN KEY (`PlateNumber`) REFERENCES `vehicles` (`PlateNumber`) ON DELETE CASCADE,
  ADD CONSTRAINT `parking_records_ibfk_2` FOREIGN KEY (`PackageNumber`) REFERENCES `packages` (`PackageNumber`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`RecordNumber`) REFERENCES `parking_records` (`RecordNumber`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
