-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 05, 2026 at 08:00 PM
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
-- Database: `cwsms`
--

-- --------------------------------------------------------

--
-- Table structure for table `car`
--

CREATE TABLE `car` (
  `PlateNumber` varchar(20) NOT NULL,
  `CarType` varchar(50) NOT NULL,
  `CarSize` varchar(30) DEFAULT NULL,
  `DriverName` varchar(100) NOT NULL,
  `PhoneNumber` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `car`
--

INSERT INTO `car` (`PlateNumber`, `CarType`, `CarSize`, `DriverName`, `PhoneNumber`) VALUES
('RAA001X', 'Hyundai Tucson', 'Medium', 'Alice Brown', '0788333444'),
('RAB002Y', 'Ford Ranger', 'Large', 'Charlie Wilson', '0788777666'),
('RDF123A', 'Toyota Camry', 'Medium', 'John Doe', '0788123456'),
('RDF177A', 'Toyota', 'Medium', 'Gisa Rwigema', '0788765432'),
('RDF456B', 'Honda CR-V', 'Large', 'Jane Smith', '0788987654'),
('RDF789C', 'Suzuki Swift', 'Small', 'Bob Johnson', '0788555123');

-- --------------------------------------------------------

--
-- Stand-in structure for view `daily_report`
-- (See below for the actual view)
--
CREATE TABLE `daily_report` (
`PlateNumber` varchar(20)
,`PackageName` varchar(50)
,`PackageDescription` text
,`AmountPaid` decimal(10,2)
,`PaymentDate` date
);

-- --------------------------------------------------------

--
-- Table structure for table `package`
--

CREATE TABLE `package` (
  `PackageNumber` int(11) NOT NULL,
  `PackageName` varchar(50) NOT NULL,
  `PackageDescription` text DEFAULT NULL,
  `PackagePrice` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `package`
--

INSERT INTO `package` (`PackageNumber`, `PackageName`, `PackageDescription`, `PackagePrice`) VALUES
(1, 'Basic wash', 'Exterior hand wash', 5000.00),
(2, 'Classic wash', 'Interior hand wash', 10000.00),
(3, 'Premium wash', 'Exterior and interior hand wash', 20000.00);

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `PaymentNumber` int(11) NOT NULL,
  `AmountPaid` decimal(10,2) NOT NULL,
  `PaymentDate` date NOT NULL,
  `ServiceNumber` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`PaymentNumber`, `AmountPaid`, `PaymentDate`, `ServiceNumber`) VALUES
(1, 5000.00, '2026-03-05', 1),
(2, 10000.00, '2026-03-05', 2),
(3, 20000.00, '2026-03-05', 3),
(4, 5000.00, '2026-03-04', 4),
(5, 10000.00, '2026-03-03', 5),
(6, 20000.00, '2026-03-02', 6);

-- --------------------------------------------------------

--
-- Table structure for table `servicepackage`
--

CREATE TABLE `servicepackage` (
  `ServiceNumber` int(11) NOT NULL,
  `ServiceDate` date NOT NULL,
  `PlateNumber` varchar(20) DEFAULT NULL,
  `PackageNumber` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `servicepackage`
--

INSERT INTO `servicepackage` (`ServiceNumber`, `ServiceDate`, `PlateNumber`, `PackageNumber`) VALUES
(1, '2026-03-05', 'RDF123A', 1),
(2, '2026-03-05', 'RDF456B', 2),
(3, '2026-03-05', 'RDF789C', 3),
(4, '2026-03-04', 'RAA001X', 1),
(5, '2026-03-03', 'RAB002Y', 2),
(6, '2026-03-02', 'RDF123A', 3);

-- --------------------------------------------------------

--
-- Stand-in structure for view `service_history`
-- (See below for the actual view)
--
CREATE TABLE `service_history` (
`ServiceNumber` int(11)
,`ServiceDate` date
,`PlateNumber` varchar(20)
,`DriverName` varchar(100)
,`PhoneNumber` varchar(20)
,`PackageName` varchar(50)
,`PackageDescription` text
,`PackagePrice` decimal(10,2)
,`PaymentStatus` varchar(6)
,`AmountPaid` decimal(10,2)
,`PaymentDate` date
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
  `UserRole` enum('Admin','Manager','Employee','User') DEFAULT 'User',
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`UserID`, `Username`, `Password`, `FullName`, `UserRole`, `CreatedAt`) VALUES
(1, 'admin', '0192023a7bbd73250516f069df18b500', 'System Administrator', 'Admin', '2026-03-05 17:06:22'),
(2, 'manager', '0795151defba7a4b5dfa89170de46277', 'Branch Manager', 'Manager', '2026-03-05 17:06:22'),
(3, 'employee', '033836b6cedd9a857d82681aafadbc19', 'Staff Member', 'Employee', '2026-03-05 17:06:22'),
(4, 'user', '42f749ade7f9e195bf475f37a44cafcb', 'Test', 'User', '2026-03-05 17:10:57');

-- --------------------------------------------------------

--
-- Structure for view `daily_report`
--
DROP TABLE IF EXISTS `daily_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `daily_report`  AS SELECT `c`.`PlateNumber` AS `PlateNumber`, `p`.`PackageName` AS `PackageName`, `p`.`PackageDescription` AS `PackageDescription`, `pm`.`AmountPaid` AS `AmountPaid`, `pm`.`PaymentDate` AS `PaymentDate` FROM (((`payment` `pm` join `servicepackage` `sp` on(`pm`.`ServiceNumber` = `sp`.`ServiceNumber`)) join `car` `c` on(`sp`.`PlateNumber` = `c`.`PlateNumber`)) join `package` `p` on(`sp`.`PackageNumber` = `p`.`PackageNumber`)) ORDER BY `pm`.`PaymentDate` DESC ;

-- --------------------------------------------------------

--
-- Structure for view `service_history`
--
DROP TABLE IF EXISTS `service_history`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `service_history`  AS SELECT `sp`.`ServiceNumber` AS `ServiceNumber`, `sp`.`ServiceDate` AS `ServiceDate`, `c`.`PlateNumber` AS `PlateNumber`, `c`.`DriverName` AS `DriverName`, `c`.`PhoneNumber` AS `PhoneNumber`, `p`.`PackageName` AS `PackageName`, `p`.`PackageDescription` AS `PackageDescription`, `p`.`PackagePrice` AS `PackagePrice`, CASE WHEN `pm`.`PaymentNumber` is not null THEN 'Paid' ELSE 'Unpaid' END AS `PaymentStatus`, `pm`.`AmountPaid` AS `AmountPaid`, `pm`.`PaymentDate` AS `PaymentDate` FROM (((`servicepackage` `sp` join `car` `c` on(`sp`.`PlateNumber` = `c`.`PlateNumber`)) join `package` `p` on(`sp`.`PackageNumber` = `p`.`PackageNumber`)) left join `payment` `pm` on(`sp`.`ServiceNumber` = `pm`.`ServiceNumber`)) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `car`
--
ALTER TABLE `car`
  ADD PRIMARY KEY (`PlateNumber`);

--
-- Indexes for table `package`
--
ALTER TABLE `package`
  ADD PRIMARY KEY (`PackageNumber`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`PaymentNumber`),
  ADD KEY `ServiceNumber` (`ServiceNumber`);

--
-- Indexes for table `servicepackage`
--
ALTER TABLE `servicepackage`
  ADD PRIMARY KEY (`ServiceNumber`),
  ADD KEY `PlateNumber` (`PlateNumber`),
  ADD KEY `PackageNumber` (`PackageNumber`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`UserID`),
  ADD UNIQUE KEY `Username` (`Username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `package`
--
ALTER TABLE `package`
  MODIFY `PackageNumber` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `PaymentNumber` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `servicepackage`
--
ALTER TABLE `servicepackage`
  MODIFY `ServiceNumber` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `UserID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`ServiceNumber`) REFERENCES `servicepackage` (`ServiceNumber`) ON DELETE CASCADE;

--
-- Constraints for table `servicepackage`
--
ALTER TABLE `servicepackage`
  ADD CONSTRAINT `servicepackage_ibfk_1` FOREIGN KEY (`PlateNumber`) REFERENCES `car` (`PlateNumber`) ON DELETE CASCADE,
  ADD CONSTRAINT `servicepackage_ibfk_2` FOREIGN KEY (`PackageNumber`) REFERENCES `package` (`PackageNumber`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
