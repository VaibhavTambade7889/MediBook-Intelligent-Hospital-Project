-- Create database
CREATE DATABASE "doctor_appointment_db_.net";

-- Connect to database
\c "doctor_appointment_db_.net";

-- Create users table
CREATE TABLE users (
    user_id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    profile_image VARCHAR(255) DEFAULT 'default-avatar.png',
    role VARCHAR(20) DEFAULT 'patient',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create doctors table
CREATE TABLE doctors (
    doctor_id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    specialization VARCHAR(100) NOT NULL,
    qualification TEXT,
    experience_years INT,
    consultation_fee DECIMAL(10,2),
    phone VARCHAR(20),
    address TEXT,
    bio TEXT,
    profile_image VARCHAR(255) DEFAULT 'default-doctor.png',
    is_available BOOLEAN DEFAULT TRUE,
    rating DECIMAL(3,2) DEFAULT 0,
    total_reviews INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create appointments table
CREATE TABLE appointments (
    appointment_id SERIAL PRIMARY KEY,
    appointment_number VARCHAR(20) UNIQUE NOT NULL,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    duration_minutes INT DEFAULT 30,
    status VARCHAR(50) DEFAULT 'pending',
    symptoms TEXT,
    notes TEXT,
    prescription TEXT,
    payment_status VARCHAR(20) DEFAULT 'pending',
    payment_amount DECIMAL(10,2),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id) ON DELETE CASCADE
);

-- Create doctor_schedule table
CREATE TABLE doctor_schedule (
    schedule_id SERIAL PRIMARY KEY,
    doctor_id INT NOT NULL,
    day_of_week INT NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    break_start TIME,
    break_end TIME,
    is_available BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id) ON DELETE CASCADE
);

-- Create reviews table
CREATE TABLE reviews (
    review_id SERIAL PRIMARY KEY,
    appointment_id INT UNIQUE NOT NULL,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id) ON DELETE CASCADE
);

-- Create notifications table
CREATE TABLE notifications (
    notification_id SERIAL PRIMARY KEY,
    user_id INT,
    doctor_id INT,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id) ON DELETE CASCADE
);

-- Indexes
CREATE INDEX idx_appointments_date ON appointments(appointment_date);
CREATE INDEX idx_appointments_patient ON appointments(patient_id);
CREATE INDEX idx_appointments_doctor ON appointments(doctor_id);
CREATE INDEX idx_appointments_status ON appointments(status);
CREATE INDEX idx_doctors_specialization ON doctors(specialization);
CREATE INDEX idx_doctors_availability ON doctors(is_available);

-- Insert sample data with hashed passwords (password: password123)
INSERT INTO users (full_name, email, password, phone, role) VALUES 
('Admin User', 'admin@example.com', '$2y$10$wE3/qX22l0pA0c3K/g192eG.m1e3U7F5oG/A7E.L8t1t8Qk3tVv5G', '+1234567890', 'admin'),
('John Doe', 'john@example.com', '$2y$10$wE3/qX22l0pA0c3K/g192eG.m1e3U7F5oG/A7E.L8t1t8Qk3tVv5G', '+1234567891', 'patient'),
('Jane Smith', 'jane@example.com', '$2y$10$wE3/qX22l0pA0c3K/g192eG.m1e3U7F5oG/A7E.L8t1t8Qk3tVv5G', '+1234567892', 'patient');

INSERT INTO doctors (full_name, email, password, specialization, qualification, experience_years, consultation_fee, phone, bio, rating) VALUES 
('Dr. Sarah Johnson', 'sarah.johnson@example.com', '$2y$10$wE3/qX22l0pA0c3K/g192eG.m1e3U7F5oG/A7E.L8t1t8Qk3tVv5G', 'Cardiologist', 'MD, FACC', 15, 150.00, '+1234567893', 'Experienced cardiologist specializing in preventive cardiology and heart disease management.', 4.8),
('Dr. Michael Chen', 'michael.chen@example.com', '$2y$10$wE3/qX22l0pA0c3K/g192eG.m1e3U7F5oG/A7E.L8t1t8Qk3tVv5G', 'Neurologist', 'MD, PhD', 12, 200.00, '+1234567894', 'Board-certified neurologist with expertise in headache disorders.', 4.9),
('Dr. Emily Rodriguez', 'emily.rodriguez@example.com', '$2y$10$wE3/qX22l0pA0c3K/g192eG.m1e3U7F5oG/A7E.L8t1t8Qk3tVv5G', 'Pediatrician', 'MD, FAAP', 10, 120.00, '+1234567895', 'Compassionate pediatrician dedicated to children''s health.', 4.7);

INSERT INTO doctor_schedule (doctor_id, day_of_week, start_time, end_time, break_start, break_end) VALUES 
(1, 1, '09:00:00', '17:00:00', '12:00:00', '13:00:00'),
(1, 2, '09:00:00', '17:00:00', '12:00:00', '13:00:00'),
(1, 3, '09:00:00', '17:00:00', '12:00:00', '13:00:00'),
(1, 4, '09:00:00', '17:00:00', '12:00:00', '13:00:00'),
(1, 5, '09:00:00', '17:00:00', '12:00:00', '13:00:00'),
(2, 1, '10:00:00', '18:00:00', '13:00:00', '14:00:00'),
(2, 2, '10:00:00', '18:00:00', '13:00:00', '14:00:00'),
(2, 3, '10:00:00', '18:00:00', '13:00:00', '14:00:00'),
(2, 4, '10:00:00', '18:00:00', '13:00:00', '14:00:00'),
(3, 1, '08:00:00', '16:00:00', '12:00:00', '13:00:00'),
(3, 2, '08:00:00', '16:00:00', '12:00:00', '13:00:00'),
(3, 4, '08:00:00', '16:00:00', '12:00:00', '13:00:00'),
(3, 5, '08:00:00', '16:00:00', '12:00:00', '13:00:00');