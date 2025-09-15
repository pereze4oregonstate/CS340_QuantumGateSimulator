<?php
/**
 * CS340 Quantum Gate Simulator - Circuit Builder
 * Manage M:N relationship between circuits and gates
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
                case 'add_gate':
                    $circuit_id = intval($_POST['circuit_id']);
                    $gate_id = intval($_POST['gate_id']);
                    $time_step = intval($_POST['time_step']);

                    if ($circuit_id <= 0 || $gate_id <= 0 || $time_step <= 0) {
                        throw new Exception("Invalid input values");
                    }

                    // Check if time step is already used in this circuit
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM circuit_gates WHERE circuit_id = ? AND time_step = ?");
                    $stmt->execute([$circuit_id, $time_step]);
                    if ($stmt->fetchColumn() > 0) {
                        throw new Exception("Time step $time_step is already occupied in this circuit");
                    }

                    $stmt = $pdo->prepare("INSERT INTO circuit_gates (circuit_id, gate_id, time_step) VALUES (?, ?, ?)");
                    $stmt->execute([$circuit_id, $gate_id, $time_step]);
                    $message = "Gate added to circuit successfully!";
                    $selected_circuit_id = $circuit_id;
                    break;

                case 'remove_gate':
                    $circuit_gate_id = intval($_POST['circuit_gate_id']);
                    $circuit_id = intval($_POST['circuit_id']);

                    $stmt = $pdo->prepare("DELETE FROM circuit_gates WHERE circuit_gate_id = ?");
                    $stmt->execute([$circuit_gate_id]);
                    $message = "Gate removed from circuit successfully!";
                    $selected_circuit_id = $circuit_id;
                    break;

                case 'reorder_gates':
                    $circuit_id = intval($_POST['circuit_id']);
                    $gate_order = json_decode($_POST['gate_order'], true);

                    if (!$gate_order) {
                        throw new Exception("Invalid gate order data");
                    }

                    $pdo->beginTransaction();
                    try {
                        foreach ($gate_order as $index => $circuit_gate_id) {
                            $new_time_step = $index + 1;
                            $stmt = $pdo->prepare("UPDATE circuit_gates SET time_step = ? WHERE circuit_gate_id = ?");
                            $stmt->execute([$new_time_step, intval($circuit_gate_id)]);
                        }
                        $pdo->commit();
                        $message = "Gates reordered successfully!";
                        $selected_circuit_id = $circuit_id;
                    } catch (Exception $e) {
                        $pdo->rollBack();
                        throw $e;
                    }
                    break;
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all circuits
$stmt = $pdo->query("SELECT circuit_id, name FROM circuits ORDER BY name");
$circuits = $stmt->fetchAll();

// Get all gates
$stmt = $pdo->query("SELECT gate_id, symbol, name FROM gates ORDER BY symbol");
$gates = $stmt->fetchAll();

// Get circuit gates if a circuit is selected
$circuit_gates = [];
$circuit_info = null;
if ($selected_circuit_id) {
    // Get circuit info
    $stmt = $pdo->prepare("SELECT * FROM circuits WHERE circuit_id = ?");
    $stmt->execute([$selected_circuit_id]);
    $circuit_info = $stmt->fetch();

    // Get circuit gates with gate details
    $stmt = $pdo->prepare("
        SELECT cg.circuit_gate_id, cg.time_step, g.gate_id, g.symbol, g.name
        FROM circuit_gates cg
        JOIN gates g ON cg.gate_id = g.gate_id
        WHERE cg.circuit_id = ?
        ORDER BY cg.time_step
    ");
    $stmt->execute([$selected_circuit_id]);
    $circuit_gates = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Circuit Builder - Quantum Gate Simulator</title>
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

        .sidebar {
            background: #f7fafc;
            padding: 25px;
            border-radius: 10px;
            height: fit-content;
        }

        .circuit-display {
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

        .circuit-selector {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .circuit-info {
            background: #e6fffa;
            border-left: 4px solid #38b2ac;
            padding: 15px;
            margin-bottom: 25px;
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

        .quantum-circuit {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 30px;
            min-height: 200px;
            position: relative;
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
            width: 50px;
            height: 50px;
            background: white;
            border: 2px solid #4299e1;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #2d3748;
            font-size: 16px;
            cursor: move;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            top: -25px;
        }

        .circuit-gate:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }

        .gate-list {
            margin-top: 25px;
        }

        .gate-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 15px;
            margin: 10px 0;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .gate-info {
            flex: 1;
        }

        .gate-step {
            font-weight: bold;
            color: #4299e1;
            font-size: 18px;
        }

        .gate-name {
            font-weight: 600;
            color: #2d3748;
            margin: 2px 0;
        }

        .gate-symbol {
            font-family: monospace;
            color: #4a5568;
            font-size: 14px;
        }

        .empty-circuit {
            text-align: center;
            color: #718096;
            padding: 60px 20px;
        }

        .empty-circuit h3 {
            color: #4a5568;
            margin-bottom: 15px;
        }

        .time-step-input {
            width: 80px !important;
            text-align: center;
        }

        .theoretical-state {
            background: #fff5f5;
            border: 1px solid #fed7d7;
            border-radius: 8px;
            padding: 15px;
            margin-top: 20px;
        }

        .theoretical-state h4 {
            color: #742a2a;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .state-display {
            font-family: monospace;
            color: #742a2a;
            font-size: 16px;
            text-align: center;
            padding: 10px;
            background: white;
            border-radius: 4px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Circuit Builder</h1>
        <a href="index.php" class="nav-link">Back to Home</a>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="main-content">
        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Circuit Selector -->
            <div class="circuit-selector">
                <h3>Select Circuit</h3>
                <form method="GET" action="">
                    <div class="form-group">
                        <select name="circuit_id" onchange="this.form.submit()" required>
                            <option value="">Choose a circuit...</option>
                            <?php foreach ($circuits as $circuit): ?>
                                <option value="<?= $circuit['circuit_id'] ?>"
                                    <?= ($selected_circuit_id == $circuit['circuit_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($circuit['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>

            <?php if ($circuit_info): ?>
                <!-- Circuit Info -->
                <div class="circuit-info">
                    <h4><?= htmlspecialchars($circuit_info['name']) ?></h4>
                    <p><?= $circuit_info['description'] ? htmlspecialchars($circuit_info['description']) : 'No description' ?></p>
                </div>

                <!-- Add Gate Form -->
                <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <h3>Add Gate</h3>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="add_gate">
                        <input type="hidden" name="circuit_id" value="<?= $selected_circuit_id ?>">

                        <div class="form-group">
                            <label for="gate_id">Gate Type</label>
                            <select id="gate_id" name="gate_id" required>
                                <option value="">Select gate...</option>
                                <?php foreach ($gates as $gate): ?>
                                    <option value="<?= $gate['gate_id'] ?>">
                                        <?= htmlspecialchars($gate['symbol']) ?> - <?= htmlspecialchars($gate['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="time_step">Time Step</label>
                            <input type="number" id="time_step" name="time_step"
                                   min="1" max="50" value="<?= count($circuit_gates) + 1 ?>"
                                   class="time-step-input" required>
                        </div>

                        <button type="submit" class="btn">Add Gate</button>
                    </form>
                </div>

                <?php if (!empty($circuit_gates)): ?>
                    <!-- Theoretical State -->
                    <div class="theoretical-state">
                        <h4>Final Quantum State</h4>
                        <?php
                        $probs = QuantumSimulator::getTheoreticalProbabilities($pdo, $selected_circuit_id);
                        $prob_0 = number_format($probs['0'] * 100, 1);
                        $prob_1 = number_format($probs['1'] * 100, 1);
                        ?>
                        <div class="state-display">
                            P(|0⟩) = <?= $prob_0 ?>%<br>
                            P(|1⟩) = <?= $prob_1 ?>%
                        </div>
                    </div>
                <?php endif; ?>

            <?php endif; ?>
        </div>

        <!-- Main Circuit Display -->
        <div class="circuit-display">
            <?php if (!$circuit_info): ?>
                <div class="empty-circuit">
                    <h3>No Circuit Selected</h3>
                    <p>Choose a circuit from the dropdown to start building your quantum algorithm.</p>
                    <a href="circuits.php" class="btn">Create New Circuit</a>
                </div>
            <?php elseif (empty($circuit_gates)): ?>
                <div class="empty-circuit">
                    <h3>Empty Circuit</h3>
                    <p>This circuit has no gates yet. Add gates using the form on the left to build your quantum algorithm.</p>
                </div>
            <?php else: ?>
                <!-- Quantum Circuit Visualization -->
                <h3>Circuit: <?= htmlspecialchars($circuit_info['name']) ?></h3>
                <div class="quantum-circuit">
                    <div class="circuit-wire">
                        <?php foreach ($circuit_gates as $index => $gate): ?>
                            <div class="circuit-gate" style="left: <?= 80 + ($index * 80) ?>px;"
                                 title="Step <?= $gate['time_step'] ?>: <?= htmlspecialchars($gate['name']) ?>">
                                <?= htmlspecialchars($gate['symbol']) ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Gate List -->
                <div class="gate-list">
                    <h3>Gate Sequence (<?= count($circuit_gates) ?> gates)</h3>
                    <?php foreach ($circuit_gates as $gate): ?>
                        <div class="gate-item">
                            <div class="gate-info">
                                <div class="gate-step">Step <?= $gate['time_step'] ?></div>
                                <div class="gate-name"><?= htmlspecialchars($gate['name']) ?></div>
                                <div class="gate-symbol">Symbol: <?= htmlspecialchars($gate['symbol']) ?></div>
                            </div>
                            <form method="POST" action="" style="display: inline;"
                                  onsubmit="return confirm('Remove this gate from the circuit?')">
                                <input type="hidden" name="action" value="remove_gate">
                                <input type="hidden" name="circuit_gate_id" value="<?= $gate['circuit_gate_id'] ?>">
                                <input type="hidden" name="circuit_id" value="<?= $selected_circuit_id ?>">
                                <button type="submit" class="btn btn-danger btn-small">Remove</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($circuit_info): ?>
        <div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <a href="jobs.php?circuit_id=<?= $selected_circuit_id ?>" class="btn">Run Simulation</a>
                    <a href="circuits.php" class="btn" style="margin-left: 10px; background: #718096;">Manage Circuits</a>
                </div>
                <div style="color: #718096; font-size: 14px;">
                    Build your quantum circuit, then run simulations
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>