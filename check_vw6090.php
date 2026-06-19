<?php
try {
    $conn = new PDO("sqlsrv:Server=10.1.0.201\JIREH,1433;Database=pOSCH2024;Encrypt=false;TrustServerCertificate=true", "Osiris", "*uSt4dru@");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $conn->query("SELECT TOP 1 * FROM VW_6090");
    print_r(array_keys($stmt->fetch(PDO::FETCH_ASSOC)));
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
