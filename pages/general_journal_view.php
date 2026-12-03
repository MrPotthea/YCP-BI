<?php
/**
 * pages/general_journal_view.php   (OCI8)
 *
 * Opened two ways:
 *   1) Inside the layout : index.php?page=general_journal_view&start_date=...&end_date=...&currency=USD
 *   2) Directly (no layout): pages/general_journal_view.php?view=full | export=xlsx | export=word | export=pdf
 */

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// ============================================================
// 1. DB CREDENTIALS
//    Type your real password here, or move these into a config file
//    that is NOT in git. Change the old password: it was posted in chat.
// ============================================================
$gj_user    = 'ycp';
$gj_pass    = 'Ycp-#168$1987$';
$gj_host    = '192.168.1.100';
$gj_port    = 1521;
$gj_service = 'ycp';

// ============================================================
// 2. HELPERS
// ============================================================
function gj_h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function gj_parseDate($v, $default)
{
    $v = trim((string)$v);
    foreach (['Y-m-d', 'd-M-Y', 'd/m/Y'] as $f) {
        $dt = DateTime::createFromFormat($f, $v);
        if ($dt) return $dt->format('Y-m-d');
    }
    return $default;
}

function gj_fmtDate($v)
{
    if (!$v) return '';
    $ts = strtotime($v);
    return $ts ? date('d-M-Y', $ts) : $v;
}

function gj_fmtNum($v, $dec = 2)
{
    return number_format((float)$v, $dec, '.', ',');
}

function gj_fetchColumn($conn, $sql)
{
    $out = [];
    $st = oci_parse($conn, $sql);
    if ($st && @oci_execute($st)) {
        while ($r = oci_fetch_row($st)) $out[] = trim((string)$r[0]);
        oci_free_statement($st);
    }
    return $out;
}

function gj_opts($list, $selected, $allLabel = null)
{
    $html = $allLabel !== null
        ? '<option value=""' . ($selected === '' ? ' selected' : '') . '>' . gj_h($allLabel) . '</option>' : '';
    foreach ($list as $v) {
        $html .= '<option value="' . gj_h($v) . '"' . ($v === $selected ? ' selected' : '') . '>' . gj_h($v) . '</option>';
    }
    return $html;
}

/** Grouped table with inline styles (Word ignores most external CSS) */
function gj_wordTable($groups, $totalDr, $totalCr, $dec)
{
    $th  = "style='background:#243f60;color:#ffffff;font-weight:bold;border:1px solid #ffffff;padding:4px;text-align:center'";
    $td  = "style='border:1px solid #b7dde8;padding:3px 5px;font-size:9pt'";
    $tdr = "style='border:1px solid #b7dde8;padding:3px 5px;font-size:9pt;text-align:right;font-weight:bold'";

    $o  = "<table border='1' cellspacing='0' cellpadding='0' width='100%' style='border-collapse:collapse;width:100%'>";
    $o .= "<thead><tr bgcolor='#243f60'>";
    foreach (['Date Done', 'GL Code', 'GL Name', 'Currency', 'Description', 'Debit Amount', 'Credit Amount', 'Tranx ID', 'Done By'] as $c) {
        $o .= "<th $th>" . gj_h($c) . "</th>";
    }
    $o .= "</tr></thead><tbody>";

    foreach ($groups as $g) {
        foreach ($g['rows'] as $r) {
            $o .= "<tr bgcolor='#daeef3'>"
                . "<td $td>" . gj_h($r['DATE_DONE']) . "</td>"
                . "<td $td><b style='color:#00b050'>" . gj_h($r['GL_CODE']) . "</b></td>"
                . "<td $td>" . gj_h($r['GLNAME']) . "</td>"
                . "<td $td align='center'>" . gj_h($r['CCY']) . "</td>"
                . "<td $td>" . gj_h($r['DESCRIPTION']) . "</td>"
                . "<td $tdr>" . gj_fmtNum($r['DR_AMOUNT'], $dec) . "</td>"
                . "<td $tdr>" . gj_fmtNum($r['CR_AMOUNT'], $dec) . "</td>"
                . "<td $td align='center'><b style='color:#ff0000'>" . gj_h($r['TRANX_ID']) . "</b></td>"
                . "<td $td><b>" . gj_h($r['DONE_BY']) . "</b></td>"
                . "</tr>";
        }
        $o .= "<tr bgcolor='#31578a'>"
            . "<td colspan='5' align='right' style='color:#ffffff;font-weight:bold;padding:3px 6px'>Total:</td>"
            . "<td style='color:#ffffff;font-weight:bold;text-align:right;padding:3px 5px'>" . gj_fmtNum($g['dr'], $dec) . "</td>"
            . "<td style='color:#ffffff;font-weight:bold;text-align:right;padding:3px 5px'>" . gj_fmtNum($g['cr'], $dec) . "</td>"
            . "<td></td><td></td></tr>";
    }

    $o .= "<tr bgcolor='#243f60'>"
        . "<td colspan='5' align='right' style='color:#ffffff;font-weight:bold;padding:5px 6px'>Grand Total:</td>"
        . "<td style='color:#ffffff;font-weight:bold;text-align:right;padding:5px'>" . gj_fmtNum($totalDr, $dec) . "</td>"
        . "<td style='color:#ffffff;font-weight:bold;text-align:right;padding:5px'>" . gj_fmtNum($totalCr, $dec) . "</td>"
        . "<td></td><td></td></tr>";
    $o .= "</tbody></table>";
    return $o;
}

