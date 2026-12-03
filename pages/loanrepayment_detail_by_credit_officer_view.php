<?php

/**
 * pages/loanrepayment_detail_by_credit_officer_view.php   (OCI8)
 *
 * Opened two ways:
 *   1) Inside the layout : index.php?page=loanrepayment_detail_by_credit_officer_view&f_date=...&t_date=...
 *   2) Directly (no layout): pages/loanrepayment_detail_by_credit_officer_view.php?view=full | export=xlsx | export=word | export=pdf
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

/* ============================================================
 * 1. DB CREDENTIALS
 * ============================================================ */
$co_user    = 'ycp';
$co_pass    = 'Ycp-#168$1987$';
$co_host    = '192.168.1.100';
$co_port    = 1521;
$co_service = 'ycp';

/* ============================================================
 * 2. HELPERS
 * ============================================================ */
function co_h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function co_parseDate($v, $default)
{
    $v = trim((string)$v);
    foreach (['Y-m-d', 'd-M-Y', 'd/m/Y'] as $f) {
        $dt = DateTime::createFromFormat($f, $v);
        if ($dt) return $dt->format('Y-m-d');
    }
    return $default;
}
function co_fmtDate($v)
{
    if (!$v) return '';
    $ts = strtotime($v);
    return $ts ? date('d-M-y', $ts) : $v;
}
function co_fmtNum($v, $dec = 2)
{
    return number_format((float)$v, $dec, '.', ',');
}

function co_fetchColumn($conn, $sql)
{
    $out = [];
    $st = oci_parse($conn, $sql);
    if ($st && @oci_execute($st)) {
        while ($r = oci_fetch_row($st)) $out[] = trim((string)$r[0]);
        oci_free_statement($st);
    }
    return $out;
}
function co_opts($list, $selected, $allLabel = null)
{
    $html = $allLabel !== null
        ? '<option value=""' . ($selected === '' ? ' selected' : '') . '>' . co_h($allLabel) . '</option>' : '';
    foreach ($list as $v) {
        $html .= '<option value="' . co_h($v) . '"' . ($v === $selected ? ' selected' : '') . '>' . co_h($v) . '</option>';
    }
    return $html;
}

/** Grouped table with inline styles (Word ignores most external CSS) */
function co_wordTable($groups, $grandTotal, $dec)
{
    $th  = "style='background:#4a7c59;color:#ffffff;font-weight:bold;border:1px solid #ffffff;padding:4px;text-align:center;font-size:9pt;'";
    $td  = "style='border:1px solid #b7dde8;padding:3px 5px;font-size:9pt;'";
    $tdr = "style='border:1px solid #b7dde8;padding:3px 5px;font-size:9pt;text-align:right;'";
    $bth = "style='background:#eef3fa;color:#0f2b45;font-weight:bold;padding:4px;text-align:left;font-size:10pt;'";

    $o  = "<table border='1' cellspacing='0' cellpadding='0' width='100%' style='border-collapse:collapse;width:100%; font-family: Arial, sans-serif;'>";

    foreach ($groups as $g) {
        $o .= "<tr><td colspan='10' $bth>Branch: " . co_h($g['branch']) . "</td></tr>";

        $o .= "<tr bgcolor='#4a7c59'>";
        foreach (['Paid_Date', 'Id', 'Ref No', 'Name Kh', 'Prin Paid', 'Int Paid', 'Penalty', 'Fee', 'Total', 'Tranx'] as $c) {
            $o .= "<th $th>" . co_h($c) . "</th>";
        }
        $o .= "</tr>";

        foreach ($g['rows'] as $r) {
            $o .= "<tr bgcolor='#daeef3'>"
                . "<td $td align='center'>" . co_h(co_fmtDate($r['DURATION'])) . "</td>"
                . "<td $td>" . co_h($r['CUST_ID']) . "</td>"
                . "<td $td>" . co_h($r['LOAN_REFNO']) . "</td>"
                . "<td $td>" . co_h($r['NAME_KH']) . "</td>"
                . "<td $tdr>" . co_fmtNum($r['PRIN_PAID'], $dec) . "</td>"
                . "<td $tdr>" . co_fmtNum($r['INT_PAID'], $dec) . "</td>"
                . "<td $tdr>" . co_fmtNum($r['PENALTY'], $dec) . "</td>"
                . "<td $tdr>" . co_fmtNum($r['FEE_PAID'], $dec) . "</td>"
                . "<td $tdr><b>" . co_fmtNum($r['TOTAL'], $dec) . "</b></td>"
                . "<td $td align='center'>" . co_h($r['TRANX']) . "</td>"
                . "</tr>";
        }
        $o .= "<tr bgcolor='#eef3fa'>"
            . "<td colspan='4' align='right' style='font-weight:bold;'>CO_Total:</td>"
            . "<td $tdr><b>" . co_fmtNum($g['prin'], $dec) . "</b></td>"
            . "<td $tdr><b>" . co_fmtNum($g['int'], $dec) . "</b></td>"
            . "<td $tdr><b>" . co_fmtNum($g['penalty'], $dec) . "</b></td>"
            . "<td $tdr><b>" . co_fmtNum($g['fee'], $dec) . "</b></td>"
            . "<td $tdr><b>" . co_fmtNum($g['total'], $dec) . "</b></td>"
            . "<td></td>"
            . "</tr>";
    }

    $o .= "<tr bgcolor='#daeef3'>"
        . "<td colspan='4' align='right' style='color:#0f2b45;font-weight:bold;padding:5px 6px;'>All Branch Total:</td>"
        . "<td style='color:#0f2b45;font-weight:bold;text-align:right;padding:5px'>" . co_fmtNum($grandTotal['prin'], $dec) . "</td>"
        . "<td style='color:#0f2b45;font-weight:bold;text-align:right;padding:5px'>" . co_fmtNum($grandTotal['int'], $dec) . "</td>"
        . "<td style='color:#0f2b45;font-weight:bold;text-align:right;padding:5px'>" . co_fmtNum($grandTotal['penalty'], $dec) . "</td>"
        . "<td style='color:#0f2b45;font-weight:bold;text-align:right;padding:5px'>" . co_fmtNum($grandTotal['fee'], $dec) . "</td>"
        . "<td style='color:#0f2b45;font-weight:bold;text-align:right;padding:5px'>" . co_fmtNum($grandTotal['total'], $dec) . "</td>"
        . "<td></td></tr>";
    $o .= "</tbody></table>";
    return $o;
}

