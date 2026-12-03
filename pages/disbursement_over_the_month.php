<?php
/**
 * pages/loanrepayment_summary_by_co_view.php   (OCI8)
 *
 * Layout: one table per currency, Branch x Month (Jan..Dec, each = No. + Amount) + Total,
 *         then summary rows Total (KHR) / Total (USD) / Total(USD+KHR) in USD equivalent.
 *
 * Opened two ways:
 *   1) Inside the layout : index.php?page=loanrepayment_summary_by_co_view&year=...
 *   2) Directly (no layout): pages/loanrepayment_summary_by_co_view.php?view=full | export=xlsx | export=word | export=pdf
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

/* ============================================================
 * 1. DB CREDENTIALS
 * ============================================================ */
$cs_user    = 'ycp';
$cs_pass    = 'Ycp-#168$1987$';
$cs_host    = '192.168.1.100';
$cs_port    = 1521;
$cs_service = 'ycp';

/* ============================================================
 * 2. HELPERS
 * ============================================================ */
function cs_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function cs_fmtNum($v, $dec = 2) { return number_format((float)$v, $dec, '.', ','); }

function cs_fetchColumn($conn, $sql) {
    $out = [];
    $st = oci_parse($conn, $sql);
    if ($st && @oci_execute($st)) {
        while ($r = oci_fetch_row($st)) $out[] = trim((string)$r[0]);
        oci_free_statement($st);
    }
    return $out;
}
function cs_opts($list, $selected, $allLabel = null) {
    $html = $allLabel !== null
        ? '<option value=""' . ($selected === '' ? ' selected' : '') . '>' . cs_h($allLabel) . '</option>' : '';
    foreach ($list as $v) {
        $html .= '<option value="' . cs_h($v) . '"' . ($v === $selected ? ' selected' : '') . '>' . cs_h($v) . '</option>';
    }
    return $html;
}

/** Empty 12-month array of [count, amount] */
function cs_emptyMonths() {
    $m = [];
    for ($i = 1; $i <= 12; $i++) $m[$i] = [0, 0.0];
    return $m;
}

/**
 * Generic month-pivot table (inline styles so Screen / Excel / Word all look the same).
 *   $rows = [ ['label'=>..., 'm'=>[1..12 => [cnt, amt]], 'type'=>'branch'|'total'], ... ]
 *   $title = currency bar text (null = no title bar)
 *   $firstHead = text of first header cell ('Branch'), null = no header row
 */
