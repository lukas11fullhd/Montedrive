-- baza za rent a car aplikaciju
-- pokrenuti u phpMyAdmin (WAMP, MySQL port 3306 ili 3008) -> kartica SQL

CREATE DATABASE IF NOT EXISTS `rent_a_car` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `rent_a_car`;

DROP TABLE IF EXISTS `reservation`;
DROP TABLE IF EXISTS `vehicle`;

CREATE TABLE `vehicle` (
  `vehicle_id` INT(11) NOT NULL AUTO_INCREMENT,
  `model` VARCHAR(100) NOT NULL,
  `fuel_type` VARCHAR(20) NOT NULL,
  `transmission` VARCHAR(20) NOT NULL,
  `seats` INT(11) NOT NULL,
  `luggage` INT(11) NOT NULL,
  `daily_price` DOUBLE NOT NULL,
  `consumption` DOUBLE NOT NULL,
  PRIMARY KEY (`vehicle_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reservation` (
  `reservation_id` INT(11) NOT NULL AUTO_INCREMENT,
  `vehicle_id` INT(11) NOT NULL,
  `customer_name` VARCHAR(100) NOT NULL,
  `customer_phone` VARCHAR(30) NOT NULL,
  `pickup_date` DATE NOT NULL,
  `return_date` DATE NOT NULL,
  `total_price` DOUBLE NOT NULL,
  PRIMARY KEY (`reservation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- consumption: litara na 100 km, luggage: broj velikih kofera
INSERT INTO `vehicle` (`model`, `fuel_type`, `transmission`, `seats`, `luggage`, `daily_price`, `consumption`) VALUES
('Peugeot 208', 'benzin', 'manuelni', 5, 1, 27, 5.4),
('Opel Astra', 'dizel', 'manuelni', 5, 2, 34, 4.6),
('Citroen C3', 'benzin', 'automatik', 5, 1, 31, 5.9),
('Suzuki Vitara 4x4', 'benzin', 'manuelni', 5, 2, 44, 5.3),
('Toyota Corolla Touring', 'benzin', 'automatik', 5, 3, 49, 4.5),
('Hyundai Tucson', 'dizel', 'automatik', 5, 3, 57, 5.9),
('Dacia Jogger', 'benzin', 'manuelni', 7, 2, 46, 6.0),
('Mercedes Vito', 'dizel', 'automatik', 9, 5, 82, 7.6);

INSERT INTO `reservation` (`vehicle_id`, `customer_name`, `customer_phone`, `pickup_date`, `return_date`, `total_price`) VALUES
(2, 'Marko Petrović', '067123456', '2026-12-10', '2026-12-14', 136),
(6, 'Ana Vuković', '069654321', '2026-12-20', '2026-12-28', 387.6);
