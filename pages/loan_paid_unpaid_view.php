<?php
/**
 * pages/loan_paid_unpaid_view.php   (OCI8)
 *
 * Opened two ways:
 *   1) Inside the layout : index.php?page=loan_paid_unpaid_view&f_date=...&t_date=...&currency=USD
 *   2) Directly (no layout): pages/loan_paid_unpaid_view.php?view=full | export=xlsx | export=word | export=pdf
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

/* ============================================================
 * 1. DB CREDENTIALS  (move to a config file outside git!)
 * ============================================================ */
$lp_user    = 'ycp';
$lp_pass    = 'Ycp-#168$1987$';
$lp_host    = '192.168.1.100';
$lp_port    = 1521;
$lp_service = 'ycp';

/* ============================================================
 * 2. HELPERS
 * ============================================================ */
function lp_h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function lp_parseDate($v, $default) {
    $v = trim((string)$v);
    foreach (['Y-m-d', 'd-M-Y', 'd/m/Y'] as $f) {
        $dt = DateTime::createFromFormat($f, $v);
        if ($dt) return $dt->format('Y-m-d');
    }
    return $default;
}
function lp_fmtDate($v) {
    if (!$v) return '';
    $ts = strtotime($v);
    return $ts ? date('d-M-Y', $ts) : $v;
}
function lp_fmtNum($v, $dec = 2) { return number_format((float)$v, $dec, '.', ','); }

function lp_fetchColumn($conn, $sql) {
    $out = [];
    $st = oci_parse($conn, $sql);
    if ($st && @oci_execute($st)) {
        while ($r = oci_fetch_row($st)) $out[] = trim((string)$r[0]);
        oci_free_statement($st);
    }
    return $out;
}
function lp_opts($list, $selected, $allLabel = null) {
    $html = $allLabel !== null
        ? '<option value=""' . ($selected === '' ? ' selected' : '') . '>' . lp_h($allLabel) . '</option>' : '';
    foreach ($list as $v) {
        $html .= '<option value="' . lp_h($v) . '"' . ($v === $selected ? ' selected' : '') . '>' . lp_h($v) . '</option>';
    }
    return $html;
}

/** Grouped table with inline styles (Word ignores most external CSS) */
function lp_wordTable($rows, $totalAmt, $totalInt, $totalFee, $totalAll, $dec) {
    $th  = "style='background:#243f60;color:#ffffff;font-weight:bold;border:1px solid #ffffff;padding:4px;text-align:center'";
    $td  = "style='border:1px solid #b7dde8;padding:3px 5px;font-size:9pt'";
    $tdr = "style='border:1px solid #b7dde8;padding:3px 5px;font-size:9pt;text-align:right;font-weight:bold'";

    $o  = "<table border='1' cellspacing='0' cellpadding='0' width='100%' style='border-collapse:collapse;width:100%'>";
    $o .= "<thead><tr bgcolor='#243f60'>";
    foreach (['N','Cust Id','Name Kh','Loan Refno','Repay Date','Repay Amt','Repay Int','Repay Fee','Repay Total'] as $c) {
        $o .= "<th $th>" . lp_h($c) . "</th>";
    }
    $o .= "</tr></thead><tbody>";

    $i = 0;
    foreach ($rows as $r) {
        $i++;
        $o .= "<tr bgcolor='#daeef3'>"
            . "<td $td align='center'>" . $i . "</td>"
            . "<td $td>" . lp_h($r['CUST_ID']) . "</td>"
            . "<td $td>" . lp_h($r['NAME_KH']) . "</td>"
            . "<td $td>" . lp_h($r['LOAN_REFNO']) . "</td>"
            . "<td $td align='center'>" . lp_h(lp_fmtDate($r['REPAY_DATE'])) . "</td>"
            . "<td $tdr>" . lp_fmtNum($r['REPAY_AMT'], $dec) . "</td>"
            . "<td $tdr>" . lp_fmtNum($r['REPAY_INT'], $dec) . "</td>"
            . "<td $tdr>" . lp_fmtNum($r['REPAY_FEE'], $dec) . "</td>"
            . "<td $tdr>" . lp_fmtNum($r['REPAY_TOTAL'], $dec) . "</td>"
            . "</tr>";
    }
    $o .= "<tr bgcolor='#243f60'>"
        . "<td colspan='5' align='right' style='color:#ffffff;font-weight:bold;padding:5px 6px'>Grand Total:</td>"
        . "<td style='color:#ffffff;font-weight:bold;text-align:right;padding:5px'>" . lp_fmtNum($totalAmt, $dec) . "</td>"
        . "<td style='color:#ffffff;font-weight:bold;text-align:right;padding:5px'>" . lp_fmtNum($totalInt, $dec) . "</td>"
        . "<td style='color:#ffffff;font-weight:bold;text-align:right;padding:5px'>" . lp_fmtNum($totalFee, $dec) . "</td>"
        . "<td style='color:#ffffff;font-weight:bold;text-align:right;padding:5px'>" . lp_fmtNum($totalAll, $dec) . "</td></tr>";
    $o .= "</tbody></table>";
    return $o;
}

