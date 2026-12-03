<?php
$username = 'ycp';
$password = 'Ycp-#168$1987$';
$host     = '192.168.1.100';
$port     = 1521;
$service  = 'ycp';

if (!extension_loaded('oci8')) {
    die('<b style="color:red">FAIL:</b> OCI8 extension is not loaded.');
}

$dsn = "(DESCRIPTION=(ADDRESS=(PROTOCOL=TCP)(HOST=$host)(PORT=$port))"
     . "(CONNECT_DATA=(SERVICE_NAME=$service)))";

$conn = @oci_connect($username, $password, $dsn, 'AL32UTF8');

if ($conn) {
    echo '<b style="color:green">SUCCESS:</b> Connected to Oracle!';
    oci_close($conn);
} else {
    $e = oci_error();
    echo '<b style="color:red">FAIL:</b> ' . htmlspecialchars($e['message']);
}
?>