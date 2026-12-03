<?php
/**
 * pages/gl_statement_view.php   (OCI8)
 * Converted from BI Publisher report "03_GL Statement".
 *
 * Opened two ways:
 *   1) Inside the layout : index.php?page=gl_statement_view&start_date=...&end_date=...&currency=USD
 *   2) Directly (no layout): pages/gl_statement_view.php?view=full | export=xlsx | export=word | export=pdf
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// ============================================================
// 1. DB CREDENTIALS
//    Type your real password here, or move these into a config file
//    that is NOT in git. Change the old password: it was posted in chat.
// ============================================================
$gl_user    = 'ycp';
$gl_pass    = 'Ycp-#168$1987$';
$gl_host    = '192.168.1.100';
$gl_port    = 1521;
$gl_service = 'ycp';

// ============================================================
// 2. HELPERS
// ============================================================
function gl_h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function gl_parseDate($v, $default)
{
    $v = trim((string)$v);
    foreach (['Y-m-d', 'd-M-Y', 'd/m/Y'] as $f) {
        $dt = DateTime::createFromFormat($f, $v);
        if ($dt) return $dt->format('Y-m-d');
    }
    return $default;
}

function gl_fmtDate($v)
{
    if (!$v) return '';
    $ts = strtotime($v);
    return $ts ? date('d-M-Y', $ts) : $v;
}

function gl_fmtNum($v, $dec = 2)
{
    return number_format((float)$v, $dec, '.', ',');
}

function gl_fetchColumn($conn, $sql)
{
    $out = [];
    $st = oci_parse($conn, $sql);
    if ($st && @oci_execute($st)) {
        while ($r = oci_fetch_row($st)) $out[] = trim((string)$r[0]);
        oci_free_statement($st);
    }
    return $out;
}

function gl_opts($list, $selected, $allLabel = null)
{
    $html = $allLabel !== null
        ? '<option value=""' . ($selected === '' ? ' selected' : '') . '>' . gl_h($allLabel) . '</option>' : '';
    foreach ($list as $v) {
        $html .= '<option value="' . gl_h($v) . '"' . ($v === $selected ? ' selected' : '') . '>' . gl_h($v) . '</option>';
    }
    return $html;
}

/** Table with inline styles (Word ignores most external CSS) */
function gl_wordTable($rows, $totalDr, $totalCr, $dec)
{
    $th  = "style='background:#243f60;color:#ffffff;font-weight:bold;border:1px solid #ffffff;padding:4px;text-align:center'";
    $td  = "style='border:1px solid #b7dde8;padding:3px 5px;font-size:9pt'";
    $tdr = "style='border:1px solid #b7dde8;padding:3px 5px;font-size:9pt;text-align:right;font-weight:bold'";

    $o  = "<table border='1' cellspacing='0' cellpadding='0' width='100%' style='border-collapse:collapse;width:100%'>";
    $o .= "<thead><tr bgcolor='#243f60'>";
    foreach (['Date Done', 'GL Code', 'GL Name', 'Currency', 'Description', 'Debit Amount', 'Credit Amount', 'Balance', 'Tranx ID', 'Done By'] as $c) {
        $o .= "<th $th>" . gl_h($c) . "</th>";
    }
    $o .= "</tr></thead><tbody>";

    foreach ($rows as $r) {
        $bg = ((int)$r['SORT_ORD'] === 0) ? '#fff2cc' : '#daeef3';
        $o .= "<tr bgcolor='$bg'>"
            . "<td $td>" . gl_h($r['DATE_DONE']) . "</td>"
            . "<td $td><b style='color:#00b050'>" . gl_h($r['GL_CODE']) . "</b></td>"
            . "<td $td>" . gl_h($r['GLNAME']) . "</td>"
            . "<td $td align='center'>" . gl_h($r['CCY']) . "</td>"
            . "<td $td>" . gl_h($r['DESCRIPTION']) . "</td>"
            . "<td $tdr>" . gl_fmtNum($r['DR_AMOUNT'], $dec) . "</td>"
            . "<td $tdr>" . gl_fmtNum($r['CR_AMOUNT'], $dec) . "</td>"
            . "<td $tdr>" . gl_fmtNum($r['BAL'], $dec) . "</td>"
            . "<td $td align='center'><b style='color:#ff0000'>" . (((int)$r['SORT_ORD'] === 0) ? '' : gl_h($r['TRANX_ID'])) . "</b></td>"
            . "<td $td><b>" . gl_h($r['DONE_BY']) . "</b></td>"
            . "</tr>";
    }

    $o .= "<tr bgcolor='#243f60'>"
        . "<td colspan='5' align='right' style='color:#ffffff;font-weight:bold;padding:5px 6px'>Grand Total (period):</td>"
        . "<td style='color:#ffffff;font-weight:bold;text-align:right;padding:5px'>" . gl_fmtNum($totalDr, $dec) . "</td>"
        . "<td style='color:#ffffff;font-weight:bold;text-align:right;padding:5px'>" . gl_fmtNum($totalCr, $dec) . "</td>"
        . "<td></td><td></td><td></td></tr>";
    $o .= "</tbody></table>";
    return $o;
}