/* ============================================================
 * 3. MODE + PARAMETERS
 * ============================================================ */
$co_direct = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__);

$co_today   = date('Y-m-d');
$co_fromDt  = co_parseDate($_GET['f_date'] ?? '', date('Y-m-01')); // Default to 1st of month
$co_toDt    = co_parseDate($_GET['t_date'] ?? '', $co_today);
$co_branch  = trim($_GET['branch']   ?? '');      // '' = All
$co_currency = trim($_GET['currency'] ?? '');      // '' = All
$co_cust    = trim($_GET['cust']     ?? '');      // '' = All
$co_export  = $_GET['export'] ?? '';
$co_view    = $_GET['view']   ?? '';
$co_userBi  = $_SESSION['username'] ?? ($_SESSION['user'] ?? ($_SERVER['REMOTE_USER'] ?? 'Guest'));

$co_pathParts = ['Report Directory', '01-Operational Report', '2.Loan', '01-Loan Repayment', 'Loan Repayment Detail by Credit Officer'];
$co_pathText  = implode(' > ', $co_pathParts);

$co_docRoot   = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$co_thisFile  = realpath(__FILE__);
$co_directUrl = ($co_docRoot && $co_thisFile && strpos($co_thisFile, $co_docRoot) === 0)
    ? str_replace('\\', '/', substr($co_thisFile, strlen($co_docRoot)))
    : $_SERVER['SCRIPT_NAME'];

$co_indexUrl = $co_direct
    ? rtrim(str_replace('\\', '/', dirname(dirname($co_directUrl))), '/') . '/index.php'
    : 'index.php';

$co_formAction = $co_direct ? $co_directUrl : 'index.php';

/* ============================================================
 * 4. CONNECT (OCI8)
 * ============================================================ */
if (!extension_loaded('oci8')) {
    echo '<div class="alert alert-danger">OCI8 extension not loaded.</div>';
    return;
}

$co_dsn = "(DESCRIPTION=(ADDRESS=(PROTOCOL=TCP)(HOST=$co_host)(PORT=$co_port))"
    . "(CONNECT_DATA=(SERVICE_NAME=$co_service)))";

$co_conn = @oci_connect($co_user, $co_pass, $co_dsn, 'AL32UTF8');
if (!$co_conn) {
    $e = oci_error();
    echo '<div class="alert alert-danger">DB connection failed: ' . co_h($e['message'] ?? 'unknown error') . '</div>';
    return;
}
@oci_execute(oci_parse($co_conn, "ALTER SESSION SET NLS_DATE_LANGUAGE='ENGLISH'"));

/* ============================================================
 * 5. DROPDOWN VALUES
 * ============================================================ */
$co_branchList   = co_fetchColumn($co_conn, "SELECT BR.BRANCH_ID||'-'||BR.CODE FROM BRANCH BR ORDER BY BR.BRANCH_ID");
$co_currencyList = co_fetchColumn($co_conn, "SELECT CC.CURR_ID||'-'||CC.CURR_CODE FROM CURRENCY_CODE CC ORDER BY 1");
$co_custList     = co_fetchColumn($co_conn, "SELECT CI.CUST_KEY_NUM||'-'||CI.NAME FROM CUST_INFO CI ORDER BY CI.CUST_KEY_NUM");

/* ============================================================
 * 6. QUERY
 * ============================================================ */
