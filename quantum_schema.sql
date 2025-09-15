-- CS340 Quantum Gate Simulator Database Schema
-- Drop existing tables if they exist (in reverse dependency order)
DROP TABLE IF EXISTS states;
DROP TABLE IF EXISTS results;
DROP TABLE IF EXISTS jobs;
DROP TABLE IF EXISTS circuit_gates;
DROP TABLE IF EXISTS gates;
DROP TABLE IF EXISTS circuits;

-- Create circuits table
CREATE TABLE circuits (
    circuit_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create gates table
CREATE TABLE gates (
    gate_id INT AUTO_INCREMENT PRIMARY KEY,
    symbol VARCHAR(10) NOT NULL UNIQUE,
    name VARCHAR(50) NOT NULL,
    description TEXT
);

-- Create circuit_gates table (M:N relationship)
CREATE TABLE circuit_gates (
    circuit_gate_id INT AUTO_INCREMENT PRIMARY KEY,
    circuit_id INT NOT NULL,
    gate_id INT NOT NULL,
    time_step INT NOT NULL,
    FOREIGN KEY (circuit_id) REFERENCES circuits(circuit_id) ON DELETE CASCADE,
    FOREIGN KEY (gate_id) REFERENCES gates(gate_id) ON DELETE CASCADE,
    UNIQUE KEY unique_circuit_step (circuit_id, time_step)
);

-- Create jobs table
CREATE TABLE jobs (
    job_id INT AUTO_INCREMENT PRIMARY KEY,
    circuit_id INT NOT NULL,
    shots INT NOT NULL DEFAULT 1000,
    run_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'running', 'completed', 'failed') DEFAULT 'pending',
    FOREIGN KEY (circuit_id) REFERENCES circuits(circuit_id) ON DELETE CASCADE
);

-- Create results table for classical measurement outcomes
CREATE TABLE results (
    result_id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    outcome CHAR(1) NOT NULL CHECK (outcome IN ('0', '1')),
    measurement_count INT NOT NULL DEFAULT 0,
    FOREIGN KEY (job_id) REFERENCES jobs(job_id) ON DELETE CASCADE,
    UNIQUE KEY unique_job_outcome (job_id, outcome)
);

-- Create states table to store quantum state vector amplitudes
CREATE TABLE states (
    state_id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    alpha DOUBLE NOT NULL COMMENT 'Amplitude for |0⟩ state',
    beta DOUBLE NOT NULL COMMENT 'Amplitude for |1⟩ state',
    normalized BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Check if |α|² + |β|² ≈ 1',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(job_id) ON DELETE CASCADE,
    UNIQUE KEY unique_job_state (job_id) COMMENT 'Each job has exactly one state vector'
);

-- Insert default gate types
INSERT INTO gates (symbol, name, description) VALUES
('I', 'Identity', 'Identity gate - does nothing to the qubit state'),
('X', 'Pauli-X', 'Bit flip gate - flips |0⟩ to |1⟩ and |1⟩ to |0⟩'),
('H', 'Hadamard', 'Creates superposition - transforms |0⟩ to (|0⟩+|1⟩)/√2'),
('Z', 'Pauli-Z', 'Phase flip gate - applies -1 phase to |1⟩ state');

-- Create stored procedures
DELIMITER //

-- Reset all tables procedure (required by CS340)
-- Now includes the states table for complete reset functionality
CREATE PROCEDURE sp_reset()
BEGIN
    SET FOREIGN_KEY_CHECKS = 0;
    
    -- Delete all data from tables in reverse dependency order
    DELETE FROM states;
    DELETE FROM results;
    DELETE FROM jobs;
    DELETE FROM circuit_gates;
    DELETE FROM circuits;
    
    -- Reset auto-increment counters
    ALTER TABLE circuits AUTO_INCREMENT = 1;
    ALTER TABLE jobs AUTO_INCREMENT = 1;
    ALTER TABLE circuit_gates AUTO_INCREMENT = 1;
    ALTER TABLE results AUTO_INCREMENT = 1;
    ALTER TABLE states AUTO_INCREMENT = 1;
    
    SET FOREIGN_KEY_CHECKS = 1;
    
    SELECT 'All tables reset successfully including states table' as message;
END //

-- Add gate to circuit procedure
CREATE PROCEDURE sp_add_gate_to_circuit(
    IN p_circuit_id INT,
    IN p_gate_id INT,
    IN p_time_step INT
)
BEGIN
    INSERT INTO circuit_gates (circuit_id, gate_id, time_step)
    VALUES (p_circuit_id, p_gate_id, p_time_step);
    SELECT 'Gate added to circuit successfully' as message;
END //

