<?php

$username = 'ycp';
$password = 'Ycp-#168$1987$';
$host     = '192.168.1.100';
$port     = 1521;
$service  = 'ycp';

// ============================================================
// 2. HELPERS
// ============================================================
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function parseDate($v) {
    $v = trim((string)$v);
    $dt = DateTime::createFromFormat('d-M-Y', $v);
    if (!$dt) $dt = DateTime::createFromFormat('d/m/Y', $v);
    if (!$dt) $dt = DateTime::createFromFormat('Y-m-d', $v);
    return $dt ? $dt->format('Y-m-d') : date('Y-m-d');
}

function fmtDate($v) {
    if (!$v) return '';
    $ts = strtotime($v);
    return $ts ? date('d-M-Y', $ts) : $v;
}

function fmtNum($v, $dec = 2) {
    return number_format((float)$v, $dec, '.', ',');
}

// ============================================================
// 3. PARAMETERS
// ============================================================
$report   = $_GET['report']   ?? '';
$fromDate = parseDate($_GET['from_date'] ?? ('01-Jan-' . date('Y')));
$toDate   = parseDate($_GET['as_date']   ?? ('31-Dec-' . date('Y')));
$rate     = (float)($_GET['rate'] ?? 4000);
$branch   = trim($_GET['branch'] ?? '');
$format   = $_GET['format']  ?? 'html';
$export   = $_GET['export']  ?? '';

if ($branch === 'All' || $branch === '') $branch = '';

// ALWAYS point to the real web path of THIS file (works in any subfolder)
$docRoot  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$thisFile = str_replace('\\', '/', __FILE__);
$selfUrl  = str_replace($docRoot, '', $thisFile);   // e.g. /YCP_Report_Bi/pages/report_view.php

// ============================================================
// 4. VALIDATE REPORT
// ============================================================
if ($report !== 'disbursement_over_the_month') {
    http_response_code(404);
    echo 'Report not found.';
    exit;
}

// ============================================================
// 5. CONNECT (OCI8)
// ============================================================
if (!extension_loaded('oci8')) {
    http_response_code(500);
    echo '<p style="color:#b00">OCI8 extension not loaded.</p>';
    exit;
}

$dsn = "(DESCRIPTION=(ADDRESS=(PROTOCOL=TCP)(HOST=$host)(PORT=$port))"
     . "(CONNECT_DATA=(SERVICE_NAME=$service)))";

$conn = @oci_connect($username, $password, $dsn, 'AL32UTF8');
if (!$conn) {
    $e = oci_error();
    http_response_code(500);
    echo '<p style="color:#b00">DB connection failed: ' . h($e['message']) . '</p>';
    exit;
}

// ============================================================
// 6. QUERY
// ============================================================
$sql = "
SELECT
  ROWNUM AS RN,
  HH.Khname,
  HH.Engname,
  HH.REFNO,
  HH.START_DATE,
  HH.MATURITY_DATE,
  HH.Branch,
  HH.Amount,
  HH.Currency
