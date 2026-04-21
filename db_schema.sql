-- ============================================
-- GRAND HORIZON HOTEL - DATABASE SCHEMA
-- Hotel Booking Management System
-- DBMS Project - hotel_db
-- ============================================

CREATE DATABASE IF NOT EXISTS hotel_db;
USE hotel_db;

-- ============================================
-- TABLE 1: users (Login table - Customer & Manager)
-- ============================================
CREATE TABLE users (
    user_id     INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    phone       VARCHAR(15),
    password    VARCHAR(255) NOT NULL,      -- Store hashed password (use password_hash() in PHP)
    role        ENUM('customer', 'manager') DEFAULT 'customer',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- TABLE 2: rooms
-- ============================================
CREATE TABLE rooms (
    room_id     INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(10) NOT NULL UNIQUE,
    room_type   ENUM('single', 'double', 'suite', 'family') NOT NULL,
    price       DECIMAL(10,2) NOT NULL,
    status      ENUM('Available', 'Booked', 'Maintenance') DEFAULT 'Available',
    description TEXT,
    image_url   VARCHAR(255)
);

-- ============================================
-- TABLE 3: customers (customer profile info)
-- ============================================
CREATE TABLE customers (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    address     VARCHAR(255),
    id_proof    VARCHAR(100),               -- Aadhar/Passport number
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- ============================================
-- TABLE 4: bookings
-- ============================================
CREATE TABLE bookings (
    booking_id      INT AUTO_INCREMENT PRIMARY KEY,
    customer_id     INT NOT NULL,
    room_id         INT NOT NULL,
    check_in        DATE NOT NULL,
    check_out       DATE NOT NULL,
    total_amount    DECIMAL(10,2) NOT NULL,
    status          ENUM('Confirmed', 'Cancelled', 'Completed') DEFAULT 'Confirmed',
    booked_on       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE,
    FOREIGN KEY (room_id)     REFERENCES rooms(room_id) ON DELETE CASCADE
);

-- ============================================
-- TABLE 5: payments (extra feature)
-- ============================================
CREATE TABLE payments (
    payment_id      INT AUTO_INCREMENT PRIMARY KEY,
    booking_id      INT NOT NULL,
    amount          DECIMAL(10,2) NOT NULL,
    payment_method  ENUM('Cash', 'Card', 'UPI', 'Online') DEFAULT 'Cash',
    payment_date    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status          ENUM('Paid', 'Pending', 'Refunded') DEFAULT 'Pending',
    FOREIGN KEY (booking_id) REFERENCES bookings(booking_id) ON DELETE CASCADE
);

-- ============================================
-- SAMPLE DATA - Demo Users
-- ============================================

INSERT INTO users (name, email, phone, password, role) VALUES
('Rahul Patil',    'customer@hotel.com', '9876543210', MD5('pass123'),  'customer'),
('Manager Sharma', 'manager@hotel.com',  '9123456780', MD5('admin123'), 'manager');

-- ============================================
-- SAMPLE DATA - Rooms
-- ============================================

INSERT INTO rooms (room_number, room_type, price, status, description) VALUES
('101', 'single', 2500.00, 'Available', 'Cozy single room with modern amenities'),
('102', 'single', 2500.00, 'Available', 'Cozy single room with modern amenities'),
('201', 'double', 4500.00, 'Available', 'Spacious double room with city view'),
('202', 'double', 4500.00, 'Booked',    'Spacious double room with city view'),
('301', 'suite',  9500.00, 'Available', 'Luxury suite with panoramic view and jacuzzi'),
('401', 'family', 6500.00, 'Available', 'Family room with two bedrooms and living area');

-- ============================================
-- SAMPLE DATA - Customers
-- ============================================

INSERT INTO customers (user_id, address) VALUES (1, 'Pune, Maharashtra');

-- ============================================
-- SAMPLE DATA - Bookings
-- ============================================

INSERT INTO bookings (customer_id, room_id, check_in, check_out, total_amount, status) VALUES
(1, 1, '2025-06-10', '2025-06-13', 7500.00, 'Confirmed'),
(1, 3, '2025-07-01', '2025-07-03', 9000.00, 'Confirmed');

-- ============================================
-- USEFUL QUERIES
-- ============================================

-- Get all bookings with customer and room details:
SELECT 
    b.booking_id,
    u.name AS customer_name,
    u.email,
    r.room_type,
    r.room_number,
    b.check_in,
    b.check_out,
    b.total_amount,
    b.status
FROM bookings b
JOIN customers c ON b.customer_id = c.customer_id
JOIN users u     ON c.user_id = u.user_id
JOIN rooms r     ON b.room_id = r.room_id;

-- Get all available rooms:
SELECT * FROM rooms WHERE status = 'Available';

-- Get total revenue (confirmed bookings only):
SELECT SUM(total_amount) AS total_revenue 
FROM bookings WHERE status = 'Confirmed';

-- Cancel a booking:
UPDATE bookings SET status = 'Cancelled' WHERE booking_id = 1;

-- Update room status:
UPDATE rooms SET status = 'Available' WHERE room_id = 1;
