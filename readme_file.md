## Database Schema

### Core Tables
- `circuits` - Quantum circuit definitions with metadata
- `gates` - Available quantum gates (I, X, H, Z) with descriptions  
- `circuit_gates` - M:N relationship linking circuits to gates with sequential timing
- `jobs` - Simulation job requests with shot counts and status tracking
- `results` - Classical measurement outcome histograms (|0⟩ and |1⟩ counts)
- `states` - **Quantum state vector storage**: Pre-measurement amplitudes (α, β) for each job

### Quantum State Vector Storage (`states` table)
The `states` table stores the final quantum state vector before measurement for each simulation job:

- **Purpose**: Preserves quantum superposition information before collapse  
- **Data**: Real-valued amplitudes α (for |0⟩) and β (for |1⟩)
- **Relationship**: One-to-one with completed jobs (each job_id maps to exactly one state vector)
- **Normalization**: Automatic validation that |α|² + |β|² ≈ 1 within tolerance
- **Note**: Amplitudes are stored as DOUBLE (real numbers) - single-qubit gates produce real coefficients for computational basis states

### Key Database Relationships
- One circuit can have many gates (via circuit_gates M:N table)
- One gate can be used in many circuits with different timing
- One circuit can have many simulation jobs
- **One job produces exactly one quantum state vector** (stored in `states`)  
- **One job produces classical measurement results** (stored in `results`)

This dual storage approach enables analysis of both quantum superposition (pre-measurement) and classical outcomes (post-measurement).Theory vs Experiment**: Compares stored quantum probabilities (|α|², |β|²) to measurement statistics
- **More shots = more accurate experimental probability estimates**
- **Normalization check**: Validates |α|² + |β|² ≈ 1 for physical quantum states

## Quantum State Storage

The simulator now stores complete quantum information for each simulation:

### Pre-Measurement State
- **Amplitudes**: Complex coefficients α (for |0⟩) and β (for |1⟩)  
- **Normalization**: Automatic validation that |α|² + |β|² = 1
- **Persistence**: Each job creates exactly one quantum state record

### Post-Measurement Results  
- **Classical Outcomes**: Histogram of |0⟩ and |1⟩ measurement counts
- **Statistical Analysis**:# Quantum Gate Simulator - CS340 Project

A full-stack web application that simulates single-qubit quantum circuits using MySQL database backend and PHP frontend. Built for Oregon State University's CS340 (Introduction to Databases) course.

## Features

- **Circuit Management**: Create, edit, and delete quantum circuits
- **Gate Library**: Identity, Pauli-X, Hadamard, and Pauli-Z gates
- **Circuit Builder**: Visual interface for adding gates to circuits
- **Quantum Simulation**: Probabilistic measurement simulation with configurable shot counts
- **Results Analysis**: Histogram visualization with theoretical vs experimental comparison
- **Database Administration**: Complete CRUD operations with stored procedures

## Technical Stack

- **Backend**: MySQL 8.0+
- **Frontend**: PHP 7.4+, HTML5, CSS3, JavaScript
- **Database Features**: 
  - Normalized schema (3NF)
  - Foreign key constraints
  - Stored procedures
  - M:N relationships (circuit_gates)
- **Quantum Simulation**: Pure PHP implementation of quantum gate operations

## Database Schema

### Tables
- `circuits` - Quantum circuit definitions
- `gates` - Available quantum gates
- `circuit_gates` - M:N relationship linking circuits to gates with timing
- `jobs` - Simulation job requests
- `results` - Measurement outcome histograms

### Key Relationships
- One circuit can have many gates (via circuit_gates)
- One gate can be used in many circuits
- One circuit can have many simulation jobs
- One job produces multiple measurement results

## Installation

1. **Database Setup**
   ```bash
   # Import the schema
   mysql -u your_username -p your_database < schema.sql
   ```

2. **Configuration**
   - Edit `db_config.php` with your database credentials
   - Update connection parameters for your ENGR server

3. **File Upload**
   - Upload all PHP files to your web directory
   - Ensure proper file permissions (644 for PHP files)

4. **Verification**
   - Visit `index.php` to verify installation
   - Use admin panel to run test simulation

## Usage Guide

### Creating Circuits
1. Go to **Manage Circuits**
2. Create a new circuit with name and description
3. Use **Circuit Builder** to add quantum gates
4. Gates are applied sequentially by time step

### Running Simulations
1. Go to **Run Simulations**
2. Select a circuit with gates
3. Choose number of shots (measurements)
4. View results in **Results Analysis**

