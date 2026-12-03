
<?php
// ============================================================
// ORACLE DATABASE CONNECTION CLASS
// ============================================================

class OracleDB
{
    private $conn = null;

    private $host;
    private $port;
    private $sid;
    private $username;
    private $password;

    public function __construct(
        $host = '192.168.1.181',
        $port = '1521',
        $sid = 'ycp',
        $username = 'ycp',
        $password = 'YOUR_PASSWORD'
    ) {
        $this->host     = $host;
        $this->port     = $port;
        $this->sid      = $sid;
        $this->username = $username;
        $this->password = $password;
    }

    // ========================================================
    // CONNECT TO ORACLE DATABASE
    // ========================================================

    public function connect()
    {
        $tns = "
            (DESCRIPTION =
                (ADDRESS =
                    (PROTOCOL = TCP)
                    (HOST = {$this->host})
                    (PORT = {$this->port})
                )
                (CONNECT_DATA =
                    (SID = {$this->sid})
                )
            )
        ";

        $startTime = microtime(true);

        try {

            $this->conn = @oci_connect(
                $this->username,
                $this->password,
                $tns,
                'AL32UTF8'
            );

            // CONNECTION FAILED
            if (!$this->conn) {

                $error = oci_error();

                return [
                    'status'        => false,
                    'message'       => $error['message'] ?? 'Unknown Oracle connection error',
                    'response_time' => round((microtime(true) - $startTime) * 1000, 2)
                ];
            }

            // CONNECTION SUCCESS
            return [
                'status'        => true,
                'message'       => 'Connected to Oracle Database successfully!',
                'response_time' => round((microtime(true) - $startTime) * 1000, 2)
            ];

        } catch (Throwable $e) {

            return [
                'status'        => false,
                'message'       => $e->getMessage(),
                'response_time' => round((microtime(true) - $startTime) * 1000, 2)
            ];
        }
    }

    // ========================================================
    // GET CONNECTION
    // ========================================================

    public function getConnection()
    {
        return $this->conn;
    }

    // ========================================================
    // CHECK CONNECTION
    // ========================================================

    public function isConnected()
    {
        return $this->conn !== false && $this->conn !== null;
    }

    // ========================================================
    // CLOSE CONNECTION
    // ========================================================

    public function close()
    {
        if ($this->conn) {
            oci_close($this->conn);
            $this->conn = null;
        }
    }
}


// ============================================================
// DATABASE CONFIGURATION
// ============================================================

$db = new OracleDB(
    '192.168.1.181',  // Host / IP
    '1521',           // Port
    'ycp',             // SID
    'ycp',             // Username
    'YOUR_PASSWORD'    // Password
);


// ============================================================
// TEST DATABASE CONNECTION
// ============================================================

$connectionResult = $db->connect();

$isConnected = $connectionResult['status'];

$responseTime = $connectionResult['response_time'];

$message = $connectionResult['message'];


// ============================================================
// GET ORACLE VERSION (ONLY IF CONNECTED)
// ============================================================

$oracleVersion = '';

if ($isConnected) {

    $conn = $db->getConnection();

    $sql = "SELECT banner FROM v\$version WHERE banner LIKE 'Oracle%'";

    $stmt = @oci_parse($conn, $sql);

    if ($stmt && @oci_execute($stmt)) {

        $row = oci_fetch_assoc($stmt);

        $oracleVersion = $row['BANNER'] ?? 'Oracle Database';

        oci_free_statement($stmt);
    }
}


// ============================================================
// CLOSE DATABASE CONNECTION
// ============================================================

$db->close();


// ============================================================
// DISPLAY RESULT
// ============================================================

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Oracle Database Connection Test</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>

        body {
            background: #f4f6f9;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 750px;
            margin-top: 60px;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .status-online {
            color: #198754;
            font-size: 25px;
            font-weight: bold;
        }

        .status-offline {
            color: #dc3545;
            font-size: 25px;
            font-weight: bold;
        }

        .status-circle {
            width: 15px;
            height: 15px;
            display: inline-block;
            border-radius: 50%;
            margin-right: 8px;
        }

        .online {
            background: #198754;
        }

        .offline {
            background: #dc3545;
        }

        .info-row {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .btn-refresh {
            border-radius: 8px;
        }

    </style>

</head>

<body>

<div class="container">

    <div class="card">

        <div class="card-body p-4">

            <h3 class="mb-4">
                Oracle Database Connection
            </h3>


            <!-- ============================================ -->
            <!-- CONNECTION STATUS -->
            <!-- ============================================ -->

            <div class="mb-4">

                <?php if ($isConnected): ?>

                    <div class="status-online">

                        <span class="status-circle online"></span>

                        TRUE — DATABASE CONNECTED

                    </div>

                    <div class="alert alert-success mt-3">

                        <?= htmlspecialchars($message) ?>

                    </div>

                <?php else: ?>

                    <div class="status-offline">

                        <span class="status-circle offline"></span>

                        FALSE — CONNECTION FAILED

                    </div>

                    <div class="alert alert-danger mt-3">

                        <?= htmlspecialchars($message) ?>

                    </div>

                <?php endif; ?>

            </div>


            <!-- ============================================ -->
            <!-- DATABASE INFORMATION -->
            <!-- ============================================ -->

            <h5>Database Information</h5>

            <div class="info-row">

                <strong>Host:</strong>

                <?= htmlspecialchars('192.168.1.181') ?>

            </div>

            <div class="info-row">

                <strong>Port:</strong>

                <?= htmlspecialchars('1521') ?>

            </div>

            <div class="info-row">

                <strong>SID:</strong>

                <?= htmlspecialchars('ycp') ?>

            </div>

            <div class="info-row">

                <strong>Username:</strong>

                <?= htmlspecialchars('ycp') ?>

            </div>

            <div class="info-row">

                <strong>Connection:</strong>

                <?php if ($isConnected): ?>

                    <span class="badge bg-success">TRUE</span>

                <?php else: ?>

                    <span class="badge bg-danger">FALSE</span>

                <?php endif; ?>

            </div>

            <div class="info-row">

                <strong>Response Time:</strong>

                <?= htmlspecialchars($responseTime) ?> ms

            </div>

            <?php if ($isConnected && $oracleVersion): ?>

                <div class="info-row">

                    <strong>Oracle Version:</strong>

                    <?= htmlspecialchars($oracleVersion) ?>

                </div>

            <?php endif; ?>


            <!-- ============================================ -->
            <!-- REFRESH BUTTON -->
            <!-- ============================================ -->

            <div class="mt-4">

                <button
                    onclick="location.reload()"
                    class="btn btn-primary btn-refresh">

                    <i class="bi bi-arrow-clockwise"></i>

                    Test Connection Again

                </button>

            </div>

        </div>

    </div>

</div>

</body>

</html>