/* ============================================================
 * 3. MODE + PARAMETERS
 * ============================================================ */
$lp_direct = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__);

$lp_today   = date('Y-m-d');
$lp_fromDt  = lp_parseDate($_GET['f_date'] ?? '', $lp_today);
$lp_toDt    = lp_parseDate($_GET['t_date'] ?? '', $lp_today);
$lp_branch  = trim($_GET['branch']   ?? '');      // '' = All
$lp_currency= trim($_GET['currency'] ?? '');      // '' = All
$lp_export  = $_GET['export'] ?? '';
$lp_view    = $_GET['view']   ?? '';
$lp_userBi  = $_SESSION['username'] ?? ($_SESSION['user'] ?? ($_SERVER['REMOTE_USER'] ?? 'Guest'));

$lp_pathParts = ['Report Directory', '01-Operational Report', '2.Loan', '23-Loan Paid UnPaid', 'Loan Paid UnPaid'];
$lp_pathText  = implode(' > ', $lp_pathParts);

$lp_docRoot   = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$lp_thisFile  = realpath(__FILE__);
$lp_directUrl = ($lp_docRoot && $lp_thisFile && strpos($lp_thisFile, $lp_docRoot) === 0)
    ? str_replace('\\', '/', substr($lp_thisFile, strlen($lp_docRoot)))
    : $_SERVER['SCRIPT_NAME'];

$lp_indexUrl = $lp_direct
    ? rtrim(str_replace('\\', '/', dirname(dirname($lp_directUrl))), '/') . '/index.php'
    : 'index.php';

$lp_formAction = $lp_direct ? $lp_directUrl : 'index.php';

/* ============================================================
 * 4. CONNECT (OCI8)
 * ============================================================ */
if (!extension_loaded('oci8')) {
    echo '<div class="alert alert-danger">OCI8 extension not loaded.</div>';
    return;
}

$lp_dsn = "(DESCRIPTION=(ADDRESS=(PROTOCOL=TCP)(HOST=$lp_host)(PORT=$lp_port))"
        . "(CONNECT_DATA=(SERVICE_NAME=$lp_service)))";

$lp_conn = @oci_connect($lp_user, $lp_pass, $lp_dsn, 'AL32UTF8');
if (!$lp_conn) {
    $e = oci_error();
    echo '<div class="alert alert-danger">DB connection failed: ' . lp_h($e['message'] ?? 'unknown error') . '</div>';
    return;
}
@oci_execute(oci_parse($lp_conn, "ALTER SESSION SET NLS_DATE_LANGUAGE='ENGLISH'"));

/* ============================================================
 * 5. DROPDOWN VALUES
 * ============================================================ */
$lp_branchList   = lp_fetchColumn($lp_conn, "SELECT BR.BRANCH_ID||'-'||BR.CODE FROM BRANCH BR ORDER BY BR.BRANCH_ID");
$lp_currencyList = lp_fetchColumn($lp_conn, "SELECT CC.CURR_ID||'-'||CC.CURR_CODE FROM CURRENCY_CODE CC ORDER BY 1");

/* ============================================================
 * 6. QUERY  (same logic as the BIP XML)
 * ============================================================ */
$lp_sql = <<<'SQL'
SELECT
    CA.REFNO AS CUST_ID,
    CC.DESCRIPTION AS CURRENCY,
    CID.NAME AS NAME_KH,
    S.REF_NO AS LOAN_REFNO,
    S.REPAY_DATE AS REPAY_DATE,
    S.REPAY_AMT - S.PAID_AMT AS REPAY_AMT,
    S.REPAY_INT - S.PAID_INT AS REPAY_INT,
    S.TRNFEE   - S.FEEPAID  AS REPAY_FEE,
    S.REPAY_AMT - S.PAID_AMT + S.REPAY_INT - S.PAID_INT + S.TRNFEE - S.FEEPAID AS REPAY_TOTAL
