<?php
/**
 * Custom Fields Installation Script
 * 
 * This script helps set up the custom fields feature by:
 * 1. Checking database connection
 * 2. Creating required tables
 * 3. Inserting sample data
 * 
 * Usage: php install_custom_fields.php
 */

// Configuration - Update these values
$config = [
    'host' => 'localhost',
    'database' => 'leantime',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4'
];

echo "=== Custom Fields Installation Script ===\n\n";

try {
    // Connect to database
    echo "Connecting to database...\n";
    $dsn = "mysql:host={$config['host']};dbname={$config['database']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    echo "✓ Database connection successful\n\n";

    // Check if tables already exist
    echo "Checking existing tables...\n";
    $tables = $pdo->query("SHOW TABLES LIKE 'zp_custom_fields'")->fetchAll();
    
    if (!empty($tables)) {
        echo "⚠ Custom fields tables already exist\n";
        echo "Do you want to recreate them? (y/N): ";
        $handle = fopen("php://stdin", "r");
        $line = fgets($handle);
        fclose($handle);
        
        if (trim(strtolower($line)) !== 'y') {
            echo "Installation cancelled\n";
            exit(0);
        }
        
        echo "Dropping existing tables...\n";
        $pdo->exec("DROP TABLE IF EXISTS zp_custom_field_values");
        $pdo->exec("DROP TABLE IF EXISTS zp_custom_fields");
        echo "✓ Existing tables dropped\n\n";
    }

    // Create custom fields table
    echo "Creating custom fields table...\n";
    $createFieldsTable = "
        CREATE TABLE zp_custom_fields (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            label VARCHAR(255) NOT NULL,
            description TEXT NULL,
            field_type ENUM('text', 'number', 'select', 'date', 'textarea', 'email', 'url', 'checkbox', 'radio', 'datetime') NOT NULL DEFAULT 'text',
            required BOOLEAN DEFAULT FALSE,
            sort_order INT DEFAULT 0,
            entity_type VARCHAR(50) NOT NULL,
            created_by INT NOT NULL,
            status ENUM('active', 'inactive', 'deleted') DEFAULT 'active',
            options JSON NULL,
            default_value TEXT NULL,
            placeholder VARCHAR(255) NULL,
            validation_rules JSON NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_entity_type (entity_type),
            INDEX idx_status (status),
            INDEX idx_sort_order (sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($createFieldsTable);
    echo "✓ Custom fields table created\n";

    // Create custom field values table
    echo "Creating custom field values table...\n";
    $createValuesTable = "
        CREATE TABLE zp_custom_field_values (
            id INT AUTO_INCREMENT PRIMARY KEY,
            field_id INT NOT NULL,
            entity_id INT NOT NULL,
            entity_type VARCHAR(50) NOT NULL,
            value TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_field_entity (field_id, entity_id, entity_type),
            INDEX idx_entity (entity_type, entity_id),
            INDEX idx_field (field_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($createValuesTable);
    echo "✓ Custom field values table created\n\n";

    // Insert sample data
    echo "Inserting sample custom fields...\n";
    $sampleFields = [
        [
            'name' => 'priority',
            'label' => 'Priority',
            'description' => 'Ticket priority level',
            'field_type' => 'select',
            'required' => 0,
            'sort_order' => 1,
            'entity_type' => 'ticket',
            'created_by' => 1,
            'options' => json_encode(['Low', 'Medium', 'High', 'Critical']),
            'default_value' => 'Medium',
            'placeholder' => 'Select priority level'
        ],
        [
            'name' => 'department',
            'label' => 'Department',
            'description' => 'Department responsible for this ticket',
            'field_type' => 'text',
            'required' => 0,
            'sort_order' => 2,
            'entity_type' => 'ticket',
            'created_by' => 1,
            'options' => null,
            'default_value' => '',
            'placeholder' => 'Enter department name'
        ],
        [
            'name' => 'estimated_hours',
            'label' => 'Estimated Hours',
            'description' => 'Estimated time to complete',
            'field_type' => 'number',
            'required' => 0,
            'sort_order' => 3,
            'entity_type' => 'ticket',
            'created_by' => 1,
            'options' => null,
            'default_value' => '',
            'placeholder' => 'Enter estimated hours'
        ],
        [
            'name' => 'due_date',
            'label' => 'Due Date',
            'description' => 'When this ticket should be completed',
            'field_type' => 'date',
            'required' => 0,
            'sort_order' => 4,
            'entity_type' => 'ticket',
            'created_by' => 1,
            'options' => null,
            'default_value' => '',
            'placeholder' => 'Select due date'
        ],
        [
            'name' => 'tags',
            'label' => 'Tags',
            'description' => 'Tags for categorization',
            'field_type' => 'text',
            'required' => 0,
            'sort_order' => 5,
            'entity_type' => 'ticket',
            'created_by' => 1,
            'options' => null,
            'default_value' => '',
            'placeholder' => 'Enter tags separated by commas'
        ]
    ];

    $insertFieldStmt = $pdo->prepare("
        INSERT INTO zp_custom_fields 
        (name, label, description, field_type, required, sort_order, entity_type, created_by, status, options, default_value, placeholder)
        VALUES (:name, :label, :description, :field_type, :required, :sort_order, :entity_type, :created_by, :status, :options, :default_value, :placeholder)
    ");

    foreach ($sampleFields as $field) {
        $insertFieldStmt->execute($field);
    }
    
    echo "✓ Sample custom fields inserted\n\n";

    // Verify installation
    echo "Verifying installation...\n";
    $fieldCount = $pdo->query("SELECT COUNT(*) FROM zp_custom_fields")->fetchColumn();
    echo "✓ Found {$fieldCount} custom fields\n";
    
    $tableExists = $pdo->query("SHOW TABLES LIKE 'zp_custom_field_values'")->fetchAll();
    if (!empty($tableExists)) {
        echo "✓ Custom field values table exists\n";
    }

    echo "\n=== Installation Complete! ===\n";
    echo "The custom fields feature has been successfully installed.\n";
    echo "You can now:\n";
    echo "- Add custom fields to tickets\n";
    echo "- Use the sample fields (Priority, Department, etc.)\n";
    echo "- Create new custom fields as needed\n\n";
    
    echo "Next steps:\n";
    echo "1. Restart your web server if needed\n";
    echo "2. Open a ticket to see the custom fields section\n";
    echo "3. Try adding existing fields or creating new ones\n\n";

} catch (PDOException $e) {
    echo "✗ Database error: " . $e->getMessage() . "\n";
    echo "Please check your database configuration and try again.\n";
    exit(1);
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}