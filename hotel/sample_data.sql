-- sample_data.sql - Sample data for testing

USE hotel_management;

-- Insert admin user (password: admin123)
INSERT INTO User (user, pass, role) VALUES
('admin', '0192023a7bbd73250516f069df18b500', 'admin');

-- Insert normal users (password: user123)
INSERT INTO User (user, pass, role) VALUES
('user1', 'c8837b23ff8aaa8a2dde915473ce0991', 'user'),
('user2', 'c8837b23ff8aaa8a2dde915473ce0991', 'user');

-- Insert front desk user (password: frontdesk123)
INSERT INTO User (user, pass, role) VALUES 
('Mountain Lodge', 'ba0775851d6293000de55eddf9f876d1', 'frontdesk');
-- Insert hotels
INSERT INTO Hotel (name, address, phone) VALUES
('Grand Hotel', '123 Main St, City A', '123-456-7890'),
('Seaside Resort', '456 Beach Rd, City B', '987-654-3210'),
('Mountain Lodge', '789 Hill St, City C', '555-123-4567');

-- Insert rooms
INSERT INTO Room (room_no, hotel_id, type, price, is_available) VALUES
('101', 1, 'Single', 100.00, 1),
('102', 1, 'Double', 150.00, 1),
('201', 1, 'Suite', 250.00, 1),
('101', 2, 'Single', 120.00, 1),
('102', 2, 'Double', 180.00, 1),
('101', 3, 'Single', 90.00, 1),
('102', 3, 'Double', 130.00, 1),
('201', 3, 'Suite', 200.00, 1);

-- Insert bookings
INSERT INTO Booking (user_id, room_id, check_in_date, check_out_date, total_price, status) VALUES
(2, 1, '2024-01-15', '2024-01-17', 200.00, 'completed'),
(3, 4, '2024-01-20', '2024-01-22', 240.00, 'confirmed');

-- Insert payments
INSERT INTO Payment (booking_id, amount, method) VALUES
(1, 200.00, 'Credit Card'),
(2, 240.00, 'PayPal');

-- Insert reviews
INSERT INTO Review (user_id, hotel_id, rating, comment) VALUES
(2, 1, 4, 'Great stay, clean rooms!'),
(3, 2, 5, 'Amazing beach view, highly recommended.'); 