// ============================================================
// 3. MODE + PARAMETERS
// ============================================================
// true  = opened directly (full view / Excel / Word / PDF, no layout)
// false = included by index.php (inside the layout)
$gj_direct = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__);

// Optional: protect direct access (it skips index.php)
// if ($gj_direct && empty($_SESSION['username'])) { http_response_code(403); exit('Access denied'); }

$gj_today    = date('Y-m-d');
$gj_startDt  = gj_parseDate($_GET['start_date'] ?? '', $gj_today);
$gj_endDt    = gj_parseDate($_GET['end_date']   ?? '', $gj_today);
$gj_tranxRaw = trim($_GET['tranx_id'] ?? '');
$gj_tranxId  = ($gj_tranxRaw !== '' && ctype_digit($gj_tranxRaw)) ? (int)$gj_tranxRaw : null;
$gj_branch   = trim($_GET['branch']   ?? '');      // '' = All
$gj_currency = trim($_GET['currency'] ?? 'USD');
$gj_doneBy   = trim($_GET['done_by']  ?? '');      // '' = All
$gj_export   = $_GET['export'] ?? '';
$gj_view     = $_GET['view']   ?? '';
$gj_userBi   = $_SESSION['username'] ?? ($_SESSION['user'] ?? ($_SERVER['REMOTE_USER'] ?? 'Guest'));

// Report path = same folder names as the Report Directory
$gj_pathParts = ['Report Directory', '01-Operational Report', '1.Account', '22-General Journal', 'General Journal'];
$gj_pathText  = implode(' > ', $gj_pathParts);

// Web path of THIS file
$gj_docRoot   = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$gj_thisFile  = realpath(__FILE__);
$gj_directUrl = ($gj_docRoot && $gj_thisFile && strpos($gj_thisFile, $gj_docRoot) === 0)
    ? str_replace('\\', '/', substr($gj_thisFile, strlen($gj_docRoot)))
    : $_SERVER['SCRIPT_NAME'];

// index.php URL (works from the layout and from direct mode)
$gj_indexUrl = $gj_direct
    ? rtrim(str_replace('\\', '/', dirname(dirname($gj_directUrl))), '/') . '/index.php'
    : 'index.php';

// Filter form posts back to index.php (layout) or to this file (direct)
$gj_formAction = $gj_direct ? $gj_directUrl : 'index.php';

// ============================================================
// 4. CONNECT (OCI8)
// ============================================================
if (!extension_loaded('oci8')) {
    echo '<div class="alert alert-danger">OCI8 extension not loaded.</div>';
    return;
}

$gj_dsn = "(DESCRIPTION=(ADDRESS=(PROTOCOL=TCP)(HOST=$gj_host)(PORT=$gj_port))"
    . "(CONNECT_DATA=(SERVICE_NAME=$gj_service)))";

$gj_conn = @oci_connect($gj_user, $gj_pass, $gj_dsn, 'AL32UTF8');
if (!$gj_conn) {
    $e = oci_error();
    echo '<div class="alert alert-danger">DB connection failed: ' . gj_h($e['message'] ?? 'unknown error') . '</div>';
    return;
}
@oci_execute(oci_parse($gj_conn, "ALTER SESSION SET NLS_DATE_LANGUAGE='ENGLISH'"));

// ============================================================
// 5. DROPDOWN VALUES
// ============================================================
$gj_branchList   = gj_fetchColumn($gj_conn, "SELECT TO_CHAR(BR.BRANCH_ID,'00') AS BRNCH FROM BRANCH BR ORDER BY BR.BRANCH_ID");
$gj_currencyList = gj_fetchColumn($gj_conn, "SELECT C.DESCRIPTION AS CURRENCY FROM CURRENCY_CODE C ORDER BY 1 DESC");
$gj_doneByList   = gj_fetchColumn($gj_conn, "SELECT RIGHTS_ID FROM RIGHTS SS WHERE DELETED='N' ORDER BY 1");
if (!$gj_currencyList) $gj_currencyList = ['USD', 'KHR'];