$co_sql = <<<'SQL'
SELECT * FROM (
    SELECT 
        B.DESCRIPTION AS "BRANCH",
        CO.EMPREP_NAME||'-'||CO.EMPREP_NAME_KH  AS CO_NAME,
        CA.REFNO AS CUST_ID,
        CI.NAME AS NAME_EN,
        CID.NAME AS NAME_KH,
        LF.LOAN_FAC_REF_NO AS LOAN_REFNO,
        CFM.FAC_REF_NO,
        LT.LOAN_FAC_ID,
        RP.RP_METHOD AS METHOD,
        LT.TRANX_ID AS TRANX,
        LT.INVOICE_NO AS INVIOCE,
        CASE WHEN SUM(CASE WHEN LT.PRINCIPAL_INT = 'COM' OR LT.PRINCIPAL_INT = 'CBCFEE' THEN 1 ELSE 0 END)>=1 
        THEN  D.PRINCIPAL_AMT ELSE 0 END AS LOAN,
        CC.DESCRIPTION AS CURRENCY,
        SUM(CASE WHEN LT.PRINCIPAL_INT = 'P' THEN LT.amount ELSE 0 END) AS PRIN_PAID,
        SUM(CASE WHEN LT.PRINCIPAL_INT = 'I' THEN LT.amount ELSE 0 END) AS INT_PAID,
        SUM(CASE WHEN LT.PRINCIPAL_INT = 'FE' THEN LT.AMOUNT ELSE 0 END) AS FEE_PAID,
        SUM(CASE WHEN LT.PRINCIPAL_INT = 'COM' THEN LT.amount ELSE 0 END) AS COM_FEE,
        SUM(CASE WHEN LT.PRINCIPAL_INT = 'CBCFEE' THEN LT.amount ELSE 0 END) AS OTHER_FEE,
        SUM(CASE WHEN LT.PRINCIPAL_INT='PE' THEN LT.amount ELSE 0 END) AS PENALTY,
        TO_DATE(LT.DATE_DONE,'DD-MM-YY') AS DURATION,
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
) 
ORDER BY BRANCH ASC, DURATION ASC
SQL;

$co_branchBind   = ($co_branch   === '') ? null : $co_branch;
$co_currencyBind = ($co_currency === '') ? null : $co_currency;
$co_custBind     = ($co_cust     === '') ? null : $co_cust;

$co_stmt = oci_parse($co_conn, $co_sql);
oci_bind_by_name($co_stmt, ':fromDATE', $co_fromDt);
oci_bind_by_name($co_stmt, ':toDATE',   $co_toDt);
oci_bind_by_name($co_stmt, ':branch',   $co_branchBind);
oci_bind_by_name($co_stmt, ':currency', $co_currencyBind);
oci_bind_by_name($co_stmt, ':cust',     $co_custBind);

if (!@oci_execute($co_stmt, OCI_NO_AUTO_COMMIT)) {
    $e = oci_error($co_stmt);
    echo '<div class="alert alert-danger">Query error: ' . co_h($e['message'] ?? 'unknown error') . '</div>';
    oci_close($co_conn);
    return;
}

$co_rows = [];
while ($r = oci_fetch_assoc($co_stmt)) $co_rows[] = $r;
oci_free_statement($co_stmt);
oci_close($co_conn);

/* ============================================================
 * 7. TOTALS & GROUPING (By Branch -> By CO)
 * ============================================================ */
$co_dec = 2;
$co_branches = [];
$co_grandTotal = ['prin' => 0, 'int' => 0, 'fee' => 0, 'penalty' => 0, 'total' => 0];

foreach ($co_rows as $r) {
    $branchName = $r['BRANCH'] ?: 'Unknown Branch';
    $coName     = $r['CO_NAME'] ?: 'Unknown CO';

    $prin = (float)$r['PRIN_PAID'];
    $int  = (float)$r['INT_PAID'];
    $fee  = (float)$r['FEE_PAID'];
    $pen  = (float)$r['PENALTY'];
    $tot  = (float)$r['TOTAL'];

    // Initialize Branch
    if (!isset($co_branches[$branchName])) {
        $co_branches[$branchName] = [
            'branch' => $branchName,
            'cos' => [],
            'prin' => 0,
            'int' => 0,
            'fee' => 0,
            'penalty' => 0,
            'total' => 0
        ];
    }

    // Initialize CO
    if (!isset($co_branches[$branchName]['cos'][$coName])) {
        $co_branches[$branchName]['cos'][$coName] = [
            'co_name' => $coName,
            'rows' => [],
            'prin' => 0,
            'int' => 0,
            'fee' => 0,
            'penalty' => 0,
            'total' => 0
        ];
    }

    // Add row to CO
    $co_branches[$branchName]['cos'][$coName]['rows'][] = $r;
    $co_branches[$branchName]['cos'][$coName]['prin'] += $prin;
    $co_branches[$branchName]['cos'][$coName]['int']  += $int;
    $co_branches[$branchName]['cos'][$coName]['fee']  += $fee;
    $co_branches[$branchName]['cos'][$coName]['penalty'] += $pen;
    $co_branches[$branchName]['cos'][$coName]['total'] += $tot;

    // Add totals to Branch
    $co_branches[$branchName]['prin'] += $prin;
    $co_branches[$branchName]['int']  += $int;
    $co_branches[$branchName]['fee']  += $fee;
    $co_branches[$branchName]['penalty'] += $pen;
    $co_branches[$branchName]['total'] += $tot;

    // Add totals to Grand Total
    $co_grandTotal['prin'] += $prin;
    $co_grandTotal['int']  += $int;
    $co_grandTotal['fee']  += $fee;
    $co_grandTotal['penalty'] += $pen;
    $co_grandTotal['total'] += $tot;
}

$co_filterText = 'From ' . co_fmtDate($co_fromDt) . ' to ' . co_fmtDate($co_toDt)
    . ' | Branch: ' . ($co_branch === '' ? 'All' : $co_branch)
    . ' | Currency: ' . ($co_currency === '' ? 'All' : $co_currency)
    . ' | Printed by: ' . $co_userBi;

/* ============================================================
 * 8A. EXCEL EXPORT
 * ============================================================ */
