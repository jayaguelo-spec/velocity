-- Create database if not exists
CREATE DATABASE IF NOT EXISTS `bikerental_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `bikerental_db`;

-- Table structure for table `users`
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `birthdate` date DEFAULT NULL,
  `height_cm` int(11) DEFAULT NULL,
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `failed_attempts` int(11) DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `bikes`
CREATE TABLE IF NOT EXISTS `bikes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `category` enum('Mountain', 'Road', 'Electric', 'Hybrid') NOT NULL,
  `price_per_day` decimal(10,2) NOT NULL,
  `status` enum('Available', 'Rented', 'Maintenance') NOT NULL DEFAULT 'Available',
  `image_url` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Table structure for table `rentals`
CREATE TABLE IF NOT EXISTS `rentals` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bike_id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(100) NOT NULL,
  `customer_phone` varchar(20) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('Pending', 'Active', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `bike_id` (`bike_id`),
  CONSTRAINT `fk_rentals_bikes` FOREIGN KEY (`bike_id`) REFERENCES `bikes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert seed data for `bikes`
INSERT INTO `bikes` (`id`, `name`, `category`, `price_per_day`, `status`, `image_url`, `description`) VALUES
(1, 'Trail Blazer X1', 'Mountain', 25.00, 'Available', 'images/mountain_bike.jpg', 'Conquer rugged trails with full dual suspension, high-traction tires, and reliable hydraulic disc brakes.'),
(2, 'AeroSwift Pro', 'Road', 30.00, 'Available', 'images/road_bike.jpg', 'An ultra-lightweight carbon frame bike engineered for aerodynamic speed, efficiency, and long tarmac rides.'),
(3, 'VoltRide Cruiser', 'Electric', 40.00, 'Available', 'images/electric_bike.jpg', 'Cruise effortlessly around town with a powerful 500W pedal-assist motor, long battery range, and comfortable seat.'),
(4, 'CityFlow Hybrid', 'Hybrid', 20.00, 'Available', 'images/hybrid_bike.jpg', 'The perfect balance of road speed and mountain comfort. Ideal for daily city commutes and leisure weekend trails.');