FROM SCHEDULES S
LEFT JOIN LOAN_FACILITY L ON L.LOAN_FAC_ID = S.LOAN_FAC_ID
LEFT JOIN CREDIT_FAC_MASTER CFM ON CFM.CREDIT_FAC_ID = L.CREDIT_FAC_ID
LEFT JOIN CUST_ACCT CA ON CA.CUSTACCTID = CFM.CUSTACCTID
LEFT JOIN CUST_INFO_CUST_ACCT CICA ON CICA.CUSTACCTID = CA.CUSTACCTID
LEFT JOIN CUST_INFO CI ON CI.CUST_KEY_NUM = CICA.CUST_KEY_NUM
LEFT JOIN CUST_INFO_DETAIL CID ON CID.CUST_ID = CI.CUST_KEY_NUM
LEFT JOIN BRANCH BR ON BR.BRANCH_ID = CA.BRANCH_ID
LEFT JOIN CURRENCY_CODE CC ON CC.CURR_ID = L.CURR_ID
WHERE TO_DATE(S.REPAY_DATE) >= TO_DATE(:f_date,'YYYY-MM-DD')
  AND TO_DATE(S.REPAY_DATE) <= TO_DATE(:t_date,'YYYY-MM-DD')
  AND S.PRPL_PAID_STATUS = 'N'
  AND CICA.MAIN = 'Y'
  AND BR.BRANCH_ID LIKE NVL(SUBSTR(:branch,0,INSTR(:branch,'-')-1),'%')
  AND CC.CURR_ID  LIKE NVL(SUBSTR(:currency,0,INSTR(:currency,'-')-1),'%')
ORDER BY S.REPAY_DATE ASC
SQL;

$lp_branchBind   = ($lp_branch   === '') ? null : $lp_branch;
$lp_currencyBind = ($lp_currency === '') ? null : $lp_currency;

$lp_stmt = oci_parse($lp_conn, $lp_sql);
oci_bind_by_name($lp_stmt, ':f_date',   $lp_fromDt);
oci_bind_by_name($lp_stmt, ':t_date',   $lp_toDt);
oci_bind_by_name($lp_stmt, ':branch',   $lp_branchBind);
oci_bind_by_name($lp_stmt, ':currency', $lp_currencyBind);

if (!@oci_execute($lp_stmt, OCI_NO_AUTO_COMMIT)) {
    $e = oci_error($lp_stmt);
    echo '<div class="alert alert-danger">Query error: ' . lp_h($e['message'] ?? 'unknown error') . '</div>';
    oci_close($lp_conn);
    return;
}

$lp_rows = [];
while ($r = oci_fetch_assoc($lp_stmt)) $lp_rows[] = $r;
oci_free_statement($lp_stmt);
oci_close($lp_conn);

/* ============================================================
 * 7. TOTALS
 * ============================================================ */
$lp_dec = 2;
$lp_totalAmt = 0; $lp_totalInt = 0; $lp_totalFee = 0; $lp_totalAll = 0;
foreach ($lp_rows as $r) {
    $lp_totalAmt += (float)$r['REPAY_AMT'];
    $lp_totalInt += (float)$r['REPAY_INT'];
    $lp_totalFee += (float)$r['REPAY_FEE'];
    $lp_totalAll += (float)$r['REPAY_TOTAL'];
}

$lp_filterText = 'From ' . lp_fmtDate($lp_fromDt) . ' to ' . lp_fmtDate($lp_toDt)
    . ' | Branch: ' . ($lp_branch === '' ? 'All' : $lp_branch)
    . ' | Currency: ' . ($lp_currency === '' ? 'All' : $lp_currency)
    . ' | Printed by: ' . $lp_userBi;

/* ============================================================
 * 8A. EXCEL EXPORT (direct only)
 * ============================================================ */
if ($lp_direct && ($lp_export === 'xlsx' || $lp_export === 'excel')) {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="loan_paid_unpaid_' . date('Ymd_His') . '.xls"');
    echo "\xEF\xBB\xBF<html><head><meta charset='utf-8'></head><body>";
    echo "<table border='1' cellpadding='4' cellspacing='0' style='font-family:Arial;font-size:11pt'>";
    echo "<tr><td colspan='9'><b>Path:</b> " . lp_h($lp_pathText) . "</td></tr>";
    echo "<tr><td colspan='9'><b>Loan Paid / UnPaid</b> | " . lp_h($lp_filterText) . "</td></tr>";
    echo "<thead><tr style='background:#1f6390;color:#fff;font-weight:bold'>";
    foreach (['N','Cust Id','Name Kh','Loan Refno','Repay Date','Repay Amt','Repay Int','Repay Fee','Repay Total'] as $c)
        echo "<th>" . lp_h($c) . "</th>";
    echo "</tr></thead><tbody>";
    $i = 0;
    foreach ($lp_rows as $r) {
        $i++;
        echo "<tr><td>$i</td>"
            . "<td>" . lp_h($r['CUST_ID']) . "</td>"
            . "<td>" . lp_h($r['NAME_KH']) . "</td>"
            . "<td>" . lp_h($r['LOAN_REFNO']) . "</td>"
            . "<td>" . lp_h(lp_fmtDate($r['REPAY_DATE'])) . "</td>"
            . "<td align='right'>" . lp_fmtNum($r['REPAY_AMT'], $lp_dec) . "</td>"
            . "<td align='right'>" . lp_fmtNum($r['REPAY_INT'], $lp_dec) . "</td>"
            . "<td align='right'>" . lp_fmtNum($r['REPAY_FEE'], $lp_dec) . "</td>"
            . "<td align='right'>" . lp_fmtNum($r['REPAY_TOTAL'], $lp_dec) . "</td></tr>";
    }
    echo "<tr style='background:#e2ecf9;font-weight:bold'><td colspan='5'>TOTAL</td>"
        . "<td align='right'>" . lp_fmtNum($lp_totalAmt, $lp_dec) . "</td>"
        . "<td align='right'>" . lp_fmtNum($lp_totalInt, $lp_dec) . "</td>"
        . "<td align='right'>" . lp_fmtNum($lp_totalFee, $lp_dec) . "</td>"
        . "<td align='right'>" . lp_fmtNum($lp_totalAll, $lp_dec) . "</td></tr>";
    echo "</tbody></table></body></html>";
    exit;
}

