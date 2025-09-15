<?php
/**
 * CS340 Quantum Gate Simulator - Database Configuration
 * Configure your database connection settings here
 */

// Database configuration - adjust for your ENGR account
$db_host = 'classmysql.engr.oregonstate.edu';
$db_name = 'cs340_youronid'; // Replace 'youronid' with your actual ONID
$db_username = 'cs340_youronid'; // Replace 'youronid' with your actual ONID  
$db_password = 'your_password'; // Replace with your actual password

// Create PDO connection
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", 
                   $db_username, $db_password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

/**
 * Quantum Gate Simulator Logic
 * Implements single-qubit quantum gates and measurement
 */
class QuantumSimulator {
    
    /**
     * Gate matrices for single-qubit operations
     */
    private static function getGateMatrix($symbol) {
        switch ($symbol) {
            case 'I':
                return [[1, 0], [0, 1]]; // Identity
            case 'X':
                return [[0, 1], [1, 0]]; // Pauli-X (bit flip)
            case 'H':
                $inv_sqrt2 = 1.0 / sqrt(2.0);
                return [[$inv_sqrt2, $inv_sqrt2], [$inv_sqrt2, -$inv_sqrt2]]; // Hadamard
            case 'Z':
                return [[1, 0], [0, -1]]; // Pauli-Z (phase flip)
            default:
                throw new Exception("Unknown gate symbol: $symbol");
        }
    }
    
    /**
     * Apply a gate matrix to a qubit state vector
     * @param array $state - 2-element complex state vector [amplitude_0, amplitude_1]
     * @param array $gate - 2x2 gate matrix
     * @return array - new state after applying gate
     */
    private static function applyGate($state, $gate) {
        $new_state = [
            $gate[0][0] * $state[0] + $gate[0][1] * $state[1],
            $gate[1][0] * $state[0] + $gate[1][1] * $state[1]
        ];
        return $new_state;
    }
    
    /**
     * Normalize a quantum state vector
     * @param array $state - quantum state vector
     * @return array - normalized state
     */
    private static function normalizeState($state) {
        $norm = sqrt($state[0] * $state[0] + $state[1] * $state[1]);
        if ($norm == 0) return $state;
        return [$state[0] / $norm, $state[1] / $norm];
    }
    
    /**
     * Measure a qubit state for specified number of shots
     * @param array $state - quantum state [amplitude_0, amplitude_1]
     * @param int $shots - number of measurements
     * @return array - histogram of results ['0' => count0, '1' => count1]
     */
    private static function measureQubit($state, $shots) {
        // Calculate probabilities from amplitudes
        $prob_0 = $state[0] * $state[0]; // |amplitude_0|^2
        $prob_1 = $state[1] * $state[1]; // |amplitude_1|^2
        
        $results = ['0' => 0, '1' => 0];
        
        for ($i = 0; $i < $shots; $i++) {
            $random = mt_rand() / mt_getrandmax();
            if ($random < $prob_0) {
                $results['0']++;
            } else {
                $results['1']++;
            }
        }
        
        return $results;
    }
    