// ============================================================
// 6. QUERY
// ============================================================
$gj_sql = <<<'SQL'
SELECT * FROM (
    SELECT
        AA.TRANX_DETAIL_ID,
        AA.DATE_DONE,
        AA.BRANCH,
        AA.GL_CODE,
        AA.GLNAME,
        AA.CCY,
        AA.DESCRIPTION,
        AA.DR_AMOUNT,
        AA.CR_AMOUNT,
        AA.TRANX_ID,
        AA.DONE_BY,
        BB.CUSTACCTID,
        BB.ACCT_NUM,
        BB.ACCT_TYPE
    FROM (
        SELECT
            TO_CHAR(TR.DATE_DONE,'dd-Mon-yyyy') DATE_DONE,
            REGEXP_SUBSTR(ACC.NAME,'[^-]+',3,2) BRANCH,
            ACC.NAME GL_CODE,
            ACC.DESCRIPTION GLNAME,
            DECODE(ACC.CURR_ID,1,'KHR','USD') CCY,
            CASE WHEN SUBSTR(TR.DESCRIPTION,1,3)='Rmt'
                   OR SUBSTR(TR.DESCRIPTION,2,12)='Disbursement'
                 THEN E.DESCRIPTION ELSE TR.DESCRIPTION END AS DESCRIPTION,
            TD.TRANX_DETAIL_ID,
            DECODE(TD.DORC,'D',TD.AMT,0) DR_AMOUNT,
            DECODE(TD.DORC,'C',TD.AMT,0) CR_AMOUNT,
            TD.TRANX_ID,
            TD.TRANX_ID||TD.DORC TRN,
            TR.DONE_BY
        FROM TRANX_DETAIL TD
        LEFT JOIN ACCT_CODE ACC ON TD.ACCT_ID = ACC.ACCT_ID
        LEFT JOIN TRANX TR ON TD.TRANX_ID = TR.TRANX_ID
        LEFT JOIN TRANX_DETAIL_DESCRIPTION E ON E.TRANX_DETAIL_ID = TD.TRANX_DETAIL_ID
        WHERE TR.DATE_DONE BETWEEN TO_DATE(:start_date,'YYYY-MM-DD')
                               AND TO_DATE(:end_date,'YYYY-MM-DD') + 1
    ) AA
    LEFT JOIN (
        SELECT
            CT.TRANX_ID||CT.DORC TRN,
            CT.CUSTACCTID,
            CA.BRANCH_ID||'-'||CA.CUST_ACCT_TYPE_ID||'-'||REPLACE(TO_CHAR(CA.ACCT_NUM,'000000'),' ')||'-'||CA.CHKSUM ACCT_NUM,
            CA.ACCT_TYPE
        FROM CUST_TRANX CT
        LEFT JOIN CUST_ACCT CA ON CT.CUSTACCTID = CA.CUSTACCTID
        WHERE CASE WHEN CT.DORC='D' AND CA.ACCT_TYPE IN ('LA') THEN 1 ELSE 0 END = 0
          AND CT.TRAN_CODE <> 'REV'
          AND CT.DATE_DONE BETWEEN TO_DATE(:start_date,'YYYY-MM-DD')
                               AND TO_DATE(:end_date,'YYYY-MM-DD') + 1
        GROUP BY
            CT.TRANX_ID,
            CT.CUSTACCTID,
            CT.DORC,
            CA.BRANCH_ID||'-'||CA.CUST_ACCT_TYPE_ID||'-'||REPLACE(TO_CHAR(CA.ACCT_NUM,'000000'),' ')||'-'||CA.CHKSUM,
            CA.ACCT_TYPE
    ) BB ON AA.TRN = BB.TRN
    WHERE AA.TRANX_ID = :tranx_id
       OR ( TO_DATE(AA.DATE_DONE,'dd-Mon-yyyy','NLS_DATE_LANGUAGE=ENGLISH')
                BETWEEN TO_DATE(:start_date,'YYYY-MM-DD')
                    AND TO_DATE(:end_date,'YYYY-MM-DD') + 1
            AND TRIM(TO_CHAR(AA.BRANCH,'00')) LIKE NVL(:branch,'%') )
    ORDER BY AA.TRANX_DETAIL_ID
) AL
WHERE AL.CCY = :currency
  AND AL.DONE_BY LIKE NVL(:done_by,'%')
ORDER BY AL.TRANX_DETAIL_ID
SQL;

$gj_branchBind = ($gj_branch === '') ? null : $gj_branch;
$gj_doneBind   = ($gj_doneBy === '') ? null : $gj_doneBy;