if ($co_direct && ($co_export === 'xlsx' || $co_export === 'excel')) {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="loan_repayment_co_' . date('Ymd_His') . '.xls"');
    echo "\xEF\xBB\xBF<html><head><meta charset='utf-8'></head><body>";
    echo "<table border='1' cellpadding='4' cellspacing='0' style='font-family:Arial;font-size:11pt'>";
    echo "<tr><td colspan='10'><b>Path:</b> " . co_h($co_pathText) . "</td></tr>";
    echo "<tr><td colspan='10'><b>Loan Repayment Detail by Credit Officer</b> | " . co_h($co_filterText) . "</td></tr>";

    foreach ($co_branches as $b) {
        echo "<tr><td colspan='10' style='background:#eef3fa;font-weight:bold;'>Branch: " . co_h($b['branch']) . "</td></tr>";

        foreach ($b['cos'] as $c) {
            echo "<tr><td colspan='10' style='color:#d62839;font-weight:bold;'>CO_Name: " . co_h($c['co_name']) . "</td></tr>";
            echo "<thead><tr style='background:#4a7c59;color:#fff;font-weight:bold'>";
            foreach (['Paid_Date', 'Id', 'Ref No', 'Name Kh', 'Prin Paid', 'Int Paid', 'Penalty', 'Fee', 'Total', 'Tranx'] as $col)
                echo "<th>" . co_h($col) . "</th>";
            echo "</tr></thead><tbody>";

            foreach ($c['rows'] as $r) {
                echo "<tr>"
                    . "<td>" . co_h(co_fmtDate($r['DURATION'])) . "</td>"
                    . "<td>" . co_h($r['CUST_ID']) . "</td>"
                    . "<td>" . co_h($r['LOAN_REFNO']) . "</td>"
                    . "<td>" . co_h($r['NAME_KH']) . "</td>"
                    . "<td align='right'>" . co_fmtNum($r['PRIN_PAID'], $co_dec) . "</td>"
                    . "<td align='right'>" . co_fmtNum($r['INT_PAID'], $co_dec) . "</td>"
                    . "<td align='right'>" . co_fmtNum($r['PENALTY'], $co_dec) . "</td>"
                    . "<td align='right'>" . co_fmtNum($r['FEE_PAID'], $co_dec) . "</td>"
                    . "<td align='right'>" . co_fmtNum($r['TOTAL'], $co_dec) . "</td>"
                    . "<td align='center'>" . co_h($r['TRANX']) . "</td>"
                    . "</tr>";
            }
            echo "<tr style='background:#eef3fa;font-weight:bold'><td colspan='4' align='right'>CO_Total:</td>"
                . "<td align='right'>" . co_fmtNum($c['prin'], $co_dec) . "</td>"
                . "<td align='right'>" . co_fmtNum($c['int'], $co_dec) . "</td>"
                . "<td align='right'>" . co_fmtNum($c['penalty'], $co_dec) . "</td>"
                . "<td align='right'>" . co_fmtNum($c['fee'], $co_dec) . "</td>"
                . "<td align='right'>" . co_fmtNum($c['total'], $co_dec) . "</td>"
                . "<td></td></tr>";
        }

        echo "<tr style='background:#daeef3;font-weight:bold'><td colspan='4' align='right'>Branch_Total (" . co_h($b['branch']) . "):</td>"
            . "<td align='right'>" . co_fmtNum($b['prin'], $co_dec) . "</td>"
            . "<td align='right'>" . co_fmtNum($b['int'], $co_dec) . "</td>"
            . "<td align='right'>" . co_fmtNum($b['penalty'], $co_dec) . "</td>"
            . "<td align='right'>" . co_fmtNum($b['fee'], $co_dec) . "</td>"
            . "<td align='right'>" . co_fmtNum($b['total'], $co_dec) . "</td>"
            . "<td></td></tr>";
    }

    echo "<tr style='background:#b7dde8;color:#0f2b45;font-weight:bold'><td colspan='4' align='right'>Grand Total:</td>"
        . "<td align='right'>" . co_fmtNum($co_grandTotal['prin'], $co_dec) . "</td>"
        . "<td align='right'>" . co_fmtNum($co_grandTotal['int'], $co_dec) . "</td>"
        . "<td align='right'>" . co_fmtNum($co_grandTotal['penalty'], $co_dec) . "</td>"
        . "<td align='right'>" . co_fmtNum($co_grandTotal['fee'], $co_dec) . "</td>"
        . "<td align='right'>" . co_fmtNum($co_grandTotal['total'], $co_dec) . "</td>"
        . "<td></td></tr>";
    echo "</tbody></table></body></html>";
    exit;
}

/* ============================================================
 * 8B. WORD EXPORT
 * ============================================================ */
if ($co_direct && ($co_export === 'word' || $co_export === 'doc')) {
    header('Content-Type: application/msword; charset=UTF-8');
    header('Content-Disposition: attachment; filename="loan_repayment_co_' . date('Ymd_His') . '.doc"');
    echo "\xEF\xBB\xBF";
    echo "<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>";
    echo "<head><meta charset='utf-8'><title>Loan Repayment Detail by CO</title>";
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
    echo "<h2>Loan Repayment Detail by CO</h2>";
    echo "<p class='path'><b>Path:</b> " . co_h($co_pathText) . "</p>";
    echo "<p class='meta'>" . co_h($co_filterText) . "</p>";
    if (!$co_rows) {
        echo "<p>No records found for the selected filters.</p>";
    } else {
        echo co_wordTable($co_branches, $co_grandTotal, $co_dec);
        echo "<table class='sign'><tr>
                <td>Date:......./......./201...<br><b>Verified by</b><br><br><br>......................</td>
                <td>Date:......./......./201...<br><b>Check by</b><br><br><br>......................</td>
                <td>Date:......./......./201...<br><b>Prepared: " . co_h($co_userBi) . "</b><br><br><br>......................</td>
              </tr></table>";
    }
    echo "</div></body></html>";
    exit;
}

