<?php
/**
 * CS340 Quantum Gate Simulator - Circuits Management
 * CRUD operations for quantum circuits
 */
require_once 'db_config.php';

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create':
                    $name = trim($_POST['name']);
                    $description = trim($_POST['description']);
                    
                    if (empty($name)) {
                        throw new Exception("Circuit name is required");
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO circuits (name, description) VALUES (?, ?)");
                    $stmt->execute([$name, $description]);
                    $message = "Circuit '$name' created successfully!";
                    break;
                    
                case 'update':
                    $circuit_id = intval($_POST['circuit_id']);
                    $name = trim($_POST['name']);
                    $description = trim($_POST['description']);
                    
                    if (empty($name)) {
                        throw new Exception("Circuit name is required");
                    }
                    
                    $stmt = $pdo->prepare("UPDATE circuits SET name = ?, description = ? WHERE circuit_id = ?");
                    $stmt->execute([$name, $description, $circuit_id]);
                    $message = "Circuit updated successfully!";
                    break;
                    
                case 'delete':
                    $circuit_id = intval($_POST['circuit_id']);
                    
                    // Check if circuit has jobs
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM jobs WHERE circuit_id = ?");
                    $stmt->execute([$circuit_id]);
                    $job_count = $stmt->fetchColumn();
                    
                    if ($job_count > 0) {
                        throw new Exception("Cannot delete circuit with existing jobs. Delete jobs first.");
                    }
                    
                    $stmt = $pdo->prepare("DELETE FROM circuits WHERE circuit_id = ?");
                    $stmt->execute([$circuit_id]);
                    $message = "Circuit deleted successfully!";
                    break;
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all circuits with gate counts and job counts
$stmt = $pdo->query("
    SELECT 
        c.*,
        COALESCE(gate_count.count, 0) as gate_count,
        COALESCE(job_count.count, 0) as job_count
    FROM circuits c
    LEFT JOIN (
        SELECT circuit_id, COUNT(*) as count 
        FROM circuit_gates 
        GROUP BY circuit_id
    ) gate_count ON c.circuit_id = gate_count.circuit_id
    LEFT JOIN (
        SELECT circuit_id, COUNT(*) as count 
        FROM jobs 
        GROUP BY circuit_id
    ) job_count ON c.circuit_id = job_count.circuit_id
    ORDER BY c.circuit_id DESC
");
$circuits = $stmt->fetchAll();

// Get circuit for editing if requested
$edit_circuit = null;
if (isset($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM circuits WHERE circuit_id = ?");
    $stmt->execute([$edit_id]);
    $edit_circuit = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Circuits - Quantum Gate Simulator</title>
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
            padding: 8px 16