$gj_stmt = oci_parse($gj_conn, $gj_sql);
oci_bind_by_name($gj_stmt, ':start_date', $gj_startDt);
oci_bind_by_name($gj_stmt, ':end_date',   $gj_endDt);
oci_bind_by_name($gj_stmt, ':tranx_id',   $gj_tranxId);
oci_bind_by_name($gj_stmt, ':branch',     $gj_branchBind);
oci_bind_by_name($gj_stmt, ':currency',   $gj_currency);
oci_bind_by_name($gj_stmt, ':done_by',    $gj_doneBind);

if (!@oci_execute($gj_stmt, OCI_NO_AUTO_COMMIT)) {
    $e = oci_error($gj_stmt);
    echo '<div class="alert alert-danger">Query error: ' . gj_h($e['message'] ?? 'unknown error') . '</div>';
    oci_close($gj_conn);
    return;
}

$gj_rows = [];
while ($r = oci_fetch_assoc($gj_stmt)) $gj_rows[] = $r;
oci_free_statement($gj_stmt);
oci_close($gj_conn);

// ============================================================
// 7. TOTALS (grouped by transaction)
// ============================================================
$gj_dec = ($gj_currency === 'KHR') ? 0 : 2;
$gj_totalDr = 0;
$gj_totalCr = 0;
$gj_groups = [];
foreach ($gj_rows as $r) {
    $dr = (float)$r['DR_AMOUNT'];
    $cr = (float)$r['CR_AMOUNT'];
    $gj_totalDr += $dr;
    $gj_totalCr += $cr;
    $k = (string)$r['TRANX_ID'];
    if (!isset($gj_groups[$k])) $gj_groups[$k] = ['rows' => [], 'dr' => 0, 'cr' => 0];
    $gj_groups[$k]['rows'][] = $r;
    $gj_groups[$k]['dr'] += $dr;
    $gj_groups[$k]['cr'] += $cr;
}
$gj_diff = $gj_totalDr - $gj_totalCr;

$gj_filterText = 'From ' . gj_fmtDate($gj_startDt) . ' to ' . gj_fmtDate($gj_endDt)
    . ' | Currency: ' . $gj_currency
    . ' | Branch: ' . ($gj_branch === '' ? 'All' : $gj_branch)
    . ' | Done By: ' . ($gj_doneBy === '' ? 'All' : $gj_doneBy)
    . ($gj_tranxId !== null ? ' | Tranx No: ' . $gj_tranxId : '')
    . ' | Printed by: ' . $gj_userBi;

// ============================================================
// 8A. EXCEL EXPORT (direct only)
// ============================================================
if ($gj_direct && ($gj_export === 'xlsx' || $gj_export === 'excel')) {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="general_journal_' . date('Ymd_His') . '.xls"');
    echo "\xEF\xBB\xBF<html><head><meta charset='utf-8'></head><body>";
    echo "<table border='1' cellpadding='4' cellspacing='0' style='font-family:Arial;font-size:11pt'>";
    echo "<tr><td colspan='12'><b>Path:</b> " . gj_h($gj_pathText) . "</td></tr>";
    echo "<tr><td colspan='12'><b>General Journal</b> | " . gj_h($gj_filterText) . "</td></tr>";
    echo "<thead><tr style='background:#1f6390;color:#fff;font-weight:bold'>";
    foreach (['#', 'Date', 'Tranx ID', 'Detail ID', 'Branch', 'GL Code', 'GL Name', 'Description', 'Account No', 'Debit', 'Credit', 'Done By'] as $c)
        echo "<th>" . gj_h($c) . "</th>";
    echo "</tr></thead><tbody>";
    $i = 0;
    foreach ($gj_rows as $r) {
        $i++;
        echo "<tr><td>$i</td>"
            . "<td>" . gj_h($r['DATE_DONE']) . "</td>"
            . "<td>" . gj_h($r['TRANX_ID']) . "</td>"
            . "<td>" . gj_h($r['TRANX_DETAIL_ID']) . "</td>"
            . "<td>" . gj_h($r['BRANCH']) . "</td>"
            . "<td style='mso-number-format:\"\\@\"'>" . gj_h($r['GL_CODE']) . "</td>"
            . "<td>" . gj_h($r['GLNAME']) . "</td>"
            . "<td>" . gj_h($r['DESCRIPTION']) . "</td>"
            . "<td style='mso-number-format:\"\\@\"'>" . gj_h($r['ACCT_NUM']) . "</td>"
            . "<td align='right'>" . gj_fmtNum($r['DR_AMOUNT'], $gj_dec) . "</td>"
            . "<td align='right'>" . gj_fmtNum($r['CR_AMOUNT'], $gj_dec) . "</td>"
            . "<td>" . gj_h($r['DONE_BY']) . "</td></tr>";
    }
    echo "<tr style='background:#e2ecf9;font-weight:bold'><td colspan='9'>TOTAL</td>"
        . "<td align='right'>" . gj_fmtNum($gj_totalDr, $gj_dec) . "</td>"
        . "<td align='right'>" . gj_fmtNum($gj_totalCr, $gj_dec) . "</td><td></td></tr>";
    echo "</tbody></table></body></html>";
    exit;
}

