// Get system statistics
$stats = [];
try {
    $tables = ['circuits', 'gates', 'circuit_gates', 'jobs', 'results', 'states'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $stats[$table]<?php
/**
 * CS340 Quantum Gate Simulator - Admin Panel
 * Database management and system utilities
 */
require_once 'db_config.php';

$message = '';
$error = '';

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'reset_tables':
                    if (isset($_POST['confirm_reset']) && $_POST['confirm_reset'] === 'yes') {
                        $stmt = $pdo->prepare("CALL sp_reset()");
                        $stmt->execute();
                        $message = "All tables have been reset successfully!";
                    } else {
                        throw new Exception("Reset confirmation required");
                    }
                    break;
                    
                case 'test_simulation':
                    // Create a test circuit and run simulation
                    $stmt = $pdo->prepare("INSERT INTO circuits (name, description) VALUES (?, ?)");
                    $stmt->execute(['Test Circuit', 'Admin test simulation']);
                    $circuit_id = $pdo->lastInsertId();
                    
                    // Add a Hadamard gate
                    $stmt = $pdo->prepare("INSERT INTO circuit_gates (circuit_id, gate_id, time_step) VALUES (?, 3, 1)");
                    $stmt->execute([$circuit_id]);
                    
                    // Create and run job
                    $stmt = $pdo->prepare("INSERT INTO jobs (circuit_id, shots) VALUES (?, 1000)");
                    $stmt->execute([$circuit_id]);
                    $job_id = $pdo->lastInsertId();
                    
                    $success = QuantumSimulator::runSimulation($pdo, $job_id);
                    
                    if ($success) {
                        $message = "Test simulation completed successfully! Circuit ID: $circuit_id, Job ID: $job_id";
                    } else {
                        $message = "Test simulation failed. Check error logs.";
                    }
                    break;
                    
                case 'clear_results':
                    $stmt = $pdo->prepare("DELETE FROM results");
                    $stmt->execute();
                    $message = "All simulation results cleared!";
                    break;
                    
                case 'clear_jobs':
                    $stmt = $pdo->prepare("DELETE FROM jobs");
                    $stmt->execute();
                    $message = "All jobs cleared!";
                    break;
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get system statistics
$stats = [];
try {
    $tables = ['circuits', 'gates', 'circuit_gates', 'jobs', 'results'];
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $stats[$table] = $stmt->fetchColumn();
    }
    
    // Get additional stats
    $stmt = $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'completed'");
    $stats['completed_jobs'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'failed'");
    $stats['failed_jobs'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(measurement_count), 0) FROM results");
    $stats['total_measurements'] = $stmt->fetchColumn();
    
    // Get database info
    $stmt = $pdo->query("SELECT DATABASE() as db_name");
    $db_info = $stmt->fetch();
    
    $stmt = $pdo->query("SELECT VERSION() as version");
    $version_info = $stmt->fetch();
    
} catch (Exception $e) {
    $stats = array_fill_keys(['circuits', 'gates', 'circuit_gates', 'jobs', 'results', 'completed_jobs', 'failed_jobs', 'total_measurements'], 0);
    $db_info = ['db_name' => 'Unknown'];
    $version_info = ['version' => 'Unknown'];
}

// Get recent activity
$recent_jobs = [];
try {
    $stmt = $pdo->query("
        SELECT j.job_id, j.status, j.run_date, c.name as circuit_name
        FROM jobs j
        JOIN circuits c ON j.circuit_id = c.circuit_id
        ORDER BY j.run_date DESC
        LIMIT 5
    ");
    $recent_jobs = $stmt->fetchAll();
} catch (Exception $e) {
    // Ignore errors for display purposes
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Quantum Gate Simulator</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 20px;
        }
        
        h1 {
            color: #2d3748;
            margin: 0;
        }
        
        .nav-link {
            color: #4299e1;
            text-decoration: none;
            padding: 8px 16px;
            border: 1px solid #4299e1;
            border-radius: 6px;
            transition: all 0.3s ease;
        }
        
        .nav-link:hover {
            background: #4299e1;
            color: white;
        }
        
        .alert {
            padding: 15px;
            margin: 20px 0;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .alert-success {
            background: #c6f6d5;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }
        
        .alert-error {
            background: #fed7d7;
            color: #742a2a;
            border: 1px solid #fc8181;
        }
        
        .admin-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .admin-section {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #3182ce;
            display: block;
        }
        
        .stat-label {
            color: #4a5568;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #4299e1;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 5px;
        }
        
        .btn:hover {
            background: #3182ce;
            transform: translateY(-1px);
        }
        
        .btn-danger {
            background: #e53e3e;
        }
        
        .btn-danger:hover {
            background: #c53030;
        }
        
        .btn-success {
            background: #38a169;
        }
        
        .btn-success:hover {
            background: #2f855a;
        }
        
        .btn-warning {
            background: #ed8936;
        }
        
        .btn-warning:hover {
            background: #dd6b20;
        }
        
        .system-info {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .system-info h4 {
            color: #2d3748;
            margin-bottom: 15px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            font-weight: 600;
            color: #4a5568;
        }
        
        .info-value {
            color: #2d3748;
            font-family: monospace;
        }
        
        .recent-activity {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .activity-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-info {
            flex: 1;
        }
        
        .activity-job {
            font-weight: 600;
            color: #2d3748;
        }
        
        .activity-circuit {
            color: #4a5568;
            font-size: 14px;
        }
        
        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-completed {
            background: #c6f6d5;
            color: #22543d;
        }
        
        .status-pending {
            background: #fefcbf;
            color: #744210;
        }
        
        .status-running {
            background: #bee3f8;
            color: #2b6cb0;
        }
        
        .status-failed {
            background: #fed7d7;
            color: #742a2a;
        }
        
        .danger-zone {
            background: #fff5f5;
            border: 2px solid #fed7d7;
            border-radius: 10px;
            padding: 25px;
            margin-top: 30px;
        }
        
        .danger-zone h3 {
            color: #742a2a;
            margin-bottom: 15px;
        }
        
        .danger-zone p {
            color: #742a2a;
            margin-bottom: 20px;
        }
        
        .confirm-checkbox {
            margin: 15px 0;
        }
        
        .confirm-checkbox input {
            margin-right: 8px;
        }
        
        .confirm-checkbox label {
            color: #742a2a;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Database Admin Panel</h1>
            <a href="index.php" class="nav-link">Back to Home</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <!-- System Statistics -->
        <div class="admin-section">
            <h3>System Statistics</h3>
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-number"><?= $stats['circuits'] ?></span>
                    <span class="stat-label">Circuits</span>
                </div>
                
                <div class="stat-card">
                    <span class="stat-number"><?= $stats['gates'] ?></span>
                    <span class="stat-label">Gate Types</span>
                </div>
                
                <div class="stat-card">
                    <span class="stat-number"><?= $stats['circuit_gates'] ?></span>
                    <span class="stat-label">Circuit-Gate Links</span>
                </div>
                
                <div class="stat-card">
                    <span class="stat-number"><?= $stats['jobs'] ?></span>
                    <span class="stat-label">Total Jobs</span>
                </div>
                
                <div class="stat-card">
                    <span class="stat-number"><?= $stats['completed_jobs'] ?></span>
                    <span class="stat-label">Completed Jobs</span>
                </div>
                
                <div class="stat-card">
                    <span class="stat-number"><?= $stats['failed_jobs'] ?></span>
                    <span class="stat-label">Failed Jobs</span>
                </div>
                
                <div class="stat-card">
                    <span class="stat-number"><?= $stats['results'] ?></span>
                    <span class="stat-label">Result Records</span>
                </div>
                
                <div class="stat-card">
                    <span class="stat-number"><?= number_format($stats['total_measurements']) ?></span>
                    <span class="stat-label">Total Measurements</span>
                </div>
            </div>
        </div>
        
        <div class="admin-grid">
            <!-- System Information -->
            <div class="admin-section">
                <h3>System Information</h3>
                
                <div class="system-info">
                    <h4>Database Details</h4>
                    <div class="info-row">
                        <span class="info-label">Database Name:</span>
                        <span class="info-value"><?= htmlspecialchars($db_info['db_name']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">MySQL Version:</span>
                        <span class="info-value"><?= htmlspecialchars($version_info['version']) ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">PHP Version:</span>
                        <span class="info-value"><?= phpversion() ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Server Time:</span>
                        <span class="info-value"><?= date('Y-m-d H:i:s T') ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="admin-section">
                <h3>Recent Activity</h3>
                
                <div class="recent-activity">
                    <?php if (empty($recent_jobs)): ?>
                        <p style="text-align: center; color: #718096; padding: 20px;">No recent job activity</p>
                    <?php else: ?>
                        <?php foreach ($recent_jobs as $job): ?>
                            <div class="activity-item">
                                <div class="activity-info">
                                    <div class="activity-job">Job #<?= $job['job_id'] ?></div>
                                    <div class="activity-circuit"><?= htmlspecialchars($job['circuit_name']) ?></div>
                                    <div style="font-size: 12px; color: #718096;">
                                        <?= date('M j, Y g:i A', strtotime($job['run_date'])) ?>
                                    </div>
                                </div>
                                <span class="status-badge status-<?= $job['status'] ?>">
                                    <?= htmlspecialchars($job['status']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Admin Actions -->
        <div class="admin-section">
            <h3>Admin Actions</h3>
            
            <form method="POST" action="" style="display: inline;">
                <input type="hidden" name="action" value="test_simulation">
                <button type="submit" class="btn btn-success">Run Test Simulation</button>
            </form>
            
            <form method="POST" action="" style="display: inline;"
                  onsubmit="return confirm('Clear all simulation results? This cannot be undone.')">
                <input type="hidden" name="action" value="clear_results">
                <button type="submit" class="btn btn-warning">Clear Results</button>
            </form>
            
            <form method="POST" action="" style="display: inline;"
                  onsubmit="return confirm('Clear all jobs? This will also clear results.')">
                <input type="hidden" name="action" value="clear_jobs">
                <button type="submit" class="btn btn-warning">Clear Jobs</button>
            </form>
            
            <form method="POST" action="" style="display: inline;"
                  onsubmit="return confirm('Clear all quantum state vectors? This cannot be undone.')">
                <input type="hidden" name="action" value="clear_states">
                <button type="submit" class="btn btn-warning">Clear States</button>
            </form>
            
            <form method="POST" action="" style="display: inline;">
                <input type="hidden" name="action" value="verify_states_integrity">
                <button type="submit" class="btn" style="background: #805ad5;">Verify States Integrity</button>
            </form>
        </div>
        
        <!-- Danger Zone -->
        <div class="danger-zone">
            <h3>Danger Zone</h3>
            <p><strong>WARNING:</strong> The following action will permanently delete ALL data from all tables. This action cannot be undone!</p>
            
            <form method="POST" action="" onsubmit="return confirm('Are you absolutely sure? This will delete ALL data!')">
                <input type="hidden" name="action" value="reset_tables">
                
                <div class="confirm-checkbox">
                    <input type="checkbox" id="confirm_reset" name="confirm_reset" value="yes" required>
                    <label for="confirm_reset">I understand this will delete all data permanently</label>
                </div>
                
                <button type="submit" class="btn btn-danger">Reset All Tables</button>
            </form>
        </div>
        
        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <a href="circuits.php" class="nav-link">Manage Circuits</a>
                    <a href="jobs.php" class="nav-link" style="margin-left: 10px;">View Jobs</a>
                    <a href="results.php" class="nav-link" style="margin-left: 10px;">View Results</a>
                </div>
                <div style="color: #718096; font-size: 14px;">
                    Database administration and system management
                </div>
            </div>
        </div>
    </div>
</body>
</html>