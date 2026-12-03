<?php
/**
 * pages/loanrepayment_summary_by_co_view.php   (OCI8)
 *
 * Opened two ways:
 *   1) Inside the layout : index.php?page=loanrepayment_summary_by_co_view&f_date=...&t_date=...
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

function cs_parseDate($v, $default) {
    $v = trim((string)$v);
    foreach (['Y-m-d', 'd-M-Y', 'd/m/Y'] as $f) {
        $dt = DateTime::createFromFormat($f, $v);
        if ($dt) return $dt->format('Y-m-d');
    }
    return $default;
}
function cs_fmtDate($v) {
    if (!$v) return '';
    $ts = strtotime($v);
    return $ts ? date('d-M-y', $ts) : $v;
}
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

/** Grouped table with inline styles (Word ignores most external CSS) */
function cs_wordTable($groups, $grandTotal, $dec) {
    $th  = "style='background:#eef3fa;color:#0f2b45;font-weight:bold;border:1px solid #ffffff;padding:4px;text-align:center;font-size:9pt;'";
    $td  = "style='border:1px solid #b7dde8;padding:3px 5px;font-size:9pt;'";
    $tdr = "style='border:1px solid #b7dde8;padding:3px 5px;font-size:9pt;text-align:right;'";
    $bth = "style='background:#fff;color:#d62839;font-weight:bold;padding:4px;text-align:left;font-size:10pt;'";

    $o  = "<table border='1' cellspacing='0' cellpadding='0' width='100%' style='border-collapse:collapse;width:100%; font-family: Arial, sans-serif;'>";
    
    foreach ($groups as $g) {
        $o .= "<tr><td colspan='6' $bth>Branch: " . cs_h($g['branch']) . "</td></tr>";
        
        $o .= "<tr bgcolor='#daeef3'>";
        foreach (['Co Name','Prin Paid','Int Paid','Fee Paid','Penalty','Total'] as $c) {
            $o .= "<th $th>" . cs_h($c) . "</th>";
        }
        $o .= "</tr>";
        
        foreach ($g['rows'] as $r) {
            $o .= "<tr bgcolor='#ffffff'>"
                . "<td $td>" . cs_h($r['CO_NAME']) . "</td>"
                . "<td $tdr>" . cs_fmtNum($r['PRIN_PAID'], $dec) . "</td>"
                . "<td $tdr>" . cs_fmtNum($r['INT_PAID'], $dec) . "</td>"
                . "<td $tdr>" . cs_fmtNum($r['FEE_PAID'], $dec) . "</td>"
                . "<td $tdr>" . cs_fmtNum($r['PENALTY'], $dec) . "</td>"
                . "<td $tdr><b>" . cs_fmtNum($r['TOTAL'], $dec) . "</b></td>"
                . "</tr>";
        }
        $o .= "<tr bgcolor='#eef3fa'>"
            . "<td colspan='1' align='right' style='font-weight:bold;'>Total: " . count($g['rows']) . "</td>"
            . "<td $tdr><b>" . cs_fmtNum($g['prin'], $dec) . "</b></td>"
            . "<td $tdr><b>" . cs_fmtNum($g['int'], $dec) . "</b></td>"
            . "<td $tdr><b>" . cs_fmtNum($g['fee'], $dec) . "</b></td>"
            . "<td $tdr><b>" . cs_fmtNum($g['penalty'], $dec) . "</b></td>"
            . "<td $tdr><b>" . cs_fmtNum($g['total'], $dec) . "</b></td>"
            . "</tr>";
    }

    $o .= "<tr bgcolor='#b7dde8'>"
        . "<td colspan='1' align='right' style='color:#0f2b45;font-weight:bold;padding:5px 6px;'>Grand Total: " . count($grandTotal['rows']) . "</td>"
        . "<td style='color:#0f2b45;font-weight:bold;text-align:right;padding:5px'>" . cs_fmtNum($grandTotal['prin'], $dec) . "</td>"
        . "<td style='color:#0f2b45;font-weight:bold;text-align:right;padding:5px'>" . cs_fmtNum($grandTotal['int'], $dec) . "</td>"
        . "<td style='color:#0f2b45;font-weight:bold;text-align:right;padding:5px'>" . cs_fmtNum($grandTotal['fee'], $dec) . "</td>"
        . "<td style='color:#0f2b45;font-weight:bold;text-align:right;padding:5px'>" . cs_fmtNum($grandTotal['penalty'], $dec) . "</td>"
        . "<td style='color:#0f2b45;font-weight:bold;text-align:right;padding:5px'>" . cs_fmtNum($grandTotal['total'], $dec) . "</td></tr>";
    $o .= "</tbody></table>";
    return $o;
}