function gl_pathUrl($indexUrl, $parts, $upTo)
{
    $url = $indexUrl . '?page=view_report';
    if ($upTo >= 1) {
        $url .= '&path=' . rawurlencode(implode('|', array_slice($parts, 1, $upTo)));
    }
    return $url;
}

// ============================================================
// 3. MODE + PARAMETERS
// ============================================================
// true  = opened directly (full view / Excel / Word / PDF, no layout)
// false = included by index.php (inside the layout)
$gl_direct = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__);

// Optional: protect direct access (it skips index.php)
// if ($gl_direct && empty($_SESSION['username'])) { http_response_code(403); exit('Access denied'); }

$gl_today    = date('Y-m-d');
$gl_startDt  = gl_parseDate($_GET['start_date'] ?? '', $gl_today);
$gl_endDt    = gl_parseDate($_GET['end_date']   ?? '', $gl_today);
$gl_glCode   = trim($_GET['glcode']   ?? '');      // '' = all accounts (partial match)
$gl_branch   = trim($_GET['branch']   ?? '');      // '' = All
$gl_currency = trim($_GET['currency'] ?? 'USD');
$gl_export   = $_GET['export'] ?? '';
$gl_view     = $_GET['view']   ?? '';
$gl_userBi   = $_SESSION['username'] ?? ($_SESSION['user'] ?? ($_SERVER['REMOTE_USER'] ?? 'Guest'));

// Report path = same folder names as the Report Directory (adjust to your real folders)
$gl_pathParts = ['Report Directory', '01-Operational Report', '1.Account', '03-GL Statement', 'GL Statement'];
$gl_pathText  = implode(' > ', $gl_pathParts);

// Web path of THIS file
$gl_docRoot   = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$gl_thisFile  = realpath(__FILE__);
$gl_directUrl = ($gl_docRoot && $gl_thisFile && strpos($gl_thisFile, $gl_docRoot) === 0)
    ? str_replace('\\', '/', substr($gl_thisFile, strlen($gl_docRoot)))
    : $_SERVER['SCRIPT_NAME'];

$gl_indexUrl = $gl_direct
    ? rtrim(str_replace('\\', '/', dirname(dirname($gl_directUrl))), '/') . '/index.php'
    : 'index.php';

$gl_formAction = $gl_direct ? $gl_directUrl : 'index.php';

// ============================================================
// 4. CONNECT (OCI8)
// ============================================================
if (!extension_loaded('oci8')) {
    echo '<div class="alert alert-danger">OCI8 extension not loaded.</div>';
    return;
}

$gl_dsn = "(DESCRIPTION=(ADDRESS=(PROTOCOL=TCP)(HOST=$gl_host)(PORT=$gl_port))"
    . "(CONNECT_DATA=(SERVICE_NAME=$gl_service)))";

$gl_conn = @oci_connect($gl_user, $gl_pass, $gl_dsn, 'AL32UTF8');
if (!$gl_conn) {
    $e = oci_error();
    echo '<div class="alert alert-danger">DB connection failed: ' . gl_h($e['message'] ?? 'unknown error') . '</div>';
    return;
}
@oci_execute(oci_parse($gl_conn, "ALTER SESSION SET NLS_DATE_LANGUAGE='ENGLISH'"));