    /**
     * Run quantum simulation for a job
     * @param PDO $pdo - database connection
     * @param int $job_id - job identifier
     * @return bool - success status
     */
    public static function runSimulation($pdo, $job_id) {
        try {
            // Get job details
            $stmt = $pdo->prepare("
                SELECT j.job_id, j.circuit_id, j.shots, c.name as circuit_name
                FROM jobs j 
                JOIN circuits c ON j.circuit_id = c.circuit_id 
                WHERE j.job_id = ?
            ");
            $stmt->execute([$job_id]);
            $job = $stmt->fetch();
            
            if (!$job) {
                throw new Exception("Job not found: $job_id");
            }
            
            // Update job status to running
            $stmt = $pdo->prepare("UPDATE jobs SET status = 'running' WHERE job_id = ?");
            $stmt->execute([$job_id]);
            
            // Get circuit gates in order
            $stmt = $pdo->prepare("
                SELECT g.symbol 
                FROM circuit_gates cg
                JOIN gates g ON cg.gate_id = g.gate_id
                WHERE cg.circuit_id = ?
                ORDER BY cg.time_step
            ");
            $stmt->execute([$job['circuit_id']]);
            $gates = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Initialize qubit state |0⟩
            $state = [1.0, 0.0]; // [amplitude_0, amplitude_1]
            
            // Apply gates sequentially
            foreach ($gates as $gate_symbol) {
                $gate_matrix = self::getGateMatrix($gate_symbol);
                $state = self::applyGate($state, $gate_matrix);
                $state = self::normalizeState($state);
            }
            
            // Perform measurements
            $measurements = self::measureQubit($state, $job['shots']);
            
            // Store results in database
            foreach ($measurements as $outcome => $count) {
                if ($count > 0) {
                    $stmt = $pdo->prepare("
                        INSERT INTO results (job_id, outcome, count) 
                        VALUES (?, ?, ?)
                        ON DUPLICATE KEY UPDATE count = VALUES(count)
                    ");
                    $stmt->execute([$job_id, $outcome, $count]);
                }
            }
            
            // Update job status to completed
            $stmt = $pdo->prepare("UPDATE jobs SET status = 'completed' WHERE job_id = ?");
            $stmt->execute([$job_id]);
            
            return true;
            
        } catch (Exception $e) {
            // Update job status to failed
            $stmt = $pdo->prepare("UPDATE jobs SET status = 'failed' WHERE job_id = ?");
            $stmt->execute([$job_id]);
            
            error_log("Simulation failed for job $job_id: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get theoretical probabilities for a circuit (for comparison)
     * @param PDO $pdo - database connection  
     * @param int $circuit_id - circuit identifier
     * @return array - theoretical probabilities
     */
    public static function getTheoreticalProbabilities($pdo, $circuit_id) {
        try {
            // Get circuit gates
            $stmt = $pdo->prepare("
                SELECT g.symbol 
                FROM circuit_gates cg
                JOIN gates g ON cg.gate_id = g.gate_id
                WHERE cg.circuit_id = ?
                ORDER BY cg.time_step
            ");
            $stmt->execute([$circuit_id]);
            $gates = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Calculate final state
            $state = [1.0, 0.0]; // Start in |0⟩
            
            foreach ($gates as $gate_symbol) {
                $gate_matrix = self::getGateMatrix($gate_symbol);
                $state = self::applyGate($state, $gate_matrix);
                $state = self::normalizeState($state);
            }
            
            return [
                '0' => $state[0] * $state[0],
                '1' => $state[1] * $state[1]
            ];
            
        } catch (Exception $e) {
            return ['0' => 0.5, '1' => 0.5]; // Default fallback
        }
    }
    
    /**
     * Get stored quantum state vector for a job using stored procedure
     * @param PDO $pdo - database connection
     * @param int $job_id - job identifier
     * @return array|null - state vector data or null if not found
     */
    public static function getStoredStateVector($pdo, $job_id) {
        try {
            // Use the stored procedure to get state vector
            $stmt = $pdo->prepare("CALL sp_get_state_vector(?)");
            $stmt->execute([$job_id]);
            $result = $stmt->fetch();
            
            if ($result && isset($result['alpha'], $result['beta'])) {
                return [
                    'state_id' => intval($result['state_id']),
                    'job_id' => intval($result['job_id']),
                    'alpha' => floatval($result['alpha']),
                    'beta' => floatval($result['beta']),
                    'normalized' => boolval($result['normalized']),
                    'created_at' => $result['created_at'],
                    'norm_squared' => floatval($result['norm_squared'])
                ];
            }
            
            return null;
            
        } catch (Exception $e) {
            error_log("Failed to get stored state vector for job $job_id: " . $e->getMessage());
            
            // Fallback to direct SELECT if stored procedure fails
            try {
                $stmt = $pdo->prepare("
                    SELECT state_id, job_id, alpha, beta, normalized, created_at,
                           (alpha * alpha + beta * beta) as norm_squared
                    FROM states 
                    WHERE job_id = ?
                ");
                $stmt->execute([$job_id]);
                $result = $stmt->fetch();
                
                if ($result) {
                    return [
                        'state_id' => intval($result['state_id']),
                        'job_id' => intval($result['job_id']),
                        'alpha' => floatval($result['alpha']),
                        'beta' => floatval($result['beta']),
                        'normalized' => boolval($result['normalized']),
                        'created_at' => $result['created_at'],
                        'norm_squared' => floatval($result['norm_squared'])
                    ];
                }
                
            } catch (Exception $fallback_error) {
                error_log("Fallback state retrieval also failed for job $job_id: " . $fallback_error->getMessage());
            }
            
            return null;
        }
    }
    
    /**
     * Format quantum state vector for display
     * @param float $alpha - amplitude for |0⟩
     * @param float $beta - amplitude for |1⟩
     * @return string - formatted quantum state
     */
    public static function formatQuantumState($alpha, $beta) {
        $alpha_str = number_format($alpha, 3);
        $beta_str = number_format($beta, 3);
        
        // Handle sign for beta
        if ($beta >= 0) {
            return "{$alpha_str}|0⟩ + {$beta_str}|1⟩";
        } else {
            return "{$alpha_str}|0⟩ - " . number_format(abs($beta), 3) . "|1⟩";
        }
    }
}
?>