function cs_pivotTable($title, $firstHead, $rows, $fs = '11px') {
    $mn   = ['Jan','Feb','Mar','April','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    $navy = '#17375e';
    $lite = '#92cddc';
    $tot  = '#b7dde8';
    $bd   = 'border:1px solid #000;';
    $cols = 1 + 12 * 2 + 2;

    $o = "<table border='1' cellspacing='0' cellpadding='2' style='border-collapse:collapse;width:100%;font-family:Arial,sans-serif;font-size:$fs;margin-bottom:22px;'>";

    if ($title !== null) {
        $o .= "<tr><td colspan='$cols' style='background:$navy;color:#ffff00;font-weight:bold;text-align:left;padding:3px 6px;$bd'>" . cs_h($title) . "</td></tr>";
    }
    if ($firstHead !== null) {
        $o .= "<tr>";
        $o .= "<th style='background:$lite;color:$navy;font-weight:bold;text-align:center;$bd'>" . cs_h($firstHead) . "</th>";
        foreach ($mn as $n) {
            $o .= "<th colspan='2' style='background:$lite;color:$navy;font-weight:bold;text-align:center;$bd'>$n</th>";
        }
        $o .= "<th colspan='2' style='background:$navy;color:#ffff00;font-weight:bold;text-align:center;$bd'>Total</th>";
        $o .= "</tr>";
    }

    foreach ($rows as $r) {
        $isTot = ($r['type'] === 'total');
        $bg    = $isTot ? $tot : '#ffffff';
        $bold  = $isTot ? 'font-weight:bold;' : '';

        if ($isTot) {
            $o .= "<tr><td style='background:$bg;color:$navy;text-align:center;font-weight:bold;white-space:nowrap;$bd'>" . cs_h($r['label']) . "</td>";
        } else {
            $o .= "<tr><td style='background:$navy;color:#ffff00;text-align:center;font-weight:bold;white-space:nowrap;$bd'>" . cs_h($r['label']) . "</td>";
        }

        $tc = 0; $ta = 0.0;
        for ($i = 1; $i <= 12; $i++) {
            [$c, $a] = $r['m'][$i];
            $tc += $c; $ta += $a;
            $o .= "<td align='center' style='background:$bg;text-align:center;$bold$bd'>" . (int)$c . "</td>"
                . "<td align='right' style='background:$bg;text-align:right;white-space:nowrap;$bold$bd'>" . cs_fmtNum($a, 2) . "</td>";
        }
        $o .= "<td align='center' style='background:$bg;text-align:center;font-weight:bold;$bd'>" . (int)$tc . "</td>"
            . "<td align='right' style='background:$bg;text-align:right;white-space:nowrap;font-weight:bold;$bd'>" . cs_fmtNum($ta, 2) . "</td>";
        $o .= "</tr>";
    }
    $o .= "</table>";
    return $o;
}

/** Signature block (inline styles) */
function cs_signHtml($user, $fs = '12px') {
    return "<table width='100%' style='margin-top:30px;font-family:Arial,sans-serif;font-size:$fs;text-align:center;'><tr>"
        . "<td>Date:......./......./ 20.....<br><b>Verified by</b><br><br><br><br>......................</td>"
        . "<td>Date:......./......./ 20.....<br><b>Check by</b><br><br><br><br>......................</td>"
        . "<td>Date:......./......./ 20.....<br><b style='color:#d62839;'>Prepared By: " . cs_h($user) . "</b><br><br><br><br>......................</td>"
        . "</tr></table>";
}

/* ============================================================
 * 3. MODE + PARAMETERS
 * ============================================================ */
$cs_direct = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__);

$cs_year = (int)($_GET['year'] ?? date('Y'));
if ($cs_year < 2000 || $cs_year > 2100) $cs_year = (int)date('Y');
$cs_fromDt = $cs_year . '-01-01';
$cs_toDt   = $cs_year . '-12-31';

$cs_branch   = trim($_GET['branch']   ?? '');      // '' = All
$cs_currency = trim($_GET['currency'] ?? '');      // '' = All
$cs_cust     = trim($_GET['cust']     ?? '');      // '' = All

$cs_rate = (float)($_GET['rate'] ?? 4000);         // KHR per 1 USD (for the summary rows)
if ($cs_rate <= 0) $cs_rate = 4000;

$cs_amtTypes = [
    'total'     => ['Total (P+I+Fee+Penalty)', "'P','I','FE','PE'"],
    'principal' => ['Principal',               "'P'"],
    'interest'  => ['Interest',                "'I'"],
    'fee'       => ['Fee',                     "'FE'"],
    'penalty'   => ['Penalty',                 "'PE'"],
];
$cs_amtType = $_GET['amt'] ?? 'total';
if (!isset($cs_amtTypes[$cs_amtType])) $cs_amtType = 'total';

$cs_export = $_GET['export'] ?? '';
$cs_view   = $_GET['view']   ?? '';
$cs_userBi = $_SESSION['username'] ?? ($_SESSION['user'] ?? ($_SERVER['REMOTE_USER'] ?? 'Guest'));

$cs_title     = 'Loan Repayment Summary by CO';
$cs_pathParts = ['Report Directory', '01-Operational Report', '2.Loan', '01-Loan Repayment', 'Loan Repayment Summary by CO'];
$cs_pathText  = implode(' > ', $cs_pathParts);

$cs_docRoot   = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$cs_thisFile  = realpath(__FILE__);
$cs_directUrl = ($cs_docRoot && $cs_thisFile && strpos($cs_thisFile, $cs_docRoot) === 0)
    ? str_replace('\\', '/', substr($cs_thisFile, strlen($cs_docRoot)))
    : $_SERVER['SCRIPT_NAME'];

$cs_indexUrl = $cs_direct
    ? rtrim(str_replace('\\', '/', dirname(dirname($cs_directUrl))), '/') . '/index.php'
    : 'index.php';

$cs_formAction = $cs_direct ? $cs_directUrl : 'index.php';