/* ============================================================
 * 3. MODE + PARAMETERS
 * ============================================================ */
$cs_direct = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__);

$cs_today   = date('Y-m-d');
$cs_fromDt  = cs_parseDate($_GET['f_date'] ?? '', date('Y-m-01')); // Default to 1st of month
$cs_toDt    = cs_parseDate($_GET['t_date'] ?? '', $cs_today);
$cs_branch  = trim($_GET['branch']   ?? '');      // '' = All
$cs_currency= trim($_GET['currency'] ?? '');      // '' = All
$cs_cust    = trim($_GET['cust']     ?? '');      // '' = All
$cs_export  = $_GET['export'] ?? '';
$cs_view    = $_GET['view']   ?? '';
$cs_userBi  = $_SESSION['username'] ?? ($_SESSION['user'] ?? ($_SERVER['REMOTE_USER'] ?? 'Guest'));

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
 * 6. QUERY
 * ============================================================ */
$cs_sql = <<<'SQL'
SELECT DISTINCT BRANCH, CURRENCY, CO_NAME,
    SUM(PRIN_PAID) AS PRIN_PAID,
    SUM(INT_PAID) AS INT_PAID,
    SUM(FEE_PAID) AS FEE_PAID,
    SUM(PENALTY) AS PENALTY,
    SUM(TOTAL) AS TOTAL