FROM (
  SELECT
    CA.REFNO AS CID,
    ci.NAME  AS Engname,
    CID.NAME AS Khname,
    LF.LOAN_FAC_REF_NO AS REFNO,
    D.START_DATE,
    D.MATURITY_DATE,
    CC.DESCRIPTION AS Currency,
    D.PRINCIPAL_AMT AS Amount,
    BR.BRANCH_ID || '-' || BR.DESCRIPTION AS Branch
  FROM DISBURSEMENT d
  LEFT JOIN loan_facility lf ON lf.LOAN_FAC_ID = d.LOAN_FAC_ID
  LEFT JOIN LOAN_DISBURSEMENT_TMP ldt ON ldt.LOAN_REFERENCE = lf.loan_fac_ref_no
  LEFT JOIN CREDIT_FAC_MASTER cfm ON CFM.CREDIT_FAC_ID = LF.CREDIT_FAC_ID
  LEFT JOIN CUST_ACCT ca ON CA.CUSTACCTID = CFM.CUSTACCTID
  LEFT JOIN CUST_ACCT_TYPE cat ON CAT.CUST_ACCT_TYPE_ID = CA.CUST_ACCT_TYPE_ID
  LEFT JOIN CURRENCY_CODE cc ON CC.CURR_ID = CA.CURR_ID
  LEFT JOIN BRANCH br ON BR.BRANCH_ID = CA.BRANCH_ID
  LEFT JOIN CUST_INFO_CUST_ACCT cica ON CICA.CUSTACCTID = CA.CUSTACCTID
  LEFT JOIN CUST_INFO ci ON CI.CUST_KEY_NUM = CICA.CUST_KEY_NUM
  LEFT JOIN cust_info_detail cid ON CID.CUST_ID = CI.CUST_KEY_NUM
  LEFT JOIN Product p ON P.CUST_ACCT_TYPE_ID = CAT.CUST_ACCT_TYPE_ID
  LEFT JOIN CUS_STATE_NEW csn ON CSN.LOAN_FAC_ID = LF.LOAN_FAC_ID
  WHERE cica.MAIN = 'Y'
    AND D.START_DATE >= TO_DATE(:from_date, 'YYYY-MM-DD')
    AND D.START_DATE <= TO_DATE(:to_date,   'YYYY-MM-DD')
    " . ($branch ? "AND BR.BRANCH_ID = :branch" : "") . "
  GROUP BY
    CA.REFNO,
    ci.NAME,
    CID.NAME,
    LF.LOAN_FAC_REF_NO,
    D.START_DATE,
    D.MATURITY_DATE,
    CC.DESCRIPTION,
    D.PRINCIPAL_AMT,
    BR.BRANCH_ID,
    BR.DESCRIPTION
) HH
ORDER BY HH.START_DATE, HH.REFNO
";

$stmt = oci_parse($conn, $sql);
oci_bind_by_name($stmt, ':from_date', $fromDate);
oci_bind_by_name($stmt, ':to_date',   $toDate);
if ($branch) oci_bind_by_name($stmt, ':branch', $branch);

$ok = @oci_execute($stmt, OCI_NO_AUTO_COMMIT);
if (!$ok) {
    $e = oci_error($stmt);
    http_response_code(500);
    echo '<p style="color:#b00">Query error: ' . h($e['message']) . '</p>';
    oci_close($conn);
    exit;
}

$rows = [];
while ($r = oci_fetch_assoc($stmt)) {
    $rows[] = $r;
}
oci_free_statement($stmt);
oci_close($conn);

// ============================================================
// 7. TOTALS
// ============================================================
$total = 0;
foreach ($rows as $r) $total += (float)$r['AMOUNT'];

// ============================================================
// 8. EXPORT -> EXCEL (.xls)
// ============================================================
if ($export === 'xlsx' || $export === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="disbursement_' . date('Ymd_His') . '.xls"');
    echo "\xEF\xBB\xBF";
    echo "<html><head><meta charset='utf-8'></head><body>";
    echo "<table border='1' cellpadding='4' cellspacing='0' style='font-family:Arial;font-size:11pt'>";
    echo "<thead><tr style='background:#1f6390;color:#fff;font-weight:bold'>";
    $cols = ['#','Khmer Name','English Name','Reference No','Start Date','Maturity Date','Branch','Amount','Currency'];
    foreach ($cols as $c) echo "<th>" . h($c) . "</th>";
    echo "</tr></thead><tbody>";
    $i = 0;
    foreach ($rows as $r) {
        $i++;
        echo "<tr>";
        echo "<td>{$i}</td>";
        echo "<td>" . h($r['KHNAME']) . "</td>";
        echo "<td>" . h($r['ENGNAME']) . "</td>";
        echo "<td>" . h($r['REFNO']) . "</td>";
        echo "<td>" . h(fmtDate($r['START_DATE'])) . "</td>";
        echo "<td>" . h(fmtDate($r['MATURITY_DATE'])) . "</td>";
        echo "<td>" . h($r['BRANCH']) . "</td>";
        echo "<td align='right'>" . fmtNum($r['AMOUNT']) . "</td>";
        echo "<td>" . h($r['CURRENCY']) . "</td>";
        echo "</tr>";
    }
    echo "<tr style='background:#e2ecf9;font-weight:bold'>";
    echo "<td colspan='7'>TOTAL</td>";
    echo "<td align='right'>" . fmtNum($total) . "</td>";
    echo "<td></td>";
    echo "</tr>";
    echo "</tbody></table></body></html>";
    exit;
}