/* ============================================================
 * 8B. WORD EXPORT (direct only) — landscape .doc
 * ============================================================ */
if ($lp_direct && ($lp_export === 'word' || $lp_export === 'doc')) {
    header('Content-Type: application/msword; charset=UTF-8');
    header('Content-Disposition: attachment; filename="loan_paid_unpaid_' . date('Ymd_His') . '.doc"');
    echo "\xEF\xBB\xBF";
    echo "<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>";
    echo "<head><meta charset='utf-8'><title>Loan Paid / UnPaid</title>";
    echo "<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]-->";
    echo "<style>
            @page Section1 { size: 841.9pt 595.3pt; mso-page-orientation: landscape; margin: 36pt 36pt 36pt 36pt; }
            div.Section1 { page: Section1; }
            body { font-family: Arial, sans-serif; font-size: 10pt; }
            h2 { font-size: 16pt; color: #243f60; text-align: center; margin: 0 0 4pt 0; }
            p.path { font-size: 9pt; color: #3f5d78; margin: 0 0 4pt 0; }
            p.meta { font-size: 9pt; color: #0f2b45; margin: 0 0 8pt 0; }
            table.sign { margin-top: 30pt; width: 100%; }
            table.sign td { text-align: center; font-size: 10pt; padding-top: 20pt; }
          </style></head><body><div class='Section1'>";
    echo "<h2>Loan Paid / UnPaid</h2>";
    echo "<p class='path'><b>Path:</b> " . lp_h($lp_pathText) . "</p>";
    echo "<p class='meta'>" . lp_h($lp_filterText) . "</p>";
    if (!$lp_rows) {
        echo "<p>No records found for the selected filters.</p>";
    } else {
        echo lp_wordTable($lp_rows, $lp_totalAmt, $lp_totalInt, $lp_totalFee, $lp_totalAll, $lp_dec);
        echo "<table class='sign'><tr>
                <td>Date:......./......./201...<br><b>Verified by</b><br><br><br>......................</td>
                <td>Date:......./......./201...<br><b>Check by</b><br><br><br>......................</td>
                <td>Date:......./......./201...<br><b>Prepared: " . lp_h($lp_userBi) . "</b><br><br><br>......................</td>
              </tr></table>";
    }
    echo "</div></body></html>";
    exit;
}

/* ============================================================
 * 9. VIEW MODES + LINKS
 * ============================================================ */
$lp_isPrint = ($lp_direct && $lp_export === 'pdf');
$lp_isFull  = ($lp_direct && $lp_view === 'full' && !$lp_isPrint);

$lp_linkParams = $_GET;
unset($lp_linkParams['page'], $lp_linkParams['export'], $lp_linkParams['view']);
$lp_linkParams = array_merge($lp_linkParams, [
    'f_date' => $lp_fromDt,
    't_date' => $lp_toDt,
]);
$lp_fullUrl = $lp_directUrl . '?' . http_build_query(array_merge($lp_linkParams, ['view' => 'full']));

function lp_pathUrl($indexUrl, $parts, $upTo) {
    $url = $indexUrl . '?page=view_report';
    if ($upTo >= 1) {
        $url .= '&path=' . rawurlencode(implode('|', array_slice($parts, 1, $upTo)));
    }
    return $url;
}
?>
<?php if ($lp_direct): ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Loan Paid / UnPaid</title>
    <style>
        body { font-family: Arial, 'Segoe UI', Tahoma, sans-serif; margin: 14px; background: #fff; }
    </style>
</head>
<body>
<?php endif; ?>

<style>
    /* Scoped to #lp-page so it cannot break the AdminBSB theme */
    #lp-page { font-family: Arial, 'Segoe UI', Tahoma, sans-serif; font-size: 12px; color: #000; }
    #lp-page * { box-sizing: border-box; }

    #lp-page h2.lp-title { font-size: 18px; color: #243f60; margin: 0 0 6px; text-align: center; }

    #lp-page .lp-path {
        display: flex; flex-wrap: wrap; align-items: center; gap: 6px;
        font-size: 12px; color: #3f5d78; background: #fff;
        border: 1px solid #dbe5f0; border-radius: 6px;
        padding: 8px 12px; margin-bottom: 12px;
    }
    #lp-page .lp-path .sep { color: #9db3c8; }
    #lp-page .lp-path a { color: #2a7da8; text-decoration: none; font-weight: 600; padding: 2px 6px; border-radius: 4px; }
    #lp-page .lp-path a:hover { background: #e6f0fa; text-decoration: underline; }
    #lp-page .lp-path .current { color: #0f2b45; font-weight: 700; padding: 2px 6px; }

    #lp-page .meta {
        font-size: 12px; color: #3f5d78; margin-bottom: 12px;
        padding: 8px 12px; background: #f0f5fc;
        border-left: 4px solid #2a7da8; border-radius: 4px;
    }
    #lp-page .meta span { margin-right: 22px; display: inline-block; }
    #lp-page .meta b { color: #0f2b45; }

    /* Table styling */
    #lp-page table.lp { border-collapse: collapse; width: 100%; table-layout: auto; background: #fff; }
    #lp-page table.lp thead th {
        background: #243f60; color: #fff; font-weight: 700;
        font-size: 13px; padding: 8px 6px; text-align: center;
        border: 1px solid #fff; white-space: nowrap; cursor: pointer;
        position: relative; user-select: none;
    }
    #lp-page table.lp thead th:hover { background: #31578a; }
    #lp-page table.lp thead th .sort-icon { margin-left: 4px; font-size: 10px; opacity: 0.5; }
    #lp-page table.lp thead th.sort-asc .sort-icon { opacity: 1; }
    #lp-page table.lp thead th.sort-desc .sort-icon { opacity: 1; }
    
    #lp-page table.lp tr.line td {
        background: #daeef3; border: 1px solid #b7dde8;
        padding: 4px 8px; font-size: 12px; vertical-align: middle;
    }
    #lp-page table.lp td.c { text-align: center; white-space: nowrap; }
    #lp-page table.lp td.amt { text-align: right; font-weight: 700; white-space: nowrap; padding-right: 10px; }
    #lp-page table.lp td.name { font-family: 'Khmer OS Battambang', 'Khmer OS', sans-serif; }

    #lp-page table.lp tr.grand td {
        background: #243f60; color: #fff; font-weight: 700;
        font-size: 13px; padding: 7px 10px; border: 1px solid #243f60;
    }
    #lp-page table.lp tr.grand td.blank { background: #fff; border: none; }
    #lp-page table.lp tr.grand td.tlabel { text-align: right; font-family: 'Times New Roman', Times, serif; font-size: 15px; }
    #lp-page table.lp tr.grand td.amt { text-align: right; }

    /* Signature block */
    #lp-page .sign-block {
        margin-top: 40px;
        display: flex; justify-content: space-around; text-align: center;
        font-size: 12px; color: #0f2b45;
    }
    #lp-page .sign-block .col { flex: 1; }
    #lp-page .sign-block .col .dots { margin-top: 60px; color: #666; letter-spacing: 1px; }
    #lp-page .sign-block .col b { display: block; margin-top: 4px; }

    #lp-page .no-data {
        padding: 30px; text-align: center; color: #7a8ea3;
        background: #f7fbff; border: 1px dashed #cfddee; border-radius: 8px;
    }

    /* Toolbar and Search Bar */
    #lp-page .toolbar { margin-bottom: 14px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    
    #lp-page .search-box {
        display: flex; align-items: center; height: 32px; padding: 0 10px;
        border: 1px solid #b7c9dd; border-radius: 8px; background: #fff;
        flex-grow: 1; max-width: 300px;
    }
    #lp-page .search-box input {
        border: none; outline: none; font-size: 12px; width: 100%; font-family: inherit;
    }
    #lp-page .search-box i { color: #7fa3c2; font-size: 16px; margin-right: 6px; }

    #lp-page .btn {
        height: 32px; padding: 0 16px; border-radius: 8px;
        border: 1px solid #b7c9dd; background: #fff; color: #1e3f5c;
        font-weight: 600; font-size: 12px; cursor: pointer;
        font-family: inherit; display: inline-flex; align-items: center; text-decoration: none;
    }
    #lp-page .btn:hover { background: #e6f0fa; border-color: #7fa3c2; text-decoration: none; color: #1e3f5c; }
    #lp-page .btn-full { background: #ff8c42; border-color: #ff8c42; color: #fff; }
    #lp-page .btn-full:hover { background: #e5762c; border-color: #e5762c; color: #fff; }
    #lp-page .btn-export { background: #243f60; border-color: #243f60; color: #fff; }
    #lp-page .btn-export:hover { background: #31578a; border-color: #31578a; color: #fff; }

    #lp-page .export-box {
        display: inline-flex; align-items: center; gap: 6px; margin: 0;
        padding: 4px 8px; background: #f7fbff;
        border: 1px solid #dbe5f0; border-radius: 8px;
    }
    #lp-page .export-box label {
        margin: 0; font-size: 11px; font-weight: 600; color: #3f5d78;
        text-transform: uppercase; letter-spacing: .4px;
    }
    #lp-page .export-box select {
        height: 32px; padding: 0 10px; border-radius: 6px;
        border: 1px solid #b7c9dd; font-size: 12px; font-family: inherit;
        color: #1e2b3c; background: #fff; width: auto;
    }

    #lp-page .filter-panel {
        background: #f7fbff; border: 1px solid #dbe5f0; border-radius: 8px;
        padding: 12px 16px; margin-bottom: 16px;
        display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end;
    }
    #lp-page .filter-panel .field { display: flex; flex-direction: column; gap: 4px; }
    #lp-page .filter-panel label {
        font-size: 11px; font-weight: 600; color: #3f5d78;
        text-transform: uppercase; letter-spacing: .4px; margin: 0;
    }
    #lp-page .filter-panel input,
    #lp-page .filter-panel select {
        height: 32px; padding: 0 10px; border-radius: 6px;
        border: 1px solid #b7c9dd; font-size: 12px; font-family: inherit;
        color: #1e2b3c; background: #fff; width: auto;
    }
    #lp-page .filter-panel input:focus,
    #lp-page .filter-panel select:focus {
        outline: none; border-color: #2a7da8;
        box-shadow: 0 0 0 2px rgba(42, 125, 168, .15);
    }
    #lp-page .filter-panel .btn-apply {
        background: #31578a; color: #fff; height: 32px; padding: 0 20px;
        border-radius: 6px; font-weight: 600; font-size: 12px;
        cursor: pointer; font-family: inherit; border: 1px solid #31578a;
    }
    #lp-page .filter-panel .btn-apply:hover { background: #243f60; }

    #lp-page .table-scroll { overflow-x: auto; }
    #lp-page .table-scroll.limited {
        max-height: 520px; overflow-y: auto;
        border: 1px solid #dbe5f0; border-radius: 6px;
    }
    #lp-page .table-scroll.limited thead th { position: sticky; top: 0; z-index: 2; }

    @media print {
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .sidebar, .navbar, .overlay, .search-bar, .page-loader-wrapper { display: none !important; }
        section.content { margin: 0 !important; }
        #lp-page .no-print { display: none !important; }
        #lp-page .table-scroll.limited { max-height: none !important; overflow: visible !important; border: none; }
        #lp-page table.lp tr.line { page-break-inside: avoid; }
    }
