-- AL-NASRI Safe Migration 002
-- Reconcile students table for 5-field public registration (Full Name, University, Department, Gender, Phone Number)
-- Preserves all existing tables and data.

ALTER TABLE students
    MODIFY COLUMN email VARCHAR(190) NULL DEFAULT NULL,
    MODIFY COLUMN account_status ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'active';