// ============================================================
// 9. RENDER HTML / PDF
// ============================================================
$isPrint = ($export === 'pdf' || $format === 'pdf');

// Excel link (always to this file)
$excelUrl = $selfUrl . '?' . http_build_query(array_merge($_GET, ['export' => 'xlsx']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Disbursement over the Month</title>
<style>
  * { box-sizing: border-box; }
  body {
    font-family: 'Segoe UI', Tahoma, Arial, sans-serif;
    font-size: 12px; color: #1e2b3c; margin: 18px; background: #fff;
  }
  h2 { font-size: 18px; color: #0f2b45; margin: 0 0 6px; }
  .meta {
    font-size: 12px; color: #3f5d78; margin-bottom: 12px;
    padding: 8px 12px; background: #f0f5fc; border-left: 4px solid #2a7da8;
    border-radius: 4px;
  }
  .meta span { margin-right: 22px; display: inline-block; }
  .meta b { color: #0f2b45; }
  table { border-collapse: collapse; width: 100%; }
  thead th {
    background: #1f6390; color: #fff; font-weight: 600;
    padding: 8px 6px; border: 1px solid #15507a;
    text-align: left; font-size: 12px; white-space: nowrap;
  }
  tbody td {
    padding: 6px; border: 1px solid #dbe5f0;
    font-size: 12px; vertical-align: top;
  }
  tbody tr:nth-child(even) { background: #f7fbff; }
  tbody tr:hover { background: #eef6ff; }
  .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
  .total-row td {
    background: #e2ecf9; font-weight: 700;
    border-top: 2px solid #1f6390;
  }
  .no-data {
    padding: 30px; text-align: center; color: #7a8ea3;
    background: #f7fbff; border: 1px dashed #cfddee; border-radius: 8px;
  }
  .toolbar {
    margin-bottom: 14px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center;
  }
  .btn {
    height: 32px; padding: 0 16px; border-radius: 8px;
    border: 1px solid #b7c9dd; background: #fff; color: #1e3f5c;
    font-weight: 600; font-size: 12px; cursor: pointer;
    font-family: inherit;
  }
  .btn:hover { background: #e6f0fa; border-color: #7fa3c2; }
  .btn-print { background: #1f6390; border-color: #1f6390; color: #fff; }
  .btn-print:hover { background: #15507a; border-color: #15507a; }
  .filter-panel {
    background: #f7fbff; border: 1px solid #dbe5f0; border-radius: 8px;
    padding: 12px 16px; margin-bottom: 16px;
    display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end;
  }
  .filter-panel .field { display: flex; flex-direction: column; gap: 4px; }
  .filter-panel label { font-size: 11px; font-weight: 600; color: #3f5d78; text-transform: uppercase; letter-spacing: 0.4px; }
  .filter-panel input, .filter-panel select {
    height: 32px; padding: 0 10px; border-radius: 6px;
    border: 1px solid #b7c9dd; font-size: 12px; font-family: inherit;
    color: #1e2b3c; background: #fff;
  }
  .filter-panel input:focus, .filter-panel select:focus {
    outline: none; border-color: #2a7da8; box-shadow: 0 0 0 2px rgba(42,125,168,0.15);
  }
  .filter-panel .btn-apply {
    background: #2a7da8; color: #fff;
    height: 32px; padding: 0 20px; border-radius: 6px;
    font-weight: 600; font-size: 12px; cursor: pointer; font-family: inherit;
    border: 1px solid #2a7da8;
  }
  .filter-panel .btn-apply:hover { background: #1f6390; }
  @media print {
    body { margin: 10mm; }
    thead th {
      background: #1f6390 !important; color: #fff !important;
      -webkit-print-color-adjust: exact; print-color-adjust: exact;
    }
    tbody tr:nth-child(even) {
      background: #f7fbff !important;
      -webkit-print-color-adjust: exact; print-color-adjust: exact;
    }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>

<?php if ($isPrint): ?>
  <script>window.addEventListener('load', function(){ setTimeout(function(){ window.print(); }, 200); });</script>
<?php endif; ?>

<?php if (!$isPrint): ?>
  <!-- Filter Panel: submits to report_view.php (NOT index.php) -->
  <form class="filter-panel no-print" method="get" action="<?= h($selfUrl) ?>">
    <input type="hidden" name="report" value="disbursement_over_the_month">
    <div class="field">
      <label for="from_date">From Date</label>
      <input type="date" id="from_date" name="from_date" value="<?= h($fromDate) ?>">
    </div>
    <div class="field">
      <label for="as_date">To Date</label>
      <input type="date" id="as_date" name="as_date" value="<?= h($toDate) ?>">
    </div>
    <div class="field">
      <label for="branch">Branch</label>
      <input type="text" id="branch" name="branch" value="<?= h($branch) ?>" placeholder="All branches">
    </div>
    <div class="field">
      <label for="rate">Rate</label>
      <input type="number" id="rate" name="rate" value="<?= h($rate) ?>" step="any" style="width:100px">
    </div>
    <button type="submit" class="btn-apply">Apply</button>
  </form>

  <div class="toolbar no-print">
    <button type="button" class="btn btn-print" onclick="window.print()">🖨 Print / Save as PDF</button>
    <button type="button" class="btn" onclick="window.location.href='<?= h($excelUrl) ?>'">⬇ Download Excel</button>
  </div>
<?php endif; ?>

<h2>1. Disbursement over the Month</h2>

<div class="meta">
  <span><b>From:</b> <?= h(fmtDate($fromDate)) ?></span>
  <span><b>To:</b> <?= h(fmtDate($toDate)) ?></span>
  <span><b>Rate:</b> <?= h(fmtNum($rate)) ?></span>
  <?php if ($branch): ?>
    <span><b>Branch:</b> <?= h($branch) ?></span>
  <?php endif; ?>
  <span><b>Records:</b> <?= count($rows) ?></span>
</div>

<?php if (!$rows): ?>
  <div class="no-data">📭 No records found for the selected period.</div>
<?php else: ?>
  <table>
    <thead>
      <tr>
        <th style="width:38px">#</th>
        <th>Khmer Name</th>
        <th>English Name</th>
        <th>Reference No</th>
        <th>Start Date</th>
        <th>Maturity Date</th>
        <th>Branch</th>
        <th class="num" style="width:130px">Amount</th>
        <th style="width:70px">Currency</th>
      </tr>
    </thead>
    <tbody>
      <?php $i = 0; foreach ($rows as $r): $i++; ?>
        <tr>
          <td><?= $i ?></td>
          <td><?= h($r['KHNAME']) ?></td>
          <td><?= h($r['ENGNAME']) ?></td>
          <td><?= h($r['REFNO']) ?></td>
          <td><?= h(fmtDate($r['START_DATE'])) ?></td>
          <td><?= h(fmtDate($r['MATURITY_DATE'])) ?></td>
          <td><?= h($r['BRANCH']) ?></td>
          <td class="num"><?= fmtNum($r['AMOUNT']) ?></td>
          <td><?= h($r['CURRENCY']) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="total-row">
        <td colspan="7">TOTAL</td>
        <td class="num"><?= fmtNum($total) ?></td>
        <td></td>
      </tr>
    </tbody>
  </table>
<?php endif; ?>

</body>
</html>