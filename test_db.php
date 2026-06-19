<?php
try {
    $conn = new PDO("sqlsrv:Server=10.1.0.201\JIREH,1433;Database=pOSCH2024;Encrypt=false;TrustServerCertificate=true", "Osiris", "*uSt4dru@");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $stmt = $conn->query("SELECT TOP 1 * FROM V_ASIENTO_SIC");
    print_r($stmt->fetch(PDO::FETCH_ASSOC));
    echo "\n\n";
    $stmt = $conn->query("SELECT TOP 1 * FROM V_OSIRIS_BANCO");
    print_r($stmt->fetch(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