/* ============================================================
 * 4. CONNECT (OCI8)
 * ============================================================ */
if (!extension_loaded('oci8')) {
    echo '<div class="alert alert-danger">OCI8 extension not loaded.</div>';
    return;
}

$cs_dsn = "(DESCRIPTION=(ADDRESS=(PROTOCOL=TCP)(HOST=$cs_host)(PORT=$cs_port))"
        . "(CONNECT_DATA=(SERVICE_NAME=$cs_service)))";

$cs_conn = @oci_connect($cs_user, $cs_pass, $cs_dsn, 'AL32UTF8');
if (!$cs_conn) {
    $e = oci_error();
    echo '<div class="alert alert-danger">DB connection failed: ' . cs_h($e['message'] ?? 'unknown error') . '</div>';
    return;
}
@oci_execute(oci_parse($cs_conn, "ALTER SESSION SET NLS_DATE_LANGUAGE='ENGLISH'"));

/* ============================================================
 * 5. DROPDOWN VALUES
 * ============================================================ */
$cs_branchList   = cs_fetchColumn($cs_conn, "SELECT BR.BRANCH_ID||'-'||BR.CODE FROM BRANCH BR ORDER BY BR.BRANCH_ID");
$cs_currencyList = cs_fetchColumn($cs_conn, "SELECT CC.CURR_ID||'-'||CC.CURR_CODE FROM CURRENCY_CODE CC ORDER BY 1");
$cs_custList     = cs_fetchColumn($cs_conn, "SELECT CI.CUST_KEY_NUM||'-'||CI.NAME FROM CUST_INFO CI ORDER BY CI.CUST_KEY_NUM");

/* ============================================================
 * 6. QUERY  (Branch x Currency x Month)
 *    NO.     = number of distinct loan facilities that paid in that month
 *    AMOUNT  = sum of the selected repayment type
 * ============================================================ */
$cs_amtIn = $cs_amtTypes[$cs_amtType][1];   // whitelisted constant, safe to inline

$cs_sql = <<<'SQL'
SELECT BRANCH_ID, BRANCH, CURR, MON,
       COUNT(*) AS CNT,
       SUM(AMT) AS AMT
FROM (
    SELECT
        B.BRANCH_ID AS BRANCH_ID,
        B.BRANCH_ID||'.'||B.CODE AS BRANCH,
        CC.CURR_CODE AS CURR,
        EXTRACT(MONTH FROM TO_DATE(LT.DATE_DONE,'dd-Mon-yy')) AS MON,
        LT.LOAN_FAC_ID AS LOAN_FAC_ID,
        SUM(CASE WHEN LT.PRINCIPAL_INT IN ({AMT_IN}) THEN LT.AMOUNT ELSE 0 END) AS AMT
    FROM LOAN_TRAN LT
    LEFT JOIN LOAN_FACILITY LF ON LT.LOAN_FAC_ID=LF.LOAN_FAC_ID
    LEFT JOIN CURRENCY_CODE CC ON LF.CURR_ID=CC.CURR_ID
    LEFT JOIN CREDIT_FAC_MASTER CFM ON CFM.CREDIT_FAC_ID=LF.CREDIT_FAC_ID
    LEFT JOIN CUST_ACCT CA ON CFM.CUSTACCTID=CA.CUSTACCTID
    LEFT JOIN BRANCH B ON B.BRANCH_ID=CA.BRANCH_ID
    LEFT JOIN (SELECT * FROM CUST_INFO_CUST_ACCT WHERE MAIN='Y') CICA ON CICA.CUSTACCTID=CA.CUSTACCTID
    LEFT JOIN CUST_INFO CI ON CICA.CUST_KEY_NUM=CI.CUST_KEY_NUM
    WHERE EXISTS (SELECT 1 FROM DISBURSEMENT D WHERE D.LOAN_FAC_ID=LF.LOAN_FAC_ID)
    AND  TO_DATE(LT.DATE_DONE,'dd-Mon-yy')>=TO_DATE(:fromDATE, 'YYYY-MM-DD')
    AND  TO_DATE(LT.DATE_DONE,'dd-Mon-yy')<=TO_DATE(:toDATE, 'YYYY-MM-DD')
    AND  CI.CUST_KEY_NUM LIKE NVL(SUBSTR(:cust,0,INSTR(:cust,'-')-1),'%')
    AND  CC.CURR_ID LIKE NVL(SUBSTR(:currency,0,INSTR(:currency,'-')-1),'%')
    AND  B.BRANCH_ID LIKE NVL(SUBSTR(:branch,0,INSTR(:branch,'-')-1),'%')
    AND  NVL(LF.REMARKS,' ')<>'Error'
    GROUP BY B.BRANCH_ID, B.CODE, CC.CURR_CODE,
             EXTRACT(MONTH FROM TO_DATE(LT.DATE_DONE,'dd-Mon-yy')),
             LT.LOAN_FAC_ID
    HAVING SUM(CASE WHEN LT.PRINCIPAL_INT IN ({AMT_IN}) THEN LT.AMOUNT ELSE 0 END) > 0
) X
GROUP BY BRANCH_ID, BRANCH, CURR, MON
ORDER BY CURR, BRANCH_ID, MON
SQL;
$cs_sql = str_replace('{AMT_IN}', $cs_amtIn, $cs_sql);