</style>

<div id="lp-page">

<?php if ($lp_isPrint): ?>
    <script>
        window.addEventListener('load', function() {
            setTimeout(function() { window.print(); }, 200);
        });
    </script>
<?php endif; ?>

<?php if (!$lp_isPrint && !$lp_isFull): ?>
    <!-- Filters -->
    <form class="filter-panel no-print" method="get" action="<?= lp_h($lp_formAction) ?>">
        <?php if (!$lp_direct): ?>
            <input type="hidden" name="page" value="loan_paid_unpaid_view">
        <?php endif; ?>
        <div class="field">
            <label for="lp_f_date">From Date</label>
            <input type="date" id="lp_f_date" name="f_date" value="<?= lp_h($lp_fromDt) ?>">
        </div>
        <div class="field">
            <label for="lp_t_date">To Date</label>
            <input type="date" id="lp_t_date" name="t_date" value="<?= lp_h($lp_toDt) ?>">
        </div>
        <div class="field">
            <label for="lp_branch">Branch</label>
            <select id="lp_branch" name="branch" class="lp-select"><?= lp_opts($lp_branchList, $lp_branch, 'All') ?></select>
        </div>
        <div class="field">
            <label for="lp_currency">Currency</label>
            <select id="lp_currency" name="currency" class="lp-select"><?= lp_opts($lp_currencyList, $lp_currency, 'All') ?></select>
        </div>
        <button type="submit" class="btn-apply">Apply</button>
    </form>