// ============================================================
// 5. DROPDOWN VALUES
// ============================================================
$gl_branchList   = gl_fetchColumn($gl_conn, "SELECT TO_CHAR(BR.BRANCH_ID,'00') AS BRNCH FROM BRANCH BR ORDER BY BR.BRANCH_ID");
$gl_currencyList = gl_fetchColumn($gl_conn, "SELECT C.DESCRIPTION AS CURRENCY FROM CURRENCY_CODE C ORDER BY 1 DESC");
if (!$gl_currencyList) $gl_currencyList = ['USD', 'KHR'];

// ============================================================
// 6. QUERY
//    Row 1 (SORT_ORD 0) = B/W : balance brought forward before the start date
//    Other rows (SORT_ORD 1) = transactions between start and end date
// ============================================================
$gl_sql = <<<'SQL'
SELECT * FROM (
    SELECT
        0 AS SORT_ORD,
        TO_CHAR(TO_DATE(:start_date,'YYYY-MM-DD'),'dd-Mon-yyyy') AS DATE_DONE,
        NULL AS GL_CODE,
        NULL AS GLNAME,
        'B/W' AS DESCRIPTION,
        NVL(SUM(DECODE(B.DORC,'D',B.AMT,0)),0) AS DR_AMOUNT,
        NVL(SUM(DECODE(B.DORC,'C',B.AMT,0)),0) AS CR_AMOUNT,
        NVL(SUM(DECODE(B.DORC,'D',B.AMT,0)),0) - NVL(SUM(DECODE(B.DORC,'C',B.AMT,0)),0) AS BAL,
        0 AS TRANX_ID,
        0 AS TRANX_DETAIL_ID,
        NULL AS DONE_BY,
        :currency AS CCY
    FROM TRANX_DETAIL B
    LEFT JOIN ACCT_CODE C ON B.ACCT_ID = C.ACCT_ID
    LEFT JOIN TRANX D     ON B.TRANX_ID = D.TRANX_ID
    WHERE C.NAME LIKE '%'||:glcode||'%'
      AND D.DATE_DONE < TO_DATE(:start_date,'YYYY-MM-DD')
      AND DECODE(C.CURR_ID,1,'KHR','USD') = :currency
      AND TRIM(TO_CHAR(REGEXP_SUBSTR(C.NAME,'[^-]+',3,2),'00')) LIKE NVL(:branch,'%')

    UNION ALL

    SELECT
        1 AS SORT_ORD,
        TO_CHAR(D.DATE_DONE,'dd-Mon-yyyy') AS DATE_DONE,
        C.NAME AS GL_CODE,
        C.DESCRIPTION AS GLNAME,
        CASE WHEN E.DESCRIPTION IS NULL THEN D.DESCRIPTION ELSE E.DESCRIPTION END AS DESCRIPTION,
        DECODE(B.DORC,'D',B.AMT,0) AS DR_AMOUNT,
        DECODE(B.DORC,'C',B.AMT,0) AS CR_AMOUNT,
        DECODE(C.ACCT_TYPE_ID,1,B.BAL,2,B.BAL*-1,3,B.BAL*-1,4,B.BAL,5,B.BAL*-1,6,B.BAL) AS BAL,
        B.TRANX_ID,
        B.TRANX_DETAIL_ID,
        D.DONE_BY,
        DECODE(C.CURR_ID,1,'KHR','USD') AS CCY
    FROM TRANX_DETAIL B
    LEFT JOIN ACCT_CODE C ON B.ACCT_ID = C.ACCT_ID
    LEFT JOIN TRANX D     ON B.TRANX_ID = D.TRANX_ID
    LEFT JOIN TRANX_DETAIL_DESCRIPTION E ON E.TRANX_DETAIL_ID = B.TRANX_DETAIL_ID
    WHERE C.NAME LIKE '%'||:glcode||'%'
      AND D.DATE_DONE >= TO_DATE(:start_date,'YYYY-MM-DD')
      AND D.DATE_DONE <  TO_DATE(:end_date,'YYYY-MM-DD') + 1
      AND DECODE(C.CURR_ID,1,'KHR','USD') = :currency
      AND TRIM(TO_CHAR(REGEXP_SUBSTR(C.NAME,'[^-]+',3,2),'00')) LIKE NVL(:branch,'%')
)
ORDER BY SORT_ORD, TRANX_DETAIL_ID
SQL;

$gl_branchBind = ($gl_branch === '') ? null : $gl_branch;
$gl_codeBind   = $gl_glCode;