FROM (
    SELECT 
        B.DESCRIPTION AS BRANCH,
        CO.EMPREP_NAME||'-'||CO.EMPREP_NAME_KH AS CO_NAME,
        CA.REFNO AS ID,
        CC.DESCRIPTION AS CURRENCY,
        SUM(CASE WHEN LT.PRINCIPAL_INT = 'P' THEN LT.amount ELSE 0 END) AS PRIN_PAID,
        SUM(CASE WHEN LT.PRINCIPAL_INT = 'I' THEN LT.amount ELSE 0 END) AS INT_PAID,
        SUM(CASE WHEN LT.PRINCIPAL_INT = 'FE' THEN LT.AMOUNT ELSE 0 END) AS FEE_PAID,
        SUM(CASE WHEN LT.PRINCIPAL_INT='PE' THEN LT.amount ELSE 0 END) AS PENALTY,
        SUM(CASE WHEN LT.PRINCIPAL_INT = 'P' THEN LT.amount ELSE 0 END)
          + SUM(CASE WHEN LT.PRINCIPAL_INT = 'I' THEN LT.amount ELSE 0 END)
          + SUM(CASE WHEN LT.PRINCIPAL_INT='PE' THEN LT.amount ELSE 0 END) 
          + SUM(CASE WHEN LT.PRINCIPAL_INT = 'FE' THEN LT.AMOUNT ELSE 0 END) AS TOTAL
    FROM LOAN_TRAN LT 
    LEFT JOIN LOAN_FACILITY LF ON LT.LOAN_FAC_ID=LF.LOAN_FAC_ID
    LEFT JOIN CURRENCY_CODE CC ON LF.CURR_ID=CC.CURR_ID
    INNER JOIN DISBURSEMENT D ON LF.LOAN_FAC_ID=D.LOAN_FAC_ID
    LEFT JOIN CREDIT_FAC_MASTER CFM ON CFM.CREDIT_FAC_ID=LF.CREDIT_FAC_ID
    LEFT JOIN CUST_ACCT CA ON CFM.CUSTACCTID=CA.CUSTACCTID
    LEFT JOIN BRANCH B ON B.BRANCH_ID=CA.BRANCH_ID
    LEFT JOIN (SELECT * FROM CUST_INFO_CUST_ACCT WHERE MAIN='Y') CICA ON CICA.CUSTACCTID=CA.CUSTACCTID
    LEFT JOIN CUST_INFO CI ON CICA.CUST_KEY_NUM=CI.CUST_KEY_NUM
    LEFT JOIN (
        SELECT DISTINCT LOAN_FAC_ID,REF_NO,RP_METHOD FROM SCHEDULES
    )RP ON LT.LOAN_FAC_ID=RP.LOAN_FAC_ID
    LEFT JOIN(
        SELECT NAME ,CUST_ID,EMPREP  FROM CUST_INFO_DETAIL  GROUP BY NAME,CUST_ID,EMPREP
    )CID ON CID.CUST_ID=CI.CUST_KEY_NUM
    LEFT JOIN EMPREP CO ON CO.EMPREP_ID=CID.EMPREP
    WHERE TO_DATE(LT.DATE_DONE,'dd-Mon-yy')>=TO_DATE(:fromDATE, 'YYYY-MM-DD')
    AND  TO_DATE(LT.DATE_DONE,'dd-Mon-yy')<=TO_DATE(:toDATE, 'YYYY-MM-DD')
    AND  CI.CUST_KEY_NUM LIKE NVL(SUBSTR(:cust,0,INSTR(:cust,'-')-1),'%')
    AND  CC.CURR_ID LIKE NVL(SUBSTR(:currency,0,instr(:currency,'-')-1),'%')
    AND  B.BRANCH_ID LIKE NVL(SUBSTR(:branch,0,INSTR(:branch,'-')-1),'%')  
    AND  NVL(LF.REMARKS,' ')<>'Error' 
    GROUP BY LT.LOAN_FAC_ID
        ,LF.LOAN_FAC_REF_NO
        ,RP.RP_METHOD
        ,CC.DESCRIPTION
        ,D.PRINCIPAL_AMT
        ,CFM.FAC_REF_NO
        ,CA.REFNO
        ,CI.NAME
        ,B.DESCRIPTION
        ,CID.NAME
        ,TO_DATE(LT.DATE_DONE,'DD-MM-YY')
        ,LT.TRANX_ID,LT.INVOICE_NO
        ,CO.EMPREP_NAME,CO.EMPREP_NAME_KH 
) AL 
WHERE Total > 0 
GROUP BY CO_NAME, BRANCH, CURRENCY
ORDER BY BRANCH ASC, CO_NAME ASC
SQL;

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
 * 7. TOTALS & GROUPING (By Branch -> By CO)
 * ============================================================ */
$cs_dec = 2;
$cs_branches = [];
$cs_grandTotal = ['prin'=>0, 'int'=>0, 'fee'=>0, 'penalty'=>0, 'total'=>0, 'rows'=>[]];

foreach ($cs_rows as $r) {
    $branchName = $r['BRANCH'] ?: 'Unknown Branch';
    $coName     = $r['CO_NAME'] ?: 'Unknown CO';

    $prin = (float)$r['PRIN_PAID'];
    $int  = (float)$r['INT_PAID'];
    $fee  = (float)$r['FEE_PAID'];
    $pen  = (float)$r['PENALTY'];
    $tot  = (float)$r['TOTAL'];

    if (!isset($cs_branches[$branchName])) {
        $cs_branches[$branchName] = [
            'branch' => $branchName,
            'rows' => [],
            'prin' => 0, 'int' => 0, 'fee' => 0, 'penalty' => 0, 'total' => 0
        ];
    }

    $cs_branches[$branchName]['rows'][] = $r;
    $cs_branches[$branchName]['prin'] += $prin;
    $cs_branches[$branchName]['int']  += $int;
    $cs_branches[$branchName]['fee']  += $fee;
    $cs_branches[$branchName]['penalty'] += $pen;
    $cs_branches[$branchName]['total'] += $tot;

    $cs_grandTotal['prin'] += $prin;
    $cs_grandTotal['int']  += $int;
    $cs_grandTotal['fee']  += $fee;
    $cs_grandTotal['penalty'] += $pen;
    $cs_grandTotal['total'] += $tot;
    $cs_grandTotal['rows'][] = $r;
}