<?php endif; ?>

<?php if (!$lp_isPrint): ?>
    <!-- Toolbar: Search, choose file type + Export, and Show Full Report -->
    <div class="toolbar no-print">
        
        <!-- Search Box (Added) -->
        <div class="search-box">
            <i class="material-icons" style="font-size:16px;">search</i>
            <input type="text" id="lp_search" placeholder="Search table..." autocomplete="off">
        </div>

        <form class="export-box" id="lpExportForm" method="get" action="<?= lp_h($lp_directUrl) ?>">
            <input type="hidden" name="f_date"   value="<?= lp_h($lp_fromDt) ?>">
            <input type="hidden" name="t_date"   value="<?= lp_h($lp_toDt) ?>">
            <input type="hidden" name="branch"   value="<?= lp_h($lp_branch) ?>">
            <input type="hidden" name="currency" value="<?= lp_h($lp_currency) ?>">
            <label for="lp_export_type">Export as</label>
            <select id="lp_export_type" name="export">
                <option value="xlsx">Excel (.xls)</option>
                <option value="word">Word (.doc)</option>
                <option value="pdf">PDF (print)</option>
            </select>
            <button type="submit" class="btn btn-export">⬇ Export</button>
        </form>

        <?php if (!$lp_isFull): ?>
            <a class="btn btn-full" href="<?= lp_h($lp_fullUrl) ?>" target="_blank" rel="noopener">⛶ Show Full Report</a>
        <?php else: ?>
            <a class="btn" href="javascript:window.close()">✕ Close</a>
        <?php endif; ?>
    </div>
    <script>
        (function() {
            var f = document.getElementById('lpExportForm');
            if (!f) return;
            f.addEventListener('submit', function() {
                f.target = (f.elements['export'].value === 'pdf') ? '_blank' : '_self';
            });
        })();
    </script>