$cs_branchBind   = ($cs_branch   === '') ? null : $cs_branch;
$cs_currencyBind = ($cs_currency === '') ? null : $cs_currency;
$cs_custBind     = ($cs_cust     === '') ? null : $cs_cust;

$cs_stmt = oci_parse($cs_conn, $cs_sql);
oci_bind_by_name($cs_stmt, ':fromDATE', $cs_fromDt);
oci_bind_by_name($cs_stmt, ':toDATE',   $cs_toDt);
oci_bind_by_name($cs_stmt, ':branch',   $cs_branchBind);
oci_bind_by_name($cs_stmt, ':currency', $cs_currencyBind);
oci_bind_by_name($cs_stmt, ':cust',     $cs_custBind);

if (!@oci_execute($cs_stmt, OCI_NO_AUTO_COMMIT)) {
    $e = oci_error($cs_stmt);
    echo '<div class="alert alert-danger">Query error: ' . cs_h($e['message'] ?? 'unknown error') . '</div>';
    oci_close($cs_conn);
    return;
}

$cs_rows = [];
while ($r = oci_fetch_assoc($cs_stmt)) $cs_rows[] = $r;
oci_free_statement($cs_stmt);
oci_close($cs_conn);

/* ============================================================
 * 7. BUILD PIVOT DATA
 *    $cells[CUR][BRANCH][month] = [count, amount]
 * ============================================================ */
$cells      = [];
$branchSort = [];   // branch label => branch id (for ordering)
foreach ($cs_rows as $r) {
    $cur = $r['CURR']   ?: 'N/A';
    $br  = $r['BRANCH'] ?: 'Unknown';
    $m   = (int)$r['MON'];
    if ($m < 1 || $m > 12) continue;
    $branchSort[$br] = (int)$r['BRANCH_ID'];
    if (!isset($cells[$cur][$br])) $cells[$cur][$br] = cs_emptyMonths();
    $cells[$cur][$br][$m] = [(int)$r['CNT'], (float)$r['AMT']];
}

// Same branch rows in every currency block (zero filled)
asort($branchSort);
$cs_branchLabels = array_keys($branchSort);

// Currency order: KHR first, then USD, then the rest
$cs_curs = array_keys($cells);
usort($cs_curs, function ($a, $b) {
    $w = ['KHR' => 0, 'USD' => 1];
    $wa = $w[$a] ?? 2; $wb = $w[$b] ?? 2;
    return $wa === $wb ? strcmp($a, $b) : $wa <=> $wb;
});

$cs_blocks   = [];   // currency => rows for cs_pivotTable
$cs_curTotal = [];   // currency => month array (native currency)
foreach ($cs_curs as $cur) {
    $rowsOut = [];
    $sum = cs_emptyMonths();
    foreach ($cs_branchLabels as $br) {
        $m = $cells[$cur][$br] ?? cs_emptyMonths();
        for ($i = 1; $i <= 12; $i++) {
            $sum[$i][0] += $m[$i][0];
            $sum[$i][1] += $m[$i][1];
        }
        $rowsOut[] = ['label' => $br, 'm' => $m, 'type' => 'branch'];
    }
    $rowsOut[] = ['label' => 'Total', 'm' => $sum, 'type' => 'total'];
    $cs_blocks[$cur]   = $rowsOut;
    $cs_curTotal[$cur] = $sum;
}