$gl_stmt = oci_parse($gl_conn, $gl_sql);
oci_bind_by_name($gl_stmt, ':start_date', $gl_startDt);
oci_bind_by_name($gl_stmt, ':end_date',   $gl_endDt);
oci_bind_by_name($gl_stmt, ':glcode',     $gl_codeBind);
oci_bind_by_name($gl_stmt, ':branch',     $gl_branchBind);
oci_bind_by_name($gl_stmt, ':currency',   $gl_currency);

if (!@oci_execute($gl_stmt, OCI_NO_AUTO_COMMIT)) {
    $e = oci_error($gl_stmt);
    echo '<div class="alert alert-danger">Query error: ' . gl_h($e['message'] ?? 'unknown error') . '</div>';
    oci_close($gl_conn);
    return;
}

$gl_rows = [];
while ($r = oci_fetch_assoc($gl_stmt)) $gl_rows[] = $r;
oci_free_statement($gl_stmt);
oci_close($gl_conn);

// ============================================================
// 7. TOTALS (period lines only; the B/W row is not added in)
// ============================================================
$gl_dec = ($gl_currency === 'KHR') ? 0 : 2;
$gl_totalDr = 0;
$gl_totalCr = 0;
$gl_lines   = 0;
$gl_bw      = 0;
foreach ($gl_rows as $r) {
    if ((int)$r['SORT_ORD'] === 0) {
        $gl_bw = (float)$r['BAL'];
        continue;
    }
    $gl_lines++;
    $gl_totalDr += (float)$r['DR_AMOUNT'];
    $gl_totalCr += (float)$r['CR_AMOUNT'];
}
$gl_diff = $gl_totalDr - $gl_totalCr;
// Hide the B/W row when there is nothing before the start date and no lines at all
$gl_hasData = ($gl_lines > 0) || abs($gl_bw) > 0.000001;

$gl_filterText = 'From ' . gl_fmtDate($gl_startDt) . ' to ' . gl_fmtDate($gl_endDt)
    . ' | Currency: ' . $gl_currency
    . ' | Branch: ' . ($gl_branch === '' ? 'All' : $gl_branch)
    . ' | Account: ' . ($gl_glCode === '' ? 'All' : $gl_glCode)
    . ' | Printed by: ' . $gl_userBi;

// ============================================================
// 8A. EXCEL EXPORT (direct only)
// ============================================================
if ($gl_direct && ($gl_export === 'xlsx' || $gl_export === 'excel')) {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="gl_statement_' . date('Ymd_His') . '.xls"');
    echo "\xEF\xBB\xBF<html><head><meta charset='utf-8'></head><body>";
    echo "<table border='1' cellpadding='4' cellspacing='0' style='font-family:Arial;font-size:11pt'>";
    echo "<tr><td colspan='11'><b>Path:</b> " . gl_h($gl_pathText) . "</td></tr>";
    echo "<tr><td colspan='11'><b>GL Statement</b> | " . gl_h($gl_filterText) . "</td></tr>";
    echo "<thead><tr style='background:#1f6390;color:#fff;font-weight:bold'>";
    foreach (['#', 'Date', 'Tranx ID', 'Detail ID', 'GL Code', 'GL Name', 'Currency', 'Description', 'Debit', 'Credit', 'Balance', 'Done By'] as $c)
        echo "<th>" . gl_h($c) . "</th>";
    echo "</tr></thead><tbody>";
    $i = 0;
    foreach ($gl_rows as $r) {
        $i++;
        $isBw = ((int)$r['SORT_ORD'] === 0);
        echo "<tr><td>$i</td>"
            . "<td>" . gl_h($r['DATE_DONE']) . "</td>"
            . "<td>" . ($isBw ? '' : gl_h($r['TRANX_ID'])) . "</td>"
            . "<td>" . ($isBw ? '' : gl_h($r['TRANX_DETAIL_ID'])) . "</td>"
            . "<td style='mso-number-format:\"\\@\"'>" . gl_h($r['GL_CODE']) . "</td>"
            . "<td>" . gl_h($r['GLNAME']) . "</td>"
            . "<td>" . gl_h($r['CCY']) . "</td>"
            . "<td>" . gl_h($r['DESCRIPTION']) . "</td>"
            . "<td align='right'>" . gl_fmtNum($r['DR_AMOUNT'], $gl_dec) . "</td>"
            . "<td align='right'>" . gl_fmtNum($r['CR_AMOUNT'], $gl_dec) . "</td>"
            . "<td align='right'>" . gl_fmtNum($r['BAL'], $gl_dec) . "</td>"
            . "<td>" . gl_h($r['DONE_BY']) . "</td></tr>";
    }
    echo "<tr style='background:#e2ecf9;font-weight:bold'><td colspan='8'>TOTAL (period)</td>"
        . "<td align='right'>" . gl_fmtNum($gl_totalDr, $gl_dec) . "</td>"
        . "<td align='right'>" . gl_fmtNum($gl_totalCr, $gl_dec) . "</td><td></td><td></td></tr>";
    echo "</tbody></table></body></html>";
    exit;
}