<?php endif; ?>

<h2 class="lp-title">Loan Paid / UnPaid</h2>

<!-- Report path: click a folder to open it in the Report Directory -->
<div class="lp-path">
    <?php
    $lp_last  = count($lp_pathParts) - 1;
    $lp_links = !$lp_isPrint;
    foreach ($lp_pathParts as $i => $part):
        if ($i > 0) echo '<span class="sep">›</span>';
        if ($i === $lp_last) {
            echo '<span class="current">' . lp_h($part) . '</span>';
        } elseif ($lp_links) {
            echo '<a href="' . lp_h(lp_pathUrl($lp_indexUrl, $lp_pathParts, $i)) . '"'
                . ' title="Open ' . lp_h($part) . ' in Report Directory">' . lp_h($part) . '</a>';
        } else {
            echo '<span>' . lp_h($part) . '</span>';
        }
    endforeach;
    ?>
</div>

<div class="meta">
    <span><b>From:</b> <?= lp_h(lp_fmtDate($lp_fromDt)) ?></span>
    <span><b>To:</b> <?= lp_h(lp_fmtDate($lp_toDt)) ?></span>
    <span><b>Branch:</b> <?= $lp_branch === '' ? 'All' : lp_h($lp_branch) ?></span>
    <span><b>Currency:</b> <?= $lp_currency === '' ? 'All' : lp_h($lp_currency) ?></span>
    <span><b>Printed by:</b> <?= lp_h($lp_userBi) ?></span>
    <span><b>Records:</b> <span id="lp_record_count"><?= count($lp_rows) ?></span></span>
</div>

<?php if (!$lp_rows): ?>
    <div class="no-data">📭 No records found for the selected filters.</div>