-- Create job procedure
CREATE PROCEDURE sp_create_job(
    IN p_circuit_id INT,
    IN p_shots INT
)
BEGIN
    INSERT INTO jobs (circuit_id, shots)
    VALUES (p_circuit_id, p_shots);
    SELECT LAST_INSERT_ID() as job_id, 'Job created successfully' as message;
END //

-- Get circuit gates in order procedure
CREATE PROCEDURE sp_get_circuit_gates(IN p_circuit_id INT)
BEGIN
    SELECT cg.time_step, g.symbol, g.name
    FROM circuit_gates cg
    JOIN gates g ON cg.gate_id = g.gate_id
    WHERE cg.circuit_id = p_circuit_id
    ORDER BY cg.time_step;
END //

-- Store quantum state vector procedure
-- Handles both INSERT and UPDATE operations with normalization checking
CREATE PROCEDURE sp_store_state_vector(
    IN p_job_id INT,
    IN p_alpha DOUBLE,
    IN p_beta DOUBLE
)
BEGIN
    DECLARE norm_squared DOUBLE;
    DECLARE is_normalized BOOLEAN DEFAULT TRUE;
    DECLARE tolerance DOUBLE DEFAULT 0.001; -- Tolerance for normalization check
    
    -- Validate inputs
    IF p_job_id IS NULL OR p_job_id <= 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid job_id provided';
    END IF;
    
    IF p_alpha IS NULL OR p_beta IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Alpha and beta cannot be NULL';
    END IF;
    
    -- Check if job exists
    IF NOT EXISTS (SELECT 1 FROM jobs WHERE job_id = p_job_id) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Job does not exist';
    END IF;
    
    -- Calculate normalization check: |α|² + |β|² should ≈ 1
    SET norm_squared = p_alpha * p_alpha + p_beta * p_beta;
    
    -- Check if normalized within tolerance (0.999 to 1.001 by default)
    IF norm_squared < (1.0 - tolerance) OR norm_squared > (1.0 + tolerance) THEN
        SET is_normalized = FALSE;
    END IF;
    
    -- Insert new row or update existing row using ON DUPLICATE KEY UPDATE
    INSERT INTO states (job_id, alpha, beta, normalized, created_at)
    VALUES (p_job_id, p_alpha, p_beta, is_normalized, CURRENT_TIMESTAMP)
    ON DUPLICATE KEY UPDATE 
        alpha = VALUES(alpha), 
        beta = VALUES(beta), 
        normalized = VALUES(normalized),
        created_at = CURRENT_TIMESTAMP;
        
    -- Return confirmation with normalization status
    SELECT 
        'State vector stored successfully' as message, 
        is_normalized as normalized,
        norm_squared as norm_value,
        p_job_id as job_id;
END //

-- Get stored state vector for a job
CREATE PROCEDURE sp_get_state_vector(IN p_job_id INT)
BEGIN
    SELECT 
        s.state_id,
        s.job_id,
        s.alpha,
        s.beta,
        s.normalized,
        s.created_at,
        (s.alpha * s.alpha + s.beta * s.beta) as norm_squared
    FROM states s
    WHERE s.job_id = p_job_id;
END //

DELIMITER ;

-- Sample data for testing
INSERT INTO circuits (name, description) VALUES
('Simple X Gate', 'Single X gate to flip qubit from |0⟩ to |1⟩'),
('Hadamard Test', 'Single H gate to create superposition'),
('X then H', 'X gate followed by Hadamard gate'),
('Identity Circuit', 'Empty circuit demonstrating |0⟩ state preservation');

INSERT INTO circuit_gates (circuit_id, gate_id, time_step) VALUES
(1, 2, 1), -- Circuit 1: X gate at step 1 (should result in |1⟩ state: α=0, β=1)
(2, 3, 1), -- Circuit 2: H gate at step 1 (should result in superposition: α≈0.707, β≈0.707)
(3, 2, 1), -- Circuit 3: X gate at step 1
(3, 3, 2), -- Circuit 3: H gate at step 2 (should result in: α≈0.707, β≈-0.707)
(4, 1, 1); -- Circuit 4: I gate at step 1 (should preserve |0⟩: α=1, β=0)

-- Verification queries (uncomment to test after import)
-- SELECT 'Database schema created successfully' as status;
-- SELECT 'Tables created:' as info, COUNT(*) as table_count FROM information_schema.tables WHERE table_schema = DATABASE();
-- SELECT 'Sample circuits loaded:' as info, COUNT(*) as circuit_count FROM circuits;
-- SELECT 'Sample gates available:' as info, COUNT(*) as gate_count FROM gates;
-- SELECT 'Circuit-gate relationships:' as info, COUNT(*) as relationship_count FROM circuit_gates;