### Understanding Results
- **Shots**: Number of measurements to simulate
- **Histogram**: Shows |0⟩ and |1⟩ measurement frequencies  
- **Theory vs Experiment**: Compares actual results to quantum mechanical predictions
- **More shots = more accurate probability estimates**

## Quantum Gates

| Gate | Symbol | Matrix | Effect |
|------|--------|---------|---------|
| Identity | I | [[1,0],[0,1]] | No change |
| Pauli-X | X | [[0,1],[1,0]] | Bit flip |
| Hadamard | H | [[1/√2,1/√2],[1/√2,-1/√2]] | Superposition |
| Pauli-Z | Z | [[1,0],[0,-1]] | Phase flip |

## Example Circuits

### Simple Bit Flip
- Gates: X
- **State Vector**: α=0, β=1 (pure |1⟩ state)
- **Results**: Always |1⟩ (100% probability)

### Superposition
- Gates: H  
- **State Vector**: α=0.707, β=0.707 (equal superposition)
- **Results**: ~50% |0⟩, ~50% |1⟩

### Complex Circuit
- Gates: X, H
- **State Vector**: α=0.707, β=-0.707 (superposition with phase)
- **Results**: ~50% |0⟩, ~50% |1⟩ (same measurement statistics, different quantum state)

The key insight is that **different quantum states can produce identical measurement statistics** - this demonstrates why storing the amplitudes (α, β) is crucial for understanding quantum behavior beyond just classical outcomes.

## CS340 Requirements Satisfied

✅ **Relational Database Design**: Normalized schema with proper relationships  
✅ **CRUD Operations**: Complete Create, Read, Update, Delete functionality  
✅ **M:N Relationship**: circuit_gates table manages many-to-many relationships  
✅ **Stored Procedures**: sp_reset, sp_add_gate_to_circuit, sp_create_job  
✅ **Web Interface**: PHP-based UI with HTML/CSS/JavaScript  
✅ **MySQL Backend**: Uses MySQL database with foreign key constraints  
✅ **Three-tier Architecture**: Database → PHP → Web Browser

## File Structure

```
quantum-simulator/
├── db_config.php       # Database connection and simulation logic
├── schema.sql          # Database schema and sample data
├── index.php           # Main navigation dashboard
├── circuits.php        # Circuit CRUD operations
├── gates.php           # Gate library display
├── circuit_gates.php   # Circuit builder interface
├── jobs.php            # Simulation job management
├── results.php         # Results analysis and visualization
├── admin.php           # Database administration panel
└── README.md           # This file
```

## Database Administration

The admin panel provides:
- System statistics and monitoring
- Test simulation functionality
- Data cleanup operations
- Table reset capability (sp_reset stored procedure)

## Development Notes

### Quantum Simulation Logic
- Implements single-qubit quantum mechanics
- Uses 2x2 matrix operations for gate applications
- Probabilistic measurement based on state amplitudes
- Supports arbitrary gate sequences

### Performance Considerations
- Simulations run immediately (no background processing)
- Memory usage scales with number of shots
- Database queries optimized with proper indexing

### Error Handling
- Comprehensive input validation
- Database transaction safety
- User-friendly error messages
- Graceful failure handling

## Troubleshooting

### Common Issues

1. **Database Connection Errors**
   - Check credentials in `db_config.php`
   - Verify MySQL server is running
   - Confirm database exists and is accessible

2. **Simulation Failures**
   - Ensure circuit has gates before running
   - Check for valid shot count (1-100,000)
   - Verify gate sequence is valid

3. **Display Issues**
   - Clear browser cache
   - Check file permissions
   - Verify all files uploaded correctly

### Getting Help

1. Use the admin panel to check system status
2. Review error messages carefully
3. Check database connectivity
4. Verify circuit has gates before simulation

## Course Compliance

This project meets all CS340 requirements:
- Uses MySQL as specified
- Implements proper database design principles
- Demonstrates understanding of relational concepts
- Provides complete web-based CRUD interface
- Includes stored procedures as required
- Shows mastery of SQL and database operations

## Academic Integrity

This code is provided as an educational example. If you use this code:
- Cite it properly according to your course policies
- Understand every line before submission
- Be prepared to explain the implementation
- Modify it to make it your own work
- Follow your institution's academic integrity guidelines

## License

This project is created for educational purposes as part of CS340 coursework. Use responsibly and in accordance with academic policies.

---

**Author**: CS340 Student  
**Course**: Introduction to Databases (CS340)  
**Institution**: Oregon State University  
**Term**: Spring 2025