// ============================================================
// 8B. WORD EXPORT (direct only) - landscape .doc
// ============================================================
if ($gj_direct && ($gj_export === 'word' || $gj_export === 'doc')) {
    header('Content-Type: application/msword; charset=UTF-8');
    header('Content-Disposition: attachment; filename="general_journal_' . date('Ymd_His') . '.doc"');
    echo "\xEF\xBB\xBF";
    echo "<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>";
    echo "<head><meta charset='utf-8'><title>General Journal</title>";
    echo "<!--[if gte mso 9]><xml><w:WordDocument><w:View>Print</w:View><w:Zoom>100</w:Zoom></w:WordDocument></xml><![endif]-->";
    echo "<style>
            @page Section1 { size: 841.9pt 595.3pt; mso-page-orientation: landscape; margin: 36pt 36pt 36pt 36pt; }
            div.Section1 { page: Section1; }
            body { font-family: Arial, sans-serif; font-size: 10pt; }
            h2 { font-size: 16pt; color: #243f60; text-align: center; margin: 0 0 4pt 0; }
            p.path { font-size: 9pt; color: #3f5d78; margin: 0 0 4pt 0; }
            p.meta { font-size: 9pt; color: #0f2b45; margin: 0 0 8pt 0; }
          </style></head><body><div class='Section1'>";
    echo "<h2>General Journal</h2>";
    echo "<p class='path'><b>Path:</b> " . gj_h($gj_pathText) . "</p>";
    echo "<p class='meta'>" . gj_h($gj_filterText) . "</p>";
    if (!$gj_rows) {
        echo "<p>No records found for the selected filters.</p>";
    } else {
        echo gj_wordTable($gj_groups, $gj_totalDr, $gj_totalCr, $gj_dec);
        echo "<p style='text-align:right;font-weight:bold;color:#243f60'>Difference (Debit - Credit): "
            . gj_fmtNum($gj_diff, $gj_dec) . "</p>";
    }
    echo "</div></body></html>";
    exit;
}

// ============================================================
// 9. VIEW MODES + LINKS
// ============================================================
$gj_isPrint = ($gj_direct && $gj_export === 'pdf');                 // clean page + print dialog
$gj_isFull  = ($gj_direct && $gj_view === 'full' && !$gj_isPrint);  // full report, no layout

$gj_linkParams = $_GET;
unset($gj_linkParams['page'], $gj_linkParams['export'], $gj_linkParams['view']);
$gj_linkParams = array_merge($gj_linkParams, [
    'start_date' => $gj_startDt,
    'end_date'   => $gj_endDt,
    'currency'   => $gj_currency,
]);
$gj_fullUrl = $gj_directUrl . '?' . http_build_query(array_merge($gj_linkParams, ['view' => 'full']));

// Path link: index.php?page=view_report&path=01-Operational Report|1.Account|...
function gj_pathUrl($indexUrl, $parts, $upTo)
{
    $url = $indexUrl . '?page=view_report';
    if ($upTo >= 1) {
        $url .= '&path=' . rawurlencode(implode('|', array_slice($parts, 1, $upTo)));
    }
    return $url;
}
?>
<?php if ($gj_direct): ?>
    <!DOCTYPE html>
    <html lang="en">

    <head>
        <meta charset="UTF-8">
        <title>General Journal</title>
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
        /* Everything is scoped to #gj-page so it cannot break the AdminBSB theme */
        #gj-page {
            font-family: Arial, 'Segoe UI', Tahoma, sans-serif;
            font-size: 12px;
            color: #000;
        }

        #gj-page * {
            box-sizing: border-box;
        }

        #gj-page h2.gj-title {
            font-size: 18px;
            color: #243f60;
            margin: 0 0 6px;
            text-align: center;
        }

        /* Report path (clickable breadcrumb) */
        #gj-page .gj-path {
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

        #gj-page .gj-path .sep {
            color: #9db3c8;
        }

        #gj-page .gj-path a {
            color: #2a7da8;
            text-decoration: none;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 4px;
        }

        #gj-page .gj-path a:hover {
            background: #e6f0fa;
            text-decoration: underline;
        }

        #gj-page .gj-path .current {
            color: #0f2b45;
            font-weight: 700;
            padding: 2px 6px;
        }

        #gj-page .meta {
            font-size: 12px;
            color: #3f5d78;
            margin-bottom: 12px;
            padding: 8px 12px;
            background: #f0f5fc;
            border-left: 4px solid #2a7da8;
            border-radius: 4px;
        }

        #gj-page .meta span {
            margin-right: 22px;
            display: inline-block;
        }

        #gj-page .meta b {
            color: #0f2b45;
        }

        #gj-page table.gj {
            border-collapse: collapse;
            width: 100%;
            table-layout: auto;
            background: #fff;
        }

        #gj-page table.gj thead th {
            background: #243f60;
            color: #fff;
            font-weight: 700;
            font-size: 14px;
            padding: 9px 6px;
            text-align: center;
            border: 1px solid #fff;
            white-space: nowrap;
        }

        #gj-page table.gj tr.line td {
            background: #daeef3;
            border: 1px solid #b7dde8;
            padding: 4px 8px;
            font-size: 12px;
            vertical-align: middle;
        }

        #gj-page table.gj td.c {
            text-align: center;
            white-space: nowrap;
        }

        #gj-page table.gj td.glcode {
            color: #00b050;
            font-weight: 700;
            text-align: center;
            white-space: nowrap;
        }

        #gj-page table.gj td.desc {
            font-size: 11px;
        }

        #gj-page table.gj td.amt {
            text-align: right;
            font-weight: 700;
            white-space: nowrap;
            padding-right: 10px;
        }

        #gj-page table.gj td.tid {
            color: #f00;
            font-weight: 700;
            text-align: center;
        }

        #gj-page table.gj td.by {
            font-weight: 700;
        }

        #gj-page table.gj tr.total td {
            background: #31578a;
            color: #fff;
            font-weight: 700;
            padding: 5px 10px;
            border: 1px solid #31578a;
        }

        #gj-page table.gj tr.total td.blank {
            background: #fff;
            border: none;
        }

        #gj-page table.gj tr.total td.tlabel {
            font-family: 'Times New Roman', Times, serif;
            font-size: 14px;
            text-align: right;
            background: linear-gradient(to right, #fff 72%, #31578a 72%);
            border-left: none;
        }

        #gj-page table.gj tr.total td.amt {
            text-align: right;
        }

        #gj-page table.gj tr.gap td {
            height: 12px;
            padding: 0;
            border: none;
            background: #fff;
        }

        #gj-page table.gj tr.grand td {
            background: #243f60;
            color: #fff;
            font-weight: 700;
            font-size: 13px;
            padding: 7px 10px;
            border: 1px solid #243f60;
        }

        #gj-page table.gj tr.grand td.blank {
            background: #fff;
            border: none;
        }

        #gj-page table.gj tr.grand td.tlabel {
            text-align: right;
            font-family: 'Times New Roman', Times, serif;
            font-size: 15px;
        }

        #gj-page table.gj tr.grand td.amt {
            text-align: right;
        }

        #gj-page .diff-line {
            margin-top: 8px;
            text-align: right;
            font-weight: 700;
            color: #243f60;
        }

        #gj-page .diff-ok {
            color: #0a8f5b;
        }

        #gj-page .diff-bad {
            color: #d62839;
        }

        #gj-page .no-data {
            padding: 30px;
            text-align: center;
            color: #7a8ea3;
            background: #f7fbff;
            border: 1px dashed #cfddee;
            border-radius: 8px;
        }

        #gj-page .toolbar {
            margin-bottom: 14px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }

        #gj-page .btn {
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

        #gj-page .btn:hover {
            background: #e6f0fa;
            border-color: #7fa3c2;
            text-decoration: none;
            color: #1e3f5c;
        }

        #gj-page .btn-full {
            background: #ff8c42;
            border-color: #ff8c42;
            color: #fff;
        }

        #gj-page .btn-full:hover {
            background: #e5762c;
            border-color: #e5762c;
            color: #fff;
        }

        #gj-page .btn-export {
            background: #243f60;
            border-color: #243f60;
            color: #fff;
        }

        #gj-page .btn-export:hover {
            background: #31578a;
            border-color: #31578a;
            color: #fff;
        }

        /* Export box: choose the file type, then click Export */
        #gj-page .export-box {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 0;
            padding: 4px 8px;
            background: #f7fbff;
            border: 1px solid #dbe5f0;
            border-radius: 8px;
        }

        #gj-page .export-box label {
            margin: 0;
            font-size: 11px;
            font-weight: 600;
            color: #3f5d78;
            text-transform: uppercase;
            letter-spacing: .4px;
        }

        #gj-page .export-box select {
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

        #gj-page .filter-panel {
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

        #gj-page .filter-panel .field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        #gj-page .filter-panel label {
            font-size: 11px;
            font-weight: 600;
            color: #3f5d78;
            text-transform: uppercase;
            letter-spacing: .4px;
            margin: 0;
        }

        #gj-page .filter-panel input,
        #gj-page .filter-panel select {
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

        #gj-page .filter-panel input:focus,
        #gj-page .filter-panel select:focus {
            outline: none;
            border-color: #2a7da8;
            box-shadow: 0 0 0 2px rgba(42, 125, 168, .15);
        }

        #gj-page .filter-panel .btn-apply {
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

        #gj-page .filter-panel .btn-apply:hover {
            background: #243f60;
        }

        /* Inside the layout: scrollable box with sticky header. Full view shows everything. */
        #gj-page .table-scroll {
            overflow-x: auto;
        }

        #gj-page .table-scroll.limited {
            max-height: 520px;
            overflow-y: auto;
            border: 1px solid #dbe5f0;
            border-radius: 6px;
        }

        #gj-page .table-scroll.limited thead th {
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

            #gj-page .no-print {
                display: none !important;
            }

            #gj-page .table-scroll.limited {
                max-height: none !important;
                overflow: visible !important;
                border: none;
            }

            #gj-page table.gj tr.line,
            #gj-page table.gj tr.total {
                page-break-inside: avoid;
            }
        }
    </style>

    <div id="gj-page">

        <?php if ($gj_isPrint): ?>
            <script>
                window.addEventListener('load', function() {
                    setTimeout(function() {
                        window.print();
                    }, 200);
                });
            </script>
        <?php endif; ?>

        <?php if (!$gj_isPrint && !$gj_isFull): ?>
            <!-- Filters -->
            <form class="filter-panel no-print" method="get" action="<?= gj_h($gj_formAction) ?>">
                <?php if (!$gj_direct): ?>
                    <input type="hidden" name="page" value="general_journal_view">
                <?php endif; ?>
                <div class="field">
                    <label for="gj_start_date">Start Date</label>
                    <input type="date" id="gj_start_date" name="start_date" value="<?= gj_h($gj_startDt) ?>">
                </div>
                <div class="field">
                    <label for="gj_end_date">End Date</label>
                    <input type="date" id="gj_end_date" name="end_date" value="<?= gj_h($gj_endDt) ?>">
                </div>
                <div class="field">
                    <label for="gj_tranx_id">Transaction No</label>
                    <input type="number" id="gj_tranx_id" name="tranx_id" value="<?= gj_h($gj_tranxRaw) ?>" placeholder="Optional" style="width:130px">
                </div>
                <div class="field">
                    <label for="gj_branch">Branch</label>
                    <select id="gj_branch" name="branch" class="gj-select"><?= gj_opts($gj_branchList, $gj_branch, 'All') ?></select>
                </div>
                <div class="field">
                    <label for="gj_currency">Currency</label>
                    <select id="gj_currency" name="currency" class="gj-select"><?= gj_opts($gj_currencyList, $gj_currency) ?></select>
                </div>
                <div class="field">
                    <label for="gj_done_by">Done By</label>
                    <select id="gj_done_by" name="done_by" class="gj-select"><?= gj_opts($gj_doneByList, $gj_doneBy, 'All') ?></select>
                </div>
                <button type="submit" class="btn-apply">Apply</button>
            </form>
        <?php endif; ?>

        <?php if (!$gj_isPrint): ?>
            <!-- Toolbar: choose file type + Export, and Show Full Report -->
            <div class="toolbar no-print">
                <form class="export-box" id="gjExportForm" method="get" action="<?= gj_h($gj_directUrl) ?>">
                    <input type="hidden" name="start_date" value="<?= gj_h($gj_startDt) ?>">
                    <input type="hidden" name="end_date" value="<?= gj_h($gj_endDt) ?>">
                    <input type="hidden" name="tranx_id" value="<?= gj_h($gj_tranxRaw) ?>">
                    <input type="hidden" name="branch" value="<?= gj_h($gj_branch) ?>">
                    <input type="hidden" name="currency" value="<?= gj_h($gj_currency) ?>">
                    <input type="hidden" name="done_by" value="<?= gj_h($gj_doneBy) ?>">
                    <label for="gj_export_type">Export as</label>
                    <select id="gj_export_type" name="export">
                        <option value="xlsx">Excel (.xls)</option>
                        <option value="word">Word (.doc)</option>
                        <option value="pdf">PDF (print)</option>
                    </select>
                    <button type="submit" class="btn btn-export">⬇ Export</button>
                </form>

                <?php if (!$gj_isFull): ?>
                    <a class="btn btn-full" href="<?= gj_h($gj_fullUrl) ?>" target="_blank" rel="noopener">⛶ Show Full Report</a>
                <?php else: ?>
                    <a class="btn" href="javascript:window.close()">✕ Close</a>
                <?php endif; ?>
            </div>
            <script>
                // PDF opens in a new tab; Excel / Word download in the same tab
                (function() {
                    var f = document.getElementById('gjExportForm');
                    if (!f) return;
                    f.addEventListener('submit', function() {
                        f.target = (f.elements['export'].value === 'pdf') ? '_blank' : '_self';
                    });
                })();
            </script>
        <?php endif; ?>

        <h2 class="gj-title">General Journal</h2>

        <!-- Report path: click a folder to open it in the Report Directory -->
        <div class="gj-path">
            <?php
            $gj_last  = count($gj_pathParts) - 1;
            $gj_links = !$gj_isPrint;                       // no links on the print page
            foreach ($gj_pathParts as $i => $part):
                if ($i > 0) echo '<span class="sep">›</span>';
                if ($i === $gj_last) {
                    echo '<span class="current">' . gj_h($part) . '</span>';
                } elseif ($gj_links) {
                    echo '<a href="' . gj_h(gj_pathUrl($gj_indexUrl, $gj_pathParts, $i)) . '"'
                        . ' title="Open ' . gj_h($part) . ' in Report Directory">' . gj_h($part) . '</a>';
                } else {
                    echo '<span>' . gj_h($part) . '</span>';
                }
            endforeach;
            ?>
        </div>

        <div class="meta">
            <span><b>From:</b> <?= gj_h(gj_fmtDate($gj_startDt)) ?></span>
            <span><b>To:</b> <?= gj_h(gj_fmtDate($gj_endDt)) ?></span>
            <span><b>Currency:</b> <?= gj_h($gj_currency) ?></span>
            <span><b>Branch:</b> <?= $gj_branch === '' ? 'All' : gj_h($gj_branch) ?></span>
            <span><b>Done By:</b> <?= $gj_doneBy === '' ? 'All' : gj_h($gj_doneBy) ?></span>
            <?php if ($gj_tranxId !== null): ?><span><b>Tranx No:</b> <?= gj_h($gj_tranxId) ?></span><?php endif; ?>
            <span><b>Printed by:</b> <?= gj_h($gj_userBi) ?></span>
            <span><b>Transactions:</b> <?= count($gj_groups) ?></span>
            <span><b>Lines:</b> <?= count($gj_rows) ?></span>
        </div>

        <?php if (!$gj_rows): ?>
            <div class="no-data">📭 No records found for the selected filters.</div>
        <?php else: ?>
            <?php $gj_limited = (!$gj_direct); // limit the height only inside the layout ?>
            <div class="table-scroll<?= $gj_limited ? ' limited' : '' ?>">
                <table class="gj">
                    <thead>
                        <tr>
                            <th style="width:96px">Date Done</th>
                            <th style="width:130px">GL Code</th>
                            <th>GL Name</th>
                            <th style="width:80px">Currency</th>
                            <th>Description</th>
                            <th style="width:110px">Debit Amount</th>
                            <th style="width:110px">Credit Amount</th>
                            <th style="width:84px">Tranx ID</th>
                            <th style="width:130px">Done By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($gj_groups as $g): ?>
                            <?php foreach ($g['rows'] as $r): ?>
                                <tr class="line">
                                    <td class="c"><?= gj_h($r['DATE_DONE']) ?></td>
                                    <td class="glcode"><?= gj_h($r['GL_CODE']) ?></td>
                                    <td><?= gj_h($r['GLNAME']) ?></td>
                                    <td class="c"><?= gj_h($r['CCY']) ?></td>
                                    <td class="desc"><?= gj_h($r['DESCRIPTION']) ?></td>
                                    <td class="amt"><?= gj_fmtNum($r['DR_AMOUNT'], $gj_dec) ?></td>
                                    <td class="amt"><?= gj_fmtNum($r['CR_AMOUNT'], $gj_dec) ?></td>
                                    <td class="tid"><?= gj_h($r['TRANX_ID']) ?></td>
                                    <td class="by"><?= gj_h($r['DONE_BY']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="total">
                                <td colspan="4" class="blank"></td>
                                <td class="tlabel">Total:</td>
                                <td class="amt"><?= gj_fmtNum($g['dr'], $gj_dec) ?></td>
                                <td class="amt"><?= gj_fmtNum($g['cr'], $gj_dec) ?></td>
                                <td></td>
                                <td></td>
                            </tr>
                            <tr class="gap">
                                <td colspan="9"></td>
                            </tr>
                        <?php endforeach; ?>

                        <tr class="grand">
                            <td colspan="4" class="blank"></td>
                            <td class="tlabel">Grand Total:</td>
                            <td class="amt"><?= gj_fmtNum($gj_totalDr, $gj_dec) ?></td>
                            <td class="amt"><?= gj_fmtNum($gj_totalCr, $gj_dec) ?></td>
                            <td></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="diff-line">
                Difference (Debit − Credit):
                <span class="<?= abs($gj_diff) < 0.005 ? 'diff-ok' : 'diff-bad' ?>"><?= gj_fmtNum($gj_diff, $gj_dec) ?></span>
            </div>
        <?php endif; ?>

    </div>

    <?php if ($gj_direct): ?>
    </body>

    </html>
<?php endif; ?>