// ============================================================
// 8B. WORD EXPORT (direct only) - landscape .doc
// ============================================================
if ($gl_direct && ($gl_export === 'word' || $gl_export === 'doc')) {
    header('Content-Type: application/msword; charset=UTF-8');
    header('Content-Disposition: attachment; filename="gl_statement_' . date('Ymd_His') . '.doc"');
    echo "\xEF\xBB\xBF";
    echo "<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>";
    echo "<head><meta charset='utf-8'><title>GL Statement</title>";
    echo "<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]-->";
    echo "<style>
            @page Section1 { size: 841.9pt 595.3pt; mso-page-orientation: landscape; margin: 36pt 36pt 36pt 36pt; }
            div.Section1 { page: Section1; }
            body { font-family: Arial, sans-serif; font-size: 10pt; }
            h2 { font-size: 16pt; color: #243f60; text-align: center; margin: 0 0 4pt 0; }
            p.path { font-size: 9pt; color: #3f5d78; margin: 0 0 4pt 0; }
            p.meta { font-size: 9pt; color: #0f2b45; margin: 0 0 8pt 0; }
          </style></head><body><div class='Section1'>";
    echo "<h2>GL Statement</h2>";
    echo "<p class='path'><b>Path:</b> " . gl_h($gl_pathText) . "</p>";
    echo "<p class='meta'>" . gl_h($gl_filterText) . "</p>";
    if (!$gl_hasData) {
        echo "<p>No records found for the selected filters.</p>";
    } else {
        echo gl_wordTable($gl_rows, $gl_totalDr, $gl_totalCr, $gl_dec);
        echo "<p style='text-align:right;font-weight:bold;color:#243f60'>Difference (Debit - Credit): "
            . gl_fmtNum($gl_diff, $gl_dec) . "</p>";
    }
    echo "</div></body></html>";
    exit;
}

// ============================================================
// 9. VIEW MODES + LINKS
// ============================================================
$gl_isPrint = ($gl_direct && $gl_export === 'pdf');                 // clean page + print dialog
$gl_isFull  = ($gl_direct && $gl_view === 'full' && !$gl_isPrint);  // full report, no layout

$gl_linkParams = $_GET;
unset($gl_linkParams['page'], $gl_linkParams['export'], $gl_linkParams['view']);
$gl_linkParams = array_merge($gl_linkParams, [
    'start_date' => $gl_startDt,
    'end_date'   => $gl_endDt,
    'currency'   => $gl_currency,
]);
$gl_fullUrl = $gl_directUrl . '?' . http_build_query(array_merge($gl_linkParams, ['view' => 'full']));
?>
<?php if ($gl_direct): ?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <title>GL Statement</title>
        <style>
            body {
                font-family: Arial, 'Segoe UI', Tahoma, sans-serif;
                margin: 14px;
                background: #fff
            }
        </style>
    </head>

    <body>
    <?php endif; ?>

    <style>
        /* Everything is scoped to #gl-page so it cannot break the AdminBSB theme */
        #gl-page {
            font-family: Arial, 'Segoe UI', Tahoma, sans-serif;
            font-size: 12px;
            color: #000;
        }

        #gl-page * {
            box-sizing: border-box;
        }

        #gl-page h2.gl-title {
            font-size: 18px;
            color: #243f60;
            margin: 0 0 6px;
            text-align: center;
        }

        #gl-page .gl-path {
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

        #gl-page .gl-path .sep {
            color: #9db3c8;
        }

        #gl-page .gl-path a {
            color: #2a7da8;
            text-decoration: none;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 4px;
        }

        #gl-page .gl-path a:hover {
            background: #e6f0fa;
            text-decoration: underline;
        }

        #gl-page .gl-path .current {
            color: #0f2b45;
            font-weight: 700;
            padding: 2px 6px;
        }

        #gl-page .meta {
            font-size: 12px;
            color: #3f5d78;
            margin-bottom: 12px;
            padding: 8px 12px;
            background: #f0f5fc;
            border-left: 4px solid #2a7da8;
            border-radius: 4px;
        }

        #gl-page .meta span {
            margin-right: 22px;
            display: inline-block;
        }

        #gl-page .meta b {
            color: #0f2b45;
        }

        #gl-page table.gl {
            border-collapse: collapse;
            width: 100%;
            table-layout: auto;
            background: #fff;
        }

        #gl-page table.gl thead th {
            background: #243f60;
            color: #fff;
            font-weight: 700;
            font-size: 14px;
            padding: 9px 6px;
            text-align: center;
            border: 1px solid #fff;
            white-space: nowrap;
        }

        #gl-page table.gl tr.line td {
            background: #daeef3;
            border: 1px solid #b7dde8;
            padding: 4px 8px;
            font-size: 12px;
            vertical-align: middle;
        }

        /* Balance brought forward row */
        #gl-page table.gl tr.line.bw td {
            background: #fff2cc;
            border-color: #f0d98a;
            font-weight: 700;
        }

        #gl-page table.gl td.c {
            text-align: center;
            white-space: nowrap;
        }

        #gl-page table.gl td.glcode {
            color: #00b050;
            font-weight: 700;
            text-align: center;
            white-space: nowrap;
        }

        #gl-page table.gl td.desc {
            font-size: 11px;
        }

        #gl-page table.gl td.amt {
            text-align: right;
            font-weight: 700;
            white-space: nowrap;
            padding-right: 10px;
        }

        #gl-page table.gl td.tid {
            color: #f00;
            font-weight: 700;
            text-align: center;
        }

        #gl-page table.gl td.by {
            font-weight: 700;
        }

        #gl-page table.gl tr.grand td {
            background: #243f60;
            color: #fff;
            font-weight: 700;
            font-size: 13px;
            padding: 7px 10px;
            border: 1px solid #243f60;
        }

        #gl-page table.gl tr.grand td.blank {
            background: #fff;
            border: none;
        }

        #gl-page table.gl tr.grand td.tlabel {
            text-align: right;
            font-family: 'Times New Roman', Times, serif;
            font-size: 15px;
        }

        #gl-page table.gl tr.grand td.amt {
            text-align: right;
        }

        #gl-page .diff-line {
            margin-top: 8px;
            text-align: right;
            font-weight: 700;
            color: #243f60;
        }

        #gl-page .no-data {
            padding: 30px;
            text-align: center;
            color: #7a8ea3;
            background: #f7fbff;
            border: 1px dashed #cfddee;
            border-radius: 8px;
        }

        #gl-page .toolbar {
            margin-bottom: 14px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        #gl-page .btn {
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

        #gl-page .btn:hover {
            background: #e6f0fa;
            border-color: #7fa3c2;
            text-decoration: none;
            color: #1e3f5c;
        }

        #gl-page .btn-full {
            background: #ff8c42;
            border-color: #ff8c42;
            color: #fff;
        }

        #gl-page .btn-full:hover {
            background: #e5762c;
            border-color: #e5762c;
            color: #fff;
        }

        #gl-page .btn-export {
            background: #243f60;
            border-color: #243f60;
            color: #fff;
        }

        #gl-page .btn-export:hover {
            background: #31578a;
            border-color: #31578a;
            color: #fff;
        }

        #gl-page .export-box {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 0;
            padding: 4px 8px;
            background: #f7fbff;
            border: 1px solid #dbe5f0;
            border-radius: 8px;
        }

        #gl-page .export-box label {
            margin: 0;
            font-size: 11px;
            font-weight: 600;
            color: #3f5d78;
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        #gl-page .export-box select {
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

        #gl-page .filter-panel {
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

        #gl-page .filter-panel .field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        #gl-page .filter-panel label {
            font-size: 11px;
            font-weight: 600;
            color: #3f5d78;
            text-transform: uppercase;
            letter-spacing: .4px;
            margin: 0;
        }

        #gl-page .filter-panel input,
        #gl-page .filter-panel select {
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

        #gl-page .filter-panel input:focus,
        #gl-page .filter-panel select:focus {
            outline: none;
            border-color: #2a7da8;
            box-shadow: 0 0 0 2px rgba(42, 125, 168, .15);
        }

        #gl-page .filter-panel .btn-apply {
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

        #gl-page .filter-panel .btn-apply:hover {
            background: #243f60;
        }

        /* Inside the layout: scrollable box with sticky header. Full view shows everything. */
        #gl-page .table-scroll {
            overflow-x: auto;
        }

        #gl-page .table-scroll.limited {
            max-height: 520px;
            overflow-y: auto;
            border: 1px solid #dbe5f0;
            border-radius: 6px;
        }

        #gl-page .table-scroll.limited thead th {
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

            #gl-page .no-print {
                display: none !important;
            }

            #gl-page .table-scroll.limited {
                max-height: none !important;
                overflow: visible !important;
                border: none;
            }

            #gl-page table.gl tr.line {
                page-break-inside: avoid;
            }
        }
    </style>

    <div id="gl-page">

        <?php if ($gl_isPrint): ?>
            <script>
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        window.print();
                    }, 200);
                });
            </script>
        <?php endif; ?>

        <?php if (!$gl_isPrint && !$gl_isFull): ?>
            <!-- Filters -->
            <form class="filter-panel no-print" method="get" action="<?= gl_h($gl_formAction) ?>">
                <?php if (!$gl_direct): ?>
                    <input type="hidden" name="page" value="gl_statement_view">
                <?php endif; ?>
                <div class="field">
                    <label for="gl_start_date">From Date</label>
                    <input type="date" id="gl_start_date" name="start_date" value="<?= gl_h($gl_startDt) ?>">
                </div>
                <div class="field">
                    <label for="gl_end_date">To Date</label>
                    <input type="date" id="gl_end_date" name="end_date" value="<?= gl_h($gl_endDt) ?>">
                </div>
                <div class="field">
                    <label for="gl_glcode">Account Number</label>
                    <input type="text" id="gl_glcode" name="glcode" value="<?= gl_h($gl_glCode) ?>" placeholder="GL code (partial ok)" style="width:200px">
                </div>
                <div class="field">
                    <label for="gl_branch">Branch</label>
                    <select id="gl_branch" name="branch"><?= gl_opts($gl_branchList, $gl_branch, 'All') ?></select>
                </div>
                <div class="field">
                    <label for="gl_currency">Currency</label>
                    <select id="gl_currency" name="currency"><?= gl_opts($gl_currencyList, $gl_currency) ?></select>
                </div>
                <button type="submit" class="btn-apply">Apply</button>
            </form>
        <?php endif; ?>

        <?php if (!$gl_isPrint): ?>
            <!-- Toolbar: choose file type + Export, and Show Full Report -->
            <div class="toolbar no-print">
                <form class="export-box" id="glExportForm" method="get" action="<?= gl_h($gl_directUrl) ?>">
                    <input type="hidden" name="start_date" value="<?= gl_h($gl_startDt) ?>">
                    <input type="hidden" name="end_date" value="<?= gl_h($gl_endDt) ?>">
                    <input type="hidden" name="glcode" value="<?= gl_h($gl_glCode) ?>">
                    <input type="hidden" name="branch" value="<?= gl_h($gl_branch) ?>">
                    <input type="hidden" name="currency" value="<?= gl_h($gl_currency) ?>">
                    <label for="gl_export_type">Export as</label>
                    <select id="gl_export_type" name="export">
                        <option value="xlsx">Excel (.xls)</option>
                        <option value="word">Word (.doc)</option>
                        <option value="pdf">PDF (print)</option>
                    </select>
                    <button type="submit" class="btn btn-export">⬇ Export</button>
                </form>

                <?php if (!$gl_isFull): ?>
                    <a class="btn btn-full" href="<?= gl_h($gl_fullUrl) ?>" target="_blank" rel="noopener">⛶ Show Full Report</a>
                <?php else: ?>
                    <a class="btn" href="javascript:window.close()">✕ Close</a>
                <?php endif; ?>
            </div>
            <script>
                // PDF opens in a new tab; Excel / Word download in the same tab
                (function() {
                    var f = document.getElementById('glExportForm');
                    if (!f) return;
                    f.addEventListener('submit', function() {
                        f.target = (f.elements['export'].value === 'pdf') ? '_blank' : '_self';
                    });
                })();
            </script>
        <?php endif; ?>

        <h2 class="gl-title">GL Statement</h2>

        <!-- Report path: click a folder to open it in the Report Directory -->
        <div class="gl-path">
            <?php
            $gl_last  = count($gl_pathParts) - 1;
            $gl_links = !$gl_isPrint;
            foreach ($gl_pathParts as $i => $part):
                if ($i > 0) echo '<span class="sep">›</span>';
                if ($i === $gl_last) {
                    echo '<span class="current">' . gl_h($part) . '</span>';
                } elseif ($gl_links) {
                    echo '<a href="' . gl_h(gl_pathUrl($gl_indexUrl, $gl_pathParts, $i)) . '"'
                        . ' title="Open ' . gl_h($part) . ' in Report Directory">' . gl_h($part) . '</a>';
                } else {
                    echo '<span>' . gl_h($part) . '</span>';
                }
            endforeach;
            ?>
        </div>

        <div class="meta">
            <span><b>From:</b> <?= gl_h(gl_fmtDate($gl_startDt)) ?></span>
            <span><b>To:</b> <?= gl_h(gl_fmtDate($gl_endDt)) ?></span>
            <span><b>Currency:</b> <?= gl_h($gl_currency) ?></span>
            <span><b>Branch:</b> <?= $gl_branch === '' ? 'All' : gl_h($gl_branch) ?></span>
            <span><b>Account:</b> <?= $gl_glCode === '' ? 'All' : gl_h($gl_glCode) ?></span>
            <span><b>Printed by:</b> <?= gl_h($gl_userBi) ?></span>
            <span><b>Lines:</b> <?= (int)$gl_lines ?></span>
        </div>

        <?php if (!$gl_hasData): ?>
            <div class="no-data">📭 No records found for the selected filters.</div>
        <?php else: ?>
            <?php $gl_limited = (!$gl_direct); // limit the height only inside the layout ?>
            <div class="table-scroll<?= $gl_limited ? ' limited' : '' ?>">
                <table class="gl">
                    <thead>
                        <tr>
                            <th style="width:96px">Date Done</th>
                            <th style="width:130px">GL Code</th>
                            <th>GL Name</th>
                            <th style="width:80px">Currency</th>
                            <th>Description</th>
                            <th style="width:110px">Debit Amount</th>
                            <th style="width:110px">Credit Amount</th>
                            <th style="width:120px">Balance</th>
                            <th style="width:84px">Tranx ID</th>
                            <th style="width:130px">Done By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gl_rows as $r): ?>
                            <?php $isBw = ((int)$r['SORT_ORD'] === 0); ?>
                            <tr class="line<?= $isBw ? ' bw' : '' ?>">
                                <td class="c"><?= gl_h($r['DATE_DONE']) ?></td>
                                <td class="glcode"><?= gl_h($r['GL_CODE']) ?></td>
                                <td><?= gl_h($r['GLNAME']) ?></td>
                                <td class="c"><?= gl_h($r['CCY']) ?></td>
                                <td class="desc"><?= gl_h($r['DESCRIPTION']) ?></td>
                                <td class="amt"><?= gl_fmtNum($r['DR_AMOUNT'], $gl_dec) ?></td>
                                <td class="amt"><?= gl_fmtNum($r['CR_AMOUNT'], $gl_dec) ?></td>
                                <td class="amt"><?= gl_fmtNum($r['BAL'], $gl_dec) ?></td>
                                <td class="tid"><?= $isBw ? '' : gl_h($r['TRANX_ID']) ?></td>
                                <td class="by"><?= gl_h($r['DONE_BY']) ?></td>
                            </tr>
                        <?php endforeach; ?>

                        <tr class="grand">
                            <td colspan="4" class="blank"></td>
                            <td class="tlabel">Grand Total (period):</td>
                            <td class="amt"><?= gl_fmtNum($gl_totalDr, $gl_dec) ?></td>
                            <td class="amt"><?= gl_fmtNum($gl_totalCr, $gl_dec) ?></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="diff-line">
                Difference (Debit − Credit): <?= gl_fmtNum($gl_diff, $gl_dec) ?>
            </div>
        <?php endif; ?>

    </div>

    <?php if ($gl_direct): ?>
    </body>

    </html>
<?php endif; ?>