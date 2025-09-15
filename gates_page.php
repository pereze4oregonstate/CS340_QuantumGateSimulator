<?php
/**
 * CS340 Quantum Gate Simulator - Gates Management
 * Display and manage quantum gates
 */
require_once 'db_config.php';

// Get all gates with usage statistics
$stmt = $pdo->query("
    SELECT 
        g.*,
        COALESCE(usage_count.count, 0) as usage_count
    FROM gates g
    LEFT JOIN (
        SELECT gate_id, COUNT(*) as count 
        FROM circuit_gates 
        GROUP BY gate_id
    ) usage_count ON g.gate_id = usage_count.gate_id
    ORDER BY g.symbol
");
$gates = $stmt->fetchAll();

/**
 * Get gate matrix representation for display
 */
function getGateMatrixDisplay($symbol) {
    switch ($symbol) {
        case 'I':
            return [['1', '0'], ['0', '1']];
        case 'X':
            return [['0', '1'], ['1', '0']];
        case 'H':
            return [['1/√2', '1/√2'], ['1/√2', '-1/√2']];
        case 'Z':
            return [['1', '0'], ['0', '-1']];
        default:
            return [['?', '?'], ['?', '?']];
    }
}

/**
 * Get gate effect description
 */
function getGateEffect($symbol) {
    switch ($symbol) {
        case 'I':
            return ['|0⟩ → |0⟩', '|1⟩ → |1⟩'];
        case 'X':
            return ['|0⟩ → |1⟩', '|1⟩ → |0⟩'];
        case 'H':
            return ['|0⟩ → (|0⟩+|1⟩)/√2', '|1⟩ → (|0⟩-|1⟩)/√2'];
        case 'Z':
            return ['|0⟩ → |0⟩', '|1⟩ → -|1⟩'];
        default:
            return ['Unknown', 'Unknown'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quantum Gates - Quantum Gate Simulator</title>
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
        
        .gates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .gate-card {
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .gate-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .gate-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        
        .gate-symbol {
            font-size: 2.5em;
            font-weight: bold;
            color: #3182ce;
            background: white;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        
        .gate-usage {
            text-align: right;
        }
        
        .usage-count {
            font-size: 1.5em;
            font-weight: bold;
            color: #38a169;
        }
        
        .usage-label {
            font-size: 0.8em;
            color: #4a5568;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .gate-name {
            font-size: 1.4em;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 10px;
        }
        
        .gate-description {
            color: #4a5568;
            line-height: 1.5;
            margin-bottom: 20px;
        }
        
        .gate-matrix {
            background: white;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
            border: 1px solid #cbd5e0;
        }
        
        .matrix-title {
            font-size: 0.9em;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .matrix-display {
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'Courier New', monospace;
            font-size: 1.1em;
        }
        
        .matrix-bracket {
            font-size: 3em;
            color: #4a5568;
            margin: 0 10px;
        }
        
        .matrix-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            text-align: center;
            min-width: 80px;
        }
        
        .matrix-element {
            padding: 8px;
            background: #f7fafc;
            border-radius: 4px;
            color: #2d3748;
            font-weight: 500;
        }
        
        .gate-effects {
            background: #e6fffa;
            border-left: 4px solid #38b2ac;
            padding: 15px;
            border-radius: 0 8px 8px 0;
            margin-top: 15px;
        }
        
        .effects-title {
            font-size: 0.9em;
            font-weight: 600;
            color: #234e52;
            margin-bottom: 8px;
        }
        
        .effect-item {
            font-family: 'Courier New', monospace;
            color: #234e52;
            font-size: 0.9em;
            margin: 5px 0;
        }
        
        .quantum-notation {
            background: #fff5f5;
            border: 1px solid #fed7d7;
            border-radius: 10px;
            padding: 20px;
            margin-top: 30px;
        }
        
        .quantum-notation h3 {
            color: #742a2a;
            margin-bottom: 15px;
        }
        
        .quantum-notation ul {
            color: #742a2a;
            line-height: 1.6;
        }
        
        .quantum-notation ul li {
            margin-bottom: 8px;
        }
        
        .statistics-section {
            background: #f0fff4;
            border-radius: 10px;
            padding: 25px;
            margin-top: 30px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .stat-value {
            font-size: 2em;
            font-weight: bold;
            color: #38a169;
            display: block;
        }
        
        .stat-label {
            color: #2d5016;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>⚡ Quantum Gates Library</h1>
            <a href="index.php" class="nav-link">← Back to Home</a>
        </div>
        
        <!-- Gates Grid -->
        <div class="gates-grid">
            <?php foreach ($gates as $gate): ?>
                <div class="gate-card">
                    <div class="gate-header">
                        <div class="gate-symbol"><?= htmlspecialchars($gate['symbol']) ?></div>
                        <div class="gate-usage">
                            <div class="usage-count"><?= $gate['usage_count'] ?></div>
                            <div class="usage-label">Uses</div>
                        </div>
                    </div>
                    
                    <div class="gate-name"><?= htmlspecialchars($gate['name']) ?></div>
                    <div class="gate-description"><?= htmlspecialchars($gate['description']) ?></div>
                    
                    <div class="gate-matrix">
                        <div class="matrix-title">Matrix Representation</div>
                        <div class="matrix-display">
                            <span class="matrix-bracket">[</span>
                            <div class="matrix-content">
                                <?php 
                                $matrix = getGateMatrixDisplay($gate['symbol']);
                                foreach ($matrix as $row) {
                                    foreach ($row as $element) {
                                        echo "<div class='matrix-element'>$element</div>";
                                    }
                                }
                                ?>
                            </div>
                            <span class="matrix-bracket">]</span>
                        </div>
                    </div>
                    
                    <div class="gate-effects">
                        <div class="effects-title">Quantum State Effects</div>
                        <?php 
                        $effects = getGateEffect($gate['symbol']);
                        foreach ($effects as $effect) {
                            echo "<div class='effect-item'>$effect</div>";
                        }
                        ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Quantum Notation Guide -->
        <div class="quantum-notation">
            <h3>📖 Quantum Notation Guide</h3>
            <ul>
                <li><strong>|0⟩, |1⟩:</strong> Computational basis states (quantum bits)</li>
                <li><strong>√2:</strong> Square root of 2 ≈ 1.414</li>
                <li><strong>1/√2:</strong> Normalization factor ≈ 0.707</li>
                <li><strong>(|0⟩+|1⟩)/√2:</strong> Equal superposition state</li>
                <li><strong>-1:</strong> Phase factor (changes relative phase)</li>
                <li><strong>Matrix notation:</strong> Gates are 2×2 unitary matrices</li>
            </ul>
        </div>
        
        <!-- Statistics Section -->
        <div class="statistics-section">
            <h3 style="text-align: center; color: #2d5016; margin-bottom: 10px;">Gate Usage Statistics</h3>
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-value"><?= count($gates) ?></span>
                    <span class="stat-label">Total Gates</span>
                </div>
                
                <div class="stat-card">
                    <span class="stat-value"><?= array_sum(array_column($gates, 'usage_count')) ?></span>
                    <span class="stat-label">Total Uses</span>
                </div>
                
                <?php
                $most_used = array_reduce($gates, function($carry, $gate) {
                    return ($gate['usage_count'] > $carry['usage_count']) ? $gate : $carry;
                }, ['usage_count' => 0, 'symbol' => 'None']);
                ?>
                
                <div class="stat-card">
                    <span class="stat-value"><?= htmlspecialchars($most_used['symbol']) ?></span>
                    <span class="stat-label">Most Used Gate</span>
                </div>
                
                <div class="stat-card">
                    <span class="stat-value"><?= $most_used['usage_count'] ?></span>
                    <span class="stat-label">Max Usage Count</span>
                </div>
            </div>
        </div>
        
        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <a href="circuit_gates.php" class="nav-link">→ Build Circuits with Gates</a>
                    <a href="circuits.php" class="nav-link" style="margin-left: 10px;">→ Manage Circuits</a>
                </div>
                <div style="color: #718096; font-size: 14px;">
                    Single-qubit quantum gates for circuit construction
                </div>
            </div>
        </div>
    </div>
</body>
</html>