<?php else: ?>
    <?php $lp_limited = (!$lp_direct); ?>
    <div class="table-scroll<?= $lp_limited ? ' limited' : '' ?>">
        <table class="lp" id="lp_data_table">
            <thead>
                <tr>
                    <th onclick="sortTable(0)" data-type="num">N <span class="sort-icon">▲▼</span></th>
                    <th onclick="sortTable(1)" data-type="str">Cust Id <span class="sort-icon">▲▼</span></th>
                    <th onclick="sortTable(2)" data-type="str">Name Kh <span class="sort-icon">▲▼</span></th>
                    <th onclick="sortTable(3)" data-type="str">Loan Refno <span class="sort-icon">▲▼</span></th>
                    <th onclick="sortTable(4)" data-type="date">Repay Date <span class="sort-icon">▲▼</span></th>
                    <th onclick="sortTable(5)" data-type="num">Repay Amt <span class="sort-icon">▲▼</span></th>
                    <th onclick="sortTable(6)" data-type="num">Repay Int <span class="sort-icon">▲▼</span></th>
                    <th onclick="sortTable(7)" data-type="num">Repay Fee <span class="sort-icon">▲▼</span></th>
                    <th onclick="sortTable(8)" data-type="num">Repay Total <span class="sort-icon">▲▼</span></th>
                </tr>
            </thead>
            <tbody id="lp_tbody">
                <?php $i = 0; foreach ($lp_rows as $r): $i++; ?>
                    <tr class="line">
                        <td class="c"><?= $i ?></td>
                        <td><?= lp_h($r['CUST_ID']) ?></td>
                        <td class="name"><?= lp_h($r['NAME_KH']) ?></td>
                        <td><?= lp_h($r['LOAN_REFNO']) ?></td>
                        <td class="c" data-sort="<?= strtotime($r['REPAY_DATE']) ?>"><?= lp_h(lp_fmtDate($r['REPAY_DATE'])) ?></td>
                        <td class="amt"><?= lp_fmtNum($r['REPAY_AMT'], $lp_dec) ?></td>
                        <td class="amt"><?= lp_fmtNum($r['REPAY_INT'], $lp_dec) ?></td>
                        <td class="amt"><?= lp_fmtNum($r['REPAY_FEE'], $lp_dec) ?></td>
                        <td class="amt"><?= lp_fmtNum($r['REPAY_TOTAL'], $lp_dec) ?></td>
                    </tr>
                <?php endforeach; ?>

                <tr class="grand">
                    <td colspan="5" class="tlabel">Total:</td>
                    <td class="amt"><?= lp_fmtNum($lp_totalAmt, $lp_dec) ?></td>
                    <td class="amt"><?= lp_fmtNum($lp_totalInt, $lp_dec) ?></td>
                    <td class="amt"><?= lp_fmtNum($lp_totalFee, $lp_dec) ?></td>
                    <td class="amt"><?= lp_fmtNum($lp_totalAll, $lp_dec) ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Signature block -->
    <div class="sign-block">
        <div class="col">
            <div>Date:......./......./201...</div>
            <b>Verified by</b>
            <div class="dots">......................</div>
        </div>
        <div class="col">
            <div>Date:......./......./201...</div>
            <b>Check by</b>
            <div class="dots">......................</div>
        </div>
        <div class="col">
            <div>Date:......./......./201...</div>
            <b>Prepared: <?= lp_h($lp_userBi) ?></b>
            <div class="dots">......................</div>
        </div>
    </div>

    <!-- Added Script for Search and Sort -->
    <?php if (!$lp_isPrint): ?>
    <script>
        // ==========================================
        // 1. SEARCH FUNCTIONALITY
        // ==========================================
        document.getElementById('lp_search').addEventListener('keyup', function() {
            var searchTerm = this.value.toLowerCase();
            var rows = document.querySelectorAll('#lp_tbody tr.line');
            var visibleCount = 0;

            rows.forEach(function(row) {
                var text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Update the record count in the meta box
            document.getElementById('lp_record_count').textContent = visibleCount;
        });

        // ==========================================
        // 2. SORT FUNCTIONALITY
        // ==========================================
        var sortDirections = {}; // Track sort direction per column

        function sortTable(colIndex) {
            var table = document.getElementById('lp_data_table');
            var tbody = document.getElementById('lp_tbody');
            var rows = Array.from(tbody.querySelectorAll('tr.line'));
            var th = table.querySelectorAll('thead th')[colIndex];
            var type = th.getAttribute('data-type') || 'str';
            
            // Toggle direction
            var dir = sortDirections[colIndex] === 'asc' ? 'desc' : 'asc';
            sortDirections[colIndex] = dir;

            // Update header icons
            table.querySelectorAll('thead th').forEach(function(h, i) {
                h.classList.remove('sort-asc', 'sort-desc');
                if (i === colIndex) {
                    h.classList.add('sort-' + dir);
                    h.querySelector('.sort-icon').textContent = dir === 'asc' ? '▲' : '▼';
                } else {
                    h.querySelector('.sort-icon').textContent = '▲▼';
                }
            });

            // Sort rows
            rows.sort(function(a, b) {
                var valA, valB;

                if (colIndex === 4) { // Date column (uses custom data-sort attribute)
                    valA = parseInt(a.children[colIndex].getAttribute('data-sort') || 0);
                    valB = parseInt(b.children[colIndex].getAttribute('data-sort') || 0);
                } else if (type === 'num') {
                    // Strip non-numeric characters (commas) before converting to float
                    valA = parseFloat(a.children[colIndex].textContent.replace(/,/g, '')) || 0;
                    valB = parseFloat(b.children[colIndex].textContent.replace(/,/g, '')) || 0;
                } else {
                    // String comparison
                    valA = a.children[colIndex].textContent.trim().toLowerCase();
                    valB = b.children[colIndex].textContent.trim().toLowerCase();
                }

                if (valA < valB) return dir === 'asc' ? -1 : 1;
                if (valA > valB) return dir === 'asc' ? 1 : -1;
                return 0;
            });

            // Re-append rows in new order
            rows.forEach(function(row) { tbody.appendChild(row); });
            
            // Keep the grand total row at the bottom
            var grandTotalRow = tbody.querySelector('tr.grand');
            if(grandTotalRow) tbody.appendChild(grandTotalRow);
        }
    </script>
    <?php endif; ?>

<?php endif; ?>

</div>

<?php if ($lp_direct): ?>
</body>
</html>
<?php endif; ?>