$cs_filterText = 'From ' . cs_fmtDate($cs_fromDt) . ' to ' . cs_fmtDate($cs_toDt)
    . ' | Branch: ' . ($cs_branch === '' ? 'All' : $cs_branch)
    . ' | Currency: ' . ($cs_currency === '' ? 'All' : $cs_currency)
    . ' | Printed by: ' . $cs_userBi;

/* ============================================================
 * 8A. EXCEL EXPORT
 * ============================================================ */
if ($cs_direct && ($cs_export === 'xlsx' || $cs_export === 'excel')) {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="loan_repayment_summary_co_' . date('Ymd_His') . '.xls"');
    echo "\xEF\xBB\xBF<html><head><meta charset='utf-8'></head><body>";
    echo "<table border='1' cellpadding='4' cellspacing='0' style='font-family:Arial;font-size:11pt'>";
    echo "<tr><td colspan='6'><b>Path:</b> " . cs_h($cs_pathText) . "</td></tr>";
    echo "<tr><td colspan='6'><b>Loan Repayment Summary by CO</b> | " . cs_h($cs_filterText) . "</td></tr>";
    
    foreach ($cs_branches as $b) {
        echo "<tr><td colspan='6' style='color:#d62839;font-weight:bold;'>Branch: " . cs_h($b['branch']) . "</td></tr>";
        echo "<thead><tr style='background:#eef3fa;color:#0f2b45;font-weight:bold'>";
        foreach (['Co Name','Prin Paid','Int Paid','Fee Paid','Penalty','Total'] as $c)
            echo "<th>" . cs_h($c) . "</th>";
        echo "</tr></thead><tbody>";
        
        foreach ($b['rows'] as $r) {
            echo "<tr>"
                . "<td>" . cs_h($r['CO_NAME']) . "</td>"
                . "<td align='right'>" . cs_fmtNum($r['PRIN_PAID'], $cs_dec) . "</td>"
                . "<td align='right'>" . cs_fmtNum($r['INT_PAID'], $cs_dec) . "</td>"
                . "<td align='right'>" . cs_fmtNum($r['FEE_PAID'], $cs_dec) . "</td>"
                . "<td align='right'>" . cs_fmtNum($r['PENALTY'], $cs_dec) . "</td>"
                . "<td align='right'>" . cs_fmtNum($r['TOTAL'], $cs_dec) . "</td>"
                . "</tr>";
        }
        echo "<tr style='background:#eef3fa;font-weight:bold'><td align='right'>Total: " . count($b['rows']) . "</td>"
            . "<td align='right'>" . cs_fmtNum($b['prin'], $cs_dec) . "</td>"
            . "<td align='right'>" . cs_fmtNum($b['int'], $cs_dec) . "</td>"
            . "<td align='right'>" . cs_fmtNum($b['fee'], $cs_dec) . "</td>"
            . "<td align='right'>" . cs_fmtNum($b['penalty'], $cs_dec) . "</td>"
            . "<td align='right'>" . cs_fmtNum($b['total'], $cs_dec) . "</td></tr>";
    }
    
    echo "<tr style='background:#b7dde8;color:#0f2b45;font-weight:bold'><td align='right'>Grand Total: " . count($cs_grandTotal['rows']) . "</td>"
        . "<td align='right'>" . cs_fmtNum($cs_grandTotal['prin'], $cs_dec) . "</td>"
        . "<td align='right'>" . cs_fmtNum($cs_grandTotal['int'], $cs_dec) . "</td>"
        . "<td align='right'>" . cs_fmtNum($cs_grandTotal['fee'], $cs_dec) . "</td>"
        . "<td align='right'>" . cs_fmtNum($cs_grandTotal['penalty'], $cs_dec) . "</td>"
        . "<td align='right'>" . cs_fmtNum($cs_grandTotal['total'], $cs_dec) . "</td></tr>";
    echo "</tbody></table></body></html>";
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
    echo "<head><meta charset='utf-8'><title>Loan Repayment Summary by CO</title>";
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
    echo "<h2>Loan Repayment Summary by CO</h2>";
    echo "<p class='path'><b>Path:</b> " . cs_h($cs_pathText) . "</p>";
    echo "<p class='meta'>" . cs_h($cs_filterText) . "</p>";
    if (!$cs_rows) {
        echo "<p>No records found for the selected filters.</p>";
    } else {
        echo cs_wordTable($cs_branches, $cs_grandTotal, $cs_dec);
        echo "<table class='sign'><tr>
                <td>Date:......./......./201...<br><b>Verified by</b><br><br><br>......................</td>
                <td>Date:......./......./201...<br><b>Check by</b><br><br><br>......................</td>
                <td>Date:......./......./201...<br><b>Prepared: " . cs_h($cs_userBi) . "</b><br><br><br>......................</td>
              </tr></table>";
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
    'f_date' => $cs_fromDt,
    't_date' => $cs_toDt,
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
    <title>Loan Repayment Summary by CO</title>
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
    
    /* Table styling */
    #cs-page table.cs { border-collapse: collapse; width: 100%; table-layout: auto; background: #fff; border: 1px solid #ccc; margin-bottom: 24px; }
    #cs-page table.cs thead th {
        background: #daeef3; color: #0f2b45; font-weight: 700;
        font-size: 12px; padding: 6px; text-align: center;
        border: 1px solid #fff; white-space: nowrap;
    }
    #cs-page table.cs tr.line td {
        background: #fff; border: 1px solid #ccc;
        padding: 4px 8px; font-size: 12px; vertical-align: middle;
    }
    #cs-page table.cs td.c { text-align: center; white-space: nowrap; }
    #cs-page table.cs td.amt { text-align: right; white-space: nowrap; padding-right: 10px; }
    #cs-page table.cs td.name { font-family: 'Khmer OS Battambang', 'Khmer OS', sans-serif; }
    
    /* Branch Title Row */
    #cs-page table.cs tr.branch-title td {
        background: #fff; color: #d62839; font-weight: bold;
        font-size: 14px; padding: 10px 0 4px 0; border: none;
    }

    /* Subtotal Row */
    #cs-page table.cs tr.subtotal td {
        background: #eef3fa; font-weight: 700;
        padding: 5px 10px; border: 1px solid #ccc;
    }

    /* Grand Total Row */
    #cs-page table.cs tr.grand td {
        background: #b7dde8; color: #0f2b45; font-weight: 700;
        font-size: 13px; padding: 7px 10px; border: 1px solid #ccc;
    }
    #cs-page table.cs tr.grand td.amt { text-align: right; }
    
    /* Signature block */
    #cs-page .sign-block {
        margin-top: 40px;
        display: flex; justify-content: space-around; text-align: center;
        font-size: 12px; color: #0f2b45;
    }
    #cs-page .sign-block .col { flex: 1; }
    #cs-page .sign-block .col .dots { margin-top: 60px; color: #666; letter-spacing: 1px; }
    #cs-page .sign-block .col b { display: block; margin-top: 4px; }
    
    #cs-page .no-data {
        padding: 30px; text-align: center; color: #7a8ea3;
        background: #f7fbff; border: 1px dashed #cfddee; border-radius: 8px;
    }

    /* Toolbar and Search Bar */
    #cs-page .toolbar { margin-bottom: 14px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    
    #cs-page .search-box {
        display: flex; align-items: center; height: 32px; padding: 0 10px;
        border: 1px solid #b7c9dd; border-radius: 8px; background: #fff;
        flex-grow: 1; max-width: 300px;
    }
    #cs-page .search-box input {
        border: none; outline: none; font-size: 12px; width: 100%; font-family: inherit;
    }
    #cs-page .search-box i { color: #7fa3c2; font-size: 16px; margin-right: 6px; }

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

    #cs-page .table-scroll { overflow-x: auto; }
    #cs-page .table-scroll.limited {
        max-height: 520px; overflow-y: auto;
        border: 1px solid #dbe5f0; border-radius: 6px;
    }
    #cs-page .table-scroll.limited thead th { position: sticky; top: 0; z-index: 2; }

    @media print {
        * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .sidebar, .navbar, .overlay, .search-bar, .page-loader-wrapper { display: none !important; }
        section.content { margin: 0 !important; }
        #cs-page .no-print { display: none !important; }
        #cs-page .table-scroll.limited { max-height: none !important; overflow: visible !important; border: none; }
        #cs-page table.cs tr.line { page-break-inside: avoid; }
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
            <label for="cs_f_date">From Date</label>
            <input type="date" id="cs_f_date" name="f_date" value="<?= cs_h($cs_fromDt) ?>">
        </div>
        <div class="field">
            <label for="cs_t_date">To Date</label>
            <input type="date" id="cs_t_date" name="t_date" value="<?= cs_h($cs_toDt) ?>">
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
        <button type="submit" class="btn-apply">Apply</button>
    </form>
<?php endif; ?>

<?php if (!$cs_isPrint): ?>
    <!-- Toolbar: Search, choose file type + Export, and Show Full Report -->
    <div class="toolbar no-print">
        
        <!-- Search Box -->
        <div class="search-box">
            <i class="material-icons" style="font-size:16px;">search</i>
            <input type="text" id="cs_search" placeholder="Search table..." autocomplete="off">
        </div>

        <form class="export-box" id="csExportForm" method="get" action="<?= cs_h($cs_directUrl) ?>">
            <input type="hidden" name="f_date"   value="<?= cs_h($cs_fromDt) ?>">
            <input type="hidden" name="t_date"   value="<?= cs_h($cs_toDt) ?>">
            <input type="hidden" name="branch"   value="<?= cs_h($cs_branch) ?>">
            <input type="hidden" name="currency" value="<?= cs_h($cs_currency) ?>">
            <input type="hidden" name="cust"     value="<?= cs_h($cs_cust) ?>">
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

<h2 class="cs-title">Loan Repayment Summary by CO</h2>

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
    <span><b>From:</b> <?= cs_h(cs_fmtDate($cs_fromDt)) ?></span>
    <span><b>To:</b> <?= cs_h(cs_fmtDate($cs_toDt)) ?></span>
    <span><b>Branch:</b> <?= $cs_branch === '' ? 'All' : cs_h($cs_branch) ?></span>
    <span><b>Currency:</b> <?= $cs_currency === '' ? 'All' : cs_h($cs_currency) ?></span>
    <span><b>Printed by:</b> <?= cs_h($cs_userBi) ?></span>
    <span><b>Records:</b> <span id="cs_record_count"><?= count($cs_rows) ?></span></span>
</div>

<?php if (!$cs_rows): ?>
    <div class="no-data">📭 No records found for the selected filters.</div>
<?php else: ?>
    <?php $cs_limited = (!$cs_direct); ?>
    <div class="table-scroll<?= $cs_limited ? ' limited' : '' ?>">
        <table class="cs" id="cs_data_table">
            <thead style="display: none;">
                <tr>
                    <th>Co Name</th>
                    <th>Prin Paid</th>
                    <th>Int Paid</th>
                    <th>Fee Paid</th>
                    <th>Penalty</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody id="cs_tbody">
                <?php foreach ($cs_branches as $branchName => $b): ?>
                    
                    <!-- Branch Header -->
                    <tr class="branch-title">
                        <td colspan="6">Branch: <?= cs_h($branchName) ?></td>
                    </tr>

                    <!-- Column Headers (repeated for each Branch) -->
                    <tr style="background:#daeef3; color:#0f2b45; font-weight:bold; text-align:center;">
                        <th style="border:1px solid #fff;">Co Name</th>
                        <th style="border:1px solid #fff;">Prin Paid</th>
                        <th style="border:1px solid #fff;">Int Paid</th>
                        <th style="border:1px solid #fff;">Fee Paid</th>
                        <th style="border:1px solid #fff;">Penalty</th>
                        <th style="border:1px solid #fff;">Total</th>
                    </tr>

                    <!-- Rows -->
                    <?php foreach ($b['rows'] as $r): ?>
                        <tr class="line">
                            <td class="name"><?= cs_h($r['CO_NAME']) ?></td>
                            <td class="amt"><?= cs_fmtNum($r['PRIN_PAID'], $cs_dec) ?></td>
                            <td class="amt"><?= cs_fmtNum($r['INT_PAID'], $cs_dec) ?></td>
                            <td class="amt"><?= cs_fmtNum($r['FEE_PAID'], $cs_dec) ?></td>
                            <td class="amt"><?= cs_fmtNum($r['PENALTY'], $cs_dec) ?></td>
                            <td class="amt"><b><?= cs_fmtNum($r['TOTAL'], $cs_dec) ?></b></td>
                        </tr>
                    <?php endforeach; ?>

                    <!-- Branch Total Subtotal -->
                    <tr class="subtotal">
                        <td class="tlabel" style="text-align: right; font-weight: bold;">Total: <?= count($b['rows']) ?></td>
                        <td class="amt"><?= cs_fmtNum($b['prin'], $cs_dec) ?></td>
                        <td class="amt"><?= cs_fmtNum($b['int'], $cs_dec) ?></td>
                        <td class="amt"><?= cs_fmtNum($b['fee'], $cs_dec) ?></td>
                        <td class="amt"><?= cs_fmtNum($b['penalty'], $cs_dec) ?></td>
                        <td class="amt"><?= cs_fmtNum($b['total'], $cs_dec) ?></td>
                    </tr>
                <?php endforeach; ?>

                <!-- Grand Total -->
                <tr class="grand">
                    <td class="tlabel" style="text-align: right;">Grand Total: <?= count($cs_grandTotal['rows']) ?></td>
                    <td class="amt"><?= cs_fmtNum($cs_grandTotal['prin'], $cs_dec) ?></td>
                    <td class="amt"><?= cs_fmtNum($cs_grandTotal['int'], $cs_dec) ?></td>
                    <td class="amt"><?= cs_fmtNum($cs_grandTotal['fee'], $cs_dec) ?></td>
                    <td class="amt"><?= cs_fmtNum($cs_grandTotal['penalty'], $cs_dec) ?></td>
                    <td class="amt"><?= cs_fmtNum($cs_grandTotal['total'], $cs_dec) ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Signature block -->
    <div class="sign-block">
        <div class="col">
            <div>Date:......./......./ 20.....</div>
            <b>Verified by</b>
            <div class="dots">......................</div>
        </div>
        <div class="col">
            <div>Date:......./......./ 20.....</div>
            <b>Check by</b>
            <div class="dots">......................</div>
        </div>
        <div class="col">
            <div>Date:......./......./ 20.....</div>
            <b style="color: #d62839;">Prepared By: <?= cs_h($cs_userBi) ?></b>
            <div class="dots">......................</div>
        </div>
    </div>

    <!-- Search Script -->
    <?php if (!$cs_isPrint): ?>
    <script>
        document.getElementById('cs_search').addEventListener('keyup', function() {
            var searchTerm = this.value.toLowerCase();
            var rows = document.querySelectorAll('#cs_tbody tr');
            var visibleCount = 0;

            rows.forEach(function(row) {
                if (row.classList.contains('line')) {
                    var text = row.textContent.toLowerCase();
                    if (text.includes(searchTerm)) {
                        row.style.display = '';
                        visibleCount++;
                    } else {
                        row.style.display = 'none';
                    }
                } else if (row.classList.contains('subtotal') || row.classList.contains('branch-title')) {
                    // Hide group headers if no rows beneath them are visible
                    var next = row.nextElementSibling;
                    var hasVisible = false;
                    while(next && next.classList.contains('line')) {
                        if(next.style.display !== 'none') hasVisible = true;
                        next = next.nextElementSibling;
                    }
                    
                    // For branch title, look ahead to all rows until next branch
                    if(row.classList.contains('branch-title')) {
                        var ptr = row.nextElementSibling;
                        hasVisible = false;
                        while(ptr && !ptr.classList.contains('branch-title') && !ptr.classList.contains('grand')) {
                            if(ptr.classList.contains('line') && ptr.style.display !== 'none') hasVisible = true;
                            ptr = ptr.nextElementSibling;
                        }
                    }
                    
                    row.style.display = hasVisible ? '' : 'none';
                }
            });

            document.getElementById('cs_record_count').textContent = visibleCount;
        });
    </script>
    <?php endif; ?>

<?php endif; ?>

</div>

<?php if ($cs_direct): ?>
</body>
</html>
<?php endif; ?>