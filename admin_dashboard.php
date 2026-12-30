<?php
require_once __DIR__ . '/config/session.php';
if (!isset($_SESSION['admin_id']) || empty($_SESSION['admin_id'])) {
    header('Location: admin.html');
    exit;
}
$csrfToken = getCsrfToken();
$adminUser = (string)($_SESSION['admin_username'] ?? 'Admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
    <title>AMEXO — Admin Control Panel</title>
    <style>
        :root {
            --bg: #0f172a;
            --surface: #1e293b;
            --surface-alt: #0b1220;
            --accent: #f59e0b;
            --accent-hover: #d97706;
            --green: #10b981;
            --green-hover: #059669;
            --red: #ef4444;
            --red-hover: #dc2626;
            --blue: #38bdf8;
            --purple: #a855f7;
            --text: #f8fafc;
            --muted: #94a3b8;
            --border: #334155;
        }
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 18px;
            line-height: 1.45;
        }
        .container { max-width: 1240px; margin: 0 auto; }
        header {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 20px;
            gap: 12px;
        }
        header h1 { color: var(--accent); margin: 0; font-size: 22px; }
        header .sub { font-size: 13px; color: var(--muted); font-weight: 400; display: block; margin-top: 2px; }
        .nav-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .btn {
            background: var(--accent);
            color: #0f172a;
            border: none;
            padding: 9px 14px;
            font-weight: 700;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn:hover { background: var(--accent-hover); }
        .btn-sm { padding: 6px 10px; font-size: 12px; border-radius: 6px; }
        .btn-green { background: var(--green); color: #ffffff; }
        .btn-green:hover { background: var(--green-hover); }
        .btn-red { background: var(--red); color: #ffffff; }
        .btn-red:hover { background: var(--red-hover); }
        .btn-blue { background: #2563eb; color: #ffffff; }
        .btn-blue:hover { background: #1d4ed8; }
        .btn-ghost { background: #334155; color: var(--text); border: 1px solid #475569; }
        .btn-ghost:hover { background: #475569; }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }
        .stat-box {
            background: var(--surface);
            padding: 14px 16px;
            border-radius: 10px;
            border: 1px solid var(--border);
            text-align: center;
        }
        .stat-box span { display: block; font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 0.4px; }
        .stat-box strong { display: block; font-size: 24px; color: var(--accent); margin-top: 4px; }

        .tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 18px;
            border-bottom: 1px solid var(--border);
            padding-bottom: 12px;
        }
        .tab-btn {
            background: var(--surface);
            color: var(--muted);
            border: 1px solid var(--border);
            padding: 9px 15px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
        }
        .tab-btn:hover { color: var(--text); border-color: #475569; }
        .tab-btn.active { background: var(--accent); color: #0f172a; border-color: var(--accent); }
        .tab-panel { display: none; }
        .tab-panel.active { display: block; }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 16px;
            margin-bottom: 18px;
        }
        .card {
            background: var(--surface);
            padding: 20px;
            border-radius: 12px;
            border: 1px solid var(--border);
            margin-bottom: 18px;
        }
        .grid .card { margin-bottom: 0; }
        .card h3 { margin: 0 0 10px 0; color: var(--blue); font-size: 16px; }
        .collapsible-heading {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            background: transparent;
            border: 1px solid transparent;
            border-radius: 8px;
            padding: 8px 10px;
            margin: 0;
            color: var(--blue);
            font-size: 16px;
            font-weight: 700;
            font-family: inherit;
            text-align: left;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease;
        }
        .collapsible-heading:hover {
            background: rgba(56, 189, 248, 0.1);
            border-color: var(--border);
        }
        .collapsible-heading:focus-visible {
            outline: 2px solid var(--accent);
            outline-offset: 2px;
        }
        .collapse-arrow {
            display: inline-block;
            font-size: 12px;
            color: var(--accent);
            flex-shrink: 0;
            transition: transform 0.2s ease;
            transform: rotate(0deg);
        }
        .collapsible-heading[aria-expanded="true"] .collapse-arrow {
            transform: rotate(90deg);
        }
        .collapsible-body {
            display: none;
            margin-top: 12px;
        }
        .collapsible-body.open {
            display: block;
        }
        .hint { font-size: 12px; color: var(--muted); margin: 0 0 12px 0; }
        label { display: block; font-size: 12px; color: var(--muted); margin-top: 10px; }
        input, select, textarea {
            width: 100%;
            padding: 10px 11px;
            margin: 5px 0 10px 0;
            background: var(--surface-alt);
            border: 1px solid #475569;
            color: var(--text);
            border-radius: 7px;
            font-size: 14px;
        }
        input:focus, select:focus, textarea:focus { outline: none; border-color: var(--accent); }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { padding: 10px 11px; text-align: left; border-bottom: 1px solid var(--border); font-size: 13px; vertical-align: middle; }
        th { background: #334155; color: var(--accent); white-space: nowrap; }
        .actions { display: flex; flex-wrap: wrap; gap: 6px; }
        .badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-pending { background: #78350f; color: #fde68a; }
        .badge-verified, .badge-approved, .badge-active, .badge-available { background: #064e3b; color: #6ee7b7; }
        .badge-declined, .badge-rejected, .badge-closed { background: #7f1d1d; color: #fca5a5; }
        .badge-reserved { background: #713f12; color: #fcd34d; }
        .badge-booked, .badge-sold { background: #1e3a8a; color: #bfdbfe; }
        .badge-winner { background: #581c87; color: #e9d5ff; }
        .badge-draft, .badge-drawn { background: #334155; color: #e2e8f0; }

        .toast {
            position: fixed;
            right: 20px;
            bottom: 20px;
            max-width: 360px;
            padding: 12px 16px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            z-index: 2000;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.45);
            display: none;
        }
        .toast.ok { background: #065f46; color: #ecfdf5; border: 1px solid #10b981; }
        .toast.err { background: #7f1d1d; color: #fef2f2; border: 1px solid #ef4444; }

        .winner-box {
            background: #064e3b;
            border: 1px solid var(--green);
            padding: 14px;
            border-radius: 8px;
            text-align: center;
            margin-top: 12px;
            display: none;
        }
        .modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.78);
            justify-content: center;
            align-items: center;
            padding: 16px;
            z-index: 1500;
        }
        .modal-box {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 20px;
            max-width: 720px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }
        .modal-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            gap: 10px;
        }
        .modal-box img {
            max-width: 100%;
            max-height: 68vh;
            display: block;
            margin: 0 auto;
            border-radius: 8px;
            border: 1px solid var(--border);
        }
        .filter-row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 10px; }
        .filter-row select, .filter-row input { width: auto; min-width: 160px; margin: 0; }
        .status-banner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13.5px;
            margin-bottom: 16px;
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text);
        }
        .status-banner.needs-action {
            background: rgba(245, 158, 11, 0.14);
            border-color: var(--accent);
            color: #fde68a;
        }
        .status-banner.all-clear {
            background: rgba(16, 185, 129, 0.12);
            border-color: var(--green);
            color: #a7f3d0;
        }
        .tab-badge {
            display: inline-block;
            margin-left: 6px;
            padding: 1px 7px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            background: var(--red);
            color: #ffffff;
            vertical-align: middle;
        }
        .tab-btn.active .tab-badge { background: #0f172a; color: var(--accent); }
        .steps-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 10px;
            margin-bottom: 14px;
        }
        .step-item {
            background: var(--surface-alt);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 12.5px;
            color: #cbd5e1;
        }
        .step-item strong {
            display: block;
            color: var(--accent);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 3px;
        }
        .tab-guide {
            font-size: 13px;
            color: var(--muted);
            margin: -6px 0 14px 0;
        }
        footer {
            text-align: center;
            margin-top: 28px;
            font-size: 12px;
            color: #64748b;
            border-top: 1px solid var(--border);
            padding-top: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div>
                <h1 data-i18n="panelTitle">AMEXO Admin Control Panel</h1>
                <span class="sub" data-i18n="panelSub">Think Digital. Manage Smarter.</span>
            </div>
            <div class="nav-actions">
                <span style="font-size:13px;"><span data-i18n="signedInAs">Signed in as</span> <strong><?php echo htmlspecialchars($adminUser, ENT_QUOTES, 'UTF-8'); ?></strong></span>
                <button type="button" class="btn btn-ghost" id="langToggle" onclick="toggleLanguage()">አማርኛ</button>
                <button type="button" class="btn btn-ghost" onclick="loadAllData()" data-i18n="refresh">Refresh</button>
                <a href="index.html" class="btn btn-blue" data-i18n="publicPortal">Public Portal</a>
                <a href="api.php?action=logout" class="btn btn-red" data-i18n="logout">Logout</a>
            </div>
        </header>

        <div class="stats-grid">
            <div class="stat-box"><span data-i18n="statTotal">Total Tickets</span><strong id="statTotal">0</strong></div>
            <div class="stat-box"><span data-i18n="statAvail">Available</span><strong id="statAvail" style="color:var(--blue);">0</strong></div>
            <div class="stat-box"><span data-i18n="statRes">Reserved</span><strong id="statRes" style="color:#fbbf24;">0</strong></div>
            <div class="stat-box"><span data-i18n="statSold">Booked / Sold</span><strong id="statSold" style="color:var(--green);">0</strong></div>
            <div class="stat-box"><span data-i18n="statWin">Winners</span><strong id="statWin" style="color:#c084fc;">0</strong></div>
            <div class="stat-box"><span data-i18n="statPendingPay">Pending Payments</span><strong id="statPendingPay" style="color:#fb923c;">0</strong></div>
            <div class="stat-box"><span data-i18n="statPay">Verified Payments</span><strong id="statPay" style="color:var(--green);">0</strong></div>
        </div>

        <div id="statusBanner" class="status-banner" role="status">
            <span data-i18n="loadingStatus">Loading current status...</span>
        </div>

        <nav class="tabs" role="tablist">
            <button type="button" class="tab-btn active" data-tab="payments"><span data-i18n="tabPayments">Payments &amp; Bookings</span><span class="tab-badge" id="pendingTabBadge" style="display:none;">0</span></button>
            <button type="button" class="tab-btn" data-tab="tickets" data-i18n="tabTickets">Tickets &amp; Campaigns</button>
            <button type="button" class="tab-btn" data-tab="pricing" data-i18n="tabPricing">Pricing &amp; Prizes</button>
            <button type="button" class="tab-btn" data-tab="draws" data-i18n="tabDraws">Draws &amp; Winners</button>
            <button type="button" class="tab-btn" data-tab="security" data-i18n="tabSecurity">Accounts &amp; Logs</button>
        </nav>

        <!-- PAYMENTS & BOOKINGS -->
        <section class="tab-panel active" id="tab-payments">
            <div class="card">
                <h3 data-i18n="payVerifyTitle">Payment Verification (CBE / Telebirr / Dashen)</h3>
                <p class="hint" data-i18n="payVerifyHint">Review uploaded payment screenshots here before approving or rejecting customer bookings.</p>
                <div class="steps-bar">
                    <div class="step-item" data-i18n-html="step1Html"><strong>Step 1 — View Proof</strong>Click <b>View Proof</b> to inspect the uploaded receipt screenshot.</div>
                    <div class="step-item" data-i18n-html="step2Html"><strong>Step 2 — Verify Deposit</strong>Confirm the exact amount arrived in your CBE, Telebirr, or Dashen account.</div>
                    <div class="step-item" data-i18n-html="step3Html"><strong>Step 3 — Decide</strong><b>Approve</b> marks tickets Booked. <b>Reject</b> releases tickets back to Available.</div>
                </div>
                <div class="filter-row">
                    <select id="paymentFilter" onchange="renderPayments()">
                        <option value="all" data-i18n="filterAll">All Statuses</option>
                        <option value="pending" data-i18n="filterPending">Pending Only</option>
                        <option value="verified" data-i18n="filterVerified">Verified Only</option>
                        <option value="declined" data-i18n="filterDeclined">Declined Only</option>
                    </select>
                    <input type="text" id="paymentSearch" placeholder="Search customer, ref, txn..." data-i18n-placeholder="searchPayPlaceholder" oninput="renderPayments()">
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th data-i18n="thId">ID</th>
                                <th data-i18n="thRef">Ref</th>
                                <th data-i18n="thCustomer">Customer</th>
                                <th data-i18n="thPhone">Phone</th>
                                <th data-i18n="thTickets">Tickets</th>
                                <th data-i18n="thProvider">Provider</th>
                                <th data-i18n="thTxn">Txn ID</th>
                                <th data-i18n="thAmount">Amount (ETB)</th>
                                <th data-i18n="thProof">Proof</th>
                                <th data-i18n="thStatus">Status</th>
                                <th data-i18n="thAction">Action</th>
                                <th data-i18n="thDate">Date</th>
                            </tr>
                        </thead>
                        <tbody id="paymentsBody">
                            <tr><td colspan="12" style="text-align:center; color:var(--muted);" data-i18n="loadingPayments">Loading payments...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h3 style="margin:0;">
                    <button type="button" class="collapsible-heading" id="bookingsToggle" aria-expanded="false" aria-controls="bookingsCollapsibleBody" onclick="toggleSection('bookingsToggle', 'bookingsCollapsibleBody')">
                        <span data-i18n="bookingsTitle">All Booking Requests</span>
                        <span class="collapse-arrow" aria-hidden="true">&#9654;</span>
                    </button>
                </h3>
                <div class="collapsible-body" id="bookingsCollapsibleBody">
                    <p class="hint" data-i18n="bookingsHint">Full history of online customer bookings and direct admin assignments (read-only).</p>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th data-i18n="thRefCode">Ref Code</th>
                                    <th data-i18n="thCustomer">Customer</th>
                                    <th data-i18n="thPhone">Phone</th>
                                    <th data-i18n="thTickets">Tickets</th>
                                    <th data-i18n="thAmount">Amount (ETB)</th>
                                    <th data-i18n="thProviderTxn">Provider / Txn</th>
                                    <th data-i18n="thStatus">Status</th>
                                    <th data-i18n="thCreated">Created</th>
                                </tr>
                            </thead>
                            <tbody id="bookingsBody">
                                <tr><td colspan="8" style="text-align:center; color:var(--muted);" data-i18n="loadingBookings">Loading bookings...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- TICKETS & CAMPAIGNS -->
        <section class="tab-panel" id="tab-tickets">
            <p class="tab-guide" data-i18n="guideTickets">Use these tools to manage ticket numbers (1–3000), assign tickets by phone, or edit lottery campaigns.</p>
            <div class="card">
                <h3 data-i18n="assignTitle">Direct Phone Assignment</h3>
                <p class="hint" data-i18n="assignHint">Assign available tickets directly to a customer and mark them booked.</p>
                <div class="grid" style="margin-bottom:0;">
                    <div>
                        <label for="assignName" data-i18n="assignNameLbl">Customer Name (Optional)</label>
                        <input type="text" id="assignName" placeholder="e.g., Dawit Kebede" data-i18n-placeholder="assignNamePh">
                    </div>
                    <div>
                        <label for="assignPhone" data-i18n="assignPhoneLbl">Phone Number *</label>
                        <input type="text" id="assignPhone" placeholder="e.g., +251911223344">
                    </div>
                    <div>
                        <label for="assignTickets" data-i18n="assignTicketsLbl">Tickets (e.g. 50, 1-10, or 1-5, 20)</label>
                        <input type="text" id="assignTickets" placeholder="1-5 or 4, 8, 20" data-i18n-placeholder="assignTicketsPh">
                    </div>
                </div>
                <button type="button" class="btn btn-green" style="width:100%; justify-content:center;" onclick="assignTickets()" data-i18n="assignBtn">Assign &amp; Approve Tickets</button>
            </div>

            <div class="card">
                <h3 style="margin:0;">
                    <button type="button" class="collapsible-heading" id="advancedTicketsToggle" aria-expanded="false" aria-controls="advancedTicketsBody" onclick="toggleSection('advancedTicketsToggle', 'advancedTicketsBody')">
                        <span data-i18n="advancedTicketsTitle">Advanced Ticket Tools (Generate / Manual Status)</span>
                        <span class="collapse-arrow" aria-hidden="true">&#9654;</span>
                    </button>
                </h3>
                <div class="collapsible-body" id="advancedTicketsBody">
                    <div class="grid" style="margin-bottom:0;">
                        <div>
                            <h3 data-i18n="genTitle">Generate Ticket Range (1–3000)</h3>
                            <p class="hint" data-i18n="genHint">Creates missing ticket rows in the active campaign without overwriting existing statuses.</p>
                            <label for="startRange" data-i18n="startNum">Start Number</label>
                            <input type="number" id="startRange" value="1" min="1" max="3000">
                            <label for="endRange" data-i18n="endNum">End Number</label>
                            <input type="number" id="endRange" value="3000" min="1" max="3000">
                            <button type="button" class="btn" style="width:100%; justify-content:center;" onclick="generateTickets()" data-i18n="genBtn">Generate Tickets</button>
                        </div>

                        <div>
                            <h3 data-i18n="singleTicketTitle">Update Single Ticket Status</h3>
                            <p class="hint" data-i18n="singleTicketHint">Manually adjust availability for a specific ticket number in the active campaign.</p>
                            <label for="singleTicketNum" data-i18n="ticketNumLbl">Ticket Number (1–3000)</label>
                            <input type="number" id="singleTicketNum" min="1" max="3000" placeholder="e.g., 101" data-i18n-placeholder="ticketNumPh">
                            <label for="singleTicketStatus" data-i18n="newStatusLbl">New Status</label>
                            <select id="singleTicketStatus">
                                <option value="available" data-i18n="stAvailable">Available</option>
                                <option value="reserved" data-i18n="stReserved">Reserved</option>
                                <option value="booked" data-i18n="stBooked">Booked</option>
                                <option value="sold" data-i18n="stSold">Sold</option>
                                <option value="winner" data-i18n="stWinner">Winner</option>
                            </select>
                            <button type="button" class="btn btn-blue" style="width:100%; justify-content:center;" onclick="updateSingleTicket()" data-i18n="updateTicketBtn">Update Ticket Status</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3 data-i18n="campaignsTitle">Lottery Campaigns</h3>
                <p class="hint" data-i18n="campaignsHint">Create a new campaign or click Edit to update titles, ticket price, or status. Only Active campaigns accept public bookings.</p>
                <div class="grid" style="margin-bottom:14px;">
                    <div>
                        <label for="campCode" data-i18n="campCodeLbl">Campaign Code *</label>
                        <input type="text" id="campCode" placeholder="e.g., CAM-2026-02">
                        <label for="campTitleEn" data-i18n="campTitleEnLbl">Title (English) *</label>
                        <input type="text" id="campTitleEn" placeholder="Campaign English title" data-i18n-placeholder="campTitleEnPh">
                    </div>
                    <div>
                        <label for="campTitleAm" data-i18n="campTitleAmLbl">Title (Amharic)</label>
                        <input type="text" id="campTitleAm" placeholder="Campaign Amharic title" data-i18n-placeholder="campTitleAmPh">
                        <label for="campPrice" data-i18n="campPriceLbl">Default Ticket Price (ETB) *</label>
                        <input type="number" id="campPrice" min="1" step="0.01" value="100">
                    </div>
                    <div>
                        <label for="campStatus" data-i18n="thStatus">Status</label>
                        <select id="campStatus">
                            <option value="active" data-i18n="stActive">Active</option>
                            <option value="draft" data-i18n="stDraft">Draft</option>
                            <option value="closed" data-i18n="stClosed">Closed</option>
                            <option value="drawn" data-i18n="stDrawn">Drawn</option>
                        </select>
                        <div class="actions" style="margin-top:26px;">
                            <button type="button" class="btn" id="campSaveBtn" onclick="saveCampaign()">Save Campaign</button>
                            <button type="button" class="btn btn-ghost" id="campCancelBtn" style="display:none;" onclick="resetCampaignForm()" data-i18n="cancelBtn">Cancel</button>
                        </div>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th data-i18n="thId">ID</th>
                                <th data-i18n="thCode">Code</th>
                                <th data-i18n="thTitleEn">English Title</th>
                                <th data-i18n="thTitleAm">Amharic Title</th>
                                <th data-i18n="thPriceEtb">Price (ETB)</th>
                                <th data-i18n="thStatus">Status</th>
                                <th data-i18n="thAction">Action</th>
                            </tr>
                        </thead>
                        <tbody id="campaignsBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- PRICING & PRIZES -->
        <section class="tab-panel" id="tab-pricing">
            <p class="tab-guide" data-i18n="guidePricing">Configure ticket prices, featured prizes (shown at the top of the public page), and ranked prize tiers (1st, 2nd, 3rd winner board).</p>
            <div class="grid">
                <div class="card">
                    <h3 data-i18n="priceTitle">Ticket Pricing Rules (ETB)</h3>
                    <p class="hint" data-i18n="priceHint">Customers must pay the exact total amount calculated from these prices.</p>
                    <label for="priceType" data-i18n="priceTypeLbl">Lottery Type / Category *</label>
                    <select id="priceType">
                        <option value="Grand Launch Draw">Grand Launch Draw</option>
                        <option value="Weekly Special">Weekly Special</option>
                        <option value="VIP Gold Draw">VIP Gold Draw</option>
                    </select>
                    <label for="priceAmount" data-i18n="priceAmountLbl">Price per Ticket (ETB) *</label>
                    <input type="number" id="priceAmount" min="1" step="0.01" placeholder="e.g., 100" data-i18n-placeholder="priceAmountPh">
                    <button type="button" class="btn btn-blue" style="width:100%; justify-content:center;" onclick="savePrice()" data-i18n="savePriceBtn">Save Price Rule</button>
                    <div class="table-wrap" style="margin-top:14px;">
                        <table>
                            <thead><tr><th data-i18n="thCategory">Category</th><th data-i18n="thAmountShort">Amount</th><th data-i18n="thActions">Actions</th></tr></thead>
                            <tbody id="pricesBody"></tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <h3 data-i18n="prizesTitle">Featured Campaign Prizes</h3>
                    <p class="hint" data-i18n="prizesHint">Highlights shown in the Featured Prizes section on the public website.</p>
                    <label for="prizeName" data-i18n="prizeNameLbl">Prize Name *</label>
                    <input type="text" id="prizeName" placeholder="e.g., Galaxy S21 Ultra 5G">
                    <label for="prizeDesc" data-i18n="prizeDescLbl">Description</label>
                    <input type="text" id="prizeDesc" placeholder="Grand Campaign Prize" data-i18n-placeholder="prizeDescPh">
                    <div class="actions">
                        <button type="button" class="btn" id="prizeSaveBtn" onclick="savePrize()">Publish Prize</button>
                        <button type="button" class="btn btn-ghost" id="prizeCancelBtn" style="display:none;" onclick="resetPrizeForm()" data-i18n="cancelBtn">Cancel</button>
                    </div>
                    <div class="table-wrap" style="margin-top:14px;">
                        <table>
                            <thead><tr><th data-i18n="thPrize">Prize</th><th data-i18n="thDesc">Description</th><th data-i18n="thActions">Actions</th></tr></thead>
                            <tbody id="prizesBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3 data-i18n="ranksTitle">Ranked Prize Tiers (Shown on Public Board)</h3>
                <p class="hint" data-i18n="ranksHint">These appear as ranked prize slots (e.g., 1st Prize, 2nd Prize) on the public winner board.</p>
                <div class="grid" style="margin-bottom:10px;">
                    <div>
                        <label for="rankTitle" data-i18n="rankTitleLbl">Rank Title *</label>
                        <input type="text" id="rankTitle" placeholder="e.g., 1st Prize" data-i18n-placeholder="rankTitlePh">
                    </div>
                    <div>
                        <label for="rankItem" data-i18n="rankItemLbl">Prize Item / Value *</label>
                        <input type="text" id="rankItem" placeholder="e.g., Smartphone / 50,000 ETB" data-i18n-placeholder="rankItemPh">
                    </div>
                    <div style="display:flex; align-items:flex-end; gap:8px; padding-bottom:10px;">
                        <button type="button" class="btn" id="rankSaveBtn" onclick="saveRankedType()">Save Tier</button>
                        <button type="button" class="btn btn-ghost" id="rankCancelBtn" style="display:none;" onclick="resetRankForm()" data-i18n="cancelBtn">Cancel</button>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th data-i18n="thRankTitle">Rank Title</th>
                                <th data-i18n="thPrizeItem">Prize Item</th>
                                <th data-i18n="thWinnerTicket">Winner Ticket</th>
                                <th data-i18n="thWinnerName">Winner Name</th>
                                <th data-i18n="thActions">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="rankedTypesBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- DRAWS & WINNERS -->
        <section class="tab-panel" id="tab-draws">
            <p class="tab-guide" data-i18n-html="guideDrawsHtml">Only tickets marked <b>Booked</b> or <b>Sold</b> are eligible to win. All draws use cryptographically random selection.</p>
            <div class="card">
                <h3 data-i18n="rankedDrawTitle">Ranked Prize Draw</h3>
                <p class="hint" data-i18n="rankedDrawHint">Selects a random winner and automatically publishes them to the chosen tier on the public board.</p>
                <div class="grid" style="margin-bottom:0;">
                    <div>
                        <label for="drawPrizeSelect" data-i18n="drawPrizeLbl">Campaign Prize *</label>
                        <select id="drawPrizeSelect"></select>
                    </div>
                    <div>
                        <label for="drawRankSelect" data-i18n="drawRankLbl">Ranked Prize Tier *</label>
                        <select id="drawRankSelect"></select>
                    </div>
                </div>
                <button type="button" class="btn" style="width:100%; justify-content:center; padding:12px;" onclick="runRankedDraw()" data-i18n="rankedDrawBtn">Draw &amp; Publish to Board</button>
            </div>

            <div class="card">
                <h3 style="margin:0;">
                    <button type="button" class="collapsible-heading" id="quickDrawToggle" aria-expanded="false" aria-controls="quickDrawBody" onclick="toggleSection('quickDrawToggle', 'quickDrawBody')">
                        <span data-i18n="quickDrawTitle">Quick Lucky Draw</span>
                        <span class="collapse-arrow" aria-hidden="true">&#9654;</span>
                    </button>
                </h3>
                <div class="collapsible-body" id="quickDrawBody">
                    <p class="hint" data-i18n="quickDrawHint">Selects a cryptographically random ticket from all eligible booked/sold tickets in the active campaign.</p>
                    <button type="button" class="btn btn-green" style="width:100%; justify-content:center; padding:13px;" onclick="drawWinner()" data-i18n="quickDrawBtn">Run Quick Lucky Draw</button>
                    <div id="winnerBox" class="winner-box">
                        <strong style="color:#6ee7b7; display:block; margin-bottom:4px;" data-i18n="winnerSelected">Winning Ticket Selected</strong>
                        <span id="winnerText" style="font-size:15px; font-weight:700;"></span>
                    </div>
                </div>
            </div>

            <div class="card">
                <h3 data-i18n="winnersLogTitle">Winners Log (Admin View — Includes Phone Numbers)</h3>
                <p class="hint" data-i18n="winnersLogHint">Complete list of drawn winners. Phone numbers are visible only here and hidden from the public website.</p>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th data-i18n="thPrize">Prize</th>
                                <th data-i18n="thRank">Rank</th>
                                <th data-i18n="thTicketNum">Ticket #</th>
                                <th data-i18n="thWinnerName">Winner Name</th>
                                <th data-i18n="thPhone">Phone</th>
                                <th data-i18n="thDrawnAt">Drawn At</th>
                                <th data-i18n="thAction">Action</th>
                            </tr>
                        </thead>
                        <tbody id="winnersBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ACCOUNTS & LOGS -->
        <section class="tab-panel" id="tab-security">
            <p class="tab-guide" data-i18n="guideSecurity">Manage your password, add new administrator accounts, or expand System Audit &amp; Activity Logs below when needed.</p>
            <div class="grid">
                <div class="card">
                    <h3 data-i18n="passTitle">Change My Password</h3>
                    <p class="hint" data-i18n="passHint">Use at least 8 characters to keep your account secure.</p>
                    <label for="oldPass" data-i18n="oldPassLbl">Current Password</label>
                    <input type="password" id="oldPass" autocomplete="current-password">
                    <label for="newPass" data-i18n="newPassLbl">New Password (min. 8 characters)</label>
                    <input type="password" id="newPass" autocomplete="new-password">
                    <button type="button" class="btn" style="width:100%; justify-content:center;" onclick="changePassword()" data-i18n="updatePassBtn">Update Password</button>
                </div>

                <div class="card">
                    <h3 data-i18n="createAdminTitle">Create Admin Account</h3>
                    <p class="hint" data-i18n="createAdminHint">Add another trusted administrator or moderator account.</p>
                    <label for="newAdminUser" data-i18n="usernameLbl">Username *</label>
                    <input type="text" id="newAdminUser" placeholder="letters, numbers, _, ., -" data-i18n-placeholder="usernamePh">
                    <label for="newAdminName" data-i18n="fullNameLbl">Full Name *</label>
                    <input type="text" id="newAdminName" placeholder="Administrator full name" data-i18n-placeholder="fullNamePh">
                    <label for="newAdminRole" data-i18n="roleLbl">Role</label>
                    <select id="newAdminRole">
                        <option value="admin" data-i18n="roleAdmin">Admin</option>
                        <option value="moderator" data-i18n="roleModerator">Moderator</option>
                    </select>
                    <label for="newAdminPass" data-i18n="adminPassLbl">Password (min. 8 characters) *</label>
                    <input type="password" id="newAdminPass" autocomplete="new-password">
                    <button type="button" class="btn btn-green" style="width:100%; justify-content:center;" onclick="createAdmin()" data-i18n="createAdminBtn">Create Admin</button>
                </div>
            </div>

            <div class="card">
                <h3 data-i18n="adminsTitle">Administrator Accounts</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th data-i18n="thId">ID</th>
                                <th data-i18n="thUsername">Username</th>
                                <th data-i18n="thFullName">Full Name</th>
                                <th data-i18n="thRole">Role</th>
                                <th data-i18n="thCreated">Created</th>
                            </tr>
                        </thead>
                        <tbody id="adminsBody"></tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h3 style="margin:0;">
                    <button type="button" class="collapsible-heading" id="activityLogsToggle" aria-expanded="false" aria-controls="activityLogsBody" onclick="toggleActivityLogs()">
                        <span data-i18n="logsTitle">System Audit &amp; Activity Logs</span>
                        <span class="collapse-arrow" aria-hidden="true">&#9654;</span>
                    </button>
                </h3>
                <div class="table-wrap collapsible-body" id="activityLogsBody">
                    <table>
                        <thead>
                            <tr>
                                <th data-i18n="thActor">Actor</th>
                                <th data-i18n="thAction">Action</th>
                                <th data-i18n="thEntity">Entity</th>
                                <th data-i18n="thDetails">Details</th>
                                <th data-i18n="thTimestamp">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody id="logsBody">
                            <tr><td colspan="5" style="text-align:center; color:var(--muted);" data-i18n="loadingLogs">Loading logs...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <footer data-i18n-html="footerHtml">
            Developed by <strong>ABENMIRACLE</strong> (Full-Stack Software Developer) &copy; 2026 AMEXO
        </footer>
    </div>

    <!-- Payment Proof Modal -->
    <div class="modal-backdrop" id="proofModal" onclick="if(event.target === this) closeProofModal()">
        <div class="modal-box">
            <div class="modal-head">
                <h3 id="proofModalTitle" style="margin:0; color:var(--accent);">Payment Proof</h3>
                <div class="actions">
                    <a id="proofOpenLink" href="#" target="_blank" rel="noopener" class="btn btn-sm btn-blue" data-i18n="openNewTab">Open in New Tab</a>
                    <button type="button" class="btn btn-sm btn-red" onclick="closeProofModal()" data-i18n="closeBtn">Close</button>
                </div>
            </div>
            <img id="proofModalImg" src="" alt="Payment proof screenshot">
        </div>
    </div>

    <div class="toast" id="toast" role="status"></div>

    <script>
        let currentLang = 'en';
        try {
            if (localStorage.getItem('amexo-admin-lang') === 'am') currentLang = 'am';
        } catch (e) {}

        const i18n = {
            en: {
                langBtn: 'አማርኛ',
                panelTitle: 'AMEXO Admin Control Panel',
                panelSub: 'Think Digital. Manage Smarter.',
                signedInAs: 'Signed in as',
                refresh: 'Refresh',
                publicPortal: 'Public Portal',
                logout: 'Logout',
                statTotal: 'Total Tickets',
                statAvail: 'Available',
                statRes: 'Reserved',
                statSold: 'Booked / Sold',
                statWin: 'Winners',
                statPendingPay: 'Pending Payments',
                statPay: 'Verified Payments',
                loadingStatus: 'Loading current status...',
                tabPayments: 'Payments & Bookings',
                tabTickets: 'Tickets & Campaigns',
                tabPricing: 'Pricing & Prizes',
                tabDraws: 'Draws & Winners',
                tabSecurity: 'Accounts & Logs',
                payVerifyTitle: 'Payment Verification (CBE / Telebirr / Dashen)',
                payVerifyHint: 'Review uploaded payment screenshots here before approving or rejecting customer bookings.',
                step1Html: '<strong>Step 1 — View Proof</strong>Click <b>View Proof</b> to inspect the uploaded receipt screenshot.',
                step2Html: '<strong>Step 2 — Verify Deposit</strong>Confirm the exact amount arrived in your CBE, Telebirr, or Dashen account.',
                step3Html: '<strong>Step 3 — Decide</strong><b>Approve</b> marks tickets Booked. <b>Reject</b> releases tickets back to Available.',
                filterAll: 'All Statuses',
                filterPending: 'Pending Only',
                filterVerified: 'Verified Only',
                filterDeclined: 'Declined Only',
                searchPayPlaceholder: 'Search customer, ref, txn...',
                thId: 'ID',
                thRef: 'Ref',
                thRefCode: 'Ref Code',
                thCustomer: 'Customer',
                thPhone: 'Phone',
                thTickets: 'Tickets',
                thTicketNum: 'Ticket #',
                thProvider: 'Provider',
                thProviderTxn: 'Provider / Txn',
                thTxn: 'Txn ID',
                thAmount: 'Amount (ETB)',
                thAmountShort: 'Amount',
                thProof: 'Proof',
                thStatus: 'Status',
                thAction: 'Action',
                thActions: 'Actions',
                thDate: 'Date',
                thCreated: 'Created',
                thCode: 'Code',
                thTitleEn: 'English Title',
                thTitleAm: 'Amharic Title',
                thPriceEtb: 'Price (ETB)',
                thCategory: 'Category',
                thPrize: 'Prize',
                thDesc: 'Description',
                thRankTitle: 'Rank Title',
                thPrizeItem: 'Prize Item',
                thWinnerTicket: 'Winner Ticket',
                thWinnerName: 'Winner Name',
                thRank: 'Rank',
                thDrawnAt: 'Drawn At',
                thUsername: 'Username',
                thFullName: 'Full Name',
                thRole: 'Role',
                thActor: 'Actor',
                thEntity: 'Entity',
                thDetails: 'Details',
                thTimestamp: 'Timestamp',
                loadingPayments: 'Loading payments...',
                loadingBookings: 'Loading bookings...',
                loadingLogs: 'Loading logs...',
                bookingsTitle: 'All Booking Requests',
                bookingsHint: 'Full history of online customer bookings and direct admin assignments (read-only).',
                guideTickets: 'Use these tools to manage ticket numbers (1–3000), assign tickets by phone, or edit lottery campaigns.',
                advancedTicketsTitle: 'Advanced Ticket Tools (Generate / Manual Status)',
                genTitle: 'Generate Ticket Range (1–3000)',
                genHint: 'Creates missing ticket rows in the active campaign without overwriting existing statuses.',
                startNum: 'Start Number',
                endNum: 'End Number',
                genBtn: 'Generate Tickets',
                assignTitle: 'Direct Phone Assignment',
                assignHint: 'Assign available tickets directly to a customer and mark them booked.',
                assignNameLbl: 'Customer Name (Optional)',
                assignNamePh: 'e.g., Dawit Kebede',
                assignPhoneLbl: 'Phone Number *',
                assignTicketsLbl: 'Tickets (e.g. 50, 1-10, or 1-5, 20)',
                assignTicketsPh: '1-5 or 4, 8, 20',
                assignBtn: 'Assign & Approve Tickets',
                singleTicketTitle: 'Update Single Ticket Status',
                singleTicketHint: 'Manually adjust availability for a specific ticket number in the active campaign.',
                ticketNumLbl: 'Ticket Number (1–3000)',
                ticketNumPh: 'e.g., 101',
                newStatusLbl: 'New Status',
                updateTicketBtn: 'Update Ticket Status',
                campaignsTitle: 'Lottery Campaigns',
                campaignsHint: 'Create a new campaign or click Edit to update titles, ticket price, or status. Only Active campaigns accept public bookings.',
                campCodeLbl: 'Campaign Code *',
                campTitleEnLbl: 'Title (English) *',
                campTitleEnPh: 'Campaign English title',
                campTitleAmLbl: 'Title (Amharic)',
                campTitleAmPh: 'Campaign Amharic title',
                campPriceLbl: 'Default Ticket Price (ETB) *',
                saveCampaign: 'Save Campaign',
                updateCampaign: 'Update Campaign',
                cancelBtn: 'Cancel',
                guidePricing: 'Configure ticket prices, featured prizes (shown at the top of the public page), and ranked prize tiers (1st, 2nd, 3rd winner board).',
                priceTitle: 'Ticket Pricing Rules (ETB)',
                priceHint: 'Customers must pay the exact total amount calculated from these prices.',
                priceTypeLbl: 'Lottery Type / Category *',
                priceAmountLbl: 'Price per Ticket (ETB) *',
                priceAmountPh: 'e.g., 100',
                savePriceBtn: 'Save Price Rule',
                prizesTitle: 'Featured Campaign Prizes',
                prizesHint: 'Highlights shown in the Featured Prizes section on the public website.',
                prizeNameLbl: 'Prize Name *',
                prizeDescLbl: 'Description',
                prizeDescPh: 'Grand Campaign Prize',
                publishPrize: 'Publish Prize',
                updatePrize: 'Update Prize',
                ranksTitle: 'Ranked Prize Tiers (Shown on Public Board)',
                ranksHint: 'These appear as ranked prize slots (e.g., 1st Prize, 2nd Prize) on the public winner board.',
                rankTitleLbl: 'Rank Title *',
                rankTitlePh: 'e.g., 1st Prize',
                rankItemLbl: 'Prize Item / Value *',
                rankItemPh: 'e.g., Smartphone / 50,000 ETB',
                saveTier: 'Save Tier',
                updateTier: 'Update Tier',
                guideDrawsHtml: 'Only tickets marked <b>Booked</b> or <b>Sold</b> are eligible to win. All draws use cryptographically random selection.',
                quickDrawTitle: 'Quick Lucky Draw',
                quickDrawHint: 'Selects a cryptographically random ticket from all eligible booked/sold tickets in the active campaign.',
                quickDrawBtn: 'Run Quick Lucky Draw',
                winnerSelected: 'Winning Ticket Selected',
                rankedDrawTitle: 'Ranked Prize Draw',
                rankedDrawHint: 'Selects a random winner and automatically publishes them to the chosen tier on the public board.',
                drawPrizeLbl: 'Campaign Prize *',
                drawRankLbl: 'Ranked Prize Tier *',
                rankedDrawBtn: 'Draw & Publish to Board',
                winnersLogTitle: 'Winners Log (Admin View — Includes Phone Numbers)',
                winnersLogHint: 'Complete list of drawn winners. Phone numbers are visible only here and hidden from the public website.',
                guideSecurity: 'Manage your password, add new administrator accounts, or expand System Audit & Activity Logs below when needed.',
                passTitle: 'Change My Password',
                passHint: 'Use at least 8 characters to keep your account secure.',
                oldPassLbl: 'Current Password',
                newPassLbl: 'New Password (min. 8 characters)',
                updatePassBtn: 'Update Password',
                createAdminTitle: 'Create Admin Account',
                createAdminHint: 'Add another trusted administrator or moderator account.',
                usernameLbl: 'Username *',
                usernamePh: 'letters, numbers, _, ., -',
                fullNameLbl: 'Full Name *',
                fullNamePh: 'Administrator full name',
                roleLbl: 'Role',
                roleAdmin: 'Admin',
                roleModerator: 'Moderator',
                adminPassLbl: 'Password (min. 8 characters) *',
                createAdminBtn: 'Create Admin',
                adminsTitle: 'Administrator Accounts',
                logsTitle: 'System Audit & Activity Logs',
                footerHtml: 'Developed by <strong>ABENMIRACLE</strong> (Full-Stack Software Developer) &copy; 2026 AMEXO',
                openNewTab: 'Open in New Tab',
                closeBtn: 'Close',
                proofTitlePrefix: 'Payment Proof',
                viewProof: 'View Proof',
                approve: 'Approve',
                reject: 'Reject',
                processed: 'Processed',
                none: 'None',
                notProvided: 'Not provided',
                notDrawn: 'Not drawn',
                edit: 'Edit',
                remove: 'Remove',
                noPayments: 'No matching payments found.',
                noBookings: 'No bookings recorded yet.',
                noCampaigns: 'No campaigns found.',
                noPrices: 'No pricing rules found.',
                noPrizes: 'No prizes published yet.',
                publishPrizeFirst: 'Publish a prize first',
                noRanks: 'No ranked tiers configured yet.',
                addRankFirst: 'Add a ranked tier first',
                noWinners: 'No winners drawn yet.',
                noAdmins: 'No accounts found.',
                noLogs: 'No activity logs recorded yet.',
                stAvailable: 'Available',
                stReserved: 'Reserved',
                stBooked: 'Booked',
                stSold: 'Sold',
                stWinner: 'Winner',
                stActive: 'Active',
                stDraft: 'Draft',
                stClosed: 'Closed',
                stDrawn: 'Drawn',
                stPending: 'Pending',
                stVerified: 'Verified',
                stApproved: 'Approved',
                stDeclined: 'Declined',
                stRejected: 'Rejected',
                stSuperadmin: 'Super Admin',
                confirmApprove: 'Confirm you want to APPROVE this booking? Make sure you verified the actual bank/Telebirr receipt first.',
                confirmReject: 'Confirm you want to REJECT this booking? Its reserved tickets will be released back to Available.',
                confirmDeletePrice: 'Remove price rule for',
                confirmDeletePrize: 'Remove prize',
                confirmDeleteRank: 'Remove ranked tier',
                confirmQuickDraw: 'Run a quick lucky draw from all eligible booked/sold tickets?',
                confirmRankedDraw: 'Draw winner for',
                confirmDeleteWinner: 'Remove this winner entry?',
                selectRankFirst: 'Select a ranked prize tier first.',
                invalidAssign: 'Enter a valid phone number and tickets between 1 and 3000.',
                loadFailed: 'Failed to load dashboard data.',
                updateFailed: 'Booking update failed.',
                winnerToast: 'Winner selected!',
                drawFailed: 'Lucky draw failed.',
                done: 'Done.',
                bannerAction: (n) => `<span><strong>Action needed:</strong> ${n} payment(s) waiting for review in <strong>Payments &amp; Bookings</strong>. Verify each deposit before approving.</span>`,
                bannerClear: '<span><strong>All caught up:</strong> No payments are waiting for review right now. Use the tabs below to manage tickets, prizes, or draws.</span>'
            },
            am: {
                langBtn: 'English',
                panelTitle: 'AMEXO የአስተዳዳሪ መቆጣጠሪያ ገጽ',
                panelSub: 'ዲጂታል ያስቡ። በብልሃት ያስተዳድሩ።',
                signedInAs: 'የገቡት እንደ',
                refresh: 'አድስ',
                publicPortal: 'የደንበኛ ገጽ',
                logout: 'ውጣ',
                statTotal: 'ጠቅላላ ቲኬቶች',
                statAvail: 'ያሉ',
                statRes: 'የተያዙ',
                statSold: 'የተመዘገቡ / የተሸጡ',
                statWin: 'አሸናፊዎች',
                statPendingPay: 'በመጠባበቅ ላይ ያሉ ክፍያዎች',
                statPay: 'የተረጋገጡ ክፍያዎች',
                loadingStatus: 'ወቅታዊ ሁኔታ በመጫን ላይ...',
                tabPayments: 'ክፍያዎችና ቦታ ማስያዣዎች',
                tabTickets: 'ቲኬቶችና ዘመቻዎች',
                tabPricing: 'ዋጋዎችና ሽልማቶች',
                tabDraws: 'ዕጣዎችና አሸናፊዎች',
                tabSecurity: 'መለያዎችና መዝገቦች',
                payVerifyTitle: 'የክፍያ ማረጋገጫ (ሲቢኢ / ቴሌብር / ዳሽን)',
                payVerifyHint: 'የደንበኛ ቦታ ማስያዣዎችን ከማጽደቅ ወይም ውድቅ ከማድረግ በፊት የተላኩትን የክፍያ ማስረጃ ስክሪንሾቶች እዚህ ይገምግሙ።',
                step1Html: '<strong>ደረጃ 1 — ማስረጃ ይመልከቱ</strong>የተላከውን የደረሰኝ ስክሪንሾት ለማየት <b>ማስረጃ ይመልከቱ</b> የሚለውን ይጫኑ።',
                step2Html: '<strong>ደረጃ 2 — ገቢውን ያረጋግጡ</strong>ትክክለኛው መጠን ወደ ሲቢኢ፣ ቴሌብር ወይም ዳሽን ሂሳብዎ መግባቱን ያረጋግጡ።',
                step3Html: '<strong>ደረጃ 3 — ይወስኑ</strong><b>አጽድቅ</b> ቲኬቶቹን የተመዘገቡ ያደርጋል። <b>ውድቅ አድርግ</b> ቲኬቶቹን መልሶ ክፍት ያደርጋል።',
                filterAll: 'ሁሉም ሁኔታዎች',
                filterPending: 'በመጠባበቅ ላይ ያሉ ብቻ',
                filterVerified: 'የተረጋገጡ ብቻ',
                filterDeclined: 'ውድቅ የተደረጉ ብቻ',
                searchPayPlaceholder: 'ደንበኛ፣ ማጣቀሻ ወይም የግብይት ቁጥር ፈልግ...',
                thId: 'መለያ',
                thRef: 'ማጣቀሻ',
                thRefCode: 'የማጣቀሻ ኮድ',
                thCustomer: 'ደንበኛ',
                thPhone: 'ስልክ',
                thTickets: 'ቲኬቶች',
                thTicketNum: 'ቲኬት #',
                thProvider: 'አቅራቢ',
                thProviderTxn: 'ባንክ / የግብይት ቁጥር',
                thTxn: 'የግብይት ቁጥር',
                thAmount: 'መጠን (ብር)',
                thAmountShort: 'መጠን',
                thProof: 'ማስረጃ',
                thStatus: 'ሁኔታ',
                thAction: 'እርምጃ',
                thActions: 'ተግባራት',
                thDate: 'ቀን',
                thCreated: 'የተፈጠረበት',
                thCode: 'ኮድ',
                thTitleEn: 'የእንግሊዝኛ ርዕስ',
                thTitleAm: 'የአማርኛ ርዕስ',
                thPriceEtb: 'ዋጋ (ብር)',
                thCategory: 'ምድብ',
                thPrize: 'ሽልማት',
                thDesc: 'መግለጫ',
                thRankTitle: 'የደረጃ ስም',
                thPrizeItem: 'የሽልማት ዕቃ',
                thWinnerTicket: 'አሸናፊ ቲኬት',
                thWinnerName: 'የአሸናፊ ስም',
                thRank: 'ደረጃ',
                thDrawnAt: 'ዕጣ የወጣበት',
                thUsername: 'የተጠቃሚ ስም',
                thFullName: 'ሙሉ ስም',
                thRole: 'ሚና',
                thActor: 'ፈጻሚ',
                thEntity: 'አካል',
                thDetails: 'ዝርዝር',
                thTimestamp: 'ጊዜ',
                loadingPayments: 'ክፍያዎች በመጫን ላይ...',
                loadingBookings: 'ቦታ ማስያዣዎች በመጫን ላይ...',
                loadingLogs: 'መዝገቦች በመጫን ላይ...',
                bookingsTitle: 'ሁሉም የቦታ ማስያዣ ጥያቄዎች',
                bookingsHint: 'የኦንላይን ደንበኛ ቦታ ማስያዣዎችና የአስተዳዳሪ ቀጥተኛ ምደባዎች ሙሉ ታሪክ (ለማንበብ ብቻ)።',
                guideTickets: 'የቲኬት ቁጥሮችን (1–3000) ለማስተዳደር፣ ቲኬቶችን በስልክ ለመመደብ ወይም የሎተሪ ዘመቻዎችን ለማርም እነዚህን ይጠቀሙ።',
                advancedTicketsTitle: 'የላቁ የቲኬት መሣሪያዎች (ማመንጨት / ሁኔታ መቀየር)',
                genTitle: 'የቲኬት ክልል ፍጠር (1–3000)',
                genHint: 'ያሉትን ሁኔታዎች ሳይቀይር በንቁ ዘመቻ ውስጥ የጎደሉ የቲኬት ረድፎችን ይፈጥራል።',
                startNum: 'መነሻ ቁጥር',
                endNum: 'መጨረሻ ቁጥር',
                genBtn: 'ቲኬቶችን ፍጠር',
                assignTitle: 'በስልክ ቀጥተኛ ምደባ',
                assignHint: 'ያሉ ቲኬቶችን በቀጥታ ለደንበኛ በመመደብ እንደተመዘገቡ ምልክት ያድርጉ።',
                assignNameLbl: 'የደንበኛ ስም (አማራጭ)',
                assignNamePh: 'ለምሳሌ፦ ዳዊት ከበደ',
                assignPhoneLbl: 'ስልክ ቁጥር *',
                assignTicketsLbl: 'ቲኬቶች (ለምሳሌ፦ 50፣ 1-10 ወይም 1-5፣ 20)',
                assignTicketsPh: '1-5 ወይም 4, 8, 20',
                assignBtn: 'ቲኬቶችን መድብና አጽድቅ',
                singleTicketTitle: 'የአንድ ቲኬት ሁኔታ አዘምን',
                singleTicketHint: 'በንቁ ዘመቻ ውስጥ ለአንድ የተወሰነ ቲኬት ቁጥር ሁኔታውን በእጅ ያስተካክሉ።',
                ticketNumLbl: 'የቲኬት ቁጥር (1–3000)',
                ticketNumPh: 'ለምሳሌ፦ 101',
                newStatusLbl: 'አዲስ ሁኔታ',
                updateTicketBtn: 'የቲኬት ሁኔታ አዘምን',
                campaignsTitle: 'የሎተሪ ዘመቻዎች',
                campaignsHint: 'አዲስ ዘመቻ ይፍጠሩ ወይም ርዕስ፣ የቲኬት ዋጋ ወይም ሁኔታ ለማዘመን አርም ይጫኑ። ንቁ ዘመቻዎች ብቻ ቦታ ማስያዝ ይቀበላሉ።',
                campCodeLbl: 'የዘመቻ ኮድ *',
                campTitleEnLbl: 'ርዕስ (እንግሊዝኛ) *',
                campTitleEnPh: 'የዘመቻው የእንግሊዝኛ ርዕስ',
                campTitleAmLbl: 'ርዕስ (አማርኛ)',
                campTitleAmPh: 'የዘመቻው የአማርኛ ርዕስ',
                campPriceLbl: 'መደበኛ የቲኬት ዋጋ (ብር) *',
                saveCampaign: 'ዘመቻ አስቀምጥ',
                updateCampaign: 'ዘመቻ አዘምን',
                cancelBtn: 'ሰርዝ',
                guidePricing: 'የቲኬት ዋጋዎችን፣ ተመራጭ ሽልማቶችን (በሕዝብ ገጽ አናት ላይ የሚታዩ) እና የደረጃ ሽልማቶችን (1ኛ፣ 2ኛ፣ 3ኛ አሸናፊ ሰሌዳ) ያዋቅሩ።',
                priceTitle: 'የቲኬት ዋጋ ደንቦች (ብር)',
                priceHint: 'ደንበኞች በእነዚህ ዋጋዎች የተሰላውን ትክክለኛ ጠቅላላ መጠን መክፈል አለባቸው።',
                priceTypeLbl: 'የሎተሪ ዓይነት / ምድብ *',
                priceAmountLbl: 'የአንድ ቲኬት ዋጋ (ብር) *',
                priceAmountPh: 'ለምሳሌ፦ 100',
                savePriceBtn: 'የዋጋ ደንብ አስቀምጥ',
                prizesTitle: 'ተመራጭ የዘመቻ ሽልማቶች',
                prizesHint: 'በደንበኛው ድረ-ገጽ ተመራጭ ሽልማቶች ክፍል ውስጥ የሚታዩ ሽልማቶች።',
                prizeNameLbl: 'የሽልማት ስም *',
                prizeDescLbl: 'መግለጫ',
                prizeDescPh: 'ታላቅ የዘመቻ ሽልማት',
                publishPrize: 'ሽልማት አትም',
                updatePrize: 'ሽልማት አዘምን',
                ranksTitle: 'የደረጃ ሽልማቶች (በሕዝብ ሰሌዳ ላይ የሚታዩ)',
                ranksHint: 'እነዚህ በሕዝብ አሸናፊዎች ሰሌዳ ላይ እንደ ደረጃ ቦታዎች (ለምሳሌ፦ 1ኛ ሽልማት፣ 2ኛ ሽልማት) ይታያሉ።',
                rankTitleLbl: 'የደረጃ ስም *',
                rankTitlePh: 'ለምሳሌ፦ 1ኛ ሽልማት',
                rankItemLbl: 'የሽልማት ዕቃ / ዋጋ *',
                rankItemPh: 'ለምሳሌ፦ ስማርትፎን / 50,000 ብር',
                saveTier: 'ደረጃ አስቀምጥ',
                updateTier: 'ደረጃ አዘምን',
                guideDrawsHtml: '<b>የተመዘገበ</b> ወይም <b>የተሸጠ</b> የሚል ምልክት ያላቸው ቲኬቶች ብቻ ለዕጣ ብቁ ናቸው። ሁሉም ዕጣዎች በአስተማማኝ የዘፈቀደ ምርጫ ይካሄዳሉ።',
                quickDrawTitle: 'ፈጣን የዕድል ዕጣ',
                quickDrawHint: 'በንቁ ዘመቻ ውስጥ ካሉ ብቁ የተመዘገቡ/የተሸጡ ቲኬቶች አንዱን በዘፈቀደ ይመርጣል።',
                quickDrawBtn: 'ፈጣን የዕድል ዕጣ አውጣ',
                winnerSelected: 'አሸናፊ ቲኬት ተመርጧል',
                rankedDrawTitle: 'የደረጃ ሽልማት ዕጣ',
                rankedDrawHint: 'አሸናፊን በዘፈቀደ መርጦ በሕዝብ ሰሌዳ ላይ በተመረጠው ደረጃ ላይ በራስ-ሰር ያሳያል።',
                drawPrizeLbl: 'የዘመቻ ሽልማት *',
                drawRankLbl: 'የደረጃ ሽልማት *',
                rankedDrawBtn: 'ዕጣ አውጣና በሰሌዳ ላይ አሳይ',
                winnersLogTitle: 'የአሸናፊዎች መዝገብ (የአስተዳዳሪ እይታ — ስልክ ቁጥሮችን ያካትታል)',
                winnersLogHint: 'የወጡ አሸናፊዎች ሙሉ ዝርዝር። ስልክ ቁጥሮች እዚህ ብቻ የሚታዩ ሲሆን ከሕዝብ ገጽ ተደብቀዋል።',
                guideSecurity: 'የይለፍ ቃልዎን ያስተዳድሩ፣ አዲስ የአስተዳዳሪ መለያዎችን ይጨምሩ ወይም አስፈላጊ ሲሆን የስርዓት ኦዲትና የእንቅስቃሴ መዝገቦችን ከታች ይክፈቱ።',
                passTitle: 'የይለፍ ቃሌን ቀይር',
                passHint: 'መለያዎን ለመጠበቅ ቢያንስ 8 ቁምፊዎችን ይጠቀሙ።',
                oldPassLbl: 'የአሁኑ የይለፍ ቃል',
                newPassLbl: 'አዲስ የይለፍ ቃል (ቢያንስ 8 ቁምፊዎች)',
                updatePassBtn: 'የይለፍ ቃል አዘምን',
                createAdminTitle: 'የአስተዳዳሪ መለያ ፍጠር',
                createAdminHint: 'ሌላ የታመነ የአስተዳዳሪ ወይም አወያይ መለያ ይጨምሩ።',
                usernameLbl: 'የተጠቃሚ ስም *',
                usernamePh: 'ፊደላት፣ ቁጥሮች፣ _, ., -',
                fullNameLbl: 'ሙሉ ስም *',
                fullNamePh: 'የአስተዳዳሪ ሙሉ ስም',
                roleLbl: 'ሚና',
                roleAdmin: 'አስተዳዳሪ',
                roleModerator: 'አወያይ',
                adminPassLbl: 'የይለፍ ቃል (ቢያንስ 8 ቁምፊዎች) *',
                createAdminBtn: 'አስተዳዳሪ ፍጠር',
                adminsTitle: 'የአስተዳዳሪ መለያዎች',
                logsTitle: 'የስርዓት ኦዲትና የእንቅስቃሴ መዝገቦች',
                footerHtml: 'በ<strong>ABENMIRACLE</strong> (ፉል-ስታክ ሶፍትዌር አበልጻጊ) የተሰራ &copy; 2026 AMEXO',
                openNewTab: 'በአዲስ ትር ክፈት',
                closeBtn: 'ዝጋ',
                proofTitlePrefix: 'የክፍያ ማስረጃ',
                viewProof: 'ማስረጃ ይመልከቱ',
                approve: 'አጽድቅ',
                reject: 'ውድቅ አድርግ',
                processed: 'ተጠናቋል',
                none: 'የለም',
                notProvided: 'አልተሰጠም',
                notDrawn: 'ገና አልወጣም',
                edit: 'አርም',
                remove: 'አስወግድ',
                noPayments: 'ምንም ተዛማጅ ክፍያዎች አልተገኙም።',
                noBookings: 'ምንም ቦታ ማስያዣዎች ገና አልተመዘገቡም።',
                noCampaigns: 'ምንም ዘመቻዎች አልተገኙም።',
                noPrices: 'ምንም የዋጋ ደንቦች አልተገኙም።',
                noPrizes: 'ምንም ሽልማቶች ገና አልታተሙም።',
                publishPrizeFirst: 'መጀመሪያ ሽልማት ያትሙ',
                noRanks: 'ምንም የደረጃ ሽልማቶች ገና አልተዋቀሩም።',
                addRankFirst: 'መጀመሪያ የደረጃ ሽልማት ይጨምሩ',
                noWinners: 'ምንም አሸናፊዎች ገና አልወጡም።',
                noAdmins: 'ምንም መለያዎች አልተገኙም።',
                noLogs: 'ምንም የእንቅስቃሴ መዝገቦች ገና አልተመዘገቡም።',
                stAvailable: 'ያለ',
                stReserved: 'የተያዘ',
                stBooked: 'የተመዘገበ',
                stSold: 'የተሸጠ',
                stWinner: 'አሸናፊ',
                stActive: 'ንቁ',
                stDraft: 'ረቂቅ',
                stClosed: 'የተዘጋ',
                stDrawn: 'ዕጣ የወጣለት',
                stPending: 'በመጠባበቅ ላይ',
                stVerified: 'የተረጋገጠ',
                stApproved: 'የጸደቀ',
                stDeclined: 'ውድቅ የተደረገ',
                stRejected: 'ውድቅ የተደረገ',
                stSuperadmin: 'ዋና አስተዳዳሪ',
                confirmApprove: 'ይህን ቦታ ማስያዣ ለማጽደቅ ይፈልጋሉ? እባክዎ መጀመሪያ ገንዘቡ ወደ ባንክ/ቴሌብር ሂሳብዎ መግባቱን ያረጋግጡ።',
                confirmReject: 'ይህን ቦታ ማስያዣ ውድቅ ማድረግ ይፈልጋሉ? የተያዙት ቲኬቶች መልሰው ክፍት ይሆናሉ።',
                confirmDeletePrice: 'የዋጋ ደንቡን ያስወግዱ፦',
                confirmDeletePrize: 'ሽልማቱን ያስወግዱ፦',
                confirmDeleteRank: 'የደረጃ ሽልማቱን ያስወግዱ፦',
                confirmQuickDraw: 'ከሁሉም ብቁ የተመዘገቡ/የተሸጡ ቲኬቶች ፈጣን የዕድል ዕጣ ይውጣ?',
                confirmRankedDraw: 'አሸናፊ ይምረጡ ለ፦',
                confirmDeleteWinner: 'ይህን የአሸናፊ መዝገብ ያስወግዱ?',
                selectRankFirst: 'እባክዎ መጀመሪያ የደረጃ ሽልማት ይምረጡ።',
                invalidAssign: 'እባክዎ ትክክለኛ ስልክ ቁጥርና ከ1 እስከ 3000 ያሉ ቲኬቶችን ያስገቡ።',
                loadFailed: 'የዳሽቦርድ መረጃ መጫን አልተቻለም።',
                updateFailed: 'የቦታ ማስያዣ ማዘመን አልተቻለም።',
                winnerToast: 'አሸናፊ ተመርጧል!',
                drawFailed: 'ዕጣ ማውጣት አልተቻለም።',
                done: 'ተጠናቋል።',
                bannerAction: (n) => `<span><strong>እርምጃ ያስፈልጋል፦</strong> በ<strong>ክፍያዎችና ቦታ ማስያዣዎች</strong> ውስጥ ${n} ክፍያ(ዎች) ግምገማ ይጠብቃሉ። ከማጽደቅዎ በፊት እያንዳንዱን ገቢ ያረጋግጡ።</span>`,
                bannerClear: '<span><strong>ሁሉም ተጠናቋል፦</strong> በአሁኑ ጊዜ ግምገማ የሚጠብቁ ክፍያዎች የሉም። ቲኬቶችን፣ ሽልማቶችን ወይም ዕጣዎችን ለማስተዳደር ከታች ያሉትን ትሮች ይጠቀሙ።</span>'
            }
        };

        function tr(key) {
            return (i18n[currentLang] && i18n[currentLang][key] !== undefined)
                ? i18n[currentLang][key]
                : (i18n.en[key] !== undefined ? i18n.en[key] : key);
        }

        function translateStatus(s) {
            const keyMap = {
                available: 'stAvailable', reserved: 'stReserved', booked: 'stBooked',
                sold: 'stSold', winner: 'stWinner', active: 'stActive',
                draft: 'stDraft', closed: 'stClosed', drawn: 'stDrawn',
                pending: 'stPending', verified: 'stVerified', approved: 'stApproved',
                declined: 'stDeclined', rejected: 'stRejected',
                admin: 'roleAdmin', moderator: 'roleModerator', superadmin: 'stSuperadmin'
            };
            const key = keyMap[String(s || '').toLowerCase()];
            return key ? tr(key) : (s || 'unknown');
        }

        function updateDynamicButtons() {
            const campBtn = document.getElementById('campSaveBtn');
            if (campBtn) campBtn.textContent = editingCampaignId ? tr('updateCampaign') : tr('saveCampaign');
            const prizeBtn = document.getElementById('prizeSaveBtn');
            if (prizeBtn) prizeBtn.textContent = editingPrizeId ? tr('updatePrize') : tr('publishPrize');
            const rankBtn = document.getElementById('rankSaveBtn');
            if (rankBtn) rankBtn.textContent = editingRankId ? tr('updateTier') : tr('saveTier');
        }

        let lastPendingCount = 0;
        let lastLogsData = [];

        function updateStatusBanner(pendingCount) {
            lastPendingCount = Number(pendingCount) || 0;
            const badge = document.getElementById('pendingTabBadge');
            if (badge) {
                badge.textContent = lastPendingCount;
                badge.style.display = lastPendingCount > 0 ? 'inline-block' : 'none';
            }
            const banner = document.getElementById('statusBanner');
            if (banner) {
                if (lastPendingCount > 0) {
                    banner.className = 'status-banner needs-action';
                    banner.innerHTML = tr('bannerAction')(lastPendingCount);
                } else {
                    banner.className = 'status-banner all-clear';
                    banner.innerHTML = tr('bannerClear');
                }
            }
        }

        function applyLanguage() {
            document.documentElement.lang = currentLang;
            const toggle = document.getElementById('langToggle');
            if (toggle) toggle.textContent = tr('langBtn');
            document.querySelectorAll('[data-i18n]').forEach(el => {
                const key = el.getAttribute('data-i18n');
                if (i18n[currentLang][key] !== undefined) el.textContent = i18n[currentLang][key];
            });
            document.querySelectorAll('[data-i18n-html]').forEach(el => {
                const key = el.getAttribute('data-i18n-html');
                if (i18n[currentLang][key] !== undefined) el.innerHTML = i18n[currentLang][key];
            });
            document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
                const key = el.getAttribute('data-i18n-placeholder');
                if (i18n[currentLang][key] !== undefined) el.placeholder = i18n[currentLang][key];
            });
            updateDynamicButtons();
            updateStatusBanner(lastPendingCount);
            renderPayments();
            renderBookings();
            renderCampaigns();
            renderPrices();
            renderPrizes();
            renderRankedTypes();
            renderWinners();
            renderAdmins();
            renderLogs(lastLogsData);
        }

        function toggleLanguage() {
            currentLang = currentLang === 'en' ? 'am' : 'en';
            try { localStorage.setItem('amexo-admin-lang', currentLang); } catch (e) {}
            applyLanguage();
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content') || '';
        let stateData = { bookings: [], prizes: [], rankedTypes: [], winners: [], lotteries: [], admins: [] };
        let paymentsData = [];
        let priceRows = [];
        let editingCampaignId = null;
        let editingPrizeId = null;
        let editingRankId = null;

        function escapeHtml(v) {
            return String(v ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[c]));
        }

        function showToast(msg, isError = false) {
            const el = document.getElementById('toast');
            el.textContent = msg;
            el.className = 'toast ' + (isError ? 'err' : 'ok');
            el.style.display = 'block';
            clearTimeout(showToast._timer);
            showToast._timer = setTimeout(() => { el.style.display = 'none'; }, 4000);
        }

        async function apiFetch(url, options = {}) {
            const opts = { ...options };
            if ((opts.method || 'GET').toUpperCase() === 'POST') {
                opts.headers = {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    ...(opts.headers || {})
                };
            }
            const res = await fetch(url, opts);
            if (res.status === 401) {
                window.location.href = 'admin.html';
                throw new Error('Session expired.');
            }
            const data = await res.json();
            return { ok: res.ok, data };
        }

        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
                btn.classList.add('active');
                document.getElementById('tab-' + btn.dataset.tab).classList.add('active');
            });
        });

        async function loadAllData() {
            try {
                const [statR, payR, logR, stateR, priceR] = await Promise.all([
                    apiFetch('api.php?action=get_stats'),
                    apiFetch('api.php?action=get_payments'),
                    apiFetch('api.php?action=get_logs'),
                    apiFetch('api.php?action=get_state'),
                    apiFetch('api.php?action=get_prices')
                ]);

                if (statR.data.status === 'success') {
                    const s = statR.data.stats;
                    document.getElementById('statTotal').textContent = s.total;
                    document.getElementById('statAvail').textContent = s.available;
                    document.getElementById('statRes').textContent = s.reserved;
                    document.getElementById('statSold').textContent = s.sold;
                    document.getElementById('statWin').textContent = s.winners;
                    document.getElementById('statPendingPay').textContent = s.pending_payments;
                    document.getElementById('statPay').textContent = s.payments;

                    updateStatusBanner(s.pending_payments);
                }

                paymentsData = payR.data.status === 'success' ? (payR.data.data || []) : [];
                renderPayments();

                if (stateR.data.status === 'success') {
                    stateData = stateR.data;
                    renderBookings();
                    renderCampaigns();
                    renderPrizes();
                    renderRankedTypes();
                    renderWinners();
                    renderAdmins();
                }

                priceRows = priceR.data.success ? (priceR.data.raw_rows || []) : [];
                renderPrices();

                lastLogsData = logR.data.status === 'success' ? (logR.data.data || []) : [];
                renderLogs(lastLogsData);
            } catch (err) {
                if (err.message !== 'Session expired.') {
                    showToast(tr('loadFailed'), true);
                }
            }
        }

        function badgeHtml(status) {
            const s = String(status || '').toLowerCase();
            return `<span class="badge badge-${escapeHtml(s)}">${escapeHtml(translateStatus(s))}</span>`;
        }

        function renderPayments() {
            const filter = document.getElementById('paymentFilter').value;
            const search = document.getElementById('paymentSearch').value.trim().toLowerCase();
            const tbody = document.getElementById('paymentsBody');

            const filtered = paymentsData.filter(p => {
                if (filter !== 'all' && String(p.status).toLowerCase() !== filter) return false;
                if (!search) return true;
                const hay = [p.ref_code, p.customer_name, p.phone_number, p.transaction_id, p.bank_provider, p.ticket_number].join(' ').toLowerCase();
                return hay.includes(search);
            });

            if (!filtered.length) {
                tbody.innerHTML = `<tr><td colspan="12" style="text-align:center; color:var(--muted);">${escapeHtml(tr('noPayments'))}</td></tr>`;
                return;
            }

            tbody.innerHTML = filtered.map(p => {
                const pid = Number(p.payment_id);
                const bid = Number(p.booking_id);
                const proof = Number(p.proof_available) === 1
                    ? `<button type="button" class="btn btn-sm btn-blue" onclick="openProofModal(${pid})">${escapeHtml(tr('viewProof'))}</button>`
                    : `<span style="color:var(--muted);">${escapeHtml(tr('none'))}</span>`;
                const actions = String(p.status).toLowerCase() === 'pending'
                    ? `<div class="actions">
                         <button type="button" class="btn btn-sm btn-green" onclick="updateBookingStatus(${bid}, 'approved')">${escapeHtml(tr('approve'))}</button>
                         <button type="button" class="btn btn-sm btn-red" onclick="updateBookingStatus(${bid}, 'rejected')">${escapeHtml(tr('reject'))}</button>
                       </div>`
                    : `<span style="color:var(--muted); font-size:12px;">${escapeHtml(tr('processed'))}</span>`;
                return `<tr>
                    <td>#${pid}</td>
                    <td><strong>${escapeHtml(p.ref_code)}</strong></td>
                    <td>${escapeHtml(p.customer_name)}</td>
                    <td>${escapeHtml(p.phone_number)}</td>
                    <td>${escapeHtml(p.ticket_number)}</td>
                    <td>${escapeHtml(p.bank_provider)}</td>
                    <td>${escapeHtml(p.transaction_id || tr('notProvided'))}</td>
                    <td>${escapeHtml(p.amount)}</td>
                    <td>${proof}</td>
                    <td>${badgeHtml(p.status)}</td>
                    <td>${actions}</td>
                    <td style="font-size:12px; color:var(--muted);">${escapeHtml(p.created_at)}</td>
                </tr>`;
            }).join('');
        }

        function renderBookings() {
            const tbody = document.getElementById('bookingsBody');
            const list = stateData.bookings || [];
            if (!list.length) {
                tbody.innerHTML = `<tr><td colspan="8" style="text-align:center; color:var(--muted);">${escapeHtml(tr('noBookings'))}</td></tr>`;
                return;
            }
            tbody.innerHTML = list.map(b => `<tr>
                <td><strong>${escapeHtml(b.ref_code)}</strong></td>
                <td>${escapeHtml(b.customer_name)}</td>
                <td>${escapeHtml(b.phone_number)}</td>
                <td>${escapeHtml(b.tickets)}</td>
                <td>${escapeHtml(b.total_amount)}</td>
                <td>${escapeHtml(b.bank_provider)}<br><small style="color:var(--muted);">${escapeHtml(b.transaction_id || tr('notProvided'))}</small></td>
                <td>${badgeHtml(b.status)}</td>
                <td style="font-size:12px; color:var(--muted);">${escapeHtml(b.created_at)}</td>
            </tr>`).join('');
        }

        function renderCampaigns() {
            const tbody = document.getElementById('campaignsBody');
            const list = stateData.lotteries || [];
            if (!list.length) {
                tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; color:var(--muted);">${escapeHtml(tr('noCampaigns'))}</td></tr>`;
                return;
            }
            tbody.innerHTML = list.map(c => `<tr>
                <td>#${Number(c.lottery_id)}</td>
                <td><strong>${escapeHtml(c.lottery_code)}</strong></td>
                <td>${escapeHtml(c.title_en)}</td>
                <td>${escapeHtml(c.title_am)}</td>
                <td>${escapeHtml(c.ticket_price)}</td>
                <td>${badgeHtml(c.status)}</td>
                <td><button type="button" class="btn btn-sm" onclick="editCampaign(${Number(c.lottery_id)})">${escapeHtml(tr('edit'))}</button></td>
            </tr>`).join('');
        }

        function renderPrices() {
            const tbody = document.getElementById('pricesBody');
            if (!priceRows.length) {
                tbody.innerHTML = `<tr><td colspan="3" style="text-align:center; color:var(--muted);">${escapeHtml(tr('noPrices'))}</td></tr>`;
                return;
            }
            tbody.innerHTML = priceRows.map(r => `<tr>
                <td><strong>${escapeHtml(r.lottery_type)}</strong></td>
                <td>${escapeHtml(r.amount)} ETB</td>
                <td class="actions">
                    <button type="button" class="btn btn-sm" onclick="editPrice(${Number(r.price_id)})">${escapeHtml(tr('edit'))}</button>
                    <button type="button" class="btn btn-sm btn-red" onclick="deletePrice(${Number(r.price_id)})">${escapeHtml(tr('remove'))}</button>
                </td>
            </tr>`).join('');
        }

        function renderPrizes() {
            const tbody = document.getElementById('prizesBody');
            const select = document.getElementById('drawPrizeSelect');
            const list = stateData.prizes || [];
            if (!list.length) {
                tbody.innerHTML = `<tr><td colspan="3" style="text-align:center; color:var(--muted);">${escapeHtml(tr('noPrizes'))}</td></tr>`;
                select.innerHTML = `<option value="">${escapeHtml(tr('publishPrizeFirst'))}</option>`;
                return;
            }
            tbody.innerHTML = list.map(p => `<tr>
                <td><strong>${escapeHtml(p.prize_name)}</strong></td>
                <td>${escapeHtml(p.prize_description || '—')}</td>
                <td class="actions">
                    <button type="button" class="btn btn-sm" onclick="editPrize(${Number(p.prize_id)})">${escapeHtml(tr('edit'))}</button>
                    <button type="button" class="btn btn-sm btn-red" onclick="deletePrize(${Number(p.prize_id)})">${escapeHtml(tr('remove'))}</button>
                </td>
            </tr>`).join('');
            select.innerHTML = list.map(p => `<option value="${Number(p.prize_id)}">${escapeHtml(p.prize_name)}</option>`).join('');
        }

        function renderRankedTypes() {
            const tbody = document.getElementById('rankedTypesBody');
            const select = document.getElementById('drawRankSelect');
            const list = stateData.rankedTypes || [];
            if (!list.length) {
                tbody.innerHTML = `<tr><td colspan="5" style="text-align:center; color:var(--muted);">${escapeHtml(tr('noRanks'))}</td></tr>`;
                select.innerHTML = `<option value="">${escapeHtml(tr('addRankFirst'))}</option>`;
                return;
            }
            tbody.innerHTML = list.map(rt => `<tr>
                <td><strong>${escapeHtml(rt.rank_title)}</strong></td>
                <td>${escapeHtml(rt.prize_item)}</td>
                <td>${rt.winner_ticket ? `<strong>#${escapeHtml(rt.winner_ticket)}</strong>` : `<span style="color:var(--muted);">${escapeHtml(tr('notDrawn'))}</span>`}</td>
                <td>${escapeHtml(rt.winner_name || '—')}</td>
                <td class="actions">
                    <button type="button" class="btn btn-sm" onclick="editRank(${Number(rt.id)})">${escapeHtml(tr('edit'))}</button>
                    <button type="button" class="btn btn-sm btn-red" onclick="deleteRank(${Number(rt.id)})">${escapeHtml(tr('remove'))}</button>
                </td>
            </tr>`).join('');
            select.innerHTML = list.map(rt => `<option value="${Number(rt.id)}">${escapeHtml(rt.rank_title)} — ${escapeHtml(rt.prize_item)}</option>`).join('');
        }

        function renderWinners() {
            const tbody = document.getElementById('winnersBody');
            const list = stateData.winners || [];
            if (!list.length) {
                tbody.innerHTML = `<tr><td colspan="7" style="text-align:center; color:var(--muted);">${escapeHtml(tr('noWinners'))}</td></tr>`;
                return;
            }
            tbody.innerHTML = list.map(w => `<tr>
                <td><strong>${escapeHtml(w.prize_name)}</strong></td>
                <td>${badgeHtml(w.rank_position)}</td>
                <td><strong style="color:var(--accent);">#${escapeHtml(w.ticket_number)}</strong></td>
                <td>${escapeHtml(w.winner_name)}</td>
                <td>${escapeHtml(w.phone_number || 'N/A')}</td>
                <td style="font-size:12px; color:var(--muted);">${escapeHtml(w.drawn_at)}</td>
                <td><button type="button" class="btn btn-sm btn-red" onclick="deleteWinner(${Number(w.winner_id)})">${escapeHtml(tr('remove'))}</button></td>
            </tr>`).join('');
        }

        function renderAdmins() {
            const tbody = document.getElementById('adminsBody');
            const list = stateData.admins || [];
            tbody.innerHTML = list.length
                ? list.map(a => `<tr>
                    <td>#${Number(a.admin_id)}</td>
                    <td><strong>${escapeHtml(a.username)}</strong></td>
                    <td>${escapeHtml(a.full_name)}</td>
                    <td>${badgeHtml(a.role)}</td>
                    <td style="font-size:12px; color:var(--muted);">${escapeHtml(a.created_at)}</td>
                </tr>`).join('')
                : `<tr><td colspan="5" style="text-align:center; color:var(--muted);">${escapeHtml(tr('noAdmins'))}</td></tr>`;
        }

        function renderLogs(logs) {
            const tbody = document.getElementById('logsBody');
            tbody.innerHTML = logs.length
                ? logs.map(l => `<tr>
                    <td><strong>${escapeHtml(l.admin_username)}</strong></td>
                    <td><span style="color:var(--accent);">${escapeHtml(l.action_type)}</span></td>
                    <td>${escapeHtml(l.entity || '')}</td>
                    <td>${escapeHtml(l.details)}</td>
                    <td style="font-size:12px; color:var(--muted); white-space:nowrap;">${escapeHtml(l.created_at)}</td>
                </tr>`).join('')
                : `<tr><td colspan="5" style="text-align:center; color:var(--muted);">${escapeHtml(tr('noLogs'))}</td></tr>`;
        }

        function openProofModal(paymentId) {
            const url = `api.php?action=get_payment_proof&payment_id=${Number(paymentId)}`;
            document.getElementById('proofModalTitle').textContent = `${tr('proofTitlePrefix')} #${Number(paymentId)}`;
            document.getElementById('proofOpenLink').href = url;
            document.getElementById('proofModalImg').src = url;
            document.getElementById('proofModal').style.display = 'flex';
        }

        function closeProofModal() {
            document.getElementById('proofModal').style.display = 'none';
            document.getElementById('proofModalImg').src = '';
        }

        async function updateBookingStatus(bookingId, status) {
            const msg = status === 'approved' ? tr('confirmApprove') : tr('confirmReject');
            if (!confirm(msg)) return;
            try {
                const { data } = await apiFetch('api.php?action=update_booking', {
                    method: 'POST',
                    body: JSON.stringify({ booking_id: bookingId, status })
                });
                showToast(data.message || tr('done'), data.status !== 'success');
                if (data.status === 'success') await loadAllData();
            } catch (e) {
                showToast(tr('updateFailed'), true);
            }
        }

        async function generateTickets() {
            const start = Number(document.getElementById('startRange').value);
            const end = Number(document.getElementById('endRange').value);
            const { data } = await apiFetch('api.php?action=generate_tickets', {
                method: 'POST',
                body: JSON.stringify({ start, end })
            });
            showToast(data.message || 'Done.', data.status !== 'success');
            await loadAllData();
        }

        function parseTicketInput(input) {
            const set = new Set();
            const parts = input.split(',').map(p => p.trim()).filter(Boolean);
            for (const part of parts) {
                if (/^\d+\s*-\s*\d+$/.test(part)) {
                    const [a, b] = part.split('-').map(n => parseInt(n.trim(), 10));
                    if (a < 1 || b > 3000 || a > b) return null;
                    for (let i = a; i <= b; i++) set.add(i);
                } else if (/^\d+$/.test(part)) {
                    const n = parseInt(part, 10);
                    if (n < 1 || n > 3000) return null;
                    set.add(n);
                } else {
                    return null;
                }
            }
            return Array.from(set).sort((a, b) => a - b);
        }

        async function assignTickets() {
            const name = document.getElementById('assignName').value.trim();
            const phone = document.getElementById('assignPhone').value.trim();
            const raw = document.getElementById('assignTickets').value.trim();
            const tickets = parseTicketInput(raw);
            if (!phone || !tickets || !tickets.length) {
                showToast(tr('invalidAssign'), true);
                return;
            }
            const { data } = await apiFetch('api.php?action=admin_assign_tickets', {
                method: 'POST',
                body: JSON.stringify({ name, phone, tickets })
            });
            showToast(data.message || 'Done.', data.status !== 'success');
            if (data.status === 'success') {
                document.getElementById('assignName').value = '';
                document.getElementById('assignPhone').value = '';
                document.getElementById('assignTickets').value = '';
                await loadAllData();
            }
        }

        async function updateSingleTicket() {
            const ticket_number = Number(document.getElementById('singleTicketNum').value);
            const status = document.getElementById('singleTicketStatus').value;
            const { data } = await apiFetch('api.php?action=manage_ticket_status', {
                method: 'POST',
                body: JSON.stringify({ ticket_number, status })
            });
            showToast(data.message || 'Done.', data.status !== 'success');
            if (data.status === 'success') await loadAllData();
        }

        function editCampaign(id) {
            const c = (stateData.lotteries || []).find(item => Number(item.lottery_id) === Number(id));
            if (!c) return;
            editingCampaignId = Number(c.lottery_id);
            document.getElementById('campCode').value = c.lottery_code;
            document.getElementById('campCode').disabled = true;
            document.getElementById('campTitleEn').value = c.title_en;
            document.getElementById('campTitleAm').value = c.title_am;
            document.getElementById('campPrice').value = c.ticket_price;
            document.getElementById('campStatus').value = c.status;
            document.getElementById('campSaveBtn').textContent = tr('updateCampaign');
            document.getElementById('campCancelBtn').style.display = 'inline-flex';
        }

        function resetCampaignForm() {
            editingCampaignId = null;
            document.getElementById('campCode').value = '';
            document.getElementById('campCode').disabled = false;
            document.getElementById('campTitleEn').value = '';
            document.getElementById('campTitleAm').value = '';
            document.getElementById('campPrice').value = '100';
            document.getElementById('campStatus').value = 'active';
            document.getElementById('campSaveBtn').textContent = tr('saveCampaign');
            document.getElementById('campCancelBtn').style.display = 'none';
        }

        async function saveCampaign() {
            const payload = {
                lottery_id: editingCampaignId || 0,
                lottery_code: document.getElementById('campCode').value.trim(),
                title_en: document.getElementById('campTitleEn').value.trim(),
                title_am: document.getElementById('campTitleAm').value.trim(),
                ticket_price: Number(document.getElementById('campPrice').value),
                status: document.getElementById('campStatus').value
            };
            const { data } = await apiFetch('api.php?action=save_lottery', {
                method: 'POST',
                body: JSON.stringify(payload)
            });
            showToast(data.message || 'Done.', data.status !== 'success');
            if (data.status === 'success') {
                resetCampaignForm();
                await loadAllData();
            }
        }

        function editPrice(id) {
            const r = priceRows.find(item => Number(item.price_id) === Number(id));
            if (!r) return;
            document.getElementById('priceType').value = r.lottery_type;
            document.getElementById('priceAmount').value = r.amount;
        }

        async function savePrice() {
            const lottery_type = document.getElementById('priceType').value;
            const amount = Number(document.getElementById('priceAmount').value);
            const { data } = await apiFetch('api.php?action=save_price', {
                method: 'POST',
                body: JSON.stringify({ lottery_type, amount })
            });
            showToast(data.message || 'Done.', !data.success);
            if (data.success) {
                document.getElementById('priceAmount').value = '';
                await loadAllData();
            }
        }

        async function deletePrice(priceId) {
            const r = priceRows.find(item => Number(item.price_id) === Number(priceId));
            if (!r || !confirm(`${tr('confirmDeletePrice')} "${r.lottery_type}"?`)) return;
            const { data } = await apiFetch('api.php?action=delete_price', {
                method: 'POST',
                body: JSON.stringify({ price_id: priceId })
            });
            showToast(data.message || tr('done'), !data.success);
            if (data.success) await loadAllData();
        }

        function editPrize(id) {
            const p = (stateData.prizes || []).find(item => Number(item.prize_id) === Number(id));
            if (!p) return;
            editingPrizeId = Number(p.prize_id);
            document.getElementById('prizeName').value = p.prize_name;
            document.getElementById('prizeDesc').value = p.prize_description || '';
            document.getElementById('prizeSaveBtn').textContent = tr('updatePrize');
            document.getElementById('prizeCancelBtn').style.display = 'inline-flex';
        }

        function resetPrizeForm() {
            editingPrizeId = null;
            document.getElementById('prizeName').value = '';
            document.getElementById('prizeDesc').value = '';
            document.getElementById('prizeSaveBtn').textContent = tr('publishPrize');
            document.getElementById('prizeCancelBtn').style.display = 'none';
        }

        async function savePrize() {
            const prize_name = document.getElementById('prizeName').value.trim();
            const prize_description = document.getElementById('prizeDesc').value.trim();
            const { data } = await apiFetch('api.php?action=save_prize', {
                method: 'POST',
                body: JSON.stringify({ prize_id: editingPrizeId || 0, prize_name, prize_description })
            });
            showToast(data.message || tr('done'), data.status !== 'success');
            if (data.status === 'success') {
                resetPrizeForm();
                await loadAllData();
            }
        }

        async function deletePrize(id) {
            const p = (stateData.prizes || []).find(item => Number(item.prize_id) === Number(id));
            if (!p || !confirm(`${tr('confirmDeletePrize')} "${p.prize_name}"?`)) return;
            const { data } = await apiFetch('api.php?action=delete_prize', {
                method: 'POST',
                body: JSON.stringify({ prize_id: id })
            });
            showToast(data.message || tr('done'), data.status !== 'success');
            if (data.status === 'success') {
                if (editingPrizeId === id) resetPrizeForm();
                await loadAllData();
            }
        }

        function editRank(id) {
            const r = (stateData.rankedTypes || []).find(item => Number(item.id) === Number(id));
            if (!r) return;
            editingRankId = Number(r.id);
            document.getElementById('rankTitle').value = r.rank_title;
            document.getElementById('rankItem').value = r.prize_item;
            document.getElementById('rankSaveBtn').textContent = tr('updateTier');
            document.getElementById('rankCancelBtn').style.display = 'inline-flex';
        }

        function resetRankForm() {
            editingRankId = null;
            document.getElementById('rankTitle').value = '';
            document.getElementById('rankItem').value = '';
            document.getElementById('rankSaveBtn').textContent = tr('saveTier');
            document.getElementById('rankCancelBtn').style.display = 'none';
        }

        async function saveRankedType() {
            const rank_title = document.getElementById('rankTitle').value.trim();
            const prize_item = document.getElementById('rankItem').value.trim();
            const { data } = await apiFetch('api.php?action=save_ranked_prize_type', {
                method: 'POST',
                body: JSON.stringify({ id: editingRankId || 0, rank_title, prize_item })
            });
            showToast(data.message || tr('done'), data.status !== 'success');
            if (data.status === 'success') {
                resetRankForm();
                await loadAllData();
            }
        }

        async function deleteRank(id) {
            const r = (stateData.rankedTypes || []).find(item => Number(item.id) === Number(id));
            if (!r || !confirm(`${tr('confirmDeleteRank')} "${r.rank_title}"?`)) return;
            const { data } = await apiFetch('api.php?action=delete_ranked_prize_type', {
                method: 'POST',
                body: JSON.stringify({ id })
            });
            showToast(data.message || tr('done'), data.status !== 'success');
            if (data.status === 'success') {
                if (editingRankId === id) resetRankForm();
                await loadAllData();
            }
        }

        async function drawWinner() {
            if (!confirm(tr('confirmQuickDraw'))) return;
            const { data } = await apiFetch('api.php?action=draw_winner', { method: 'POST', body: '{}' });
            if (data.status === 'success') {
                document.getElementById('winnerBox').style.display = 'block';
                document.getElementById('winnerText').textContent =
                    `#${data.winner.ticket_number} — ${data.winner.customer_name} (${data.winner.bank_provider}, ${tr('thRef')}: ${data.winner.transaction_id})`;
                showToast(tr('winnerToast'));
                await loadAllData();
            } else {
                showToast(data.message || tr('drawFailed'), true);
            }
        }

        async function runRankedDraw() {
            const prizeId = Number(document.getElementById('drawPrizeSelect').value);
            const rankId = Number(document.getElementById('drawRankSelect').value);
            const p = (stateData.prizes || []).find(item => Number(item.prize_id) === prizeId);
            const r = (stateData.rankedTypes || []).find(item => Number(item.id) === rankId);
            if (!r) {
                showToast(tr('selectRankFirst'), true);
                return;
            }
            const prize_name = p ? p.prize_name : r.prize_item;
            if (!confirm(`${tr('confirmRankedDraw')} "${r.rank_title}" (${prize_name})?`)) return;

            const { data } = await apiFetch('api.php?action=run_ranked_draw', {
                method: 'POST',
                body: JSON.stringify({ prize_name, rank_position: r.rank_title, ranked_type_id: r.id })
            });
            showToast(data.status === 'success' ? `#${data.winner} (${data.name})` : (data.message || tr('drawFailed')), data.status !== 'success');
            if (data.status === 'success') await loadAllData();
        }

        async function deleteWinner(id) {
            if (!confirm(tr('confirmDeleteWinner'))) return;
            const { data } = await apiFetch('api.php?action=delete_winner', {
                method: 'POST',
                body: JSON.stringify({ winner_id: id })
            });
            showToast(data.message || 'Done.', data.status !== 'success');
            if (data.status === 'success') await loadAllData();
        }

        async function changePassword() {
            const old_password = document.getElementById('oldPass').value;
            const new_password = document.getElementById('newPass').value;
            const { data } = await apiFetch('api.php?action=change_password', {
                method: 'POST',
                body: JSON.stringify({ old_password, new_password })
            });
            showToast(data.message || 'Done.', data.status !== 'success');
            if (data.status === 'success') {
                document.getElementById('oldPass').value = '';
                document.getElementById('newPass').value = '';
                await loadAllData();
            }
        }

        async function createAdmin() {
            const username = document.getElementById('newAdminUser').value.trim();
            const full_name = document.getElementById('newAdminName').value.trim();
            const role = document.getElementById('newAdminRole').value;
            const password = document.getElementById('newAdminPass').value;
            const { data } = await apiFetch('api.php?action=create_admin', {
                method: 'POST',
                body: JSON.stringify({ username, full_name, role, password })
            });
            showToast(data.message || 'Done.', data.status !== 'success');
            if (data.status === 'success') {
                document.getElementById('newAdminUser').value = '';
                document.getElementById('newAdminName').value = '';
                document.getElementById('newAdminPass').value = '';
                await loadAllData();
            }
        }

        function toggleSection(btnId, bodyId) {
            const btn = document.getElementById(btnId);
            const body = document.getElementById(bodyId);
            if (!btn || !body) return;
            const isExpanded = btn.getAttribute('aria-expanded') === 'true';
            btn.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
            body.classList.toggle('open', !isExpanded);
        }

        function toggleActivityLogs() {
            toggleSection('activityLogsToggle', 'activityLogsBody');
        }

        applyLanguage();
        loadAllData();
    </script>
</body>
</html>
