-- phpMyAdmin SQL Dump
-- version 5.0.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 23, 2024 at 05:55 PM
-- Server version: 10.4.11-MariaDB
-- PHP Version: 7.4.2

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lodge`
--

-- --------------------------------------------------------

--
-- Table structure for table `advance`
--

CREATE TABLE `advance` (
  `advID` int(11) NOT NULL,
  `adv_Amount` varchar(255) NOT NULL,
  `Adv_Remain` varchar(255) NOT NULL,
  `Adv_Date` datetime NOT NULL,
  `Adv_PayMethod` varchar(255) NOT NULL,
  `Adv_Remarks` varchar(255) NOT NULL,
  `Adv_Status` enum('Advance','Full') NOT NULL,
  `paymentID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `advance`
--

INSERT INTO `advance` (`advID`, `adv_Amount`, `Adv_Remain`, `Adv_Date`, `Adv_PayMethod`, `Adv_Remarks`, `Adv_Status`, `paymentID`) VALUES
(200, '20000.00', '0', '2024-05-17 22:03:23', 'Cash', 'Full payment paid', 'Full', 145),
(201, '30000.00', '0', '2024-05-17 22:06:13', 'Cash', 'Full payment paid', 'Full', 146),
(202, '20000.00', '0', '2024-05-20 11:34:55', 'Cash', 'Full payment paid', 'Full', 147),
(203, '20000.00', '0', '2024-05-20 11:36:13', 'Bank', 'Full payment paid', 'Full', 148),
(204, '20000', '10000', '2024-05-20 11:54:50', 'Cash', 'Malipo ya awamu ya kwanza', 'Advance', 149),
(205, '10000', '0', '2024-05-20 11:56:00', 'Cash', 'end', 'Full', 149),
(206, '50000', '40000', '2024-05-20 13:18:17', 'Cash', 'Malipo ya kwanza', 'Advance', 150),
(207, '20000', '20000', '2024-05-20 13:18:45', 'Cash', 'Malipo ya pili', 'Advance', 150),
(208, '20000', '0', '2024-05-20 13:19:40', 'Tigo Pesa', 'Maliza malipo', 'Full', 150),
(209, '20000.00', '0', '2024-05-21 16:33:41', 'Cash', 'Full payment paid', 'Full', 151),
(210, '15000', '15000', '2024-05-21 16:44:34', 'Cash', 'Malipo ya kwanza', 'Advance', 152),
(211, '15000', '0', '2024-05-21 17:19:19', 'Bank', 'Malipo ya kumalizia', 'Full', 152),
(212, '25000', '5000', '2024-05-21 17:29:33', 'Cash', 'Malipo', 'Advance', 153),
(213, '5000', '0', '2024-05-21 18:01:50', 'Cash', 'asasa', 'Full', 153),
(214, '20000.00', '0', '2024-05-21 19:06:20', 'Cash', 'Full payment paid', 'Full', 154),
(215, '20000.00', '0', '2024-05-22 10:02:59', 'Cash', 'Full payment paid', 'Full', 155),
(216, '20000', '10000', '2024-05-22 10:04:49', 'Cash', 'Kwanza', 'Advance', 156),
(217, '20000.00', '0', '2024-05-22 14:20:53', 'Cash', 'Full payment paid', 'Full', 157),
(218, '20000.00', '0', '2024-05-22 16:12:45', 'Cash', 'Full payment paid', 'Full', 158),
(219, '120000.00', '0', '2024-05-22 18:36:28', 'Cash', 'Full payment paid', 'Full', 159),
(220, '20000.00', '0', '2024-05-23 11:27:32', 'Cash', 'Full payment paid', 'Full', 160),
(221, '20000.00', '0', '2024-05-23 11:48:22', 'Cash', 'Full payment paid', 'Full', 162),
(222, '40000.00', '0', '2024-05-23 13:08:01', 'Cash', 'Full payment paid', 'Full', 161);

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