/* ============================================================
 * 9. VIEW MODES + LINKS
 * ============================================================ */
$co_isPrint = ($co_direct && $co_export === 'pdf');
$co_isFull  = ($co_direct && $co_view === 'full' && !$co_isPrint);

$co_linkParams = $_GET;
unset($co_linkParams['page'], $co_linkParams['export'], $co_linkParams['view']);
$co_linkParams = array_merge($co_linkParams, [
    'f_date' => $co_fromDt,
    't_date' => $co_toDt,
]);
$co_fullUrl = $co_directUrl . '?' . http_build_query(array_merge($co_linkParams, ['view' => 'full']));

function co_pathUrl($indexUrl, $parts, $upTo)
{
    $url = $indexUrl . '?page=view_report';
    if ($upTo >= 1) {
        $url .= '&path=' . rawurlencode(implode('|', array_slice($parts, 1, $upTo)));
    }
    return $url;
}
?>
<?php if ($co_direct): ?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Loan Repayment Detail by CO</title>
        <style>
            body {
                font-family: Arial, 'Segoe UI', Tahoma, sans-serif;
                margin: 14px;
                background: #fff;
            }
        </style>
    </head>

    <body>
    <?php endif; ?>

    <style>
        #co-page {
            font-family: Arial, 'Segoe UI', Tahoma, sans-serif;
            font-size: 12px;
            color: #000;
        }

        #co-page * {
            box-sizing: border-box;
        }

        #co-page h2.co-title {
            font-size: 18px;
            color: #243f60;
            margin: 0 0 6px;
            text-align: center;
        }

        #co-page .co-path {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #3f5d78;
            background: #fff;
            border: 1px solid #dbe5f0;
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 12px;
        }

        #co-page .co-path .sep {
            color: #9db3c8;
        }

        #co-page .co-path a {
            color: #2a7da8;
            text-decoration: none;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 4px;
        }

        #co-page .co-path a:hover {
            background: #e6f0fa;
            text-decoration: underline;
        }

        #co-page .co-path .current {
            color: #0f2b45;
            font-weight: 700;
            padding: 2px 6px;
        }

        #co-page .meta {
            font-size: 12px;
            color: #3f5d78;
            margin-bottom: 12px;
            padding: 8px 12px;
            background: #f0f5fc;
            border-left: 4px solid #2a7da8;
            border-radius: 4px;
        }

        #co-page .meta span {
            margin-right: 22px;
            display: inline-block;
        }

        #co-page .meta b {
            color: #0f2b45;
        }

        /* Table styling */
        #co-page table.co {
            border-collapse: collapse;
            width: 100%;
            table-layout: auto;
            background: #fff;
            border: 1px solid #ccc;
        }

        #co-page table.co thead th {
            background: #4a7c59;
            color: #fff;
            font-weight: 700;
            font-size: 12px;
            padding: 6px;
            text-align: center;
            border: 1px solid #fff;
            white-space: nowrap;
        }

        #co-page table.co tr.line td {
            background: #fff;
            border: 1px solid #ccc;
            padding: 4px 8px;
            font-size: 12px;
            vertical-align: middle;
        }

        #co-page table.co td.c {
            text-align: center;
            white-space: nowrap;
        }

        #co-page table.co td.amt {
            text-align: right;
            white-space: nowrap;
            padding-right: 10px;
        }

        #co-page table.co td.name {
            font-family: 'Khmer OS Battambang', 'Khmer OS', sans-serif;
        }

        /* Branch Title Row */
        #co-page table.co tr.branch-title td {
            background: #fff;
            color: #000;
            font-weight: bold;
            font-size: 14px;
            padding: 10px 0 4px 0;
            border: none;
        }

        /* CO Title Row */
        #co-page table.co tr.co-title td {
            color: #d62839;
            font-weight: bold;
            font-size: 13px;
            padding: 4px 0;
            border: none;
        }

        /* Subtotal Row */
        #co-page table.co tr.subtotal td {
            background: #eef3fa;
            font-weight: 700;
            padding: 5px 10px;
            border: 1px solid #ccc;
        }

        /* Branch Total Row */
        #co-page table.co tr.branch-total td {
            background: #daeef3;
            font-weight: 700;
            padding: 5px 10px;
            border: 1px solid #ccc;
        }

        /* Grand Total Row */
        #co-page table.co tr.grand td {
            background: #b7dde8;
            color: #0f2b45;
            font-weight: 700;
            font-size: 13px;
            padding: 7px 10px;
            border: 1px solid #ccc;
        }

        #co-page table.co tr.grand td.amt {
            text-align: right;
        }

        /* Signature block */
        #co-page .sign-block {
            margin-top: 40px;
            display: flex;
            justify-content: space-around;
            text-align: center;
            font-size: 12px;
            color: #0f2b45;
        }

        #co-page .sign-block .col {
            flex: 1;
        }

        #co-page .sign-block .col .dots {
            margin-top: 60px;
            color: #666;
            letter-spacing: 1px;
        }

        #co-page .sign-block .col b {
            display: block;
            margin-top: 4px;
        }

        #co-page .no-data {
            padding: 30px;
            text-align: center;
            color: #7a8ea3;
            background: #f7fbff;
            border: 1px dashed #cfddee;
            border-radius: 8px;
        }

        /* Toolbar and Search Bar */
        #co-page .toolbar {
            margin-bottom: 14px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        #co-page .search-box {
            display: flex;
            align-items: center;
            height: 32px;
            padding: 0 10px;
            border: 1px solid #b7c9dd;
            border-radius: 8px;
            background: #fff;
            flex-grow: 1;
            max-width: 300px;
        }

        #co-page .search-box input {
            border: none;
            outline: none;
            font-size: 12px;
            width: 100%;
            font-family: inherit;
        }

        #co-page .search-box i {
            color: #7fa3c2;
            font-size: 16px;
            margin-right: 6px;
        }

        #co-page .btn {
            height: 32px;
            padding: 0 16px;
            border-radius: 8px;
            border: 1px solid #b7c9dd;
            background: #fff;
            color: #1e3f5c;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            text-decoration: none;
        }

        #co-page .btn:hover {
            background: #e6f0fa;
            border-color: #7fa3c2;
            text-decoration: none;
            color: #1e3f5c;
        }

        #co-page .btn-full {
            background: #ff8c42;
            border-color: #ff8c42;
            color: #fff;
        }

        #co-page .btn-full:hover {
            background: #e5762c;
            border-color: #e5762c;
            color: #fff;
        }

        #co-page .btn-export {
            background: #243f60;
            border-color: #243f60;
            color: #fff;
        }

        #co-page .btn-export:hover {
            background: #31578a;
            border-color: #31578a;
            color: #fff;
        }

        #co-page .export-box {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 0;
            padding: 4px 8px;
            background: #f7fbff;
            border: 1px solid #dbe5f0;
            border-radius: 8px;
        }

        #co-page .export-box label {
            margin: 0;
            font-size: 11px;
            font-weight: 600;
            color: #3f5d78;
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        #co-page .export-box select {
            height: 32px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid #b7c9dd;
            font-size: 12px;
            font-family: inherit;
            color: #1e2b3c;
            background: #fff;
            width: auto;
        }

        #co-page .filter-panel {
            background: #f7fbff;
            border: 1px solid #dbe5f0;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 16px;
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        #co-page .filter-panel .field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        #co-page .filter-panel label {
            font-size: 11px;
            font-weight: 600;
            color: #3f5d78;
            text-transform: uppercase;
            letter-spacing: .4px;
            margin: 0;
        }

        #co-page .filter-panel input,
        #co-page .filter-panel select {
            height: 32px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid #b7c9dd;
            font-size: 12px;
            font-family: inherit;
            color: #1e2b3c;
            background: #fff;
            width: auto;
        }

        #co-page .filter-panel input:focus,
        #co-page .filter-panel select:focus {
            outline: none;
            border-color: #2a7da8;
            box-shadow: 0 0 0 2px rgba(42, 125, 168, .15);
        }

        #co-page .filter-panel .btn-apply {
            background: #31578a;
            color: #fff;
            height: 32px;
            padding: 0 20px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 12px;
            cursor: pointer;
            font-family: inherit;
            border: 1px solid #31578a;
        }

        #co-page .filter-panel .btn-apply:hover {
            background: #243f60;
        }

        #co-page .table-scroll {
            overflow-x: auto;
        }

        #co-page .table-scroll.limited {
            max-height: 520px;
            overflow-y: auto;
            border: 1px solid #dbe5f0;
            border-radius: 6px;
        }

        #co-page .table-scroll.limited thead th {
            position: sticky;
            top: 0;
            z-index: 2;
        }

        @media print {
            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .sidebar,
            .navbar,
            .overlay,
            .search-bar,
            .page-loader-wrapper {
                display: none !important;
            }

            section.content {
                margin: 0 !important;
            }

            #co-page .no-print {
                display: none !important;
            }

            #co-page .table-scroll.limited {
                max-height: none !important;
                overflow: visible !important;
                border: none;
            }

            #co-page table.co tr.line {
                page-break-inside: avoid;
            }
        }
    </style>

    <div id="co-page">

        <?php if ($co_isPrint): ?>
            <script>
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        window.print();
                    }, 200);
                });
            </script>
        <?php endif; ?>

        <?php if (!$co_isPrint && !$co_isFull): ?>
            <!-- Filters -->
            <form class="filter-panel no-print" method="get" action="<?= co_h($co_formAction) ?>">
                <?php if (!$co_direct): ?>
                    <input type="hidden" name="page" value="loanrepayment_detail_by_credit_officer_view">
                <?php endif; ?>
                <div class="field">
                    <label for="co_f_date">From Date</label>
                    <input type="date" id="co_f_date" name="f_date" value="<?= co_h($co_fromDt) ?>">
                </div>
                <div class="field">
                    <label for="co_t_date">To Date</label>
                    <input type="date" id="co_t_date" name="t_date" value="<?= co_h($co_toDt) ?>">
                </div>
                <div class="field">
                    <label for="co_branch">Branch</label>
                    <select id="co_branch" name="branch" class="co-select"><?= co_opts($co_branchList, $co_branch, 'All') ?></select>
                </div>
                <div class="field">
                    <label for="co_currency">Currency</label>
                    <select id="co_currency" name="currency" class="co-select"><?= co_opts($co_currencyList, $co_currency, 'All') ?></select>
                </div>
                <div class="field">
                    <label for="co_cust">Customer</label>
                    <select id="co_cust" name="cust" class="co-select"><?= co_opts($co_custList, $co_cust, 'All') ?></select>
                </div>
                <button type="submit" class="btn-apply">Apply</button>
            </form>
        <?php endif; ?>

        <?php if (!$co_isPrint): ?>
            <!-- Toolbar: Search, choose file type + Export, and Show Full Report -->
            <div class="toolbar no-print">

                <!-- Search Box -->
                <div class="search-box">
                    <i class="material-icons" style="font-size:16px;">search</i>
                    <input type="text" id="co_search" placeholder="Search table..." autocomplete="off">
                </div>

                <form class="export-box" id="coExportForm" method="get" action="<?= co_h($co_directUrl) ?>">
                    <input type="hidden" name="f_date" value="<?= co_h($co_fromDt) ?>">
                    <input type="hidden" name="t_date" value="<?= co_h($co_toDt) ?>">
                    <input type="hidden" name="branch" value="<?= co_h($co_branch) ?>">
                    <input type="hidden" name="currency" value="<?= co_h($co_currency) ?>">
                    <input type="hidden" name="cust" value="<?= co_h($co_cust) ?>">
                    <label for="co_export_type">Export as</label>
                    <select id="co_export_type" name="export">
                        <option value="xlsx">Excel (.xls)</option>
                        <option value="word">Word (.doc)</option>
                        <option value="pdf">PDF (print)</option>
                    </select>
                    <button type="submit" class="btn btn-export">⬇ Export</button>
                </form>

                <?php if (!$co_isFull): ?>
                    <a class="btn btn-full" href="<?= co_h($co_fullUrl) ?>" target="_blank" rel="noopener">⛶ Show Full Report</a>
                <?php else: ?>
                    <a class="btn" href="javascript:window.close()">✕ Close</a>
                <?php endif; ?>
            </div>
            <script>
                (function() {
                    var f = document.getElementById('coExportForm');
                    if (!f) return;
                    f.addEventListener('submit', function() {
                        f.target = (f.elements['export'].value === 'pdf') ? '_blank' : '_self';
                    });
                })();
            </script>
        <?php endif; ?>

        <h2 class="co-title">Loan Repayment Detail by CO</h2>

        <!-- Report path -->
        <div class="co-path">
            <?php
            $co_last  = count($co_pathParts) - 1;
            $co_links = !$co_isPrint;
            foreach ($co_pathParts as $i => $part):
                if ($i > 0) echo '<span class="sep">›</span>';
                if ($i === $co_last) {
                    echo '<span class="current">' . co_h($part) . '</span>';
                } elseif ($co_links) {
                    echo '<a href="' . co_h(co_pathUrl($co_indexUrl, $co_pathParts, $i)) . '"'
                        . ' title="Open ' . co_h($part) . ' in Report Directory">' . co_h($part) . '</a>';
                } else {
                    echo '<span>' . co_h($part) . '</span>';
                }
            endforeach;
            ?>
        </div>

        <div class="meta">
            <span><b>From:</b> <?= co_h(co_fmtDate($co_fromDt)) ?></span>
            <span><b>To:</b> <?= co_h(co_fmtDate($co_toDt)) ?></span>
            <span><b>Branch:</b> <?= $co_branch === '' ? 'All' : co_h($co_branch) ?></span>
            <span><b>Currency:</b> <?= $co_currency === '' ? 'All' : co_h($co_currency) ?></span>
            <span><b>Printed by:</b> <?= co_h($co_userBi) ?></span>
            <span><b>Records:</b> <span id="co_record_count"><?= count($co_rows) ?></span></span>
        </div>

        <?php if (!$co_rows): ?>
            <div class="no-data">📭 No records found for the selected filters.</div>
        <?php else: ?>
            <?php $co_limited = (!$co_direct); ?>
            <div class="table-scroll<?= $co_limited ? ' limited' : '' ?>">
                <table class="co" id="co_data_table">
                    <thead style="display: none;">
                        <tr>
                            <th>Paid_Date</th>
                            <th>Id</th>
                            <th>Ref No</th>
                            <th>Name Kh</th>
                            <th>Prin Paid</th>
                            <th>Int Paid</th>
                            <th>Penalty</th>
                            <th>Fee</th>
                            <th>Total</th>
                            <th>Tranx</th>
                        </tr>
                    </thead>
                    <tbody id="co_tbody">
                        <?php foreach ($co_branches as $branchName => $b): ?>

                            <!-- Branch Header -->
                            <tr class="branch-title">
                                <td colspan="10">Branch: <?= co_h($branchName) ?></td>
                            </tr>

                            <?php foreach ($b['cos'] as $coName => $c): ?>
                                <!-- CO Header -->
                                <tr class="co-title">
                                    <td colspan="10">CO_Name: <?= co_h($coName) ?></td>
                                </tr>

                                <!-- Column Headers (repeated for each CO) -->
                                <tr style="background:#4a7c59; color:#fff; font-weight:bold; text-align:center;">
                                    <th style="border:1px solid #fff;">Paid_Date</th>
                                    <th style="border:1px solid #fff;">Id</th>
                                    <th style="border:1px solid #fff;">Ref No</th>
                                    <th style="border:1px solid #fff;">Name Kh</th>
                                    <th style="border:1px solid #fff;">Prin Paid</th>
                                    <th style="border:1px solid #fff;">Int Paid</th>
                                    <th style="border:1px solid #fff;">Penalty</th>
                                    <th style="border:1px solid #fff;">Fee</th>
                                    <th style="border:1px solid #fff;">Total</th>
                                    <th style="border:1px solid #fff;">Tranx</th>
                                </tr>

                                <!-- Rows -->
                                <?php foreach ($c['rows'] as $r): ?>
                                    <tr class="line">
                                        <td class="c"><?= co_h(co_fmtDate($r['DURATION'])) ?></td>
                                        <td><?= co_h($r['CUST_ID']) ?></td>
                                        <td><?= co_h($r['LOAN_REFNO']) ?></td>
                                        <td class="name"><?= co_h($r['NAME_KH']) ?></td>
                                        <td class="amt"><?= co_fmtNum($r['PRIN_PAID'], $co_dec) ?></td>
                                        <td class="amt"><?= co_fmtNum($r['INT_PAID'], $co_dec) ?></td>
                                        <td class="amt"><?= co_fmtNum($r['PENALTY'], $co_dec) ?></td>
                                        <td class="amt"><?= co_fmtNum($r['FEE_PAID'], $co_dec) ?></td>
                                        <td class="amt"><b><?= co_fmtNum($r['TOTAL'], $co_dec) ?></b></td>
                                        <td class="c"><?= co_h($r['TRANX']) ?></td>
                                    </tr>
                                <?php endforeach; ?>

                                <!-- CO Total Subtotal -->
                                <tr class="subtotal">
                                    <td colspan="4" class="tlabel" style="text-align: right; font-weight: bold;">CO_Total:</td>
                                    <td class="amt"><?= co_fmtNum($c['prin'], $co_dec) ?></td>
                                    <td class="amt"><?= co_fmtNum($c['int'], $co_dec) ?></td>
                                    <td class="amt"><?= co_fmtNum($c['penalty'], $co_dec) ?></td>
                                    <td class="amt"><?= co_fmtNum($c['fee'], $co_dec) ?></td>
                                    <td class="amt"><?= co_fmtNum($c['total'], $co_dec) ?></td>
                                    <td></td>
                                </tr>
                            <?php endforeach; ?>

                            <!-- Branch Total Subtotal -->
                            <tr class="branch-total">
                                <td colspan="4" class="tlabel" style="text-align: right; font-weight: bold;">Branch_Total:</td>
                                <td class="amt"><?= co_fmtNum($b['prin'], $co_dec) ?></td>
                                <td class="amt"><?= co_fmtNum($b['int'], $co_dec) ?></td>
                                <td class="amt"><?= co_fmtNum($b['penalty'], $co_dec) ?></td>
                                <td class="amt"><?= co_fmtNum($b['fee'], $co_dec) ?></td>
                                <td class="amt"><?= co_fmtNum($b['total'], $co_dec) ?></td>
                                <td></td>
                            </tr>
                        <?php endforeach; ?>

                        <!-- Grand Total -->
                        <tr class="grand">
                            <td colspan="4" class="tlabel" style="text-align: right;">Grand Total:</td>
                            <td class="amt"><?= co_fmtNum($co_grandTotal['prin'], $co_dec) ?></td>
                            <td class="amt"><?= co_fmtNum($co_grandTotal['int'], $co_dec) ?></td>
                            <td class="amt"><?= co_fmtNum($co_grandTotal['penalty'], $co_dec) ?></td>
                            <td class="amt"><?= co_fmtNum($co_grandTotal['fee'], $co_dec) ?></td>
                            <td class="amt"><?= co_fmtNum($co_grandTotal['total'], $co_dec) ?></td>
                            <td></td>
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
                    <b style="color: #d62839;">Prepared By: <?= co_h($co_userBi) ?></b>
                    <div class="dots">......................</div>
                </div>
            </div>

            <!-- Search and Sort Script -->
            <?php if (!$co_isPrint): ?>
                <script>
                    // ==========================================
                    // 1. SEARCH FUNCTIONALITY (Filters table rows)
                    // ==========================================
                    document.getElementById('co_search').addEventListener('keyup', function() {
                        var searchTerm = this.value.toLowerCase();
                        var rows = document.querySelectorAll('#co_tbody tr');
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
                            } else if (row.classList.contains('subtotal') || row.classList.contains('branch-title') || row.classList.contains('co-title')) {
                                // Hide group headers if no rows beneath them are visible
                                var next = row.nextElementSibling;
                                var hasVisible = false;
                                while (next && next.classList.contains('line')) {
                                    if (next.style.display !== 'none') hasVisible = true;
                                    next = next.nextElementSibling;
                                }

                                // For branch title, look ahead to all rows until next branch
                                if (row.classList.contains('branch-title')) {
                                    var ptr = row.nextElementSibling;
                                    hasVisible = false;
                                    while (ptr && !ptr.classList.contains('branch-title') && !ptr.classList.contains('grand')) {
                                        if (ptr.classList.contains('line') && ptr.style.display !== 'none') hasVisible = true;
                                        ptr = ptr.nextElementSibling;
                                    }
                                }

                                row.style.display = hasVisible ? '' : 'none';
                            }
                        });

                        document.getElementById('co_record_count').textContent = visibleCount;
                    });
                </script>
            <?php endif; ?>

        <?php endif; ?>

    </div>

    <?php if ($co_direct): ?>
    </body>

    </html>
<?php endif; ?>