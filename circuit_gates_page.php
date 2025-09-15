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
if