// Summary rows in USD equivalent (KHR / rate, everything else as is)
$cs_summary = [];
$allSum = cs_emptyMonths();
foreach ($cs_curs as $cur) {
    $m = cs_emptyMonths();
    for ($i = 1; $i <= 12; $i++) {
        $amt = $cs_curTotal[$cur][$i][1];
        if ($cur === 'KHR') $amt = $amt / $cs_rate;
        $m[$i] = [$cs_curTotal[$cur][$i][0], $amt];
        $allSum[$i][0] += $m[$i][0];
        $allSum[$i][1] += $m[$i][1];
    }
    $cs_summary[] = ['label' => 'Total (' . $cur . ')', 'm' => $m, 'type' => 'total'];
}
if ($cs_curs) {
    $cs_summary[] = ['label' => 'Total(USD+KHR)', 'm' => $allSum, 'type' => 'total'];
}

$cs_filterText = 'Year: ' . $cs_year
    . ' | Branch: ' . ($cs_branch === '' ? 'All' : $cs_branch)
    . ' | Currency: ' . ($cs_currency === '' ? 'All' : $cs_currency)
    . ' | Amount: ' . $cs_amtTypes[$cs_amtType][0]
    . ' | Rate: ' . cs_fmtNum($cs_rate, 0) . ' KHR/USD'
    . ' | Printed by: ' . $cs_userBi;

/** Whole report body (tables + summary), one place for Screen / Excel / Word */
function cs_reportBody($blocks, $summary, $fs) {
    $o = '';
    foreach ($blocks as $cur => $rows) {
        $o .= cs_pivotTable($cur, 'Branch', $rows, $fs);
    }
    $o .= cs_pivotTable(null, null, $summary, $fs);
    return $o;
}

/* ============================================================
 * 8A. EXCEL EXPORT
 * ============================================================ */
if ($cs_direct && ($cs_export === 'xlsx' || $cs_export === 'excel')) {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="loan_repayment_summary_co_' . date('Ymd_His') . '.xls"');
    echo "\xEF\xBB\xBF<html><head><meta charset='utf-8'></head><body>";
    echo "<p style='font-family:Arial;font-size:11pt'><b>Path:</b> " . cs_h($cs_pathText) . "</p>";
    echo "<p style='font-family:Arial;font-size:11pt'><b>" . cs_h($cs_title) . "</b> | " . cs_h($cs_filterText) . "</p>";
    if (!$cs_rows) {
        echo "<p>No records found for the selected filters.</p>";
    } else {
        echo cs_reportBody($cs_blocks, $cs_summary, '10pt');
    }
    echo "</body></html>";
    exit;
}

/* ============================================================
 * 8B. WORD EXPORT
 * ============================================================ */
