<?php
/**
 * CS340 Quantum Gate Simulator - Main Navigation
 * Author: [Your Name]
 * Date: [Current Date]
 */
require_once 'db_config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quantum Gate Simulator - CS340 Project</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: #333;
            min-height: 100vh;
        }
        
        .container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        h1 {
            text-align: center;
            color: #4a5568;
            margin-bottom: 10px;
            font-size: 2.5em;
        }
        
        .subtitle {
            text-align: center;
            color: #718096;
            margin-bottom: 40px;
            font-size: 1.1em;
        }
        
        .nav-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 40px 0;
        }
        
        .nav-card {
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .nav-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .nav-card h3 {
            color: #2d3748;
            margin-bottom: 15px;
            font-size: 1.3em;
        }
        
        .nav-card p {
            color: #4a5568;
            margin-bottom: 20px;
            line-height: 1.5;
        }
        
        .btn {
            display: inline-block;
            padding: 12px 25px;
            background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-weight: 600;
            border: none;
            cursor: pointer;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(66, 153, 225, 0.3);
        }
        
        .stats-section {
            background: #f7fafc;
            border-radius: 10px;
            padding: 25px;
            margin: 30px 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            text-align: center;
        }
        
        .stat-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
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
        }
        
        .quantum-info {
            background: linear-gradient(135deg, #e6fffa 0%, #b2f5ea 100%);
            border-left: 4px solid #38b2ac;
            padding: 20px;
            margin: 30px 0;
            border-radius: 0 10px 10px 0;
        }
        
        .quantum-info h4 {
            color: #234e52;
            margin-bottom: 15px;
        }
        
        .quantum-info ul {
            color: #234e52;
            line-height: 1.6;
        }
        
        .quantum-info ul li {
            margin-bottom: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔬 Quantum Gate Simulator</h1>
        <p class="subtitle">CS340 Database Project - Single Qubit Quantum Circuit Simulation</p>
        
        <!-- Statistics Section -->
        <div class="stats-section">
            <h3 style="text-align: center; margin-bottom: 20px; color: #2d3748;">System Overview</h3>
            <div class="stats-grid">
                <?php
                try {
                    // Get statistics
                    $stats = [];
                    
                    $stmt = $pdo->query("SELECT COUNT(*) FROM circuits");
                    $stats['circuits'] = $stmt->fetchColumn();
                    
                    $stmt = $pdo->query("SELECT COUNT(*) FROM gates");
                    $stats['gates'] = $stmt->fetchColumn();
                    
                    $stmt = $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'completed'");
                    $stats['completed_jobs'] = $stmt->fetchColumn();
                    
                    $stmt = $pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'pending'");
                    $stats['pending_jobs'] = $stmt->fetchColumn();
                    
                    $stmt = $pdo->query("SELECT COALESCE(SUM(measurement_count), 0) FROM results");
                    $stats['total_measurements'] = $stmt->fetchColumn();
                    
                } catch (Exception $e) {
                    $stats = ['circuits' => 0, 'gates' => 0, 'completed_jobs' => 0, 'pending_jobs' => 0, 'total_measurements' => 0];
                }
                ?>
                
                <div class="stat-item">
                    <span class="stat-number"><?= $stats['circuits'] ?></span>
                    <span class="stat-label">Circuits</span>
                </div>
                
                <div class="stat-item">
                    <span class="stat-number"><?= $stats['gates'] ?></span>
                    <span class="stat-label">Gate Types</span>
                </div>
                
                <div class="stat-item">
                    <span class="stat-number"><?= $stats['completed_jobs'] ?></span>
                    <span class="stat-label">Completed Jobs</span>
                </div>
                
                <div class="stat-item">
                    <span class="stat-number"><?= $stats['pending_jobs'] ?></span>
                    <span class="stat-label">Pending Jobs</span>
                </div>
                
                <div class="stat-item">
                    <span class="stat-number"><?= number_format($stats['total_measurements']) ?></span>
                    <span class="stat-label">Total Measurements</span>
                </div>
            </div>
        </div>
        
        <!-- Navigation Grid -->
        <div class="nav-grid">
            <div class="nav-card">
                <h3>🔧 Manage Circuits</h3>
                <p>Create, edit, and delete quantum circuits. Build your quantum algorithms by combining different gate operations.</p>
                <a href="circuits.php" class="btn">Open Circuits</a>
            </div>
            
            <div class="nav-card">
                <h3>⚡ Quantum Gates</h3>
                <p>View and manage available quantum gates. Includes Identity, Pauli-X, Hadamard, and Pauli-Z gates.</p>
                <a href="gates.php" class="btn">View Gates</a>
            </div>
            
            <div class="nav-card">
                <h3>🎯 Circuit Builder</h3>
                <p>Add gates to circuits with precise timing. Design complex quantum algorithms step by step.</p>
                <a href="circuit_gates.php" class="btn">Build Circuits</a>
            </div>
            
            <div class="nav-card">
                <h3>🚀 Run Simulations</h3>
                <p>Submit simulation jobs with custom shot counts. Execute your quantum circuits and collect measurement data.</p>
                <a href="jobs.php" class="btn">Submit Jobs</a>
            </div>
            
            <div class="nav-card">
                <h3>📊 View Results</h3>
                <p>Analyze measurement outcomes and compare with theoretical predictions. Visualize quantum behavior.</p>
                <a href="results.php" class="btn">View Results</a>
            </div>
            
            <div class="nav-card">
                <h3>🗃️ Database Admin</h3>
                <p>Reset tables, view stored procedures, and manage database state for testing and development.</p>
                <a href="admin.php" class="btn">Admin Panel</a>
            </div>
        </div>
        
        <!-- Quantum Computing Information -->
        <div class="quantum-info">
            <h4>🌟 About This Quantum Simulator</h4>
            <ul>
                <li><strong>Single Qubit System:</strong> Simulates one quantum bit with superposition and measurement</li>
                <li><strong>Quantum Gates:</strong> Identity (I), Pauli-X (X), Hadamard (H), and Pauli-Z (Z)</li>
                <li><strong>Measurements:</strong> Probabilistic sampling based on quantum state amplitudes</li>
                <li><strong>Circuits:</strong> Sequential gate operations with configurable timing</li>
                <li><strong>Jobs:</strong> Batch simulation runs with customizable shot counts (measurements)</li>
            </ul>
        </div>
        
        <div style="text-align: center; margin-top: 40px; color: #718096;">
            <p>CS340 - Introduction to Databases | Oregon State University</p>
            <p>Quantum Gate Simulator Project | Built with PHP & MySQL</p>
        </div>
    </div>
</body>
</html>