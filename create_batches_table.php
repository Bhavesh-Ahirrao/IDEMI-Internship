<?php
require_once 'db_connect.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS batches (
        batch_id INT AUTO_INCREMENT PRIMARY KEY,
        course_name VARCHAR(100) NOT NULL,
        start_date DATE NOT NULL,
        time_slot VARCHAR(50) NOT NULL,
        max_trainees INT NOT NULL DEFAULT 20,
        total_enrolled INT NOT NULL DEFAULT 0,
        status ENUM('Open', 'Full', 'Completed') DEFAULT 'Open',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";

    $pdo->exec($sql);
    echo "Table 'batches' created successfully.";

    // Add batch_id to enquiries table if not exists
    // We check if column exists first to avoid error
    $checkCol = $pdo->query("SHOW COLUMNS FROM enquiries LIKE 'batch_id'");
    if ($checkCol->rowCount() == 0) {
        $pdo->exec("ALTER TABLE enquiries ADD COLUMN batch_id INT NULL AFTER course");
        echo "\nColumn 'batch_id' added to enquiries table.";
    }

} catch (PDOException $e) {
    die("DB Error: " . $e->getMessage());
}
?>