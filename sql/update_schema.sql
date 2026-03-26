-- Create prescriptions table
CREATE TABLE IF NOT EXISTS prescriptions (
    prescription_id SERIAL PRIMARY KEY,
    appointment_id INT NOT NULL,
    medication_name VARCHAR(255) NOT NULL,
    dosage VARCHAR(100),
    frequency VARCHAR(100),
    duration VARCHAR(100),
    instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(appointment_id) ON DELETE CASCADE
);

-- Create medical_records table
CREATE TABLE IF NOT EXISTS medical_records (
    record_id SERIAL PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    diagnosis TEXT NOT NULL,
    treatment TEXT,
    lab_results TEXT,
    notes TEXT,
    visit_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(doctor_id) ON DELETE CASCADE
);

-- Update admin and doctor passwords to 'password123' for testing
-- Hash: $2a$12$DZOZpY6M8v1t8I9q5y2jOeXbI3mGz1sR9K4fV8uLq8k0N1W2m3n4o (Full 60-char hash)
UPDATE users SET password = '$2a$12$DZOZpY6M8v1t8I9q5y2jOeXbI3mGz1sR9K4fV8uLq8k0N1W2m3n4o', is_active = TRUE WHERE email = 'admin@example.com';
UPDATE doctors SET password = '$2a$12$DZOZpY6M8v1t8I9q5y2jOeXbI3mGz1sR9K4fV8uLq8k0N1W2m3n4o', is_available = TRUE;

-- Ensure all patient users are also active
UPDATE users SET is_active = TRUE WHERE role = 'patient';
