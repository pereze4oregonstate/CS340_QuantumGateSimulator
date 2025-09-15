<?php
/**
 * CS340 Quantum Gate Simulator - Results Analysis
 * Display and analyze simulation results
 */
require_once 'db_config.php';

$selected_job_id = isset($_GET['job_id']) ? intval($_GET['job_id']) : null;

// Get all completed jobs with basic info
$stmt = $pdo->query("
    SELECT 
        j.job_id, j.shots, j.run_date,
        c.circuit_id, c.name as circuit_name,
        COALESCE(r.total_measurements, 0) as total_measurements
    FROM jobs j
    JOIN circuits c ON j.circuit_id = c.circuit_id
    LEFT JOIN (
        SELECT job_id, SUM(count) as total_measurements 
        FROM results 
        GROUP BY job_id
    ) r ON j.job_id = r.job_id
    WHERE j.status = 'completed'
    ORDER BY j.job_id DESC
");
$completed_jobs = $stmt->fetchAll();

// Get detailed results for selected job
$job_details = null;
$job_results = [];
$theoretical_probs = [];
$circuit_gates = [];

if ($selected_job_id) {
    // Get job details
    $stmt = $pdo->prepare("
        SELECT 
            j.*, c.name as circuit_name, c.description as circuit_description
        FROM jobs j
        JOIN circuits c ON j.circuit_id = c.circuit_id
        WHERE j.job_id = ? AND j.status = 'completed'
    ");
    $stmt->execute([$selected_job_id]);
    $job_details = $stmt->fetch();
    
    if ($job_details) {
        // Get measurement results
        $stmt = $pdo->prepare("
            SELECT outcome, count 
            FROM results 
            WHERE job_id = ? 
            ORDER BY outcome
        ");
        $stmt->execute([$selected_job_id]);
        $job_results = $stmt->fetchAll();
        
        // Get theoretical probabilities
        $theoretical_probs = QuantumSimulator::getTheoreticalProbabilities($pdo, $job_details['circuit_id']);
        
        // Get circuit gates for display
        $stmt = $pdo->prepare("
            SELECT cg.time_step, g.symbol, g.name
            FROM circuit_gates cg
            JOIN gates g ON cg.gate_id = g.gate_id
            WHERE cg.circuit_id = ?
            ORDER BY cg.time_step
        ");
        $stmt->execute([$job_details['circuit_id']]);
        $circuit_gates = $stmt->fetchAll();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Results Analysis - Quantum Gate Simulator</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 1400px;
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
        
        .main-content {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            margin-top: 20px;
        }
        
        .sidebar {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
            height: fit-content;
        }
        
        .results-display {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
        }
        
        .job-selector {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .job-item {
            padding: 15px;
            margin: 10px 0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
        }
        
        .job-item:hover {
            background: #edf2f7;
            border-color: #4299e1;
        }
        
        .job-item.selected {
            background: #e6fffa;
            border-color: #38b2ac;
        }
        
        .job-item h4 {
            margin: 0 0 8px 0;
            color: #2d3748;
        }
        
        .job-item p {
            margin: 0;
            color: #4a5568;
            font-size: 14px;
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
        
        .results-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .histogram-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .histogram {
            margin-top: 20px;
        }
        
        .histogram-bar {
            display: flex;
            align-items: center;
            margin: 15px 0;
        }
        
        .histogram-label {
            width: 60px;
            font-weight: bold;
            color: #2d3748;
            font-family: monospace;
            font-size: 16px;
        }
        
        .histogram-visual {
            flex: 1;
            margin: 0 15px;
            height: 30px;
            background: #e2e8f0;
            border-radius: 4px;
            position: relative;
            overflow: hidden;
        }
        
        .histogram-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.8s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }
        
        .fill-0 {
            background: linear-gradient(90deg, #4299e1 0%, #3182ce 100%);
        }
        
        .fill-1 {
            background: linear-gradient(90deg, #38a169 0%, #2f855a 100%);
        }
        
        .histogram-count {
            width: 80px;
            text-align: right;
            color: #4a5568;
            font-weight: 600;
        }
        
        .comparison-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .comparison-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .comparison-table th,
        .comparison-table td {
            padding: 12px;
            text-align: center;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .comparison-table th {
            background: #f7fafc;
            color: #2d3748;
            font-weight: 600;
        }
        
        .job-info-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin-top: 15px;
        }
        
        .info-item {
            text-align: center;
            padding: 15px;
            background: #f7fafc;
            border-radius: 8px;
        }
        
        .info-value {
            font-size: 1.5em;
            font-weight: bold;
            color: #2d3748;
            display: block;
        }
        
        .info-label {
            color: #4a5568;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .circuit-visualization {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .circuit-wire {
            height: 2px;
            background: #2d3748;
            position: relative;
            margin: 40px 0;
        }
        
        .circuit-wire::before {
            content: '|0⟩';
            position: absolute;
            left: -30px;
            top: -12px;
            font-weight: bold;
            color: #2d3748;
            font-size: 14px;
        }
        
        .circuit-gate {
            position: absolute;
            width: 40px;
            height: 40px;
            background: white;
            border: 2px solid #4299e1;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #2d3748;
            font-size: 14px;
            top: -20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .circuit-steps {
            margin-top: 20px;
        }
        
        .step-item {
            display: inline-block;
            margin: 5px 10px 5px 0;
            padding: 8px 12px;
            background: #e6fffa;
            border-radius: 6px;
            font-size: 14px;
            color: #234e52;
        }
        
        .accuracy-indicator {
            margin-top: 15px;
            padding: 15px;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .accuracy-high {
            background: #c6f6d5;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }
        
        .accuracy-medium {
            background: #fefcbf;
            color: #744210;
            border: 1px solid #f6e05e;
        }
        
        .accuracy-low {
            background: #fed7d7;
            color: #742a2a;
            border: 1px solid #fc8181;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Results Analysis</h1>
            <a href="index.php" class="nav-link">Back to Home</a>
        </div>
        
        <div class="main-content">
            <!-- Sidebar with Job Selection -->
            <div class="sidebar">
                <div class="job-selector">
                    <h3>Select Simulation</h3>
                    
                    <?php if (empty($completed_jobs)): ?>
                        <div style="text-align: center; color: #718096; padding: 20px;">
                            <p>No completed simulations yet.</p>
                            <a href="jobs.php" class="nav-link">Run Simulations</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($completed_jobs as $job): ?>
                            <div class="job-item <?= ($selected_job_id == $job['job_id']) ? 'selected' : '' ?>"
                                 onclick="window.location.href='results.php?job_id=<?= $job['job_id'] ?>'">
                                <h4>Job #<?= $job['job_id'] ?></h4>
                                <p><?= htmlspecialchars($job['circuit_name']) ?></p>
                                <p><?= number_format($job['shots']) ?> shots | <?= number_format($job['total_measurements']) ?> measurements</p>
                                <p style="font-size: 12px; color: #718096;">
                                    <?= date('M j, Y g:i A', strtotime($job['run_date'])) ?>
                                </p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Main Results Display -->
            <div class="results-display">
                <?php if (!$job_details): ?>
                    <div class="empty-state">
                        <h3>No Simulation Selected</h3>
                        <p>Choose a completed simulation from the sidebar to view detailed results and analysis.</p>
                        <?php if (empty($completed_jobs)): ?>
                            <a href="jobs.php" class="nav-link" style="margin-top: 15px; display: inline-block;">Run Your First Simulation</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- Job Information -->
                    <div class="job-info-section">
                        <h3>Job #<?= $job_details['job_id'] ?>: <?= htmlspecialchars($job_details['circuit_name']) ?></h3>
                        <?php if ($job_details['circuit_description']): ?>
                            <p style="color: #4a5568; margin: 10px 0;"><?= htmlspecialchars($job_details['circuit_description']) ?></p>
                        <?php endif; ?>
                        
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-value"><?= number_format($job_details['shots']) ?></span>
                                <span class="info-label">Shots Requested</span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-value"><?= array_sum(array_column($job_results, 'count')) ?></span>
                                <span class="info-label">Total Measurements</span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-value"><?= count($circuit_gates) ?></span>
                                <span class="info-label">Gates in Circuit</span>
                            </div>
                            
                            <div class="info-item">
                                <span class="info-value"><?= date('M j, Y', strtotime($job_details['run_date'])) ?></span>
                                <span class="info-label">Run Date</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Circuit Visualization -->
                    <div class="circuit-visualization">
                        <h3>Circuit Diagram</h3>
                        
                        <?php if (empty($circuit_gates)): ?>
                            <p style="text-align: center; color: #718096; padding: 20px;">Empty circuit (Identity operation)</p>
                        <?php else: ?>
                            <div class="circuit-wire">
                                <?php foreach ($circuit_gates as $index => $gate): ?>
                                    <div class="circuit-gate" style="left: <?= 60 + ($index * 60) ?>px;"
                                         title="Step <?= $gate['time_step'] ?>: <?= htmlspecialchars($gate['name']) ?>">
                                        <?= htmlspecialchars($gate['symbol']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <div class="circuit-steps">
                                <strong>Gate Sequence:</strong>
                                <?php foreach ($circuit_gates as $gate): ?>
                                    <span class="step-item">
                                        <?= $gate['time_step'] ?>: <?= htmlspecialchars($gate['symbol']) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Results Grid -->
                    <div class="results-grid">
                        <!-- Measurement Histogram -->
                        <div class="histogram-section">
                            <h3>Measurement Results</h3>
                            
                            <div class="histogram">
                                <?php
                                $total_measurements = array_sum(array_column($job_results, 'measurement_count'));
                                $max_count = max(array_column($job_results, 'measurement_count'));
                                
                                // Ensure we show both outcomes
                                $outcomes = ['0' => 0, '1' => 0];
                                foreach ($job_results as $result) {
                                    $outcomes[$result['outcome']] = $result['measurement_count'];
                                }
                                
                                foreach ($outcomes as $outcome => $count):
                                    $percentage = $total_measurements > 0 ? ($count / $total_measurements) * 100 : 0;
                                    $width = $max_count > 0 ? ($count / $max_count) * 100 : 0;
                                ?>
                                    <div class="histogram-bar">
                                        <div class="histogram-label">|<?= $outcome ?>&rangle;</div>
                                        <div class="histogram-visual">
                                            <div class="histogram-fill fill-<?= $outcome ?>" style="width: <?= $width ?>%">
                                                <?php if ($percentage > 15): ?>
                                                    <?= number_format($percentage, 1) ?>%
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="histogram-count"><?= number_format($count) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <?php
                            // Determine accuracy based on number of shots
                            $accuracy_class = 'accuracy-low';
                            $accuracy_text = 'Low accuracy - consider more shots for better estimates';
                            
                            if ($job_details['shots'] >= 10000) {
                                $accuracy_class = 'accuracy-high';
                                $accuracy_text = 'High accuracy - results should closely match theoretical probabilities';
                            } elseif ($job_details['shots'] >= 1000) {
                                $accuracy_class = 'accuracy-medium';
                                $accuracy_text = 'Medium accuracy - reasonable probability estimates';
                            }
                            ?>
                            
                            <div class="accuracy-indicator <?= $accuracy_class ?>">
                                <strong>Accuracy Assessment:</strong> <?= $accuracy_text ?>
                            </div>
                        </div>
                        
                        <!-- Theory vs Experimental Comparison -->
                        <div class="comparison-section">
                            <h3>Quantum vs Classical Analysis</h3>
                            
                            <table class="comparison-table">
                                <thead>
                                    <tr>
                                        <th>Outcome</th>
                                        <th>Theoretical P</th>
                                        <th>Experimental P</th>
                                        <th>Difference</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (['0', '1'] as $outcome): ?>
                                        <?php
                                        $theoretical = $theoretical_probs[$outcome] * 100;
                                        $experimental = $total_measurements > 0 ? 
                                            ($outcomes[$outcome] / $total_measurements) * 100 : 0;
                                        $difference = abs($theoretical - $experimental);
                                        ?>
                                        <tr>
                                            <td><strong>|<?= $outcome ?>&rangle;</strong></td>
                                            <td><?= number_format($theoretical, 1) ?>%</td>
                                            <td><?= number_format($experimental, 1) ?>%</td>
                                            <td style="color: <?= $difference > 5 ? '#e53e3e' : '#38a169' ?>">
                                                ±<?= number_format($difference, 1) ?>%
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <?php if ($stored_state): ?>
                                <div style="background: #f0fff4; border: 1px solid #9ae6b4; border-radius: 8px; padding: 15px; margin-top: 15px;">
                                    <h4 style="color: #22543d; margin-bottom: 10px;">Quantum State Vector Verification</h4>
                                    <div style="font-size: 14px; color: #22543d;">
                                        <strong>Stored amplitudes:</strong> α = <?= number_format($stored_state['alpha'], 3) ?>, β = <?= number_format($stored_state['beta'], 3) ?><br>
                                        <strong>Theoretical probabilities from |ψ⟩:</strong> 
                                        P(|0⟩) = |α|² = <?= number_format($stored_state['alpha'] * $stored_state['alpha'], 3) ?>, 
                                        P(|1⟩) = |β|² = <?= number_format($stored_state['beta'] * $stored_state['beta'], 3) ?><br>
                                        <strong>Normalization status:</strong> <?= $stored_state['normalized'] ? 'Properly normalized ✓' : 'WARNING: Not normalized ✗' ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div style="background: #fed7d7; border: 1px solid #fc8181; border-radius: 8px; padding: 15px; margin-top: 15px;">
                                    <h4 style="color: #742a2a; margin-bottom: 10px;">Missing Quantum State Data</h4>
                                    <div style="font-size: 14px; color: #742a2a;">
                                        <strong>Warning:</strong> No quantum state vector found for this job. 
                                        Theoretical probabilities are calculated on-demand and may not reflect the actual stored state.
                                        Consider re-running this simulation to store the quantum state properly.
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div style="margin-top: 15px; font-size: 14px; color: #4a5568;">
                                <strong>Analysis Note:</strong> The quantum state vector |ψ⟩ = α|0⟩ + β|1⟩ represents superposition before measurement. 
                                The histogram shows classical outcomes after quantum measurement collapses the superposition.
                                <?php if ($stored_state): ?>
                                    Expected deviations from theoretical probabilities are normal due to quantum measurement randomness.
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php if ($job_details): ?>
            <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <a href="jobs.php?circuit_id=<?= $job_details['circuit_id'] ?>" class="nav-link">Run Again</a>
                        <a href="jobs.php" class="nav-link" style="margin-left: 10px;">All Simulations</a>
                        <a href="circuit_gates.php?circuit_id=<?= $job_details['circuit_id'] ?>" class="nav-link" style="margin-left: 10px;">Edit Circuit</a>
                    </div>
                    <div style="color: #718096; font-size: 14px;">
                        Quantum measurement results with theoretical comparison
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>