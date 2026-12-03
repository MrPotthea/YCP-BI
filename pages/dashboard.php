<style>
    *,
    *::before,
    *::after {
        box-sizing: border-box;
        margin: 0;
        padding: 0
    }

    :root {
        --bg-body: #f0f4f9;
        --bg-card: #fff;
        --text-primary: #1a2b3c;
        --text-secondary: #5a6b7e;
        --text-muted: #8a9bb0;
        --border-color: #e6edf5;
        --shadow-card: 0 2px 8px rgba(0, 0, 0, .04), 0 1px 2px rgba(0, 0, 0, .02);
        --shadow-hover: 0 8px 24px rgba(0, 0, 0, .06), 0 2px 6px rgba(0, 0, 0, .03);
        --radius-md: 12px;
        --radius-lg: 16px;
        --radius-xl: 20px;
        --font: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
        --transition: .2s cubic-bezier(.4, 0, .2, 1);
        --accent-blue: #2563eb;
        --accent-green: #10b981;
        --accent-amber: #f59e0b;
        --accent-red: #ef4444;
        --accent-purple: #8b5cf6;
        --accent-teal: #14b8a6;
        --chart-blue: #4472c4
    }


    .dashboard__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 24px
    }

    .dashboard__title {
        font-size: 1.75rem;
        font-weight: 600;
        letter-spacing: -.02em
    }

    /* Date bar */
    .date-range-bar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        background: var(--bg-card);
        padding: 12px 20px;
        border-radius: var(--radius-xl);
        box-shadow: var(--shadow-card);
        border: 1px solid var(--border-color);
        margin-bottom: 24px
    }

    .date-range-bar__label {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: .82rem;
        font-weight: 600;
        color: var(--text-secondary);
        text-transform: uppercase;
        letter-spacing: .05em;
        white-space: nowrap
    }

    .date-range-bar__label .material-icons {
        font-size: 18px;
        color: var(--text-muted)
    }

    .date-field {
        display: flex;
        align-items: center;
        gap: 8px;
        background: #f5f8fc;
        padding: 6px 14px;
        border-radius: 30px;
        border: 1px solid transparent;
        transition: border-color var(--transition)
    }

    .date-field:focus-within {
        border-color: var(--accent-blue);
        background: #fff
    }

    .date-field label {
        font-size: .75rem;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: .04em
    }

    .date-field input[type=date] {
        border: none;
        background: transparent;
        font-family: var(--font);
        font-size: .88rem;
        font-weight: 500;
        color: var(--text-primary);
        outline: none;
        padding: 4px 0;
        cursor: pointer
    }

    .date-range-bar__sep {
        color: var(--text-muted);
        font-size: 1.2rem;
        font-weight: 300
    }

    .date-range-bar__btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: var(--accent-blue);
        color: #fff;
        border: none;
        border-radius: 30px;
        padding: 8px 18px;
        font-family: var(--font);
        font-size: .85rem;
        font-weight: 600;
        cursor: pointer;
        transition: background var(--transition), transform var(--transition);
        white-space: nowrap
    }

    .date-range-bar__btn:hover {
        background: #1d4ed8;
        transform: translateY(-1px)
    }

    .date-range-bar__btn .material-icons {
        font-size: 18px
    }

    .date-range-bar__hint {
        font-size: .75rem;
        color: var(--text-muted);
        margin-left: auto;
        white-space: nowrap
    }

    /* Grid */
    .grid {
        display: grid;
        gap: 20px;
        margin-bottom: 20px
    }

    .grid--4 {
        grid-template-columns: repeat(4, 1fr)
    }

    .grid--3 {
        grid-template-columns: repeat(3, 1fr)
    }

    .grid--1 {
        grid-template-columns: 1fr
    }

    @media(max-width:1100px) {

        .grid--4,
        .grid--3 {
            grid-template-columns: repeat(2, 1fr)
        }
    }

    @media(max-width:700px) {
        body {
            padding: 16px
        }

        .grid--4,
        .grid--3 {
            grid-template-columns: 1fr
        }

        .dashboard__header {
            flex-direction: column;
            align-items: flex-start
        }

        .date-range-bar {
            flex-direction: column;
            align-items: stretch
        }

        .date-range-bar__hint {
            margin-left: 0
        }
    }

    /* KPI */
    .kpi {
        background: var(--bg-card);
        border-radius: var(--radius-lg);
        padding: 22px 24px;
        box-shadow: var(--shadow-card);
        border: 1px solid var(--border-color);
        display: flex;
        flex-direction: column;
        gap: 10px;
        transition: box-shadow var(--transition), transform var(--transition);
        position: relative;
        overflow: hidden
    }

    .kpi::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        border-radius: 4px 0 0 4px
    }

    .kpi--disbursement::before {
        background: var(--accent-blue)
    }

    .kpi--payoff::before {
        background: var(--accent-green)
    }

    .kpi--outstanding::before {
        background: var(--accent-amber)
    }

    .kpi--par::before {
        background: var(--accent-red)
    }

    .kpi:hover {
        box-shadow: var(--shadow-hover);
        transform: translateY(-2px)
    }

    .kpi__top {
        display: flex;
        align-items: center;
        justify-content: space-between
    }

    .kpi__label {
        font-size: .78rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: var(--text-muted)
    }

    .kpi__icon {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0
    }

    .kpi__icon .material-icons {
        font-size: 22px
    }

    .kpi--disbursement .kpi__icon {
        background: #eff6ff;
        color: var(--accent-blue)
    }

    .kpi--payoff .kpi__icon {
        background: #ecfdf5;
        color: var(--accent-green)
    }

    .kpi--outstanding .kpi__icon {
        background: #fffbeb;
        color: var(--accent-amber)
    }

    .kpi--par .kpi__icon {
        background: #fef2f2;
        color: var(--accent-red)
    }

    .kpi__value {
        font-size: 1.85rem;
        font-weight: 700;
        letter-spacing: -.02em;
        line-height: 1.1
    }

    .kpi__value small {
        font-size: .85rem;
        font-weight: 500;
        color: var(--text-muted);
        letter-spacing: 0
    }

    .kpi__meta {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: .8rem;
        font-weight: 500;
        color: var(--text-secondary)
    }

    .kpi__meta .material-icons {
        font-size: 16px
    }

    .kpi__meta--up {
        color: var(--accent-green)
    }

    .kpi__meta--down {
        color: var(--accent-red)
    }

    /* Currency breakdown */
    .currency-box {
        margin-top: 4px;
        display: flex;
        flex-direction: column;
        gap: 4px
    }

    .currency-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: .8rem;
        padding: 3px 0
    }

    .currency-row__label {
        display: flex;
        align-items: center;
        gap: 6px;
        font-weight: 500;
        color: var(--text-secondary)
    }

    .currency-row__flag {
        font-size: .7rem;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 4px;
        background: #f1f5f9;
        color: var(--text-secondary);
        letter-spacing: .03em
    }

    .currency-row__value {
        font-weight: 600
    }

    .currency-row__value small {
        font-weight: 500;
        font-size: .7rem;
        color: var(--text-muted);
        margin-left: 2px
    }

    /* Cards */
    .card {
        background: var(--bg-card);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-card);
        border: 1px solid var(--border-color);
        overflow: hidden;
        transition: box-shadow var(--transition)
    }

    .card:hover {
        box-shadow: var(--shadow-hover)
    }

    .card__header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding: 20px 24px 0
    }

    .card__title {
        font-size: 1rem;
        font-weight: 600;
        letter-spacing: -.01em
    }

    .card__subtitle {
        font-size: .78rem;
        font-weight: 500;
        color: var(--text-muted);
        background: #f5f8fc;
        padding: 4px 12px;
        border-radius: 20px;
        white-space: nowrap
    }

    .card__body {
        padding: 20px 24px 24px
    }

    /* Stat list */
    .stat-list {
        list-style: none;
        display: flex;
        flex-direction: column;
        gap: 2px
    }

    .stat-list__item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 0;
        border-bottom: 1px solid var(--border-color);
        font-size: .88rem
    }

    .stat-list__item:last-child {
        border-bottom: none;
        padding-bottom: 0
    }

    .stat-list__item--col {
        flex-direction: column;
        align-items: stretch;
        gap: 4px
    }

    .stat-list__row {
        display: flex;
        justify-content: space-between;
        width: 100%
    }

    .stat-list__label {
        font-weight: 500;
        color: var(--text-secondary)
    }

    .stat-list__value {
        font-weight: 600;
        text-align: right;
        white-space: nowrap
    }

    .stat-list__value small {
        font-weight: 500;
        font-size: .75rem;
        color: var(--text-muted);
        margin-left: 4px
    }

    .stat-list__value--positive {
        color: var(--accent-green)
    }

    .stat-list__value--negative {
        color: var(--accent-red)
    }

    /* Progress */
    .progress {
        width: 100%;
        height: 6px;
        background: #f0f4f9;
        border-radius: 6px;
        overflow: hidden;
        margin-top: 6px
    }

    .progress__bar {
        height: 100%;
        border-radius: 6px;
        transition: width .6s ease
    }

    .progress__bar--blue {
        background: var(--accent-blue)
    }

    .progress__bar--green {
        background: var(--accent-green)
    }

    .progress__bar--amber {
        background: var(--accent-amber)
    }

    .progress__bar--red {
        background: var(--accent-red)
    }

    .progress__bar--teal {
        background: var(--accent-teal)
    }

    /* Branch table */
    .branch-summary {
        display: flex;
        flex-wrap: wrap;
        gap: 16px 32px;
        padding: 14px 18px;
        background: #f8fafc;
        border-radius: var(--radius-md);
        margin-bottom: 18px;
        border: 1px solid var(--border-color)
    }

    .branch-summary__item {
        display: flex;
        flex-direction: column;
        gap: 2px
    }

    .branch-summary__label {
        font-size: .72rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: var(--text-muted)
    }

    .branch-summary__value {
        font-size: 1.05rem;
        font-weight: 700
    }

    .branch-summary__value small {
        font-size: .75rem;
        font-weight: 500;
        color: var(--text-muted);
        margin-left: 2px
    }

    .branch-table-wrap {
        overflow-x: auto;
        margin: 0 -4px
    }

    .branch-table {
        width: 100%;
        border-collapse: collapse;
        font-size: .85rem
    }

    .branch-table th {
        text-align: left;
        padding: 10px 12px;
        background: #f8fafc;
        color: var(--text-muted);
        font-weight: 600;
        font-size: .7rem;
        text-transform: uppercase;
        letter-spacing: .06em;
        border-bottom: 1px solid var(--border-color);
        white-space: nowrap
    }

    .branch-table td {
        padding: 12px;
        border-bottom: 1px solid var(--border-color);
        color: var(--text-secondary);
        vertical-align: middle;
        white-space: nowrap
    }

    .branch-table tbody tr:last-child td {
        border-bottom: none
    }

    .branch-table tbody tr:hover {
        background: #f8fafc
    }

    .branch-table .branch-name {
        font-weight: 600;
        color: var(--text-primary);
        display: flex;
        align-items: center;
        gap: 8px
    }

    .branch-table .branch-name .material-icons {
        font-size: 18px;
        color: var(--accent-blue)
    }

    .branch-table .branch-count {
        font-weight: 600;
        color: var(--text-primary);
        text-align: center
    }

    .branch-table .branch-khr {
        font-weight: 600;
        color: var(--accent-amber)
    }

    .branch-table .branch-usd {
        font-weight: 600;
        color: var(--accent-green)
    }

    .branch-table .branch-payoff {
        font-weight: 600;
        color: var(--accent-purple)
    }

    .branch-table small {
        font-weight: 500;
        font-size: .7rem;
        color: var(--text-muted);
        margin-left: 2px
    }

    .branch-table tr.total-row {
        background: #f8fafc
    }

    .branch-table tr.total-row td,
    .branch-table tr.total-row .branch-khr,
    .branch-table tr.total-row .branch-usd,
    .branch-table tr.total-row .branch-payoff {
        font-weight: 700;
        color: var(--text-primary)
    }

    /* Chart */
    .chart-controls {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 20px
    }

    .chart-select {
        padding: 8px 14px;
        font-family: var(--font);
        font-size: .85rem;
        font-weight: 500;
        color: var(--text-primary);
        background: #f8fafc;
        border: 1px solid var(--border-color);
        border-radius: var(--radius-md);
        outline: none;
        cursor: pointer
    }

    .chart-select:focus {
        border-color: var(--accent-blue)
    }

    .chart-container {
        position: relative;
        width: 100%;
        height: 380px;
        padding: 20px 0 40px 60px;
        margin-top: 10px
    }

    .chart-y-axis {
        position: absolute;
        top: 20px;
        left: 0;
        bottom: 40px;
        width: 60px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        align-items: flex-end;
        padding-right: 12px;
        font-size: .75rem;
        color: var(--text-muted);
        font-weight: 500
    }

    .chart-y-axis span {
        line-height: 1;
        transform: translateY(-50%)
    }

    .chart-y-axis span:first-child,
    .chart-y-axis span:last-child {
        transform: translateY(0)
    }

    .chart-x-axis {
        position: absolute;
        left: 60px;
        right: 0;
        bottom: 0;
        height: 40px;
        display: flex;
        align-items: center;
        font-size: .85rem;
        color: var(--text-secondary);
        font-weight: 600
    }

    .chart-x-axis>div {
        flex: 1;
        text-align: center
    }

    .chart-plot-area {
        position: relative;
        width: 100%;
        height: 100%;
        border-left: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
        background-image: linear-gradient(to bottom, #f1f5f9 1px, transparent 1px);
        background-size: 100% 20%
    }

    .chart-group {
        position: absolute;
        bottom: 0;
        display: flex;
        align-items: flex-end;
        justify-content: center;
        gap: 6px;
        height: 100%
    }

    .chart-bar--disb {
        background: #2563eb !important
    }

    .chart-bar--payoff {
        background: #facc15 !important
    }

    .chart-legend {
        display: flex;
        gap: 18px;
        margin-left: auto;
        font-size: .8rem;
        font-weight: 500;
        color: var(--text-secondary)
    }

    .chart-legend span {
        display: inline-flex;
        align-items: center;
        gap: 6px
    }

    .chart-legend i {
        width: 12px;
        height: 12px;
        border-radius: 3px;
        display: inline-block
    }

    .chart-bar {
        width: 34px;
        background: var(--chart-blue);
        border-radius: 2px 2px 0 0;
        position: relative;
        transition: height .4s ease
    }

    .chart-bar:hover::after {
        content: attr(data-value);
        position: absolute;
        top: -30px;
        left: 50%;
        transform: translateX(-50%);
        background: var(--text-primary);
        color: #fff;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: .75rem;
        white-space: nowrap;
        z-index: 10
    }

    .monthly .chart-bar {
        width: clamp(8px, 1.3vw, 20px)
    }

    .monthly .chart-group {
        gap: 3px
    }

    .chart-x-axis.months {
        font-size: .78rem
    }

    .month-table td.num {
        text-align: right
    }

    .month-table th.num {
        text-align: right
    }

    .dot {
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 3px;
        margin-right: 6px
    }

    .loan-badge {
        font-size: .7rem;
        color: var(--text-muted);
        background: #f1f5f9;
        padding: 2px 6px;
        border-radius: 10px;
        margin-top: 4px;
        display: inline-block;
        font-weight: 500
    }

    @keyframes fadeUp {
        from {
            opacity: 0;
            transform: translateY(12px)
        }

        to {
            opacity: 1;
            transform: translateY(0)
        }
    }

    .animate-in {
        animation: fadeUp .4s ease forwards
    }
</style>

<div class="dashboard">
    <header class="dashboard__header">
        <h1 class="dashboard__title">Dashboard</h1>
    </header>

    <!-- DATE RANGE -->
    <div class="date-range-bar">
        <span class="date-range-bar__label"><i class="material-icons">date_range</i>Period</span>
        <div class="date-field"><label for="dateFrom">From</label><input type="date" id="dateFrom"></div>
        <span class="date-range-bar__sep">→</span>
        <div class="date-field"><label for="dateTo">To</label><input type="date" id="dateTo"></div>
        <button type="button" class="date-range-bar__btn" id="applyDateRange"><i class="material-icons">refresh</i>Apply</button>
        <span class="date-range-bar__hint" id="dateHint">Default: current month</span>
    </div>

    <!-- KPI ROW -->
    <div class="grid grid--4">
        <div class="kpi kpi--disbursement animate-in">
            <div class="kpi__top"><span class="kpi__label">Total Disbursement</span><span class="kpi__icon"><i class="material-icons">trending_up</i></span></div>
            <div class="currency-box" id="disbursementCurrencyBox"></div>
            <div class="kpi__meta kpi__meta--up"><i class="material-icons">arrow_upward</i><span>+12.4% vs previous period</span></div>
        </div>
        <div class="kpi kpi--payoff animate-in">
            <div class="kpi__top"><span class="kpi__label">Total Payoff</span><span class="kpi__icon"><i class="material-icons">trending_down</i></span></div>
            <div class="currency-box" id="payoffCurrencyBox"></div>
            <div class="kpi__meta kpi__meta--down"><i class="material-icons">arrow_downward</i><span>−3.2% vs previous period</span></div>
        </div>
        <div class="kpi kpi--outstanding animate-in">
            <div class="kpi__top"><span class="kpi__label">Outstanding Balance</span><span class="kpi__icon"><i class="material-icons">account_balance</i></span></div>
            <div class="kpi__value">$ 2.38M <small>USD</small></div>
            <div class="kpi__meta kpi__meta--up"><i class="material-icons">arrow_upward</i><span>+5.8% vs last month</span></div>
        </div>
        <div class="kpi kpi--par animate-in">
            <div class="kpi__top"><span class="kpi__label">PAR (30+ Days)</span><span class="kpi__icon"><i class="material-icons">warning</i></span></div>
            <div class="kpi__value">3.45 <small>% ratio</small></div>
            <div class="kpi__meta kpi__meta--down"><i class="material-icons">arrow_downward</i><span>−0.8% vs last month</span></div>
        </div>
    </div>

    <!-- LOAN BY BRANCH -->
    <div class="grid grid--1">
        <div class="card animate-in">
            <div class="card__header">
                <h2 class="card__title">Total Loan by Branch</h2>
                <span class="card__subtitle" id="branchPeriodLabel">Selected Period</span>
            </div>
            <div class="card__body">
                <div class="branch-summary">
                    <div class="branch-summary__item"><span class="branch-summary__label">Total Branches</span><span class="branch-summary__value" id="branchTotalCount">0</span></div>
                    <div class="branch-summary__item"><span class="branch-summary__label">Total Loans (USD)</span><span class="branch-summary__value" id="branchTotalUsd">$ 0</span></div>
                    <div class="branch-summary__item"><span class="branch-summary__label">Total Loans (KHR)</span><span class="branch-summary__value" id="branchTotalKhr">៛ 0</span></div>
                    <div class="branch-summary__item"><span class="branch-summary__label">Total Payoff (USD)</span><span class="branch-summary__value" id="branchTotalPayoff">$ 0</span></div>
                    <div class="branch-summary__item"><span class="branch-summary__label">Total Loans Combined (USD eq.)</span><span class="branch-summary__value" id="branchTotalCombined">$ 0</span></div>
                </div>
                <div class="branch-table-wrap">
                    <table class="branch-table">
                        <thead>
                            <tr>
                                <th>Branch</th>
                                <th style="text-align:center">Loans (count)</th>
                                <th>Amount (KHR)</th>
                                <th>Amount (USD)</th>
                                <th>Total (USD eq.)</th>
                                <th>Disbursement (USD)</th>
                                <th>Payoff (USD)</th>
                                <th>Share</th>
                            </tr>
                        </thead>
                        <tbody id="branchTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- MONTHLY COMPARISON -->
    <div class="grid grid--1">
        <div class="card animate-in">
            <div class="card__header">
                <h2 class="card__title">Monthly Comparison: Disbursement vs Payoff (Jan – Dec)</h2>
                <span class="card__subtitle" id="monthlyYearLabel">Year</span>
            </div>
            <div class="card__body">
                <div class="chart-controls">
                    <select id="monthlyYearSelect" class="chart-select"></select>
                    <select id="monthlyMetricSelect" class="chart-select">
                        <option value="amount">Amount (USD)</option>
                        <option value="count">Loan (Count)</option>
                    </select>
                    <div class="chart-legend">
                        <span><i style="background:#2563eb"></i>Disbursement</span>
                        <span><i style="background:#facc15"></i>Payoff</span>
                    </div>
                </div>
                <div class="chart-container monthly">
                    <div class="chart-y-axis" id="monthlyYAxis"></div>
                    <div class="chart-x-axis months" id="monthlyXAxis"></div>
                    <div class="chart-plot-area" id="monthlyPlotArea"></div>
                </div>
                <div class="branch-table-wrap" style="margin-top:24px">
                    <table class="branch-table month-table">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th class="num"><span class="dot" style="background:#2563eb"></span>Disbursement (Loans)</th>
                                <th class="num"><span class="dot" style="background:#2563eb"></span>Disbursement (USD)</th>
                                <th class="num"><span class="dot" style="background:#facc15"></span>Payoff (Loans)</th>
                                <th class="num"><span class="dot" style="background:#facc15"></span>Payoff (USD)</th>
                                <th class="num">Net (USD)</th>
                            </tr>
                        </thead>
                        <tbody id="monthlyTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- SUMMARY / PORTFOLIO / QUALITY -->
    <div class="grid grid--3">
        <div class="card animate-in">
            <div class="card__header">
                <h2 class="card__title">Period Summary</h2><span class="card__subtitle" id="periodLabel">Current Month</span>
            </div>
            <div class="card__body">
                <ul class="stat-list">
                    <li class="stat-list__item"><span class="stat-list__label">Disbursement (USD)</span><span class="stat-list__value" id="summaryDisbUsd">-</span></li>
                    <li class="stat-list__item"><span class="stat-list__label">Disbursement (KHR)</span><span class="stat-list__value" id="summaryDisbKhr">-</span></li>
                    <li class="stat-list__item"><span class="stat-list__label">Payoff (USD)</span><span class="stat-list__value" id="summaryPayUsd">-</span></li>
                    <li class="stat-list__item"><span class="stat-list__label">Payoff (KHR)</span><span class="stat-list__value" id="summaryPayKhr">-</span></li>
                    <li class="stat-list__item"><span class="stat-list__label">Net Growth (USD)</span><span class="stat-list__value stat-list__value--positive" id="summaryNetUsd">-</span></li>
                </ul>
            </div>
        </div>

        <div class="card animate-in">
            <div class="card__header">
                <h2 class="card__title">Loan Portfolio</h2><span class="card__subtitle">By Product</span>
            </div>
            <div class="card__body">
                <ul class="stat-list">
                    <li class="stat-list__item stat-list__item--col">
                        <div class="stat-list__row"><span class="stat-list__label">Personal Loan</span><span class="stat-list__value">$ 1.25M <small>32%</small></span></div>
                        <div class="progress">
                            <div class="progress__bar progress__bar--blue" style="width:32%"></div>
                        </div>
                    </li>
                    <li class="stat-list__item stat-list__item--col">
                        <div class="stat-list__row"><span class="stat-list__label">Home Loan</span><span class="stat-list__value">$ 1.50M <small>38%</small></span></div>
                        <div class="progress">
                            <div class="progress__bar progress__bar--green" style="width:38%"></div>
                        </div>
                    </li>
                    <li class="stat-list__item stat-list__item--col">
                        <div class="stat-list__row"><span class="stat-list__label">Business Loan</span><span class="stat-list__value">$ 850K <small>22%</small></span></div>
                        <div class="progress">
                            <div class="progress__bar progress__bar--amber" style="width:22%"></div>
                        </div>
                    </li>
                    <li class="stat-list__item stat-list__item--col">
                        <div class="stat-list__row"><span class="stat-list__label">Agriculture Loan</span><span class="stat-list__value">$ 350K <small>8%</small></span></div>
                        <div class="progress">
                            <div class="progress__bar progress__bar--teal" style="width:8%"></div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card animate-in">
            <div class="card__header">
                <h2 class="card__title">Loan Quality</h2><span class="card__subtitle">Classification</span>
            </div>
            <div class="card__body">
                <ul class="stat-list">
                    <li class="stat-list__item stat-list__item--col">
                        <div class="stat-list__row"><span class="stat-list__label">Current</span><span class="stat-list__value">$ 3.45M <small>81%</small></span></div>
                        <div class="progress">
                            <div class="progress__bar progress__bar--green" style="width:81%"></div>
                        </div>
                    </li>
                    <li class="stat-list__item stat-list__item--col">
                        <div class="stat-list__row"><span class="stat-list__label">Special Mention</span><span class="stat-list__value">$ 520K <small>12%</small></span></div>
                        <div class="progress">
                            <div class="progress__bar progress__bar--blue" style="width:12%"></div>
                        </div>
                    </li>
                    <li class="stat-list__item stat-list__item--col">
                        <div class="stat-list__row"><span class="stat-list__label">Substandard</span><span class="stat-list__value">$ 210K <small>5%</small></span></div>
                        <div class="progress">
                            <div class="progress__bar progress__bar--amber" style="width:5%"></div>
                        </div>
                    </li>
                    <li class="stat-list__item stat-list__item--col">
                        <div class="stat-list__row"><span class="stat-list__label">Doubtful</span><span class="stat-list__value">$ 65K <small>1.5%</small></span></div>
                        <div class="progress">
                            <div class="progress__bar progress__bar--red" style="width:1.5%"></div>
                        </div>
                    </li>
                    <li class="stat-list__item stat-list__item--col">
                        <div class="stat-list__row"><span class="stat-list__label">Loss</span><span class="stat-list__value">$ 15K <small>0.5%</small></span></div>
                        <div class="progress">
                            <div class="progress__bar progress__bar--red" style="width:.5%"></div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
    // ---------- HELPERS ----------
    function toISODate(d) {
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function fmt(n) {
        return n.toLocaleString('en-US');
    }

    function fmtUSD(n) {
        if (n >= 1e6) return '$ ' + (n / 1e6).toFixed(2) + 'M';
        if (n >= 1e3) return '$ ' + (n / 1e3).toFixed(0) + 'K';
        return '$ ' + fmt(n);
    }

    function fmtKHR(n) {
        if (n >= 1e9) return '៛ ' + (n / 1e9).toFixed(2) + 'B';
        if (n >= 1e6) return '៛ ' + (n / 1e6).toFixed(0) + 'M';
        if (n >= 1e3) return '៛ ' + (n / 1e3).toFixed(0) + 'K';
        return '៛ ' + fmt(n);
    }
    const KHR_PER_USD = 4100;

    // ---------- ELEMENTS & DEFAULT DATES ----------
    const now = new Date();
    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
    const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);
    const dateFromInput = document.getElementById('dateFrom');
    const dateToInput = document.getElementById('dateTo');
    const applyBtn = document.getElementById('applyDateRange');
    const dateHint = document.getElementById('dateHint');
    const periodLabel = document.getElementById('periodLabel');
    const branchPeriodLabel = document.getElementById('branchPeriodLabel');
    dateFromInput.value = toISODate(firstDay);
    dateToInput.value = toISODate(lastDay);

    // ---------- DATA ----------
    const BRANCHES = [{
            branch: 'KPT',
            count: 10,
            khr: 9000000,
            usd: 9500,
            disb: 800000,
            payoff: 250000
        },
        {
            branch: 'PNP',
            count: 20,
            khr: 15000000,
            usd: 15000,
            disb: 950000,
            payoff: 350000
        },
        {
            branch: 'SRP',
            count: 15,
            khr: 12000000,
            usd: 12000,
            disb: 1000000,
            payoff: 400000
        },
        {
            branch: 'BBT',
            count: 12,
            khr: 8500000,
            usd: 8500,
            disb: 850000,
            payoff: 300000
        },
        {
            branch: 'KCH',
            count: 18,
            khr: 11000000,
            usd: 11000,
            disb: 900000,
            payoff: 320000
        }
    ];

    // ---------- KPI CURRENCY CARDS (Disbursement + Payoff) ----------
    function renderKpiCurrency(totals) {
        const row = (flag, label, val) => `
    <div class="currency-row">
      <span class="currency-row__label"><span class="currency-row__flag">${flag}</span>${label}</span>
      <span class="currency-row__value">${val}</span>
    </div>`;
        document.getElementById('disbursementCurrencyBox').innerHTML =
            row('USD', 'US Dollar', `${fmtUSD(totals.disbUsd)} <small>USD</small>`) +
            row('KHR', 'Khmer Riel', `${fmtKHR(totals.disbKhr)} <small>KHR</small>`);
        document.getElementById('payoffCurrencyBox').innerHTML =
            row('USD', 'US Dollar', `${fmtUSD(totals.payUsd)} <small>USD</small>`) +
            row('KHR', 'Khmer Riel', `${fmtKHR(totals.payKhr)} <small>KHR</small>`);
    }

    // ---------- BRANCH TABLE ----------
    function renderBranchTable() {
        let totalKhr = 0,
            totalUsd = 0,
            totalCount = 0,
            totalCombined = 0,
            totalDisb = 0,
            totalPayoff = 0;
        BRANCHES.forEach(b => {
            totalKhr += b.khr;
            totalUsd += b.usd;
            totalCount += b.count;
            totalCombined += b.usd + b.khr / KHR_PER_USD;
            totalDisb += b.disb;
            totalPayoff += b.payoff;
        });

        document.getElementById('branchTotalCount').textContent = BRANCHES.length;
        document.getElementById('branchTotalUsd').innerHTML = `${fmtUSD(totalUsd)} <small>USD</small>`;
        document.getElementById('branchTotalKhr').innerHTML = `${fmtKHR(totalKhr)} <small>KHR</small>`;
        document.getElementById('branchTotalPayoff').innerHTML = `${fmtUSD(totalPayoff)} <small>USD</small>`;
        document.getElementById('branchTotalCombined').innerHTML = `${fmtUSD(totalCombined)} <small>USD</small>`;

        let html = '';
        BRANCHES.forEach(b => {
            const combined = b.usd + b.khr / KHR_PER_USD;
            const share = totalCombined > 0 ? (combined / totalCombined) * 100 : 0;
            html += `
      <tr>
        <td><span class="branch-name"><i class="material-icons">location_on</i>${b.branch}</span></td>
        <td class="branch-count">${b.count}</td>
        <td class="branch-khr">៛ ${fmt(b.khr)} <small>KHR</small></td>
        <td class="branch-usd">$ ${fmt(b.usd)} <small>USD</small></td>
        <td>${fmtUSD(combined)} <small>USD</small></td>
        <td class="branch-usd">${fmtUSD(b.disb)} <small>USD</small></td>
        <td class="branch-payoff">${fmtUSD(b.payoff)} <small>USD</small></td>
        <td>
          <div style="display:flex;align-items:center;gap:8px">
            <div class="progress" style="flex:1;margin:0;min-width:60px"><div class="progress__bar progress__bar--blue" style="width:${share.toFixed(1)}%"></div></div>
            <span style="font-size:.75rem;font-weight:600;color:var(--text-secondary);min-width:38px;text-align:right">${share.toFixed(1)}%</span>
          </div>
        </td>
      </tr>`;
        });
        html += `
    <tr class="total-row">
      <td><span class="branch-name"><i class="material-icons">summarize</i>TOTAL</span></td>
      <td class="branch-count">${totalCount}</td>
      <td class="branch-khr">៛ ${fmt(totalKhr)} <small>KHR</small></td>
      <td class="branch-usd">$ ${fmt(totalUsd)} <small>USD</small></td>
      <td>${fmtUSD(totalCombined)} <small>USD</small></td>
      <td class="branch-usd">${fmtUSD(totalDisb)} <small>USD</small></td>
      <td class="branch-payoff">${fmtUSD(totalPayoff)} <small>USD</small></td>
      <td>100%</td>
    </tr>`;
        document.getElementById('branchTableBody').innerHTML = html;
    }

    // ---------- MONTHLY COMPARISON (Jan - Dec) ----------
    const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    // Sample base data (replace with real data per year)
    const MONTHLY_BASE = {
        disbAmt: [820000, 760000, 910000, 980000, 1050000, 990000, 1100000, 1150000, 1020000, 1200000, 1250000, 1400000],
        payAmt: [310000, 290000, 340000, 360000, 380000, 350000, 400000, 420000, 390000, 430000, 460000, 500000],
        disbCnt: [42, 38, 46, 50, 53, 49, 56, 58, 52, 60, 63, 70],
        payCnt: [18, 16, 20, 21, 22, 20, 24, 25, 23, 26, 28, 31]
    };
    const yearSel = document.getElementById('monthlyYearSelect');
    const monthlyMetricSelect = document.getElementById('monthlyMetricSelect');
    (function() {
        const y = now.getFullYear();
        [y, y - 1, y - 2].forEach(v => {
            const o = document.createElement('option');
            o.value = v;
            o.textContent = v;
            yearSel.appendChild(o);
        });
    })();

    function getMonthlyData(year) {
        const k = [1, 0.88, 0.75][Math.max(0, Math.min(2, now.getFullYear() - year))];
        const r = a => a.map(v => Math.round(v * k));
        return {
            disbAmt: r(MONTHLY_BASE.disbAmt),
            payAmt: r(MONTHLY_BASE.payAmt),
            disbCnt: r(MONTHLY_BASE.disbCnt),
            payCnt: r(MONTHLY_BASE.payCnt)
        };
    }

    function renderMonthly() {
        const year = parseInt(yearSel.value, 10);
        const metric = monthlyMetricSelect.value;
        const d = getMonthlyData(year);
        document.getElementById('monthlyYearLabel').textContent = `Jan – Dec ${year}`;

        const disb = metric === 'amount' ? d.disbAmt : d.disbCnt;
        const pay = metric === 'amount' ? d.payAmt : d.payCnt;
        const yAxis = document.getElementById('monthlyYAxis');
        const xAxis = document.getElementById('monthlyXAxis');
        const plot = document.getElementById('monthlyPlotArea');
        yAxis.innerHTML = '';
        xAxis.innerHTML = '';
        plot.innerHTML = '';

        const yMax = Math.max(...disb, ...pay) * 1.2 || 100;
        for (let i = 5; i >= 0; i--) {
            const v = (yMax / 5) * i;
            const sp = document.createElement('span');
            sp.textContent = metric === 'amount' ? fmtUSD(v) : Math.round(v);
            yAxis.appendChild(sp);
        }
        const gp = 100 / 12;
        MONTHS.forEach((m, i) => {
            const lb = document.createElement('div');
            lb.textContent = m;
            xAxis.appendChild(lb);
            const g = document.createElement('div');
            g.className = 'chart-group';
            g.style.left = `${i*gp}%`;
            g.style.width = `${gp}%`;
            [{
                v: disb[i],
                cls: 'chart-bar--disb',
                n: 'Disbursement'
            }, {
                v: pay[i],
                cls: 'chart-bar--payoff',
                n: 'Payoff'
            }].forEach(sr => {
                const b = document.createElement('div');
                b.className = 'chart-bar ' + sr.cls;
                b.style.height = `${(sr.v/yMax)*100}%`;
                b.setAttribute('data-value', `${m} ${sr.n}: ${metric==='amount'?fmtUSD(sr.v):sr.v+' loans'}`);
                g.appendChild(b);
            });
            plot.appendChild(g);
        });

        // table with totals
        let html = '',
            tDC = 0,
            tDA = 0,
            tPC = 0,
            tPA = 0;
        MONTHS.forEach((m, i) => {
            tDC += d.disbCnt[i];
            tDA += d.disbAmt[i];
            tPC += d.payCnt[i];
            tPA += d.payAmt[i];
            const net = d.disbAmt[i] - d.payAmt[i];
            html += `<tr><td class="branch-name" style="display:table-cell">${m}</td>
      <td class="num">${d.disbCnt[i]}</td><td class="num">$ ${fmt(d.disbAmt[i])}</td>
      <td class="num">${d.payCnt[i]}</td><td class="num">$ ${fmt(d.payAmt[i])}</td>
      <td class="num" style="color:${net>=0?'var(--accent-green)':'var(--accent-red)'};font-weight:600">${net>=0?'+':'−'} $ ${fmt(Math.abs(net))}</td></tr>`;
        });
        const tn = tDA - tPA;
        html += `<tr class="total-row"><td>TOTAL</td><td class="num">${tDC}</td><td class="num">$ ${fmt(tDA)}</td>
    <td class="num">${tPC}</td><td class="num">$ ${fmt(tPA)}</td>
    <td class="num">${tn>=0?'+':'−'} $ ${fmt(Math.abs(tn))}</td></tr>`;
        document.getElementById('monthlyTableBody').innerHTML = html;
    }

    // ---------- MOCK TOTALS ----------
    function getTotalsForRange(fromDate, toDate) {
        const days = Math.max(1, Math.round((new Date(toDate) - new Date(fromDate)) / 86400000) + 1);
        return {
            disbUsd: 45000 * days,
            disbKhr: 45000 * days * KHR_PER_USD,
            payUsd: 15000 * days,
            payKhr: 15000 * days * KHR_PER_USD
        };
    }

    // ---------- UPDATE ----------
    function updateDashboard() {
        const fromVal = dateFromInput.value,
            toVal = dateToInput.value;
        if (!fromVal || !toVal) {
            dateHint.textContent = 'Please select both dates';
            return;
        }
        if (new Date(fromVal) > new Date(toVal)) {
            dateHint.textContent = '⚠ From date must be before To date';
            return;
        }

        const totals = getTotalsForRange(fromVal, toVal);
        renderKpiCurrency(totals);

        document.getElementById('summaryDisbUsd').innerHTML = `${fmtUSD(totals.disbUsd)} <small>USD</small>`;
        document.getElementById('summaryDisbKhr').innerHTML = `${fmtKHR(totals.disbKhr)} <small>KHR</small>`;
        document.getElementById('summaryPayUsd').innerHTML = `${fmtUSD(totals.payUsd)} <small>USD</small>`;
        document.getElementById('summaryPayKhr').innerHTML = `${fmtKHR(totals.payKhr)} <small>KHR</small>`;

        const netUsd = totals.disbUsd - totals.payUsd;
        const netEl = document.getElementById('summaryNetUsd');
        netEl.innerHTML = `${netUsd>=0?'+':'−'} ${fmtUSD(Math.abs(netUsd))} <small>USD</small>`;
        netEl.className = 'stat-list__value ' + (netUsd >= 0 ? 'stat-list__value--positive' : 'stat-list__value--negative');

        const opts = {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        };
        const f = new Date(fromVal + 'T00:00:00').toLocaleDateString('en-US', opts);
        const t = new Date(toVal + 'T00:00:00').toLocaleDateString('en-US', opts);
        const label = `${f} — ${t}`;
        periodLabel.textContent = label;
        branchPeriodLabel.textContent = label;

        const isDefault = fromVal === toISODate(firstDay) && toVal === toISODate(lastDay);
        dateHint.textContent = isDefault ? 'Default: current month' : `Custom range · ${f} → ${t}`;

        renderBranchTable();
        renderMonthly();
    }

    yearSel.addEventListener('change', renderMonthly);
    monthlyMetricSelect.addEventListener('change', renderMonthly);
    applyBtn.addEventListener('click', updateDashboard);
    [dateFromInput, dateToInput].forEach(inp => inp.addEventListener('keydown', e => {
        if (e.key === 'Enter') updateDashboard();
    }));
    window.addEventListener('resize', renderMonthly);
    updateDashboard();
</script>