if ($cs_direct && ($cs_export === 'word' || $cs_export === 'doc')) {
    header('Content-Type: application/msword; charset=UTF-8');
    header('Content-Disposition: attachment; filename="loan_repayment_summary_co_' . date('Ymd_His') . '.doc"');
    echo "\xEF\xBB\xBF";
    echo "<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>";
    echo "<head><meta charset='utf-8'><title>" . cs_h($cs_title) . "</title>";
    echo "<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]-->";
    echo "<style>
            @page Section1 { size: 841.9pt 595.3pt; mso-page-orientation: landscape; margin: 24pt 24pt 24pt 24pt; }
            div.Section1 { page: Section1; }
            body { font-family: Arial, sans-serif; font-size: 10pt; }
            h2 { font-size: 16pt; color: #243f60; text-align: center; margin: 0 0 4pt 0; }
            p.path { font-size: 9pt; color: #3f5d78; margin: 0 0 4pt 0; }
            p.meta { font-size: 9pt; color: #0f2b45; margin: 0 0 8pt 0; }
          </style></head><body><div class='Section1'>";
    echo "<h2>" . cs_h($cs_title) . "</h2>";
    echo "<p class='path'><b>Path:</b> " . cs_h($cs_pathText) . "</p>";
    echo "<p class='meta'>" . cs_h($cs_filterText) . "</p>";
    if (!$cs_rows) {
        echo "<p>No records found for the selected filters.</p>";
    } else {
        echo cs_reportBody($cs_blocks, $cs_summary, '6pt');
        echo cs_signHtml($cs_userBi, '10pt');
    }
    echo "</div></body></html>";
    exit;
}

/* ============================================================
 * 9. VIEW MODES + LINKS
 * ============================================================ */
$cs_isPrint = ($cs_direct && $cs_export === 'pdf');
$cs_isFull  = ($cs_direct && $cs_view === 'full' && !$cs_isPrint);

$cs_linkParams = $_GET;
unset($cs_linkParams['page'], $cs_linkParams['export'], $cs_linkParams['view']);
$cs_linkParams = array_merge($cs_linkParams, [
    'year' => $cs_year,
    'amt'  => $cs_amtType,
    'rate' => $cs_rate,
]);
$cs_fullUrl = $cs_directUrl . '?' . http_build_query(array_merge($cs_linkParams, ['view' => 'full']));

function cs_pathUrl($indexUrl, $parts, $upTo) {
    $url = $indexUrl . '?page=view_report';
    if ($upTo >= 1) {
        $url .= '&path=' . rawurlencode(implode('|', array_slice($parts, 1, $upTo)));
    }
    return $url;
}
?>
<?php if ($cs_direct): ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= cs_h($cs_title) ?></title>
    <style>
        body { font-family: Arial, 'Segoe UI', Tahoma, sans-serif; margin: 14px; background: #fff; }
    </style>
</head>
<body>
<?php endif; ?>

<style>
    #cs-page { font-family: Arial, 'Segoe UI', Tahoma, sans-serif; font-size: 12px; color: #000; }
    #cs-page * { box-sizing: border-box; }
    #cs-page h2.cs-title { font-size: 18px; color: #243f60; margin: 0 0 6px; text-align: center; }
    #cs-page .cs-path {
        display: flex; flex-wrap: wrap; align-items: center; gap: 6px;
        font-size: 12px; color: #3f5d78; background: #fff;
        border: 1px solid #dbe5f0; border-radius: 6px;
        padding: 8px 12px; margin-bottom: 12px;
    }
    #cs-page .cs-path .sep { color: #9db3c8; }
    #cs-page .cs-path a { color: #2a7da8; text-decoration: none; font-weight: 600; padding: 2px 6px; border-radius: 4px; }
    #cs-page .cs-path a:hover { background: #e6f0fa; text-decoration: underline; }
    #cs-page .cs-path .current { color: #0f2b45; font-weight: 700; padding: 2px 6px; }
    #cs-page .meta {
        font-size: 12px; color: #3f5d78; margin-bottom: 12px;
        padding: 8px 12px; background: #f0f5fc;
        border-left: 4px solid #2a7da8; border-radius: 4px;
    }
    #cs-page .meta span { margin-right: 22px; display: inline-block; }
    #cs-page .meta b { color: #0f2b45; }

    #cs-page .no-data {
        padding: 30px; text-align: center; color: #7a8ea3;
        background: #f7fbff; border: 1px dashed #cfddee; border-radius: 8px;
    }

    #cs-page .toolbar { margin-bottom: 14px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }

    #cs-page .btn {
        height: 32px; padding: 0 16px; border-radius: 8px;
        border: 1px solid #b7c9dd; background: #fff; color: #1e3f5c;
        font-weight: 600; font-size: 12px; cursor: pointer;
        font-family: inherit; display: inline-flex; align-items: center; text-decoration: none;
    }
    #cs-page .btn:hover { background: #e6f0fa; border-color: #7fa3c2; text-decoration: none; color: #1e3f5c; }
    #cs-page .btn-full { background: #ff8c42; border-color: #ff8c42; color: #fff; }
    #cs-page .btn-full:hover { background: #e5762c; border-color: #e5762c; color: #fff; }
    #cs-page .btn-export { background: #243f60; border-color: #243f60; color: #fff; }
    #cs-page .btn-export:hover { background: #31578a; border-color: #31578a; color: #fff; }

    #cs-page .export-box {
        display: inline-flex; align-items: center; gap: 6px; margin: 0;
        padding: 4px 8px; background: #f7fbff;
        border: 1px solid #dbe5f0; border-radius: 8px;
    }
    #cs-page .export-box label {
        margin: 0; font-size: 11px; font-weight: 600; color: #3f5d78;
        text-transform: uppercase; letter-spacing: .4px;
    }
    #cs-page .export-box select {
        height: 32px; padding: 0 10px; border-radius: 6px;
        border: 1px solid #b7c9dd; font-size: 12px; font-family: inherit;
        color: #1e2b3c; background: #fff; width: auto;
    }

    #cs-page .filter-panel {
        background: #f7fbff; border: 1px solid #dbe5f0; border-radius: 8px;
        padding: 12px 16px; margin-bottom: 16px;
        display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end;
    }
    #cs-page .filter-panel .field { display: flex; flex-direction: column; gap: 4px; }
    #cs-page .filter-panel label {
        font-size: 11px; font-weight: 600; color: #3f5d78;
        text-transform: uppercase; letter-spacing: .4px; margin: 0;
    }
    #cs-page .filter-panel input,
    #cs-page .filter-panel select {
        height: 32px; padding: 0 10px; border-radius: 6px;
        border: 1px solid #b7c9dd; font-size: 12px; font-family: inherit;
        color: #1e2b3c; background: #fff; width: auto;
    }
    #cs-page .filter-panel input:focus,
    #cs-page .filter-panel select:focus {
        outline: none; border-color: #2a7da8;
        box-shadow: 0 0 0 2px rgba(42, 125, 168, .15);
    }
    #cs-page .filter-panel .btn-apply {
        background: #31578a; color: #fff; height: 32px; padding: 0 20px;
        border-radius: 6px; font-weight: 600; font-size: 12px;
        cursor: pointer; font-family: inherit; border: 1px solid #31578a;
    }
    #cs-page .filter-panel .btn-apply:hover { background: #243f60; }

    /* 27 columns: always allow horizontal scroll on screen */
    #cs-page .table-scroll { overflow-x: auto; }
    #cs-page .table-scroll table { min-width: 1500px; }

    @media print {
        @page { size: A4 landscape; margin: 8mm; }
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .sidebar, .navbar, .overlay, .search-bar, .page-loader-wrapper { display: none !important; }
        section.content { margin: 0 !important; }
        #cs-page .no-print { display: none !important; }
        #cs-page .table-scroll { overflow: visible !important; }
        #cs-page .table-scroll table { min-width: 0; font-size: 7px !important; }
        #cs-page tr { page-break-inside: avoid; }
    }
