<?php
/**
 * CS340 Quantum Gate Simulator - Jobs Management
 * Submit and manage simulation jobs
 */
require_once 'db_config.php';

$message = '';
$error = '';
$selected_circuit_id = isset($_GET['circuit_id']) ? intval($_GET['circuit_id']) : null;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'submit_job':
                    $circuit_id = intval($_POST['circuit_id']);
                    $shots = intval($_POST['shots']);
                    
                    if ($circuit_id <= 0) {
                        throw new Exception("Please select a valid circuit");
                    }
                    
                    if ($shots < 1 || $shots > 100000) {
                        throw new Exception("Shots must be between 1 and 100,000");
                    }
                    
                    // Check if circuit has gates
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM circuit_gates WHERE circuit_id = ?");
                    $stmt->execute([$circuit_id]);
                    $gate_count = $stmt->fetchColumn();
                    
                    if ($gate_count == 0) {
                        throw new Exception("Cannot run simulation on empty circuit. Add gates first.");
                    }
                    
                    // Create job
                    $stmt = $pdo->prepare("INSERT INTO jobs (circuit_id, shots) VALUES (?, ?)");
                    $stmt->execute([$circuit_id, $shots]);
                    $job_id = $pdo->lastInsertId();
                    
                    // Run simulation immediately
                    $success = QuantumSimulator::runSimulation($pdo, $job_id);
                    
                    if ($success) {
                        $message = "Simulation completed successfully! Job ID: $job_id";
                    } else {
                        $message = "Job submitted but simulation failed. Check the admin panel for details.";
                    }
                    break;
                    
                case 'delete_job':
                    $job_id = intval($_POST['job_id']);
                    
                    $stmt = $pdo->prepare("DELETE FROM jobs WHERE job_id = ?");
                    $stmt->execute([$job_id]);
                    $message = "Job deleted successfully!";
                    break;
                    
                case 'rerun_job':
                    $job_id = intval($_POST['job_id']);
                    
                    // Delete existing results
                    $stmt = $pdo->prepare("DELETE FROM results WHERE job_id = ?");
                    $stmt->execute([$job_id]);
                    
                    // Reset job status
                    $stmt = $pdo->prepare("UPDATE jobs SET status = 'pending', run_date = NOW() WHERE job_id = ?");
                    $stmt->execute([$job_id]);
                    
                    // Run simulation
                    $success = QuantumSimulator::runSimulation($pdo, $job_id);
                    
                    if ($success) {
                        $message = "Simulation re-run successfully!";
                    } else {
                        $message = "Failed to re-run simulation. Check the admin panel for details.";
                    }
                    break;
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all circuits with gate counts
$stmt = $pdo->query("
    SELECT 
        c.circuit_id, c.name, c.description,
        COALESCE(gate_count.count, 0) as gate_count
    FROM circuits c
    LEFT JOIN (
        SELECT circuit_id, COUNT(*) as count 
        FROM circuit_gates 
        GROUP BY circuit_id
    ) gate_count ON c.circuit_id = gate_count.circuit_id
    ORDER BY c.name
");
$circuits = $stmt->fetchAll();

// Get all jobs with circuit and result information
$stmt = $pdo->query("
    SELECT 
        j.*,
        c.name as circuit_name,
        COALESCE(r.total_measurements, 0) as total_measurements
    FROM jobs j
    JOIN circuits c ON j.circuit_id = c.circuit_id
    LEFT JOIN (
        SELECT job_id, SUM(measurement_count) as total_measurements 
        FROM results 
        GROUP BY job_id
    ) r ON j.job_id = r.job_id
    ORDER BY j.job_id DESC
");
$jobs = $stmt->fetchAll();

// Get selected circuit info if specified
$selected_circuit = null;
if ($selected_circuit_id) {
    foreach ($circuits as $circuit) {
        if ($circuit['circuit_id'] == $selected_circuit_id) {
            $selected_circuit = $circuit;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Run Simulations - Quantum Gate Simulator</title>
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
        
        .main-content {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            margin-top: 20px;
        }
        
        .submission-form {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
            height: fit-content;
        }
        
        .jobs-list {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #2d3748;
            font-weight: 600;
        }
        
        .form-group select,
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e0;
            border-radius: 6px;
            font-size: 16px;
        }
        
        .form-group select:focus,
        .form-group input:focus {
            outline: none;
            border-color: #4299e1;
            box-shadow: 0 0 0 3px rgba(66, 153, 225, 0.1);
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
        }
        
        .btn:hover {
            background: #3182ce;
            transform: translateY(-1px);
        }
        
        .btn-success {
            background: #38a169;
        }
        
        .btn-success:hover {
            background: #2f855a;
        }
        
        .btn-danger {
            background: #e53e3e;
        }
        
        .btn-danger:hover {
            background: #c53030;
        }
        
        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
        }
        
        .circuit-info {
            background: #e6fffa;
            border-left: 4px solid #38b2ac;
            padding: 15px;
            margin: 15px 0;
            border-radius: 0 8px 8px 0;
        }
        
        .circuit-info h4 {
            color: #234e52;
            margin: 0 0 8px 0;
        }
        
        .circuit-info p {
            color: #234e52;
            margin: 0;
            font-size: 14px;
        }
        
        .shots-presets {
            display: flex;
            gap: 8px;
            margin-top: 8px;
        }
        
        .preset-btn {
            padding: 4px 8px;
            background: #e2e8f0;
            border: 1px solid #cbd5e0;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            color: #4a5568;
            transition: all 0.3s ease;
        }
        
        .preset-btn:hover {
            background: #cbd5e0;
        }
        
        .jobs-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .jobs-table th,
        .jobs-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .jobs-table th {
            background: #4a5568;
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1px;
        }
        
        .jobs-table tr:hover {
            background: #f7fafc;
        }
        
        .jobs-table td {
            vertical-align: top;
        }
        
        .job-id {
            font-weight: bold;
            color: #2d3748;
            font-size: 16px;
        }
        
        .circuit-name {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 4px;
        }
        
        .job-stats {
            color: #4a5568;
            font-size: 14px;
        }
        
        .status-badge {
            display: inline-block;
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
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #718096;
        }
        
        .empty-state h3 {
            color: #4a5568;
            margin-bottom: 15px;
        }
        
        .simulation-tips {
            background: #fff5f5;
            border: 1px solid #fed7d7;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
        }
        
        .simulation-tips h4 {
            color: #742a2a;
            margin-bottom: 10px;
            font-size: 14px;
        }
        
        .simulation-tips ul {
            color: #742a2a;
            font-size: 13px;
            line-height: 1.4;
            margin: 0;
            padding-left: 20px;
        }
        
        .simulation-tips li {
            margin-bottom: 5px;
        }
    </style>
    <script>
        function setShots(value) {
            document.getElementById('shots').value = value;
        }
        
        function updateCircuitInfo() {
            const select = document.getElementById('circuit_id');
            const selectedOption = select.options[select.selectedIndex];
            const infoDiv = document.getElementById('circuit-info');
            
            if (selectedOption.value) {
                const gates = selectedOption.dataset.gates || '0';
                const description = selectedOption.dataset.description || 'No description';
                
                infoDiv.innerHTML = `
                    <h4>${selectedOption.text}</h4>
                    <p>${description}</p>
                    <p><strong>Gates:</strong> ${gates}</p>
                `;
                infoDiv.style.display = 'block';
            } else {
                infoDiv.style.display = 'none';
            }
        }
    </script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 Run Simulations</h1>
            <a href="index.php" class="nav-link">← Back to Home</a>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="main-content">
            <!-- Submission Form -->
            <div class="submission-form">
                <h3>Submit New Simulation</h3>
                
                <form method="POST" action="">
                    <input type="hidden" name="action" value="submit_job">
                    
                    <div class="form-group">
                        <label for="circuit_id">Select Circuit</label>
                        <select id="circuit_id" name="circuit_id" onchange="updateCircuitInfo()" required>
                            <option value="">Choose a circuit...</option>
                            <?php foreach ($circuits as $circuit): ?>
                                <option value="<?= $circuit['circuit_id'] ?>" 
                                        data-gates="<?= $circuit['gate_count'] ?>"
                                        data-description="<?= htmlspecialchars($circuit['description'] ?: 'No description') ?>"
                                        <?= ($selected_circuit_id == $circuit['circuit_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($circuit['name']) ?> (<?= $circuit['gate_count'] ?> gates)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div id="circuit-info" class="circuit-info" style="<?= $selected_circuit ? 'display: block;' : 'display: none;' ?>">
                        <?php if ($selected_circuit): ?>
                            <h4><?= htmlspecialchars($selected_circuit['name']) ?></h4>
                            <p><?= htmlspecialchars($selected_circuit['description'] ?: 'No description') ?></p>
                            <p><strong>Gates:</strong> <?= $selected_circuit['gate_count'] ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="shots">Number of Shots (Measurements)</label>
                        <input type="number" id="shots" name="shots" min="1" max="100000" value="1000" required>
                        <div class="shots-presets">
                            <span class="preset-btn" onclick="setShots(100)">100</span>
                            <span class="preset-btn" onclick="setShots(1000)">1K</span>
                            <span class="preset-btn" onclick="setShots(5000)">5K</span>
                            <span class="preset-btn" onclick="setShots(10000)">10K</span>
                            <span class="preset-btn" onclick="setShots(50000)">50K</span>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success">🚀 Run Simulation</button>
                </form>
                
                <div class="simulation-tips">
                    <h4>💡 Simulation Tips</h4>
                    <ul>
                        <li>More shots = more accurate probability estimates</li>
                        <li>100-1000 shots: Quick testing</li>
                        <li>1000-10000 shots: Standard analysis</li>
                        <li>10000+ shots: High precision results</li>
                        <li>Circuits with only Identity gates always give |0⟩</li>
                        <li>Hadamard gates create 50/50 superposition</li>
                    </ul>
                </div>
            </div>
            
            <!-- Jobs List -->
            <div class="jobs-list">
                <h3>Simulation History (<?= count($jobs) ?> jobs)</h3>
                
                <?php if (empty($jobs)): ?>
                    <div class="empty-state">
                        <h3>No simulations run yet</h3>
                        <p>Submit your first quantum simulation using the form on the left!</p>
                    </div>
                <?php else: ?>
                    <table class="jobs-table">
                        <thead>
                            <tr>
                                <th>Job ID</th>
                                <th>Circuit</th>
                                <th>Parameters</th>
                                <th>Status</th>
                                <th>Run Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($jobs as $job): ?>
                                <tr>
                                    <td>
                                        <div class="job-id">#<?= $job['job_id'] ?></div>
                                    </td>
                                    <td>
                                        <div class="circuit-name"><?= htmlspecialchars($job['circuit_name']) ?></div>
                                        <div class="job-stats">Circuit ID: <?= $job['circuit_id'] ?></div>
                                    </td>
                                    <td>
                                        <div class="job-stats">
                                            <strong><?= number_format($job['shots']) ?></strong> shots<br>
                                            <?= number_format($job['total_measurements']) ?> measurements
                                        </div>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?= $job['status'] ?>">
                                            <?= htmlspecialchars($job['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= date('M j, Y', strtotime($job['run_date'])) ?><br>
                                        <small style="color: #718096;"><?= date('g:i A', strtotime($job['run_date'])) ?></small>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($job['status'] == 'completed'): ?>
                                                <a href="results.php?job_id=<?= $job['job_id'] ?>" class="btn btn-small">View Results</a>
                                                <form method="POST" action="" style="display: inline;">
                                                    <input type="hidden" name="action" value="rerun_job">
                                                    <input type="hidden" name="job_id" value="<?= $job['job_id'] ?>">
                                                    <button type="submit" class="btn btn-small" 
                                                            onclick="return confirm('Re-run this simulation?')">Re-run</button>
                                                </form>
                                            <?php elseif ($job['status'] == 'failed'): ?>
                                                <form method="POST" action="" style="display: inline;">
                                                    <input type="hidden" name="action" value="rerun_job">
                                                    <input type="hidden" name="job_id" value="<?= $job['job_id'] ?>">
                                                    <button type="submit" class="btn btn-small btn-success">Retry</button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <form method="POST" action="" style="display: inline;"
                                                  onsubmit="return confirm('Delete this job and all its results?')">
                                                <input type="hidden" name="action" value="delete_job">
                                                <input type="hidden" name="job_id" value="<?= $job['job_id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <a href="results.php" class="btn">→ View All Results</a>
                    <a href="circuit_gates.php" class="btn" style="margin-left: 10px;">→ Build More Circuits</a>
                </div>
                <div style="color: #718096; font-size: 14px;">
                    Run quantum simulations and analyze measurement outcomes
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Initialize circuit info on page load
        updateCircuitInfo();
    </script>
</body>
</html>