CREATE TABLE `booking` (
  `bookingID` int(11) NOT NULL,
  `checkindate` datetime DEFAULT NULL,
  `checkoutdate` datetime DEFAULT NULL,
  `bookingdays` int(11) NOT NULL,
  `totalprice` decimal(10,2) DEFAULT NULL,
  `bookingstatus` enum('confirm','pending','cancel') DEFAULT NULL,
  `roomID` int(11) NOT NULL,
  `guestID` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `booking`
--

INSERT INTO `booking` (`bookingID`, `checkindate`, `checkoutdate`, `bookingdays`, `totalprice`, `bookingstatus`, `roomID`, `guestID`) VALUES
(148, '2024-05-18 11:00:00', '2024-05-19 10:00:00', 1, '20000.00', 'confirm', 53, 149),
(149, '2024-05-17 11:00:00', '2024-05-18 10:00:00', 1, '30000.00', 'confirm', 47, 150),
(150, '2024-05-20 11:00:00', '2024-05-21 10:00:00', 1, '20000.00', 'confirm', 53, 151),
(151, '2024-05-20 11:00:00', '2024-05-21 10:00:00', 1, '20000.00', 'confirm', 54, 152),
(152, '2024-05-21 11:00:00', '2024-05-22 10:00:00', 1, '30000.00', 'confirm', 47, 153),
(153, '2024-05-21 11:00:00', '2024-05-24 10:00:00', 3, '90000.00', 'confirm', 50, 154),
(154, '2024-05-21 11:00:00', '2024-05-22 10:00:00', 1, '20000.00', 'confirm', 53, 155),
(155, '2024-05-21 11:00:00', '2024-05-22 10:00:00', 1, '30000.00', 'confirm', 49, 156),
(156, '2024-05-21 11:00:00', '2024-05-22 10:00:00', 1, '30000.00', 'confirm', 48, 157),
(157, '2024-05-21 11:00:00', '2024-05-22 10:00:00', 1, '20000.00', 'cancel', 46, 158),
(158, '2024-05-22 11:00:00', '2024-05-23 10:00:00', 1, '20000.00', 'confirm', 53, 159),
(159, '2024-05-21 11:00:00', '2024-05-22 10:00:00', 1, '20000.00', 'confirm', 54, 160),
(160, '2024-05-22 11:00:00', '2024-05-23 10:00:00', 1, '30000.00', 'confirm', 47, 161),
(161, '2024-05-22 11:00:00', '2024-05-23 10:00:00', 1, '20000.00', 'confirm', 54, 162),
(162, '2024-05-22 11:00:00', '2024-05-23 10:00:00', 1, '20000.00', 'confirm', 52, 163),
(163, '2024-05-25 11:00:00', '2024-05-31 10:00:00', 6, '120000.00', 'confirm', 53, 164),
(164, '2024-05-23 11:00:00', '2024-05-24 10:00:00', 1, '20000.00', 'confirm', 53, 165),
(165, '2024-05-23 11:00:00', '2024-05-25 10:00:00', 2, '40000.00', 'confirm', 54, 166),
(166, '2024-05-24 11:00:00', '2024-05-25 10:00:00', 1, '20000.00', 'confirm', 53, 167),
(167, '2024-05-23 11:00:00', '2024-05-25 10:00:00', 2, '40000.00', 'cancel', 46, 168),
(168, '2024-05-25 11:00:00', '2024-05-26 10:00:00', 1, '20000.00', 'cancel', 46, 169);

-- --------------------------------------------------------

--
-- Table structure for table `cashreceive`
--

CREATE TABLE `cashreceive` (
  `r_id` int(11) NOT NULL,
  `amount` varchar(255) NOT NULL,
  `staff_ID` int(11) NOT NULL,
  `received_date` datetime NOT NULL,
  `comments` varchar(500) NOT NULL,
  `status` enum('approved','Not approved') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `cashreceive`
--

INSERT INTO `cashreceive` (`r_id`, `amount`, `staff_ID`, `received_date`, `comments`, `status`) VALUES
(1, '0', 2, '2024-05-20 15:17:28', 'Null', 'Not approved'),
(2, '140000', 3, '2024-05-20 15:18:26', 'Null', 'Not approved'),
(3, '140000', 3, '2024-05-20 15:20:11', 'Null', 'Not approved'),
(4, '40000', 1, '2024-05-22 10:07:25', 'Null', 'Not approved');

-- --------------------------------------------------------

--
-- Table structure for table `contact`
--

CREATE TABLE `contact` (
  `id` int(10) NOT NULL,
  `fullname` varchar(100) DEFAULT NULL,
  `phoneno` varchar(50) DEFAULT NULL,
  `email` text DEFAULT NULL,
  `cdate` date DEFAULT NULL,
  `approval` enum('Allowed','Not Allowed') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `contact`
--

INSERT INTO `contact` (`id`, `fullname`, `phoneno`, `email`, `cdate`, `approval`) VALUES
(5, 'William Tangwa', '0678429492', 'williamtangwa95@gmail.com', '2024-02-02', 'Not Allowed'),
(6, 'william Tangwa', '062782027', 'williamtangwa95@gmail.com', '2024-04-19', 'Not Allowed');

-- --------------------------------------------------------

--
-- Table structure for table `guest`
--

CREATE TABLE `guest` (
  `guestID` int(11) NOT NULL,
  `firstname` varchar(40) DEFAULT NULL,
  `lastname` varchar(40) DEFAULT NULL,
  `dateofbirth` date DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `country` varchar(255) NOT NULL,
  `address` varchar(40) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `email` varchar(40) DEFAULT NULL,
  `guestDate` datetime NOT NULL,
  `adult_count` int(11) NOT NULL,
  `children_count` int(11) NOT NULL,
  `gender` enum('Male','Female') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `guest`
--

INSERT INTO `guest` (`guestID`, `firstname`, `lastname`, `dateofbirth`, `title`, `country`, `address`, `phone`, `email`, `guestDate`, `adult_count`, `children_count`, `gender`) VALUES
(149, 'William', 'Jonathan', '1997-05-17', 'Mr.', 'Tanzania, United Republic of', 'Chamwino', '0621462229', 'williamtangwa95@gmail.com', '2024-05-17 21:58:23', 1, 0, 'Male'),
(150, 'Grace', 'Tangwa', '1997-05-17', 'Miss.', 'Tanzania, United Republic of', 'Chamwno', '0677880099', 'grace@gmail.com', '2024-05-17 22:05:40', 1, 0, 'Female'),
(151, 'Zuhura', 'Tebe', '2001-05-20', 'Miss.', 'Tanzania, United Republic of', 'Chamwino', '0621462222', 'zjuma@gmail.com', '2024-05-20 11:34:19', 1, 0, 'Female'),
(152, 'William', 'Jonathan', '1997-05-17', 'Mr.', 'Tanzania, United Republic of', 'Chamwino', '0621462229', 'williamtangwa95@gmail.com', '2024-05-20 11:35:42', 2, 0, 'Male'),
(153, 'Alex', 'Kasele', '1995-07-08', 'Mr.', 'Tanzania, United Republic of', 'Chamwino', '0718917408', 'Kaselebration368@gmail.com', '2024-05-20 11:53:53', 1, 0, 'Male'),
(154, 'Joseph', 'Mzese', '1991-05-20', 'pas.', 'Tanzania, United Republic of', 'Morogoro', '0714090088', 'joaephmzese@gmail.com', '2024-05-20 13:17:19', 1, 0, 'Male'),
(155, 'Aneth', 'Barua', '0000-00-00', 'Miss.', 'Tanzania, United Republic of', 'Mafiga, Morogoro', '0712112233', 'aneth@gmail.com', '2024-05-21 16:33:05', 2, 0, 'Female'),
(156, 'William', 'Jonathan', '1997-05-17', 'Mr.', 'Tanzania, United Republic of', 'Chamwino', '0621462229', 'williamtangwa95@gmail.com', '2024-05-21 16:43:44', 1, 0, 'Male'),
(157, 'William', 'Jonathan', '1997-05-17', 'Mr.', 'Tanzania, United Republic of', 'Chamwino', '0621462229', 'williamtangwa95@gmail.com', '2024-05-21 17:28:41', 1, 0, 'Male'),
(158, 'William', 'Jonathan', '1997-05-17', 'Mr.', 'Tanzania, United Republic of', 'Chamwino', '0621462229', 'williamtangwa95@gmail.com', '2024-05-21 18:43:37', 1, 0, 'Male'),
(159, 'Joseph', 'Jonathan', '1999-05-21', 'Mr.', 'Tanzania, United Republic of', 'mwanza', '0621462229', 'js@gmail.com', '2024-05-21 18:48:32', 1, 0, 'Male'),
(160, 'Zuhura', 'Tebe', '2001-05-20', 'Miss.', 'Tanzania, United Republic of', 'Chamwino', '0621462222', 'zjuma@gmail.com', '2024-05-21 18:53:30', 2, 1, 'Female'),
(161, 'Grace', 'Tangwa', '1997-05-17', 'Miss.', 'Tanzania, United Republic of', 'Chamwno', '0677880099', 'grace@gmail.com', '2024-05-22 10:04:05', 1, 0, 'Female'),
(162, 'Lilian', 'Mwandibwa', '1996-07-01', 'Mrs.', 'Tanzania, United Republic of', 'Chamwino', '0712113344', 'lilianmwandi7@gmail.com', '2024-05-22 14:20:15', 1, 0, 'Female'),
(163, 'Neema', 'Lameck', '1995-05-22', 'Miss.', 'Tanzania, United Republic of', 'Bukoba', '0766100100', 'neemalameck@gmail.com', '2024-05-22 16:12:15', 2, 0, 'Female'),
(164, 'Ally', 'Ally', '1990-05-02', 'Mr.', 'Tanzania, United Republic of', 'Kasanga', '0718112233', 'allysalim@gmail.com', '2024-05-22 17:18:12', 2, 0, 'Male'),
(165, 'William', 'Tangwa', '1997-05-23', 'Mr.', 'Tanzania, United Republic of', 'Chamwino', '0621462229', 'williamtangwa95@gmail.com', '2024-05-23 10:26:17', 2, 0, 'Male'),
(166, 'William', 'Tangwa', '1997-05-23', 'Mr.', 'Tanzania, United Republic of', 'Chamwino', '0621462229', 'williamtangwa95@gmail.com', '2024-05-23 11:37:50', 1, 0, 'Male'),
(167, 'Cloudy', 'Mloka', '1981-05-23', 'pas.', 'Tanzania, United Republic of', 'Doma Kihondo', '0621462233', 'cmloka@gmail.com', '2024-05-23 11:47:39', 1, 0, 'Male'),
(168, 'William', 'Tangwa', '1997-05-23', 'Mr.', 'Tanzania, United Republic of', 'Chamwino', '0621462229', 'williamtangwa95@gmail.com', '2024-05-23 11:49:49', 1, 0, 'Male'),
(169, 'Grace', 'Tangwa', '1997-05-17', 'Miss.', 'Tanzania, United Republic of', 'Chamwno', '0677880099', 'grace@gmail.com', '2024-05-23 18:25:03', 1, 0, 'Female');

-- --------------------------------------------------------

--
-- Table structure for table `hotel`
--

CREATE TABLE `hotel` (
  `hotelID` int(11) NOT NULL,
  `hotelRegNo` varchar(40) DEFAULT NULL,
  `name` varchar(40) DEFAULT NULL,
  `address` varchar(40) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `email` varchar(40) DEFAULT NULL,
  `website` varchar(255) NOT NULL,
  `stars` int(11) DEFAULT NULL,
  `checkintime` time DEFAULT NULL,
  `checkouttime` time DEFAULT NULL,
  `OperationHours` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `hotel`
--

INSERT INTO `hotel` (`hotelID`, `hotelRegNo`, `name`, `address`, `phone`, `email`, `website`, `stars`, `checkintime`, `checkouttime`, `OperationHours`) VALUES
(1, 'STATE HOOD LODGE/001', 'State Hood Lodge', 'Kihonda, Mazimbu road, Morogoro', '+255621462229', 'skydevelopers100@gmail.com', 'www.statehoodlodge.co.tz', 5, '11:00:00', '10:00:00', '24/7');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `paymentID` int(11) NOT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `paymentDate` datetime DEFAULT NULL,
  `paymentMethod` varchar(40) DEFAULT NULL,
  `paymentstatus` enum('Paid','Waiting','Cancelled','Advance') NOT NULL,
  `bookingID` int(11) NOT NULL,
  `staffID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`paymentID`, `amount`, `paymentDate`, `paymentMethod`, `paymentstatus`, `bookingID`, `staffID`) VALUES
(145, '20000.00', '2024-05-17 22:02:52', 'Cash', 'Paid', 148, 3),
(146, '30000.00', '2024-05-17 22:06:02', 'Cash', 'Paid', 149, 3),
(147, '20000.00', '2024-05-20 11:34:45', 'Cash', 'Paid', 150, 3),
(148, '20000.00', '2024-05-20 11:36:00', 'Bank', 'Paid', 151, 3),
(149, '30000.00', '2024-05-20 11:54:11', 'Multiple', 'Paid', 152, 3),
(150, '90000.00', '2024-05-20 13:17:40', 'Multiple', 'Paid', 153, 3),
(151, '20000.00', '2024-05-21 16:33:22', 'Cash', 'Paid', 154, 3),
(152, '30000.00', '2024-05-21 16:44:08', 'Multiple', 'Paid', 155, 3),
(153, '30000.00', '2024-05-21 17:29:11', 'Multiple', 'Paid', 156, 3),
(154, '20000.00', '2024-05-21 19:03:17', 'Cash', 'Paid', 159, 3),
(155, '20000.00', '2024-05-22 10:02:50', 'Cash', 'Paid', 158, 1),
(156, '30000.00', '2024-05-22 10:04:25', 'Multiple', 'Advance', 160, 1),
(157, '20000.00', '2024-05-22 14:20:36', 'Cash', 'Paid', 161, 3),
(158, '20000.00', '2024-05-22 16:12:37', 'Cash', 'Paid', 162, 3),
(159, '120000.00', '2024-05-22 18:36:17', 'Cash', 'Paid', 163, 3),
(160, '20000.00', '2024-05-23 11:26:08', 'Cash', 'Paid', 164, 1),
(161, '40000.00', '2024-05-23 11:38:53', 'Cash', 'Paid', 165, 1),
(162, '20000.00', '2024-05-23 11:48:08', 'Cash', 'Paid', 166, 1);

-- --------------------------------------------------------

--
-- Table structure for table `role`
--

CREATE TABLE `role` (
  `roleID` int(11) NOT NULL,
  `rolename` varchar(40) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `role`
--

INSERT INTO `role` (`roleID`, `rolename`) VALUES
(1, 'Owner'),
(2, 'Manager'),
(3, 'Receptionist'),
(4, 'Others');

-- --------------------------------------------------------

--
-- Table structure for table `room`
--

CREATE TABLE `room` (
  `roomID` int(11) NOT NULL,
  `roomnumber` varchar(40) DEFAULT NULL,
  `status` enum('Active','Inactive') DEFAULT NULL,
  `hotelID` int(11) NOT NULL,
  `roomtypeID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `room`
--

INSERT INTO `room` (`roomID`, `roomnumber`, `status`, `hotelID`, `roomtypeID`) VALUES
(45, 'Default', 'Active', 1, 11),
(46, 'Default', 'Active', 1, 12),
(47, '11', 'Active', 1, 11),
(48, '72', 'Active', 1, 11),
(49, '63', 'Active', 1, 11),
(50, '24', 'Active', 1, 11),
(51, '95', 'Active', 1, 11),
(52, '86', 'Active', 1, 12),
(53, '19', 'Active', 1, 12),
(54, '68', 'Active', 1, 12);

-- --------------------------------------------------------

--
-- Table structure for table `roomtype`
--

CREATE TABLE `roomtype` (
  `roomtypeID` int(11) NOT NULL,
  `name` varchar(40) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `pricepernight` varchar(40) DEFAULT NULL,
  `pricepernightForeigner` varchar(255) NOT NULL,
  `capacity` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `roomtype`
--

INSERT INTO `roomtype` (`roomtypeID`, `name`, `description`, `pricepernight`, `pricepernightForeigner`, `capacity`) VALUES
(11, 'Executive', 'Special room with better atmosphere', '30000', '12', 1),
(12, 'Junior', 'Quality room with better atmosphere.', '20000', '8', 1);

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staffID` int(11) NOT NULL,
  `firstname` varchar(40) DEFAULT NULL,
  `lastname` varchar(40) DEFAULT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `position` varchar(40) DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `dateofbirth` date DEFAULT NULL,
  `phonenumber` varchar(40) DEFAULT NULL,
  `status` varchar(255) NOT NULL,
  `email` varchar(40) DEFAULT NULL,
  `hiredate` date DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `profilepicture` varchar(500) NOT NULL,
  `roleID` int(11) DEFAULT NULL,
  `hotelID` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staffID`, `firstname`, `lastname`, `gender`, `position`, `salary`, `dateofbirth`, `phonenumber`, `status`, `email`, `hiredate`, `password`, `profilepicture`, `roleID`, `hotelID`) VALUES
(1, 'Alex', 'Kasele', 'Male', 'Manger', '150000.00', '1995-07-08', '0718917408', 'Active', 'kasele@gmail.com', '2023-11-28', '827ccb0eea8a706c4c34a16891f84e7b', 'NULL', 2, 1),
(2, 'William', 'Tangwa', 'Male', 'Boss', '150000.00', '1995-07-02', '0678429492', 'Active', 'williamtangwa95@gmail.com', '2023-12-04', '827ccb0eea8a706c4c34a16891f84e7b', 'd07e36360b46e945e029ac88120e3912.jpeg', 1, 1),
(3, 'Grace', 'Juma', 'Female', 'Reception', '250000.00', '1997-11-29', '0627820275', 'Active', 'gracejuma|@gmail.com', '2021-03-05', '827ccb0eea8a706c4c34a16891f84e7b', '67ddd57acc3c5dc135fa77372031be46.jpeg', 3, 1),
(4, 'Samson', 'Mbangula', 'Male', 'Chiefcooker', '270000.00', '1998-12-18', '0788900900', 'Inactive', 'samsonmbangula|@gmail.com', '2019-12-12', '9827553eac4f560fa82f0222cf3e900a', 'NULL', 4, 1),
(10, 'Jully', 'Mwamwenda', 'Female', 'Cashier', '199500.00', '1980-05-13', '0677123123', 'Active', 'jully@gmail.com', '2024-05-13', '75ecc5344e92da2320e89bebd9da9629', 'NULL', 3, 1),
(11, 'Athanac', 'Galus', 'Male', 'Gardener', '290000.00', '1998-05-23', '0718223388', 'Active', 'agalus@gmail.com', '2024-01-07', '97da3a206eef13baad52a114bc1bc30b', 'NULL', 4, 1),
(12, 'Lilian', 'Mwandibwa', 'Female', 'Accountant', '190000.00', '1996-05-23', '0718700700', 'Inactive', 'lilianmwandi7@gmail.com', '2022-12-25', '2904bd088297ec1aadea41d334499b2d', 'NULL', 4, 1);

-- --------------------------------------------------------

--
-- Table structure for table `subscription`
--

CREATE TABLE `subscription` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `date_created` date NOT NULL,
  `time_created` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `subscription`
--

INSERT INTO `subscription` (`id`, `email`, `date_created`, `time_created`) VALUES
(1, 'williamtangwa95@gmail.com', '2024-05-23', '00:00:00');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advance`
--
ALTER TABLE `advance`
  ADD PRIMARY KEY (`advID`),
  ADD KEY `paymentID` (`paymentID`);

--
-- Indexes for table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`bookingID`),
  ADD KEY `room_booking` (`roomID`),
  ADD KEY `guest_booking` (`guestID`);

--
-- Indexes for table `cashreceive`
--
ALTER TABLE `cashreceive`
  ADD PRIMARY KEY (`r_id`);

--
-- Indexes for table `contact`
--
ALTER TABLE `contact`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `guest`
--
ALTER TABLE `guest`
  ADD PRIMARY KEY (`guestID`);

--
-- Indexes for table `hotel`
--
ALTER TABLE `hotel`
  ADD PRIMARY KEY (`hotelID`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`paymentID`),
  ADD KEY `booking_payment` (`bookingID`),
  ADD KEY `staffID` (`staffID`);

--
-- Indexes for table `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`roleID`);

--
-- Indexes for table `room`
--
ALTER TABLE `room`
  ADD PRIMARY KEY (`roomID`),
  ADD KEY `hotel_room` (`hotelID`),
  ADD KEY `roomtype_room` (`roomtypeID`);

--
-- Indexes for table `roomtype`
--
ALTER TABLE `roomtype`
  ADD PRIMARY KEY (`roomtypeID`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staffID`),
  ADD KEY `role_staff` (`roleID`),
  ADD KEY `hotel_staff` (`hotelID`);

--
-- Indexes for table `subscription`
--
ALTER TABLE `subscription`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `advance`
--
ALTER TABLE `advance`
  MODIFY `advID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=223;

--
-- AUTO_INCREMENT for table `booking`
--
ALTER TABLE `booking`
  MODIFY `bookingID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=169;

--
-- AUTO_INCREMENT for table `cashreceive`
--
ALTER TABLE `cashreceive`
  MODIFY `r_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `contact`
--
ALTER TABLE `contact`
  MODIFY `id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `guest`
--
ALTER TABLE `guest`
  MODIFY `guestID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=170;

--
-- AUTO_INCREMENT for table `hotel`
--
ALTER TABLE `hotel`
  MODIFY `hotelID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `paymentID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=163;

--
-- AUTO_INCREMENT for table `role`
--
ALTER TABLE `role`
  MODIFY `roleID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `room`
--
ALTER TABLE `room`
  MODIFY `roomID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `roomtype`
--
ALTER TABLE `roomtype`
  MODIFY `roomtypeID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `staffID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `subscription`
--
ALTER TABLE `subscription`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `advance`
--
ALTER TABLE `advance`
  ADD CONSTRAINT `paymentID` FOREIGN KEY (`paymentID`) REFERENCES `payment` (`paymentID`);

--
-- Constraints for table `booking`
--
ALTER TABLE `booking`
  ADD CONSTRAINT `guest_booking` FOREIGN KEY (`guestID`) REFERENCES `guest` (`guestID`),
  ADD CONSTRAINT `room_booking` FOREIGN KEY (`roomID`) REFERENCES `room` (`roomID`);

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `booking_payment` FOREIGN KEY (`bookingID`) REFERENCES `booking` (`bookingID`),
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`staffID`) REFERENCES `staff` (`staffID`);

--
-- Constraints for table `room`
--
ALTER TABLE `room`
  ADD CONSTRAINT `hotel_room` FOREIGN KEY (`hotelID`) REFERENCES `hotel` (`hotelID`),
  ADD CONSTRAINT `roomtype_room` FOREIGN KEY (`roomtypeID`) REFERENCES `roomtype` (`roomtypeID`);

--
-- Constraints for table `staff`
--
ALTER TABLE `staff`
  ADD CONSTRAINT `hotel_staff` FOREIGN KEY (`hotelID`) REFERENCES `hotel` (`hotelID`),
  ADD CONSTRAINT `role_staff` FOREIGN KEY (`roleID`) REFERENCES `role` (`roleID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