</style>

<div id="cs-page">

<?php if ($cs_isPrint): ?>
    <script>
        window.addEventListener('load', function() {
            setTimeout(function() { window.print(); }, 200);
        });
    </script>
<?php endif; ?>

<?php if (!$cs_isPrint && !$cs_isFull): ?>
    <!-- Filters -->
    <form class="filter-panel no-print" method="get" action="<?= cs_h($cs_formAction) ?>">
        <?php if (!$cs_direct): ?>
            <input type="hidden" name="page" value="loanrepayment_summary_by_co_view">
        <?php endif; ?>
        <div class="field">
            <label for="cs_year">Year</label>
            <input type="number" id="cs_year" name="year" min="2000" max="2100" value="<?= (int)$cs_year ?>" style="width:90px;">
        </div>
        <div class="field">
            <label for="cs_branch">Branch</label>
            <select id="cs_branch" name="branch" class="cs-select"><?= cs_opts($cs_branchList, $cs_branch, 'All') ?></select>
        </div>
        <div class="field">
            <label for="cs_currency">Currency</label>
            <select id="cs_currency" name="currency" class="cs-select"><?= cs_opts($cs_currencyList, $cs_currency, 'All') ?></select>
        </div>
        <div class="field">
            <label for="cs_cust">Customer</label>
            <select id="cs_cust" name="cust" class="cs-select"><?= cs_opts($cs_custList, $cs_cust, 'All') ?></select>
        </div>
        <div class="field">
            <label for="cs_amt">Amount</label>
            <select id="cs_amt" name="amt">
                <?php foreach ($cs_amtTypes as $k => $v): ?>
                    <option value="<?= cs_h($k) ?>"<?= $k === $cs_amtType ? ' selected' : '' ?>><?= cs_h($v[0]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="cs_rate">KHR / USD</label>
            <input type="number" id="cs_rate" name="rate" min="1" step="any" value="<?= cs_h($cs_rate) ?>" style="width:90px;">
        </div>
        <button type="submit" class="btn-apply">Apply</button>
    </form>
<?php endif; ?>

<?php if (!$cs_isPrint): ?>
    <!-- Toolbar: choose file type + Export, and Show Full Report -->
    <div class="toolbar no-print">
        <form class="export-box" id="csExportForm" method="get" action="<?= cs_h($cs_directUrl) ?>">
            <input type="hidden" name="year"     value="<?= (int)$cs_year ?>">
            <input type="hidden" name="branch"   value="<?= cs_h($cs_branch) ?>">
            <input type="hidden" name="currency" value="<?= cs_h($cs_currency) ?>">
            <input type="hidden" name="cust"     value="<?= cs_h($cs_cust) ?>">
            <input type="hidden" name="amt"      value="<?= cs_h($cs_amtType) ?>">
            <input type="hidden" name="rate"     value="<?= cs_h($cs_rate) ?>">
            <label for="cs_export_type">Export as</label>
            <select id="cs_export_type" name="export">
                <option value="xlsx">Excel (.xls)</option>
                <option value="word">Word (.doc)</option>
                <option value="pdf">PDF (print)</option>
            </select>
            <button type="submit" class="btn btn-export">⬇ Export</button>
        </form>

        <?php if (!$cs_isFull): ?>
            <a class="btn btn-full" href="<?= cs_h($cs_fullUrl) ?>" target="_blank" rel="noopener">⛶ Show Full Report</a>
        <?php else: ?>
            <a class="btn" href="javascript:window.close()">✕ Close</a>
        <?php endif; ?>
    </div>
    <script>
        (function() {
            var f = document.getElementById('csExportForm');
            if (!f) return;
            f.addEventListener('submit', function() {
                f.target = (f.elements['export'].value === 'pdf') ? '_blank' : '_self';
            });
        })();
    </script>
<?php endif; ?>

<h2 class="cs-title"><?= cs_h($cs_title) ?></h2>

<!-- Report path -->
<div class="cs-path">
    <?php
    $cs_last  = count($cs_pathParts) - 1;
    $cs_links = !$cs_isPrint;
    foreach ($cs_pathParts as $i => $part):
        if ($i > 0) echo '<span class="sep">›</span>';
        if ($i === $cs_last) {
            echo '<span class="current">' . cs_h($part) . '</span>';
        } elseif ($cs_links) {
            echo '<a href="' . cs_h(cs_pathUrl($cs_indexUrl, $cs_pathParts, $i)) . '"'
                . ' title="Open ' . cs_h($part) . ' in Report Directory">' . cs_h($part) . '</a>';
        } else {
            echo '<span>' . cs_h($part) . '</span>';
        }
    endforeach;
    ?>
</div>

<div class="meta">
    <span><b>Year:</b> <?= (int)$cs_year ?></span>
    <span><b>Branch:</b> <?= $cs_branch === '' ? 'All' : cs_h($cs_branch) ?></span>
    <span><b>Currency:</b> <?= $cs_currency === '' ? 'All' : cs_h($cs_currency) ?></span>
    <span><b>Amount:</b> <?= cs_h($cs_amtTypes[$cs_amtType][0]) ?></span>
    <span><b>Rate:</b> <?= cs_h(cs_fmtNum($cs_rate, 0)) ?> KHR/USD</span>
    <span><b>Printed by:</b> <?= cs_h($cs_userBi) ?></span>
</div>

<?php if (!$cs_rows): ?>
    <div class="no-data">📭 No records found for the selected filters.</div>
<?php else: ?>
    <div class="table-scroll">
        <?= cs_reportBody($cs_blocks, $cs_summary, '11px') ?>
    </div>

    <?= cs_signHtml($cs_userBi, '12px') ?>
<?php endif; ?>

</div>

<?php if ($cs_direct): ?>
</body>
</html>
<?php endif; ?>