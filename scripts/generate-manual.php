<?php
/**
 * User Manual PDF Generator for HisabBoi (হিসাববই)
 * 
 * Supports both English and Bangla manual generation with exact 10-page structure.
 * Optimized for lightweight file size, crisp typography, and perfect vertical spacing.
 * 
 * Usage:
 *   php scripts/generate-manual.php             (Generates both EN & BN)
 *   php scripts/generate-manual.php --lang=all  (Generates both EN & BN)
 *   php scripts/generate-manual.php --lang=en   (Generates English manual.pdf & manual-en.pdf)
 *   php scripts/generate-manual.php --lang=bn   (Generates Bangla manual-bn.pdf)
 */

function getChromePath() {
    $chrome = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
    if (file_exists($chrome)) return $chrome;
    $edge = 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe';
    if (file_exists($edge)) return $edge;
    $edge64 = 'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe';
    if (file_exists($edge64)) return $edge64;
    return 'chrome';
}

function generateEnglishManual() {
    echo "=====================================================\n";
    echo "Generating English User Manual (public/manual.pdf)...\n";
    echo "=====================================================\n";

    $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HisabBoi - User Manual & Operations Guide</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: "Plus Jakarta Sans", "Segoe UI", sans-serif;
            background-color: #cbd5e1;
            color: #0f172a;
        }
        .page {
            width: 210mm;
            height: 297mm;
            max-height: 297mm;
            position: relative;
            background-color: #ffffff;
            page-break-after: always;
            page-break-inside: avoid;
            overflow: hidden;
            padding: 16mm 18mm 16mm 18mm;
        }
        .page-dark {
            background-color: #0f172a;
            color: #ffffff;
        }
        .page-header {
            position: absolute;
            top: 8mm;
            left: 18mm;
            right: 18mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 0.3mm solid #e2e8f0;
            padding-bottom: 2mm;
            font-size: 8pt;
            font-weight: 600;
            color: #475569;
        }
        .page-header .brand {
            letter-spacing: 0.5px;
            color: #059669;
            font-weight: 700;
        }
        .page-header .version {
            color: #94a3b8;
            font-size: 7.5pt;
        }
        .page-footer {
            position: absolute;
            bottom: 8mm;
            left: 18mm;
            right: 18mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 0.3mm solid #e2e8f0;
            padding-top: 2mm;
            font-size: 7.5pt;
            color: #94a3b8;
        }
        .page-footer .page-num {
            font-weight: 700;
            color: #059669;
        }
        .section-badge {
            display: inline-block;
            background: #059669;
            color: #ffffff;
            font-size: 7pt;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 4px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .section-title {
            font-size: 17pt;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 3px 0;
            line-height: 1.2;
        }
        .section-subtitle {
            font-size: 8.5pt;
            color: #475569;
            margin: 0 0 10px 0;
            line-height: 1.35;
        }
        .accent-divider {
            height: 1.5px;
            background: linear-gradient(to right, #059669 36px, #e2e8f0 36px);
            margin-bottom: 12px;
        }
        .card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 10px;
        }
        .card-emerald {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
        }
        .card-dark {
            background: #1e293b;
            border: 1px solid #334155;
            color: #f8fafc;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            font-size: 7pt;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 9999px;
        }
        .badge-emerald { background: #d1fae5; color: #065f46; }
        .badge-blue { background: #dbeafe; color: #1e40af; }
        .badge-amber { background: #fef3c7; color: #92400e; }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .grid-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
            margin-top: 6px;
        }
        th {
            background: #0f172a;
            color: #ffffff;
            text-align: left;
            padding: 5px 8px;
            font-weight: 600;
        }
        td {
            padding: 5px 8px;
            border-bottom: 1px solid #e2e8f0;
            color: #334155;
        }
        tr:nth-child(even) td { background: #f8fafc; }
        p {
            font-size: 8.5pt;
            line-height: 1.5;
            color: #334155;
            margin: 0 0 8px 0;
        }
        ul {
            margin: 0 0 10px 16px;
            padding: 0;
            font-size: 8pt;
            color: #334155;
            line-height: 1.5;
        }
        li { margin-bottom: 3px; }
        .kbd {
            display: inline-block;
            background: #e2e8f0;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 1px 4px;
            font-size: 7pt;
            font-family: monospace;
            font-weight: 700;
            color: #0f172a;
        }
    </style>
</head>
<body>

    <!-- PAGE 1: FRONT COVER -->
    <div class="page page-dark" style="display: flex; flex-direction: column; justify-content: space-between; padding: 20mm 18mm;">
        <div style="position: absolute; top: 0; left: 0; right: 0; height: 8px; background: #059669;"></div>
        <div style="position: absolute; inset: 10mm; border: 1px solid #334155; pointer-events: none; border-radius: 4px;"></div>
        <div style="position: absolute; inset: 12mm; border: 0.5px solid #059669; pointer-events: none; border-radius: 2px;"></div>

        <div style="text-align: center; margin-top: 14mm; position: relative; z-index: 2;">
            <div style="width: 72px; height: 72px; margin: 0 auto; background: #1e293b; border: 2px solid #059669; border-radius: 20px; display: flex; align-items: center; justify-content: center; box-shadow: 0 10px 25px rgba(5, 150, 105, 0.3);">
                <span style="font-size: 34px;">🏪</span>
            </div>
            <div style="margin-top: 12px;">
                <span style="font-size: 10pt; font-weight: 700; color: #34d399; letter-spacing: 2px; text-transform: uppercase;">
                    HisabBoi CLOUD ERP &bull; হিসাববই
                </span>
            </div>
            <h1 style="font-size: 30pt; font-weight: 800; color: #ffffff; margin: 10px 0 4px; letter-spacing: 0.5px; line-height: 1.15;">
                USER MANUAL
            </h1>
            <div style="font-size: 13pt; color: #94a3b8; font-weight: 600; margin-bottom: 12px;">
                A COMPREHENSIVE GUIDE TO OPERATIONS & POS BILLING
            </div>
            <p style="font-size: 10pt; color: #cbd5e1; max-width: 460px; margin: 0 auto; line-height: 1.45;">
                Engineered specifically for grocery, pharmacy, department store, and wholesale business operations.
            </p>
            <div style="width: 50px; height: 3px; background: #059669; margin: 18px auto 0; border-radius: 2px;"></div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin: 16px 6px; position: relative; z-index: 2;">
            <div style="background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 12px 8px; text-align: center;">
                <div style="font-size: 15px; margin-bottom: 3px;">⚡</div>
                <div style="font-size: 8pt; font-weight: 700; color: #34d399; text-transform: uppercase;">FAST CHECKOUT</div>
                <div style="font-size: 7pt; color: #94a3b8; margin-top: 2px;">POS & Thermal Print</div>
            </div>
            <div style="background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 12px 8px; text-align: center;">
                <div style="font-size: 15px; margin-bottom: 3px;">📦</div>
                <div style="font-size: 8pt; font-weight: 700; color: #34d399; text-transform: uppercase;">STOCK CONTROL</div>
                <div style="font-size: 7pt; color: #94a3b8; margin-top: 2px;">Barcode & Low-Stock Alerts</div>
            </div>
            <div style="background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 12px 8px; text-align: center;">
                <div style="font-size: 15px; margin-bottom: 3px;">📖</div>
                <div style="font-size: 8pt; font-weight: 700; color: #34d399; text-transform: uppercase;">DUE KHATA</div>
                <div style="font-size: 7pt; color: #94a3b8; margin-top: 2px;">Customer & Supplier Ledgers</div>
            </div>
        </div>

        <div style="text-align: center; position: relative; z-index: 2; margin-bottom: 4mm;">
            <div style="font-size: 8pt; font-weight: 700; color: #f8fafc; letter-spacing: 0.5px;">
                DOCUMENT EDITION: 2.4.0 &bull; NOVEMBER 2026
            </div>
            <div style="font-size: 7.5pt; color: #94a3b8; margin-top: 3px;">
                Application: HisabBoi (হিসাববই) &bull; Bilingual Support (English & Bangla)
            </div>
            <div style="font-size: 7pt; color: #64748b; margin-top: 4px;">
                &copy; 2026 HisabBoi Systems Ltd. All rights reserved.
            </div>
        </div>
        <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 5px; background: #059669;"></div>
    </div>

    <!-- PAGE 2: TABLE OF CONTENTS -->
    <div class="page">
        <div class="page-header">
            <span class="brand">HISABBOI ERP  |  OFFICIAL USER MANUAL</span>
            <span class="version">System Version 2.4</span>
        </div>
        <div style="margin-top: 3mm;">
            <span class="section-badge">SECTION 00</span>
            <h2 class="section-title">Table of Contents</h2>
            <p class="section-subtitle">Quick overview of manual chapters and operational procedures</p>
            <div class="accent-divider"></div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 6px;">
            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 8.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">01</div>
                    <div>
                        <div style="font-size: 9pt; font-weight: 700; color: #0f172a;">Introduction & System Architecture</div>
                        <div style="font-size: 7.5pt; color: #64748b;">Multi-tenant data isolation, user roles, and core features</div>
                    </div>
                </div>
                <span class="badge badge-emerald">Page 03</span>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 8.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">02</div>
                    <div>
                        <div style="font-size: 9pt; font-weight: 700; color: #0f172a;">Getting Started & Store Setup</div>
                        <div style="font-size: 7.5pt; color: #64748b;">Business profile, tax rates, currency, and thermal printer setup</div>
                    </div>
                </div>
                <span class="badge badge-emerald">Page 04</span>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 8.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">03</div>
                    <div>
                        <div style="font-size: 9pt; font-weight: 700; color: #0f172a;">POS & Quick Checkout Counter</div>
                        <div style="font-size: 7.5pt; color: #64748b;">Barcode scanning, instant discounts, keyboard shortcuts (F2)</div>
                    </div>
                </div>
                <span class="badge badge-emerald">Page 05</span>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 8.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">04</div>
                    <div>
                        <div style="font-size: 9pt; font-weight: 700; color: #0f172a;">Product Catalog & Inventory Management</div>
                        <div style="font-size: 7.5pt; color: #64748b;">Barcode generator, purchase invoices, and low-stock alerts</div>
                    </div>
                </div>
                <span class="badge badge-emerald">Page 06</span>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 8.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">05</div>
                    <div>
                        <div style="font-size: 9pt; font-weight: 700; color: #0f172a;">Customer Due Book & Daily Expenses</div>
                        <div style="font-size: 7.5pt; color: #64748b;">Customer credit ledgers, payment vouchers, and cash drawer balance</div>
                    </div>
                </div>
                <span class="badge badge-emerald">Page 07</span>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 8.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">06</div>
                    <div>
                        <div style="font-size: 9pt; font-weight: 700; color: #0f172a;">Financial Reports & Audit Trail</div>
                        <div style="font-size: 7.5pt; color: #64748b;">Gross revenue, COGS, net profit margins, and PDF/Excel export</div>
                    </div>
                </div>
                <span class="badge badge-emerald">Page 08</span>
            </div>
            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 8.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">07</div>
                    <div>
                        <div style="font-size: 9pt; font-weight: 700; color: #0f172a;">Troubleshooting & Priority Support</div>
                        <div style="font-size: 7.5pt; color: #64748b;">Thermal printer fixes, offline handling, and 24/7 hotline</div>
                    </div>
                </div>
                <span class="badge badge-emerald">Page 09</span>
            </div>
        </div>

        <div class="card card-emerald" style="margin-top: 10px;">
            <div style="font-size: 8pt; font-weight: 700; color: #065f46; display: flex; align-items: center; gap: 5px;">
                <span>💡</span>
                <span>Interactive 3D Digital Navigation Tips:</span>
            </div>
            <p style="margin: 3px 0 0; font-size: 7.5pt; color: #047857; line-height: 1.45;">
                Click <strong>"User Manual"</strong> in the sidebar at any time to open this manual in a realistic 3D flipbook. Use your keyboard <strong>Left/Right arrow keys (&larr; / &rarr;)</strong> to turn pages and <strong>Esc</strong> to close immediately.
            </p>
        </div>

        <div class="page-footer">
            <span>Confidential & Proprietary &bull; HisabBoi (হিসাববই)</span>
            <span class="page-num">Page 2 of 10</span>
        </div>
    </div>

    <!-- PAGE 3: SECTION 01 — INTRODUCTION -->
    <div class="page">
        <div class="page-header">
            <span class="brand">HISABBOI ERP  |  OFFICIAL USER MANUAL</span>
            <span class="version">System Version 2.4</span>
        </div>
        <div style="margin-top: 3mm;">
            <span class="section-badge">SECTION 01</span>
            <h2 class="section-title">Introduction & Architecture</h2>
            <p class="section-subtitle">Modern cloud-first retail architecture designed for retail and wholesale trade</p>
            <div class="accent-divider"></div>
        </div>

        <p>
            <strong>HisabBoi (হিসাববই)</strong> is a comprehensive enterprise management platform crafted specifically for local retail counters, wholesale distributors, and multi-terminal stores. It guarantees zero checkout latency, rock-solid stock integrity, and crystal-clear daily financial reports.
        </p>

        <div class="grid-3" style="margin-bottom: 10px;">
            <div class="card" style="text-align: center; border-left: 3px solid #059669; padding: 8px;">
                <div style="font-size: 7pt; font-weight: 700; color: #64748b; text-transform: uppercase;">DAILY TRANSACTIONS</div>
                <div style="font-size: 13pt; font-weight: 800; color: #059669; margin: 2px 0;">৳ 48,250.00</div>
                <div style="font-size: 6.5pt; color: #10b981;">Real-time Cash & Due</div>
            </div>
            <div class="card" style="text-align: center; border-left: 3px solid #0284c7; padding: 8px;">
                <div style="font-size: 7pt; font-weight: 700; color: #64748b; text-transform: uppercase;">TOTAL STOCK ITEMS</div>
                <div style="font-size: 13pt; font-weight: 800; color: #0284c7; margin: 2px 0;">3,842 Items</div>
                <div style="font-size: 6.5pt; color: #0ea5e9;">Low-stock alerts</div>
            </div>
            <div class="card" style="text-align: center; border-left: 3px solid #d97706; padding: 8px;">
                <div style="font-size: 7pt; font-weight: 700; color: #64748b; text-transform: uppercase;">CUSTOMER DUE LEDGER</div>
                <div style="font-size: 13pt; font-weight: 800; color: #d97706; margin: 2px 0;">৳ 7,120.00</div>
                <div style="font-size: 6.5pt; color: #f59e0b;">84 active accounts</div>
            </div>
        </div>

        <div class="card card-dark" style="margin-bottom: 10px; padding: 10px;">
            <div style="font-size: 8pt; font-weight: 700; color: #34d399; margin-bottom: 4px;">
                🔒 Multi-Tenant Data Isolation (Security Architecture):
            </div>
            <p style="font-size: 7.5pt; color: #cbd5e1; margin: 0; line-height: 1.45;">
                Every business on HisabBoi runs within strict database tenancy (<code>BelongsToBusiness</code> Global Scope). A store owner or cashier can never see or access another merchant\'s financial data or stock records.
            </p>
        </div>

        <div style="font-size: 8.5pt; font-weight: 700; color: #0f172a; margin-bottom: 4px;">Core Architectural Highlights:</div>
        <ul>
            <li><strong>Zero-Latency POS Terminal:</strong> Supercharged checkout handles fast peak-hour barcode scans and instant thermal printing.</li>
            <li><strong>Instant Bilingual Localization:</strong> Switch seamlessly between Bangla and English at any time with one click.</li>
            <li><strong>Integrated Customer Due Khata:</strong> Instant credit tracking, receipt generation, and payment voucher records.</li>
            <li><strong>Role-Based Access Control:</strong> Distinct permission sets tailored for Owners, Managers, and Cashiers.</li>
        </ul>

        <div class="page-footer">
            <span>Confidential & Proprietary &bull; HisabBoi (হিসাববই)</span>
            <span class="page-num">Page 3 of 10</span>
        </div>
    </div>

    <!-- PAGE 4: SECTION 02 — GETTING STARTED -->
    <div class="page">
        <div class="page-header">
            <span class="brand">HISABBOI ERP  |  OFFICIAL USER MANUAL</span>
            <span class="version">System Version 2.4</span>
        </div>
        <div style="margin-top: 3mm;">
            <span class="section-badge">SECTION 02</span>
            <h2 class="section-title">Getting Started & Setup</h2>
            <p class="section-subtitle">Get your retail store fully configured in under 5 minutes</p>
            <div class="accent-divider"></div>
        </div>

        <p>
            Every new account on HisabBoi starts with an automatic 14-day free trial. Follow this simple checklist to configure your business profile and hardware:
        </p>

        <div style="display: flex; flex-direction: column; gap: 6px; margin-bottom: 10px;">
            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="display: flex; gap: 8px;">
                    <div style="font-weight: 800; color: #059669; font-size: 10pt;">1.</div>
                    <div>
                        <strong style="font-size: 8pt; color: #0f172a;">Store Profile & Branding:</strong>
                        <p style="font-size: 7.5pt; margin: 1px 0 0; color: #475569;">
                            Go to "Shop Settings" to set your store name, physical address, phone number, and brand logo. These details print automatically on sales receipts.
                        </p>
                    </div>
                </div>
            </div>
            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="display: flex; gap: 8px;">
                    <div style="font-weight: 800; color: #059669; font-size: 10pt;">2.</div>
                    <div>
                        <strong style="font-size: 8pt; color: #0f172a;">Currency, Tax & Receipt Footer:</strong>
                        <p style="font-size: 7.5pt; margin: 1px 0 0; color: #475569;">
                            Set your currency symbol (৳ or $), default tax rate (%), and custom invoice footer notes (e.g., "Thank you for shopping with us!").
                        </p>
                    </div>
                </div>
            </div>
            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="display: flex; gap: 8px;">
                    <div style="font-weight: 800; color: #059669; font-size: 10pt;">3.</div>
                    <div>
                        <strong style="font-size: 8pt; color: #0f172a;">Thermal Printer Connection:</strong>
                        <p style="font-size: 7.5pt; margin: 1px 0 0; color: #475569;">
                            Connect your 58mm (2-inch) or 80mm (3-inch) ESC/POS thermal printer via USB or Bluetooth. Send a test print directly from HisabBoi to verify.
                        </p>
                    </div>
                </div>
            </div>
            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="display: flex; gap: 8px;">
                    <div style="font-weight: 800; color: #059669; font-size: 10pt;">4.</div>
                    <div>
                        <strong style="font-size: 8pt; color: #0f172a;">Staff Accounts & Delegation:</strong>
                        <p style="font-size: 7.5pt; margin: 1px 0 0; color: #475569;">
                            Create separate logins for managers and cashiers with custom permission sets so sensitive financial summaries remain confidential.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-emerald" style="padding: 8px 10px;">
            <div style="font-size: 8pt; font-weight: 700; color: #065f46;">🔒 Security Recommendation:</div>
            <p style="font-size: 7.5pt; color: #047857; margin: 2px 0 0;">
                Never share your Owner master credentials. Create dedicated cashier logins so each operator\'s shift activity and cash collections can be audited independently.
            </p>
        </div>

        <div class="page-footer">
            <span>Confidential & Proprietary &bull; HisabBoi (হিসাববই)</span>
            <span class="page-num">Page 4 of 10</span>
        </div>
    </div>

    <!-- PAGE 5: SECTION 03 — POS BILLING -->
    <div class="page">
        <div class="page-header">
            <span class="brand">HISABBOI ERP  |  OFFICIAL USER MANUAL</span>
            <span class="version">System Version 2.4</span>
        </div>
        <div style="margin-top: 3mm;">
            <span class="section-badge">SECTION 03</span>
            <h2 class="section-title">POS & Quick Billing Counter</h2>
            <p class="section-subtitle">Instant barcode scanning, promotional discounts, and thermal receipt printing</p>
            <div class="accent-divider"></div>
        </div>

        <div class="card card-dark" style="padding: 10px; margin-bottom: 10px;">
            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #334155; padding-bottom: 4px; margin-bottom: 6px; font-size: 7.5pt;">
                <span style="font-weight: 700; color: #34d399;">POS TERMINAL &bull; REGISTER #01</span>
                <span class="badge badge-emerald" style="font-size: 6.5pt;">ONLINE / ACTIVE</span>
            </div>
            <div style="background: #0f172a; border: 1px solid #334155; border-radius: 5px; padding: 5px 8px; font-size: 7.5pt; color: #94a3b8; margin-bottom: 6px;">
                🔍 Scan barcode or type product name...
            </div>
            <table style="color: #cbd5e1; font-size: 7pt; margin-top: 0;">
                <tr style="color: #94a3b8; border-bottom: 1px solid #334155;">
                    <th style="background: transparent; color: #94a3b8; padding: 3px;">Item</th>
                    <th style="background: transparent; color: #94a3b8; padding: 3px; text-align: center;">Qty</th>
                    <th style="background: transparent; color: #94a3b8; padding: 3px; text-align: right;">Price</th>
                    <th style="background: transparent; color: #94a3b8; padding: 3px; text-align: right;">Total</th>
                </tr>
                <tr>
                    <td style="padding: 3px; border-color: #334155;">Miniket Premium Rice (5 Kg)</td>
                    <td style="padding: 3px; border-color: #334155; text-align: center;">2</td>
                    <td style="padding: 3px; border-color: #334155; text-align: right;">৳ 420.00</td>
                    <td style="padding: 3px; border-color: #334155; text-align: right;">৳ 840.00</td>
                </tr>
                <tr>
                    <td style="padding: 3px; border-color: #334155;">Fortune Soybean Oil (1 Liter)</td>
                    <td style="padding: 3px; border-color: #334155; text-align: center;">1</td>
                    <td style="padding: 3px; border-color: #334155; text-align: right;">৳ 185.00</td>
                    <td style="padding: 3px; border-color: #334155; text-align: right;">৳ 185.00</td>
                </tr>
            </table>
            <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #334155; margin-top: 5px; padding-top: 5px;">
                <span style="font-size: 7.5pt; color: #94a3b8;">Net Total (After Discount):</span>
                <span style="font-size: 12pt; font-weight: 800; color: #34d399;">৳ 1,025.00</span>
            </div>
        </div>

        <div style="font-size: 8.5pt; font-weight: 700; color: #0f172a; margin-bottom: 4px;">⚡ POS Operator Keyboard Shortcuts:</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 25%;">Shortcut Key</th>
                    <th style="width: 40%;">Action Description</th>
                    <th style="width: 35%;">Operator Benefit</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="kbd">F2</span></td>
                    <td><strong>Charge & Print Receipt</strong></td>
                    <td>Complete sale with one keystroke</td>
                </tr>
                <tr>
                    <td><span class="kbd">F4</span></td>
                    <td>Select Customer / New Profile</td>
                    <td>Quick customer due assignment</td>
                </tr>
                <tr>
                    <td><span class="kbd">Esc</span></td>
                    <td>Clear Cart / Close Dropdown</td>
                    <td>Cancel mistake items instantly</td>
                </tr>
                <tr>
                    <td><span class="kbd">Enter</span></td>
                    <td>Scan Barcode & Auto Add</td>
                    <td>Continuous hands-free scanning</td>
                </tr>
            </tbody>
        </table>

        <div class="card card-emerald" style="margin-top: 10px; padding: 8px 10px;">
            <p style="font-size: 7.5pt; color: #065f46; margin: 0;">
                <strong>Split Cash & Credit Billing:</strong> When a customer pays partially in cash and charges the rest on credit, enter the paid amount under "Cash Received" and HisabBoi automatically posts the balance to their Due Khata.
            </p>
        </div>

        <div class="page-footer">
            <span>Confidential & Proprietary &bull; HisabBoi (হিসাববই)</span>
            <span class="page-num">Page 5 of 10</span>
        </div>
    </div>

    <!-- PAGE 6: SECTION 04 — INVENTORY -->
    <div class="page">
        <div class="page-header">
            <span class="brand">HISABBOI ERP  |  OFFICIAL USER MANUAL</span>
            <span class="version">System Version 2.4</span>
        </div>
        <div style="margin-top: 3mm;">
            <span class="section-badge">SECTION 04</span>
            <h2 class="section-title">Product Catalog & Inventory</h2>
            <p class="section-subtitle">SKU barcode generation, supplier purchases, and automated reorder alerts</p>
            <div class="accent-divider"></div>
        </div>

        <p>
            Real profitability hinges on precise inventory tracking. On HisabBoi, stock is decremented in real-time with each sale and incremented with every supplier purchase invoice.
        </p>

        <div class="card" style="background: #f1f5f9; border-color: #cbd5e1; padding: 10px; margin-bottom: 10px;">
            <div style="font-size: 7.5pt; font-weight: 700; color: #0f172a; margin-bottom: 6px; text-align: center;">
                🔄 Inventory & Supply Chain Flow:
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; text-align: center; font-size: 7pt;">
                <div style="background: #fff; padding: 6px 8px; border-radius: 5px; border: 1px solid #cbd5e1; flex: 1;">
                    <div style="font-weight: 700; color: #059669;">1. Supplier Purchase</div>
                    <div style="color: #64748b; font-size: 6.5pt;">Invoice entry</div>
                </div>
                <div style="color: #059669; font-weight: 800; padding: 0 3px;">&rarr;</div>
                <div style="background: #fff; padding: 6px 8px; border-radius: 5px; border: 1px solid #cbd5e1; flex: 1;">
                    <div style="font-weight: 700; color: #0284c7;">2. Stock Increment</div>
                    <div style="color: #64748b; font-size: 6.5pt;">Print Barcodes</div>
                </div>
                <div style="color: #059669; font-weight: 800; padding: 0 3px;">&rarr;</div>
                <div style="background: #fff; padding: 6px 8px; border-radius: 5px; border: 1px solid #cbd5e1; flex: 1;">
                    <div style="font-weight: 700; color: #d97706;">3. POS Sales</div>
                    <div style="color: #64748b; font-size: 6.5pt;">Real-time reduction</div>
                </div>
                <div style="color: #059669; font-weight: 800; padding: 0 3px;">&rarr;</div>
                <div style="background: #fff; padding: 6px 8px; border-radius: 5px; border: 1px solid #cbd5e1; flex: 1;">
                    <div style="font-weight: 700; color: #dc2626;">4. Low-Stock Alert</div>
                    <div style="color: #64748b; font-size: 6.5pt;">Reorder Notice</div>
                </div>
            </div>
        </div>

        <div style="font-size: 8.5pt; font-weight: 700; color: #0f172a; margin-bottom: 4px;">Best Practices for Stock Integrity:</div>
        <div class="grid-2" style="margin-bottom: 10px;">
            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="font-weight: 700; font-size: 8pt; color: #059669; margin-bottom: 2px;">🏷️ Barcode Generator:</div>
                <p style="font-size: 7.5pt; margin: 0; color: #475569;">
                    For unbranded items without factory barcodes, HisabBoi generates unique alphanumeric barcodes printable on standard sticker sheets.
                </p>
            </div>
            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="font-weight: 700; font-size: 8pt; color: #0284c7; margin-bottom: 2px;">⚠️ Low-Stock Thresholds:</div>
                <p style="font-size: 7.5pt; margin: 0; color: #475569;">
                    Set custom safety thresholds for fast-moving items. The dashboard displays warning badges before an item runs completely out of stock.
                </p>
            </div>
        </div>

        <div class="card card-emerald" style="padding: 8px 10px;">
            <div style="font-weight: 700; font-size: 8pt; color: #065f46;">🚚 Supplier Payables Ledger:</div>
            <p style="font-size: 7.5pt; color: #047857; margin: 1px 0 0;">
                Track every purchase invoice, paid amounts, and outstanding balances owed to suppliers. When you pay a distributor, the payable balance updates automatically.
            </p>
        </div>

        <div class="page-footer">
            <span>Confidential & Proprietary &bull; HisabBoi (হিসাববই)</span>
            <span class="page-num">Page 6 of 10</span>
        </div>
    </div>

    <!-- PAGE 7: SECTION 05 — DUE KHATA & EXPENSES -->
    <div class="page">
        <div class="page-header">
            <span class="brand">HISABBOI ERP  |  OFFICIAL USER MANUAL</span>
            <span class="version">System Version 2.4</span>
        </div>
        <div style="margin-top: 3mm;">
            <span class="section-badge">SECTION 05</span>
            <h2 class="section-title">Customer Due Book & Expenses</h2>
            <p class="section-subtitle">Customer credit ledgers, payment collection vouchers, and cash drawer balancing</p>
            <div class="accent-divider"></div>
        </div>

        <p>
            Credit sales are a vital part of retail businesses in Bangladesh. HisabBoi\'s digital Due Khata eliminates manual paper notebooks and guarantees error-free accounting.
        </p>

        <div class="grid-2" style="margin-bottom: 10px;">
            <div class="card" style="border-top: 3px solid #d97706; margin-bottom: 0; padding: 8px 10px;">
                <div style="font-weight: 700; font-size: 8.5pt; color: #d97706; margin-bottom: 3px;">📖 Customer Due Khata</div>
                <ul style="font-size: 7.5pt; margin-left: 12px; margin-bottom: 0;">
                    <li>Customer name, phone, and credit limit tracking.</li>
                    <li>Live balance displays prior dues, new bills, and total balance.</li>
                    <li>One-click money receipt voucher print on collection.</li>
                    <li>Search and filter overdue customer accounts quickly.</li>
                </ul>
            </div>
            <div class="card" style="border-top: 3px solid #e11d48; margin-bottom: 0; padding: 8px 10px;">
                <div style="font-weight: 700; font-size: 8.5pt; color: #e11d48; margin-bottom: 3px;">💸 Daily Store Expenses</div>
                <ul style="font-size: 7.5pt; margin-left: 12px; margin-bottom: 0;">
                    <li>Record rent, electricity, staff wages, and tea/snacks.</li>
                    <li>Category-based expense segregation for clean audits.</li>
                    <li>Operating expenses subtract automatically from gross profit.</li>
                    <li>Reconcile end-of-day drawer cash against software records.</li>
                </ul>
            </div>
        </div>

        <div class="card" style="background: #f8fafc; padding: 8px; margin-bottom: 10px;">
            <div style="font-size: 7.5pt; font-weight: 700; color: #0f172a; margin-bottom: 3px;">Sample Customer Due Payment Voucher:</div>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Customer Name</th>
                        <th>Previous Due</th>
                        <th>Amount Paid</th>
                        <th>Current Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>24/11/2026</td>
                        <td>Md. Rafiqul Islam</td>
                        <td>৳ 2,400.00</td>
                        <td style="font-weight: 700; color: #059669;">৳ 1,500.00</td>
                        <td style="font-weight: 700; color: #d97706;">৳ 900.00</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="card card-emerald" style="padding: 8px 10px;">
            <p style="font-size: 7.5pt; color: #065f46; margin: 0;">
                <strong>End-of-Day Cash Balancing:</strong> Compare physical cash in the drawer against the software\'s "Cash Sales - Total Expenses" calculation in seconds before locking up.
            </p>
        </div>

        <div class="page-footer">
            <span>Confidential & Proprietary &bull; HisabBoi (হিসাববই)</span>
            <span class="page-num">Page 7 of 10</span>
        </div>
    </div>

    <!-- PAGE 8: SECTION 06 — REPORTS -->
    <div class="page">
        <div class="page-header">
            <span class="brand">HISABBOI ERP  |  OFFICIAL USER MANUAL</span>
            <span class="version">System Version 2.4</span>
        </div>
        <div style="margin-top: 3mm;">
            <span class="section-badge">SECTION 06</span>
            <h2 class="section-title">Reports, Profit/Loss & Audits</h2>
            <p class="section-subtitle">Real-time revenue, cost of goods sold (COGS), net profit, and PDF export</p>
            <div class="accent-divider"></div>
        </div>

        <p>
            Sound business decisions require timely financial clarity. HisabBoi delivers real-time profit and loss calculations without requiring complicated accounting background.
        </p>

        <div class="card" style="padding: 8px; margin-bottom: 10px;">
            <div style="font-size: 7.5pt; font-weight: 700; color: #0f172a; margin-bottom: 4px;">
                📊 Financial Performance Summary (Sample Period):
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Financial Metric</th>
                        <th>Accounting Source</th>
                        <th style="text-align: right;">Amount (BDT)</th>
                        <th>Performance Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Gross Revenue</strong></td>
                        <td>Sales invoices total</td>
                        <td style="text-align: right; font-weight: 700;">৳ 342,500.00</td>
                        <td><span class="badge badge-emerald">Cash + Credit</span></td>
                    </tr>
                    <tr>
                        <td>Cost of Goods Sold (COGS)</td>
                        <td>Supplier purchase cost</td>
                        <td style="text-align: right; color: #dc2626;">(৳ 262,000.00)</td>
                        <td><span class="badge badge-blue">Based on Purchases</span></td>
                    </tr>
                    <tr>
                        <td><strong>Gross Profit</strong></td>
                        <td>Revenue minus COGS</td>
                        <td style="text-align: right; font-weight: 700; color: #059669;">৳ 80,500.00</td>
                        <td><span class="badge badge-emerald">23.5% Margin</span></td>
                    </tr>
                    <tr>
                        <td>Operating Expenses</td>
                        <td>Rent, bills, staff, utilities</td>
                        <td style="text-align: right; color: #dc2626;">(৳ 21,400.00)</td>
                        <td><span class="badge badge-amber">Expense Ledger</span></td>
                    </tr>
                    <tr style="background: #ecfdf5; font-size: 8.5pt;">
                        <td><strong style="color: #065f46;">Net Pure Profit</strong></td>
                        <td><strong>Bottom-line Net Gain</strong></td>
                        <td style="text-align: right; font-weight: 800; color: #059669;">৳ 59,100.00</td>
                        <td><span class="badge badge-emerald">17.2% Net Margin</span></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="font-size: 8.5pt; font-weight: 700; color: #0f172a; margin-bottom: 4px;">Available Accounting Export Options:</div>
        <ul>
            <li><strong>Single-Click PDF Export:</strong> Generate clean, print-ready A4 financial statements for any date range.</li>
            <li><strong>Excel / CSV Spreadsheet Download:</strong> Export raw sales records for external auditing or filing.</li>
            <li><strong>Staff Shift Audit Logs:</strong> Timestamped records of every sale, void, discount, and cash refund.</li>
        </ul>

        <div class="page-footer">
            <span>Confidential & Proprietary &bull; HisabBoi (হিসাববই)</span>
            <span class="page-num">Page 8 of 10</span>
        </div>
    </div>

    <!-- PAGE 9: SECTION 07 — TROUBLESHOOTING & FAQ -->
    <div class="page">
        <div class="page-header">
            <span class="brand">HISABBOI ERP  |  OFFICIAL USER MANUAL</span>
            <span class="version">System Version 2.4</span>
        </div>
        <div style="margin-top: 3mm;">
            <span class="section-badge">SECTION 07</span>
            <h2 class="section-title">Troubleshooting & Priority Support</h2>
            <p class="section-subtitle">Frequently asked questions, thermal printer setup, and technical assistance</p>
            <div class="accent-divider"></div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 6px; margin-bottom: 10px;">
            <div class="card" style="margin-bottom: 0; padding: 7px 9px;">
                <div style="font-weight: 700; font-size: 8pt; color: #0f172a; margin-bottom: 2px;">
                    1. Will Bangla characters print clearly on my thermal printer?
                </div>
                <p style="font-size: 7.5pt; margin: 0; color: #475569;">
                    Yes! HisabBoi features a lightweight vector rasterizer optimized for standard 58mm and 80mm ESC/POS printers, ensuring crisp Bangla typography and digits.
                </p>
            </div>
            <div class="card" style="margin-bottom: 0; padding: 7px 9px;">
                <div style="font-weight: 700; font-size: 8pt; color: #0f172a; margin-bottom: 2px;">
                    2. What if internet connectivity is temporarily interrupted?
                </div>
                <p style="font-size: 7.5pt; margin: 0; color: #475569;">
                    HisabBoi runs in the cloud with ultra-low bandwidth consumption. You can seamlessly run the system through a mobile phone 4G hotspot with minimal data usage.
                </p>
            </div>
            <div class="card" style="margin-bottom: 0; padding: 7px 9px;">
                <div style="font-weight: 700; font-size: 8pt; color: #0f172a; margin-bottom: 2px;">
                    3. Is my business data safe from loss or hardware failure?
                </div>
                <p style="font-size: 7.5pt; margin: 0; color: #475569;">
                    100% secure. Cloud backups run automatically every day. If your local PC breaks down or is stolen, your records are safe—just log in from any other computer or tablet.
                </p>
            </div>
        </div>

        <div class="card card-dark" style="margin-top: 8px; padding: 8px 10px;">
            <div style="font-size: 8.5pt; font-weight: 700; color: #34d399; margin-bottom: 4px;">
                ☎️ 24/7 Priority Support & Technical Care:
            </div>
            <p style="font-size: 7.5pt; color: #cbd5e1; margin-bottom: 6px;">
                For printer configuration assistance, account renewals, or hardware setup guidance, our dedicated team is available from 9:00 AM to 10:00 PM every day:
            </p>
            <div class="grid-3" style="font-size: 7.5pt;">
                <div><strong>Hotline:</strong> +880 1700-000000</div>
                <div><strong>Email:</strong> support@hisabboi.com</div>
                <div><strong>Website:</strong> https://hisabboi.com</div>
            </div>
        </div>

        <div class="page-footer">
            <span>Confidential & Proprietary &bull; HisabBoi (হিসাববই)</span>
            <span class="page-num">Page 9 of 10</span>
        </div>
    </div>

    <!-- PAGE 10: BACK COVER -->
    <div class="page page-dark" style="display: flex; flex-direction: column; justify-content: space-between; padding: 20mm 18mm; text-align: center;">
        <div style="position: absolute; top: 0; left: 0; right: 0; height: 8px; background: #059669;"></div>
        <div style="position: absolute; inset: 10mm; border: 1px solid #334155; pointer-events: none; border-radius: 4px;"></div>
        <div style="position: absolute; inset: 12mm; border: 0.5px solid #059669; pointer-events: none; border-radius: 2px;"></div>

        <div style="margin-top: 20mm; position: relative; z-index: 2;">
            <div style="width: 66px; height: 66px; margin: 0 auto; background: #1e293b; border: 2px solid #059669; border-radius: 20px; display: flex; align-items: center; justify-content: center; box-shadow: 0 10px 25px rgba(5, 150, 105, 0.3);">
                <span style="font-size: 30px;">🏪</span>
            </div>
            <h2 style="font-size: 24pt; font-weight: 800; color: #ffffff; margin: 14px 0 5px;">
                THANK YOU
            </h2>
            <div style="font-size: 11pt; color: #34d399; font-weight: 600;">
                For choosing HisabBoi ERP as your trusted retail technology partner
            </div>
            <div style="width: 50px; height: 2px; background: #059669; margin: 14px auto; border-radius: 2px;"></div>
            <p style="font-size: 9pt; color: #cbd5e1; max-width: 420px; margin: 0 auto; line-height: 1.55;">
                We are dedicated to building software that empowers business owners with peace of mind, bulletproof financial accuracy, and seamless customer experiences every day.
            </p>
        </div>

        <div style="background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 14px 18px; max-width: 440px; margin: 0 auto; position: relative; z-index: 2;">
            <div style="font-size: 9.5pt; font-weight: 700; color: #34d399; margin-bottom: 5px;">
                HisabBoi Enterprise Systems Ltd.
            </div>
            <div style="font-size: 8pt; color: #cbd5e1; line-height: 1.55;">
                Official Website: https://hisabboi.com<br>
                Technical Support: support@hisabboi.com<br>
                Customer Care: +880 1700-000000<br>
                Dhaka, Bangladesh
            </div>
        </div>

        <div style="margin-bottom: 4mm; position: relative; z-index: 2;">
            <div style="font-size: 7.5pt; color: #64748b;">
                &copy; ' . date('Y') . ' HisabBoi Systems Ltd. All rights reserved.<br>
                Printed and distributed for licensed business subscribers.
            </div>
        </div>
        <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 5px; background: #059669;"></div>
    </div>

</body>
</html>';

    $htmlPath = __DIR__ . '/manual_en.html';
    file_put_contents($htmlPath, $html);

    $outputPath = dirname(__DIR__) . '/public/manual.pdf';
    $chromePath = getChromePath();

    $cmd = '"' . $chromePath . '" --headless=new --disable-gpu --no-sandbox --no-pdf-header-footer --print-to-pdf="' . $outputPath . '" "' . $htmlPath . '"';
    exec($cmd, $out, $ret);

    if (file_exists($outputPath) && filesize($outputPath) > 1000) {
        $enCopy = dirname(__DIR__) . '/public/manual-en.pdf';
        copy($outputPath, $enCopy);
        $enCopy2 = dirname(__DIR__) . '/public/manual_en.pdf';
        copy($outputPath, $enCopy2);

        echo "SUCCESS: English Manual generated successfully!\n";
        echo "Files:\n  - " . $outputPath . "\n  - " . $enCopy . "\n";
        echo "Size: " . round(filesize($outputPath) / 1024, 2) . " KB (10 Pages)\n\n";
    } else {
        echo "ERROR: Failed to generate English PDF. Exit code: $ret\n";
        print_r($out);
    }
}

function generateBanglaManual() {
    echo "=====================================================\n";
    echo "Generating Bangla User Manual (public/manual-bn.pdf)...\n";
    echo "=====================================================\n";

    $html = '<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="UTF-8">
    <title>হিসাববই - ব্যবহারকারী নির্দেশিকা (User Manual)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;600;700;800&family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 portrait;
            margin: 0;
        }
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            margin: 0;
            padding: 0;
            font-family: "Noto Sans Bengali", "Hind Siliguri", "Segoe UI", sans-serif;
            background-color: #cbd5e1;
            color: #0f172a;
        }
        .page {
            width: 210mm;
            height: 297mm;
            max-height: 297mm;
            position: relative;
            background-color: #ffffff;
            page-break-after: always;
            page-break-inside: avoid;
            overflow: hidden;
            padding: 16mm 18mm 16mm 18mm;
        }
        .page-dark {
            background-color: #0f172a;
            color: #ffffff;
        }
        .page-header {
            position: absolute;
            top: 8mm;
            left: 18mm;
            right: 18mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 0.3mm solid #e2e8f0;
            padding-bottom: 2mm;
            font-size: 8.5pt;
            font-weight: 600;
            color: #475569;
        }
        .page-header .brand {
            letter-spacing: 0.5px;
            color: #059669;
            font-weight: 700;
        }
        .page-header .version {
            color: #94a3b8;
            font-size: 8pt;
        }
        .page-footer {
            position: absolute;
            bottom: 8mm;
            left: 18mm;
            right: 18mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 0.3mm solid #e2e8f0;
            padding-top: 2mm;
            font-size: 8.5pt;
            color: #94a3b8;
        }
        .page-footer .page-num {
            font-weight: 700;
            color: #059669;
        }
        .section-badge {
            display: inline-block;
            background: #059669;
            color: #ffffff;
            font-size: 8pt;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 4px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .section-title {
            font-size: 18pt;
            font-weight: 800;
            color: #0f172a;
            margin: 0 0 3px 0;
            line-height: 1.25;
        }
        .section-subtitle {
            font-size: 9.5pt;
            color: #475569;
            margin: 0 0 10px 0;
            line-height: 1.35;
        }
        .accent-divider {
            height: 1.5px;
            background: linear-gradient(to right, #059669 36px, #e2e8f0 36px);
            margin-bottom: 12px;
        }
        .card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 9px 11px;
            margin-bottom: 9px;
        }
        .card-emerald {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
        }
        .card-dark {
            background: #1e293b;
            border: 1px solid #334155;
            color: #f8fafc;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            font-size: 8pt;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 9999px;
        }
        .badge-emerald { background: #d1fae5; color: #065f46; }
        .badge-blue { background: #dbeafe; color: #1e40af; }
        .badge-amber { background: #fef3c7; color: #92400e; }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }
        .grid-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            margin-top: 6px;
        }
        th {
            background: #0f172a;
            color: #ffffff;
            text-align: left;
            padding: 5px 8px;
            font-weight: 600;
        }
        td {
            padding: 5px 8px;
            border-bottom: 1px solid #e2e8f0;
            color: #334155;
        }
        tr:nth-child(even) td { background: #f8fafc; }
        p {
            font-size: 9.5pt;
            line-height: 1.55;
            color: #334155;
            margin: 0 0 8px 0;
        }
        ul {
            margin: 0 0 10px 16px;
            padding: 0;
            font-size: 9.5pt;
            color: #334155;
            line-height: 1.55;
        }
        li { margin-bottom: 3px; }
        .kbd {
            display: inline-block;
            background: #e2e8f0;
            border: 1px solid #cbd5e1;
            border-radius: 3px;
            padding: 1px 4px;
            font-size: 8pt;
            font-family: monospace;
            font-weight: 700;
            color: #0f172a;
        }
    </style>
</head>
<body>

    <!-- PAGE 1: প্রচ্ছদ (FRONT COVER) -->
    <div class="page page-dark" style="display: flex; flex-direction: column; justify-content: space-between; padding: 20mm 18mm;">
        <div style="position: absolute; top: 0; left: 0; right: 0; height: 8px; background: #059669;"></div>
        <div style="position: absolute; inset: 10mm; border: 1px solid #334155; pointer-events: none; border-radius: 4px;"></div>
        <div style="position: absolute; inset: 12mm; border: 0.5px solid #059669; pointer-events: none; border-radius: 2px;"></div>

        <div style="text-align: center; margin-top: 14mm; position: relative; z-index: 2;">
            <div style="width: 72px; height: 72px; margin: 0 auto; background: #1e293b; border: 2px solid #059669; border-radius: 20px; display: flex; align-items: center; justify-content: center; box-shadow: 0 10px 25px rgba(5, 150, 105, 0.3);">
                <span style="font-size: 34px;">🏪</span>
            </div>
            
            <div style="margin-top: 12px;">
                <span style="font-size: 10pt; font-weight: 700; color: #34d399; letter-spacing: 2px; text-transform: uppercase;">
                    HisabBoi CLOUD ERP &bull; হিসাববই
                </span>
            </div>
            
            <h1 style="font-size: 30pt; font-weight: 800; color: #ffffff; margin: 10px 0 4px; letter-spacing: 0.5px; line-height: 1.15;">
                ব্যবহারকারী নির্দেশিকা
            </h1>
            <div style="font-size: 13pt; color: #94a3b8; font-weight: 600; margin-bottom: 12px;">
                OFFICIAL SYSTEM USER MANUAL & OPERATIONS GUIDE
            </div>
            <p style="font-size: 10pt; color: #cbd5e1; max-width: 460px; margin: 0 auto; line-height: 1.45;">
                মুদি, ফার্মেসি, ডিপার্টমেন্টাল ও পাইকারি ব্যবসা পরিচালনার আধুনিক, নিরাপদ ও দ্রুতগতির সম্পূর্ণ ইআরপি গাইড
            </p>

            <div style="width: 50px; height: 3px; background: #059669; margin: 18px auto 0; border-radius: 2px;"></div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin: 16px 6px; position: relative; z-index: 2;">
            <div style="background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 12px 8px; text-align: center;">
                <div style="font-size: 15px; margin-bottom: 3px;">⚡</div>
                <div style="font-size: 8pt; font-weight: 700; color: #34d399; text-transform: uppercase;">দ্রুত পিওএস বিলিং</div>
                <div style="font-size: 7pt; color: #94a3b8; margin-top: 2px;">বারকোড ও থার্মাল প্রিন্ট</div>
            </div>
            <div style="background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 12px 8px; text-align: center;">
                <div style="font-size: 15px; margin-bottom: 3px;">📦</div>
                <div style="font-size: 8pt; font-weight: 700; color: #34d399; text-transform: uppercase;">স্টক নিয়ন্ত্রণ</div>
                <div style="font-size: 7pt; color: #94a3b8; margin-top: 2px;">স্বয়ংক্রিয় লো-স্টক অ্যালার্ট</div>
            </div>
            <div style="background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 12px 8px; text-align: center;">
                <div style="font-size: 15px; margin-bottom: 3px;">📖</div>
                <div style="font-size: 8pt; font-weight: 700; color: #34d399; text-transform: uppercase;">বাকি ও মহাজন খাতা</div>
                <div style="font-size: 7pt; color: #94a3b8; margin-top: 2px;">নির্ভুল লেজার ও আদায়</div>
            </div>
        </div>

        <div style="text-align: center; position: relative; z-index: 2; margin-bottom: 4mm;">
            <div style="font-size: 8pt; font-weight: 700; color: #f8fafc; letter-spacing: 0.5px;">
                ডকুমেন্ট সংস্করণ: ২.৪.০ | নভেম্বর ২০২৬
            </div>
            <div style="font-size: 7.5pt; color: #94a3b8; margin-top: 3px;">
                সিস্টেম নাম: হিসাববই (HisabBoi) | দ্বিভাষিক সংস্করণ (বাংলা ও English)
            </div>
            <div style="font-size: 7pt; color: #64748b; margin-top: 4px;">
                &copy; 2026 HisabBoi Systems Ltd. সর্বস্বত্ব সংরক্ষিত।
            </div>
        </div>

        <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 5px; background: #059669;"></div>
    </div>

    <!-- PAGE 2: সূচিপত্র (TABLE OF CONTENTS) -->
    <div class="page">
        <div class="page-header">
            <span class="brand">হিসাববই (HISABBOI) ERP  |  অফিসিয়াল নির্দেশিকা</span>
            <span class="version">সংস্করণ ২.৪</span>
        </div>

        <div style="margin-top: 3mm;">
            <span class="section-badge">অধ্যায় ০০</span>
            <h2 class="section-title">সূচিপত্র ও বিষয়বস্তু সংক্ষেপ</h2>
            <p class="section-subtitle">হিসাববই সফটওয়্যারের সকল মডিউল, ফাংশনালিটি এবং ব্যবহারবিধির তালিকা</p>
            <div class="accent-divider"></div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 6px;">
            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 10.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">০১</div>
                    <div>
                        <div style="font-size: 11pt; font-weight: 700; color: #0f172a;">সিস্টেম পরিচিতি ও স্থাপত্য (Overview & Architecture)</div>
                        <div style="font-size: 9.5pt; color: #64748b;">মাল্টি-টেন্যান্ট ডেটা নিরাপত্তা, রোল পারমিশন এবং প্রধান ফিচারসমূহ</div>
                    </div>
                </div>
                <span class="badge badge-emerald">পৃষ্ঠা ০৩</span>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 10.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">০২</div>
                    <div>
                        <div style="font-size: 11pt; font-weight: 700; color: #0f172a;">প্রাথমিক সেটআপ ও কনফিগারেশন (Setup & Getting Started)</div>
                        <div style="font-size: 9.5pt; color: #64748b;">দোকানের নাম, ঠিকানা, ভ্যাট/ট্যাক্স, মুদ্রা এবং প্রিন্টার সংযোগ</div>
                    </div>
                </div>
                <span class="badge badge-emerald">পৃষ্ঠা ০৪</span>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 10.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">০৩</div>
                    <div>
                        <div style="font-size: 11pt; font-weight: 700; color: #0f172a;">পিওএস ও দ্রুত বিক্রয় কাউন্টার (POS & Quick Billing)</div>
                        <div style="font-size: 9.5pt; color: #64748b;">বারকোড স্ক্যান, ছাড়, নগদ/বাকি বিক্রয় এবং কীবোর্ড শর্টকাট (F2)</div>
                    </div>
                </div>
                <span class="badge badge-emerald">পৃষ্ঠা ০৫</span>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 10.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">০৪</div>
                    <div>
                        <div style="font-size: 11pt; font-weight: 700; color: #0f172a;">পণ্য ও স্টক ইনভেন্টরি (Products & Inventory)</div>
                        <div style="font-size: 9.5pt; color: #64748b;">বারকোড তৈরি, ক্রয় চালান, মহাজন খাতা এবং লো-স্টক অ্যালার্ট</div>
                    </div>
                </div>
                <span class="badge badge-emerald">পৃষ্ঠা ০৬</span>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 10.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">০৫</div>
                    <div>
                        <div style="font-size: 11pt; font-weight: 700; color: #0f172a;">বাকি খাতা ও দৈনিক খরচ (Due Book & Expenses)</div>
                        <div style="font-size: 9.5pt; color: #64748b;">গ্রাহকের বাকি খাতা, আদায় ভাউচার এবং ক্যাশইন/ক্যাশআউট নিয়ন্ত্রণ</div>
                    </div>
                </div>
                <span class="badge badge-emerald">পৃষ্ঠা ০৭</span>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 10.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">০৬</div>
                    <div>
                        <div style="font-size: 11pt; font-weight: 700; color: #0f172a;">হিসাব, লাভ-ক্ষতি ও অডিট রিপোর্ট (Reports & Analytics)</div>
                        <div style="font-size: 9.5pt; color: #64748b;">দৈনিক আয়-ব্যয়, ক্রয়মূল্য (COGS), নিট মুনাফা এবং এক্সপোর্ট</div>
                    </div>
                </div>
                <span class="badge badge-emerald">পৃষ্ঠা ০৮</span>
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 7px; padding: 7px 10px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 26px; height: 26px; background: #0f172a; color: #fff; font-size: 10.5pt; font-weight: 700; border-radius: 6px; display: flex; align-items: center; justify-content: center;">০৭</div>
                    <div>
                        <div style="font-size: 11pt; font-weight: 700; color: #0f172a;">সমস্যা সমাধান ও জরুরি হেল্পলাইন (Troubleshooting & FAQ)</div>
                        <div style="font-size: 9.5pt; color: #64748b;">থার্মাল প্রিন্টার সমাধান, অফলাইন ট্রাবলশুটিং এবং ২৪/৭ সাপোর্ট</div>
                    </div>
                </div>
                <span class="badge badge-emerald">পৃষ্ঠা ০৯</span>
            </div>
        </div>

        <div class="card card-emerald" style="margin-top: 10px;">
            <div style="font-size: 10pt; font-weight: 700; color: #065f46; display: flex; align-items: center; gap: 5px;">
                <span>💡</span>
                <span>ইন্টারেক্টিভ ৩ডি ডিজিটাল ফ্লিপবুক ব্যবহারে সহায়ক টিপস:</span>
            </div>
            <p style="margin: 3px 0 0; font-size: 9.5pt; color: #047857; line-height: 1.45;">
                হিসাববই এপে যে-কোনো সময় সাইডবারের <strong>"ব্যবহারকারী নির্দেশিকা"</strong> বাটনে ক্লিক করলে এই ম্যানুয়ালটি ৩ডি বই আকারে খুলে যাবে। কীবোর্ডের <strong>বাম/ডান তীর চিহ্ন (&larr; / &rarr;)</strong> চেপে বইয়ের পাতা উল্টানো যায় এবং <strong>Esc</strong> চাপ দিয়ে বন্ধ করা যায়।
            </p>
        </div>

        <div class="page-footer">
            <span>গোপনীয় ও স্বত্বাধিকার সংরক্ষিত &bull; হিসাববই (hisabboi)</span>
            <span class="page-num">পৃষ্ঠা ২ এর ১০</span>
        </div>
    </div>

    <!-- PAGE 3: অধ্যায় ০১ - পরিচিতি ও সিস্টেম আর্কিটেকচার -->
    <div class="page">
        <div class="page-header">
            <span class="brand">হিসাববই (HISABBOI) ERP  |  অফিসিয়াল নির্দেশিকা</span>
            <span class="version">সংস্করণ ২.৪</span>
        </div>

        <div style="margin-top: 3mm;">
            <span class="section-badge">অধ্যায় ০১</span>
            <h2 class="section-title">সিস্টেম পরিচিতি ও স্থাপত্য</h2>
            <p class="section-subtitle">খুচরা ও পাইকারি ব্যবসায়ের জন্য ক্লাউড-ফার্স্ট মাল্টি-টেন্যান্ট প্রযুক্তি</p>
            <div class="accent-divider"></div>
        </div>

        <p>
            <strong>হিসাববই (hisabboi)</strong> হলো আধুনিক রিটেল ও পাইকারি ব্যবসা প্রতিষ্ঠানগুলোর জন্য বিশেষভাবে নির্মিত একটি পূর্ণাঙ্গ বিজনেস ইআরপি। অতি ক্ষুদ্র মুদি দোকান থেকে শুরু করে ফার্মেসি, ডিপার্টমেন্টাল স্টোর কিংবা ইলেকট্রনিক্স শপ—প্রতিটি ব্যবসা যাতে মুহূর্তের মধ্যে নির্ভুল বিলিং এবং লাভ-ক্ষতির পরিষ্কার চিত্র দেখতে পারে, সে লক্ষ্যেই এটি তৈরি করা হয়েছে।
        </p>

        <div class="grid-3" style="margin-bottom: 10px;">
            <div class="card" style="text-align: center; border-left: 3px solid #059669; padding: 8px;">
                <div style="font-size: 8.5pt; font-weight: 700; color: #64748b; text-transform: uppercase;">দৈনিক বিক্রয় হিসাব</div>
                <div style="font-size: 14pt; font-weight: 800; color: #059669; margin: 2px 0;">৳ ৪৮,২৫০</div>
                <div style="font-size: 8pt; color: #10b981;">রিয়েল-টাইম ক্যাশ ও বাকি</div>
            </div>
            <div class="card" style="text-align: center; border-left: 3px solid #0284c7; padding: 8px;">
                <div style="font-size: 8.5pt; font-weight: 700; color: #64748b; text-transform: uppercase;">মোট স্টক আইটেম</div>
                <div style="font-size: 14pt; font-weight: 800; color: #0284c7; margin: 2px 0;">৩,৮৪২ টি</div>
                <div style="font-size: 8pt; color: #0ea5e9;">লো-স্টক সতর্কবার্তা</div>
            </div>
            <div class="card" style="text-align: center; border-left: 3px solid #d97706; padding: 8px;">
                <div style="font-size: 8.5pt; font-weight: 700; color: #64748b; text-transform: uppercase;">গ্রাহকের মোট বাকি</div>
                <div style="font-size: 14pt; font-weight: 800; color: #d97706; margin: 2px 0;">৳ ৭,১২০</div>
                <div style="font-size: 8pt; color: #f59e0b;">৮৪ জন গ্রাহকের লেজার</div>
            </div>
        </div>

        <div class="card card-dark" style="margin-bottom: 10px; padding: 10px;">
            <div style="font-size: 10pt; font-weight: 700; color: #34d399; margin-bottom: 4px;">
                🔒 ক্লাউড মাল্টি-টেন্যান্ট ডেটা নিরাপত্তা (Security Architecture):
            </div>
            <p style="font-size: 9.5pt; color: #cbd5e1; margin: 0; line-height: 1.45;">
                হিসাববই প্রতিটি দোকানের জন্য সম্পূর্ণ আলাদা ডাটাবেস স্কোপ (<code>BelongsToBusiness</code> Global Scope) বজায় রাখে। ফলে এক দোকানের তথ্য, স্টক বা হিসাব অন্য কোনো দোকানদার বা বাইরের কেউ কখনো দেখতে পারে না।
            </p>
        </div>

        <div style="font-size: 10.5pt; font-weight: 700; color: #0f172a; margin-bottom: 4px;">মূল প্রযুক্তিগত বৈশিষ্ট্যসমূহ:</div>
        <ul>
            <li><strong>জিরো-লেটেন্সি পিওএস কাউন্টার:</strong> ভিড়ের সময় কোনো বিলম্ব ছাড়াই প্রতি সেকেন্ডে আইটেম স্ক্যান ও ভাউচার প্রিন্ট করা যায়।</li>
            <li><strong>দ্বিভাষিক ইন্টারফেস:</strong> এক ক্লিকেই সম্পূর্ণ সফটওয়্যার বাংলা ও ইংরেজিতে রূপান্তর করা যায়।</li>
            <li><strong>গ্রাহকের বাকি খাতা ট্র্যাকিং:</strong> বাকির খাতা স্বয়ংক্রিয়ভাবে আপডেট হয় এবং এক ক্লিকে পেমেন্ট গ্রহণ ও রসিদ তৈরি সম্ভব।</li>
            <li><strong>রোলের ভিত্তিতে পারমিশন:</strong> মালিক, ম্যানেজার ও ক্যাশিয়ারের জন্য ভিন্ন ভিন্ন নিরাপদ এক্সেস লেভেল নির্ধারিত।</li>
        </ul>

        <div class="page-footer">
            <span>গোপনীয় ও স্বত্বাধিকার সংরক্ষিত &bull; হিসাববই (hisabboi)</span>
            <span class="page-num">পৃষ্ঠা ৩ এর ১০</span>
        </div>
    </div>

    <!-- PAGE 4: অধ্যায় ০২ - প্রাথমিক সেটআপ ও ব্যবসা শুরু -->
    <div class="page">
        <div class="page-header">
            <span class="brand">হিসাববই (HISABBOI) ERP  |  অফিসিয়াল নির্দেশিকা</span>
            <span class="version">সংস্করণ ২.৪</span>
        </div>

        <div style="margin-top: 3mm;">
            <span class="section-badge">অধ্যায় ০২</span>
            <h2 class="section-title">প্রাথমিক সেটআপ ও শুরু করা</h2>
            <p class="section-subtitle">মাত্র ৫ মিনিটে আপনার দোকানের তথ্য ও সেটিংস কনফিগার করুন</p>
            <div class="accent-divider"></div>
        </div>

        <p>
            হিসাববই একাউন্ট তৈরির সাথে সাথেই ১৪ দিনের সম্পূর্ণ আনলিমিটেড ফ্রি ট্রায়াল সুবিধা সক্রিয় হয়। সফটওয়্যারটি ব্যবহার শুরু করতে নিচের ধারাবাহিক ধাপগুলো সম্পন্ন করুন:
        </p>

        <div style="display: flex; flex-direction: column; gap: 6px; margin-bottom: 10px;">
            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="display: flex; gap: 8px;">
                    <div style="font-weight: 800; color: #059669; font-size: 10pt;">১.</div>
                    <div>
                        <strong style="font-size: 10pt; color: #0f172a;">দোকানের প্রোফাইল ও পরিচিতি:</strong>
                        <p style="font-size: 9.5pt; margin: 1px 0 0; color: #475569;">
                            "দোকানের সেটিংস" মেনুতে গিয়ে আপনার প্রতিষ্ঠানের সঠিক নাম, ঠিকানা, মোবাইল নম্বর এবং লোগো আপলোড করুন। এই তথ্যগুলো স্বয়ংক্রিয়ভাবে বিক্রয় রসিদ ও ভাউচারে প্রিন্ট হবে।
                        </p>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="display: flex; gap: 8px;">
                    <div style="font-weight: 800; color: #059669; font-size: 10pt;">২.</div>
                    <div>
                        <strong style="font-size: 10pt; color: #0f172a;">মুদ্রা, ভ্যাট ও চালান ফুটার:</strong>
                        <p style="font-size: 9.5pt; margin: 1px 0 0; color: #475569;">
                            মুদ্রার প্রতীক হিসেবে ৳ (টাকা) বা আপনার পছন্দের প্রতীক নির্ধারণ করুন। ভ্যাট হার (%) এবং মেমোর নিচে শুভেচ্ছাবার্তা লিখে সংরক্ষণ করুন।
                        </p>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="display: flex; gap: 8px;">
                    <div style="font-weight: 800; color: #059669; font-size: 10pt;">৩.</div>
                    <div>
                        <strong style="font-size: 10pt; color: #0f172a;">থার্মাল প্রিন্টার কনফিগারেশন:</strong>
                        <p style="font-size: 9.5pt; margin: 1px 0 0; color: #475569;">
                            স্ট্যান্ডার্ড ৫৮মিমি বা ৮০মিমি থার্মাল পিওএস প্রিন্টার ইউএসবি বা ব্লুটুথের মাধ্যমে সংযুক্ত করুন। হিসাববই থেকে সরাসরি টেস্ট প্রিন্ট দিয়ে পরীক্ষা করুন।
                        </p>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="display: flex; gap: 8px;">
                    <div style="font-weight: 800; color: #059669; font-size: 10pt;">৪.</div>
                    <div>
                        <strong style="font-size: 10pt; color: #0f172a;">কর্মচারী একাউন্ট ও দায়িত্ব বণ্টন:</strong>
                        <p style="font-size: 9.5pt; margin: 1px 0 0; color: #475569;">
                            মালিকের পাশাপাশি আপনার ম্যানেজার বা ক্যাশিয়ারের জন্য নতুন একাউন্ট তৈরি করুন এবং তাদের যথোপযুক্ত রোল ও পারমিশন প্রদান করুন।
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card card-emerald" style="padding: 8px 10px;">
            <div style="font-size: 10pt; font-weight: 700; color: #065f46;">🔒 নিরাপত্তা পরামর্শ:</div>
            <p style="font-size: 9.5pt; color: #047857; margin: 1px 0 0;">
                দোকানের মালিকের পাসওয়ার্ড কখনো অন্য কারো সাথে শেয়ার করবেন না। ক্যাশিয়ারদের জন্য আলাদা ক্যাশিয়ার রোল তৈরি করে দিন যাতে তারা কোনো সংবেদনশীল লাভ-ক্ষতির হিসাব দেখতে না পারে।
            </p>
        </div>

        <div class="page-footer">
            <span>গোপনীয় ও স্বত্বাধিকার সংরক্ষিত &bull; হিসাববই (hisabboi)</span>
            <span class="page-num">পৃষ্ঠা ৪ এর ১০</span>
        </div>
    </div>

    <!-- PAGE 5: অধ্যায় ০৩ - পিওএস ও দ্রুত বিক্রয় কাউন্টার -->
    <div class="page">
        <div class="page-header">
            <span class="brand">হিসাববই (HISABBOI) ERP  |  অফিসিয়াল নির্দেশিকা</span>
            <span class="version">সংস্করণ ২.৪</span>
        </div>

        <div style="margin-top: 3mm;">
            <span class="section-badge">অধ্যায় ০৩</span>
            <h2 class="section-title">পিওএস ও দ্রুত বিক্রয় কাউন্টার</h2>
            <p class="section-subtitle">এক সেকেন্ডে বারকোড স্ক্যান, ছাড় সমন্বয় ও ক্যাশ মেমো প্রিন্ট</p>
            <div class="accent-divider"></div>
        </div>

        <div class="card card-dark" style="padding: 10px; margin-bottom: 10px;">
            <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #334155; padding-bottom: 4px; margin-bottom: 6px; font-size: 9.5pt;">
                <span style="font-weight: 700; color: #34d399;">পিওএস টার্মিনাল &bull; রেজিস্টার #০১</span>
                <span class="badge badge-emerald" style="font-size: 8pt;">অনলাইন / সক্রিয়</span>
            </div>
            
            <div style="background: #0f172a; border: 1px solid #334155; border-radius: 5px; padding: 5px 8px; font-size: 9.5pt; color: #94a3b8; margin-bottom: 6px;">
                🔍 বারকোড স্ক্যান করুন অথবা পণ্যের নাম লিখুন...
            </div>

            <table style="color: #cbd5e1; font-size: 8.5pt; margin-top: 0;">
                <tr style="color: #94a3b8; border-bottom: 1px solid #334155;">
                    <th style="background: transparent; color: #94a3b8; padding: 3px;">পণ্য</th>
                    <th style="background: transparent; color: #94a3b8; padding: 3px; text-align: center;">পরিমাণ</th>
                    <th style="background: transparent; color: #94a3b8; padding: 3px; text-align: right;">দর</th>
                    <th style="background: transparent; color: #94a3b8; padding: 3px; text-align: right;">মোট</th>
                </tr>
                <tr>
                    <td style="padding: 3px; border-color: #334155;">মিনিকেট প্রিমিয়াম চাল (৫ কেজি)</td>
                    <td style="padding: 3px; border-color: #334155; text-align: center;">২</td>
                    <td style="padding: 3px; border-color: #334155; text-align: right;">৳ ৪২০.০০</td>
                    <td style="padding: 3px; border-color: #334155; text-align: right;">৳ ৮৪০.০০</td>
                </tr>
                <tr>
                    <td style="padding: 3px; border-color: #334155;">ফরচুন সয়াবিন তেল (১ লিটার)</td>
                    <td style="padding: 3px; border-color: #334155; text-align: center;">১</td>
                    <td style="padding: 3px; border-color: #334155; text-align: right;">৳ ১৮৫.০০</td>
                    <td style="padding: 3px; border-color: #334155; text-align: right;">৳ ১৮৫.০০</td>
                </tr>
            </table>

            <div style="display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #334155; margin-top: 5px; padding-top: 5px;">
                <span style="font-size: 9.5pt; color: #94a3b8;">সর্বমোট (ডিসকাউন্ট সহ):</span>
                <span style="font-size: 13pt; font-weight: 800; color: #34d399;">৳ ১,০২৫.০০</span>
            </div>
        </div>

        <div style="font-size: 10.5pt; font-weight: 700; color: #0f172a; margin-bottom: 4px;">
            ⚡ পিওএস কীবোর্ড শর্টকাট (Keyboard Shortcuts):
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 25%;">শর্টকাট বোতাম</th>
                    <th style="width: 40%;">কার্যপ্রণালী</th>
                    <th style="width: 35%;">সুবিধা</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="kbd">F2</span></td>
                    <td><strong>বিক্রয় সম্পন্ন ও প্রিন্ট</strong></td>
                    <td>মাউস ছাড়া এক চাপে বিল শেষ</td>
                </tr>
                <tr>
                    <td><span class="kbd">F4</span></td>
                    <td>গ্রাহক বাছাই / নতুন গ্রাহক</td>
                    <td>বাকি বিক্রয়ে দ্রুত কাস্টমার যোগ</td>
                </tr>
                <tr>
                    <td><span class="kbd">Esc</span></td>
                    <td>কার্ট ক্লিয়ার / ড্রপডাউন বন্ধ</td>
                    <td>ভুল অর্ডার দ্রুত বাতিল করতে</td>
                </tr>
                <tr>
                    <td><span class="kbd">Enter</span></td>
                    <td>বারকোড স্ক্যানার রিডিং</td>
                    <td>স্বয়ংক্রিয়ভাবে পণ্যের সংখ্যা যোগ</td>
                </tr>
            </tbody>
        </table>

        <div class="card card-emerald" style="margin-top: 10px; padding: 8px 10px;">
            <p style="font-size: 9.5pt; color: #065f46; margin: 0;">
                <strong>নগদ ও বাকি বিক্রয় একসাথে:</strong> কোনো গ্রাহক আংশিক নগদ এবং বাকিটা বাকিতে নিতে চাইলে পিওএসে "নগদ গৃহীত" ঘরে প্রাপ্ত টাকা লিখে বাকি ঘরে অবশিষ্টাংশ সরাসরি লেজারে স্থানান্তর করা যায়।
            </p>
        </div>

        <div class="page-footer">
            <span>গোপনীয় ও স্বত্বাধিকার সংরক্ষিত &bull; হিসাববই (hisabboi)</span>
            <span class="page-num">পৃষ্ঠা ৫ এর ১০</span>
        </div>
    </div>

    <!-- PAGE 6: অধ্যায় ০৪ - পণ্য ও স্টক ইনভেন্টরি -->
    <div class="page">
        <div class="page-header">
            <span class="brand">হিসাববই (HISABBOI) ERP  |  অফিসিয়াল নির্দেশিকা</span>
            <span class="version">সংস্করণ ২.৪</span>
        </div>

        <div style="margin-top: 3mm;">
            <span class="section-badge">অধ্যায় ০৪</span>
            <h2 class="section-title">পণ্য তালিকা ও স্টক ব্যবস্থাপনা</h2>
            <p class="section-subtitle">বারকোড তৈরি, ক্রয় চালান, মহাজন খাতা এবং লো-স্টক অ্যালার্ট</p>
            <div class="accent-divider"></div>
        </div>

        <p>
            দোকানের আসল লাভ নির্ভর করে নির্ভুল স্টক ব্যবস্থাপনার উপর। হিসাববইয়ে প্রতিটি বিক্রয়ের সাথে সাথে স্টক থেকে পণ্য স্বয়ংক্রিয়ভাবে কমে যায় এবং ক্রয় চালানের সাথে সাথে স্টক বৃদ্ধি পায়।
        </p>

        <div class="card" style="background: #f1f5f9; border-color: #cbd5e1; padding: 10px; margin-bottom: 10px;">
            <div style="font-size: 9.5pt; font-weight: 700; color: #0f172a; margin-bottom: 6px; text-align: center;">
                🔄 স্টক ও ক্রয় চক্র (Stock & Purchase Flow):
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; text-align: center; font-size: 8.5pt;">
                <div style="background: #fff; padding: 6px 8px; border-radius: 5px; border: 1px solid #cbd5e1; flex: 1;">
                    <div style="font-weight: 700; color: #059669;">১. মহাজন হতে ক্রয়</div>
                    <div style="color: #64748b; font-size: 8pt;">ক্রয় চালান এন্ট্রি</div>
                </div>
                <div style="color: #059669; font-weight: 800; padding: 0 3px;">&rarr;</div>
                <div style="background: #fff; padding: 6px 8px; border-radius: 5px; border: 1px solid #cbd5e1; flex: 1;">
                    <div style="font-weight: 700; color: #0284c7;">২. স্টক বৃদ্ধি</div>
                    <div style="color: #64748b; font-size: 8pt;">বারকোড প্রিন্ট</div>
                </div>
                <div style="color: #059669; font-weight: 800; padding: 0 3px;">&rarr;</div>
                <div style="background: #fff; padding: 6px 8px; border-radius: 5px; border: 1px solid #cbd5e1; flex: 1;">
                    <div style="font-weight: 700; color: #d97706;">৩. পিওএস বিক্রয়</div>
                    <div style="color: #64748b; font-size: 8pt;">অটো স্টক কর্তন</div>
                </div>
                <div style="color: #059669; font-weight: 800; padding: 0 3px;">&rarr;</div>
                <div style="background: #fff; padding: 6px 8px; border-radius: 5px; border: 1px solid #cbd5e1; flex: 1;">
                    <div style="font-weight: 700; color: #dc2626;">৪. লো-স্টক সতর্কবার্তা</div>
                    <div style="color: #64748b; font-size: 8pt;">রিঅর্ডার নোটিশ</div>
                </div>
            </div>
        </div>

        <div style="font-size: 10.5pt; font-weight: 700; color: #0f172a; margin-bottom: 4px;">
            স্টক ব্যবস্থাপনার সেরা কার্যপদ্ধতি (Best Practices):
        </div>

        <div class="grid-2" style="margin-bottom: 10px;">
            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="font-weight: 700; font-size: 10pt; color: #059669; margin-bottom: 2px;">🏷️ বারকোড জেনারেটর:</div>
                <p style="font-size: 9.5pt; margin: 0; color: #475569;">
                    যেসব পণ্যে প্রস্তুতকারক কোম্পানির বারকোড নেই, সফটওয়্যার স্বয়ংক্রিয়ভাবে অনন্য বারকোড তৈরি করে দেয়। এটি সাধারণ স্টিকার পেপারে প্রিন্ট করে পণ্যে লাগানো যায়।
                </p>
            </div>
            <div class="card" style="margin-bottom: 0; padding: 8px 10px;">
                <div style="font-weight: 700; font-size: 10pt; color: #0284c7; margin-bottom: 2px;">⚠️ লো-স্টক অ্যালার্ট:</div>
                <p style="font-size: 9.5pt; margin: 0; color: #475569;">
                    প্রতিটি পণ্যের জন্য "সতর্কতা স্টক সীমা" নির্ধারণ করে রাখুন। কোনো আইটেম ওই সীমার নিচে নামলেই ড্যাশবোর্ডে লাল সতর্কবার্তা দেখাবে।
                </p>
            </div>
        </div>

        <div class="card card-emerald" style="padding: 8px 10px;">
            <div style="font-weight: 700; font-size: 10pt; color: #065f46;">🚚 মহাজন ও দেনার খাতা:</div>
            <p style="font-size: 9.5pt; color: #047857; margin: 1px 0 0;">
                কোন মহাজনের কাছ থেকে কত টাকার মাল কেনা হয়েছে এবং দোকানে কার কত দেনা রয়েছে, তা স্বয়ংক্রিয়ভাবে ট্র্যাকিং হয়। মহাজনকে পরিশোধের সাথে সাথে লেজার হালনাগাদ হয়।
            </p>
        </div>

        <div class="page-footer">
            <span>গোপনীয় ও স্বত্বাধিকার সংরক্ষিত &bull; হিসাববই (hisabboi)</span>
            <span class="page-num">পৃষ্ঠা ৬ এর ১০</span>
        </div>
    </div>

    <!-- PAGE 7: অধ্যায় ০৫ - বাকি খাতা ও দৈনন্দিন খরচ -->
    <div class="page">
        <div class="page-header">
            <span class="brand">হিসাববই (HISABBOI) ERP  |  অফিসিয়াল নির্দেশিকা</span>
            <span class="version">সংস্করণ ২.৪</span>
        </div>

        <div style="margin-top: 3mm;">
            <span class="section-badge">অধ্যায় ০৫</span>
            <h2 class="section-title">বাকি খাতা ও দৈনন্দিন খরচ</h2>
            <p class="section-subtitle">গ্রাহকের বাকি খাতা, আদায় ভাউচার এবং ক্যাশইন/ক্যাশআউট নিয়ন্ত্রণ</p>
            <div class="accent-divider"></div>
        </div>

        <p>
            বাংলাদেশের ব্যবসাগুলোতে বাকি বিক্রয় একটি অবিচ্ছেদ্য অংশ। হিসাববইয়ের ডিজিটাল "বাকি খাতা" থাকলে খাতা-কলমের হিসাব হারানোর কোনো ভয় থাকে না।
        </p>

        <div class="grid-2" style="margin-bottom: 10px;">
            <div class="card" style="border-top: 3px solid #d97706; margin-bottom: 0; padding: 8px 10px;">
                <div style="font-weight: 700; font-size: 10.5pt; color: #d97706; margin-bottom: 3px;">📖 গ্রাহকের বাকি খাতা (Customer Ledger)</div>
                <ul style="font-size: 9.5pt; margin-left: 12px; margin-bottom: 0;">
                    <li>গ্রাহকের নাম, মোবাইল নম্বর ও ঠিকানা দিয়ে সহজ প্রোফাইল।</li>
                    <li>আগের বাকি, নতুন বিল এবং মোট স্থিতির সার্বক্ষণিক লাইভ হিসাব।</li>
                    <li>বাকি আদায়ের সাথে সাথে স্বয়ংক্রিয় মানি রিসিট ভাউচার প্রিন্ট।</li>
                    <li>বকেয়া অনুযায়ী ফিল্টারিং ও নিয়মিত ফলোআপ সুবিধা।</li>
                </ul>
            </div>

            <div class="card" style="border-top: 3px solid #e11d48; margin-bottom: 0; padding: 8px 10px;">
                <div style="font-weight: 700; font-size: 10.5pt; color: #e11d48; margin-bottom: 3px;">💸 দৈনন্দিন খরচ (Daily Expenses)</div>
                <ul style="font-size: 9.5pt; margin-left: 12px; margin-bottom: 0;">
                    <li>দোকান ভাড়া, বিদ্যুৎ বিল, কর্মচারীর বেতন ও নাস্তার খরচ রেকর্ড।</li>
                    <li>ক্যাটেগরিভিত্তিক খরচের বণ্টন (অপারেশনাল খরচ ট্র্যাকিং)।</li>
                    <li>লাভ-ক্ষতির হিসাবে খরচ স্বয়ংক্রিয়ভাবে মোট আয় থেকে কর্তন।</li>
                    <li>দৈনিক ক্যাশবাক্সের প্রকৃত স্থিতি (Closing Cash) যাচাই।</li>
                </ul>
            </div>
        </div>

        <div class="card" style="background: #f8fafc; padding: 8px; margin-bottom: 10px;">
            <div style="font-size: 9.5pt; font-weight: 700; color: #0f172a; margin-bottom: 3px;">নমুনা বাকি আদায় ভাউচার (Sample Payment Voucher):</div>
            <table>
                <thead>
                    <tr>
                        <th>তারিখ</th>
                        <th>গ্রাহকের নাম</th>
                        <th>পূর্বের বাকি</th>
                        <th>আদায়কৃত টাকা</th>
                        <th>বর্তমান স্থিতি</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>২৪/১১/২০২৬</td>
                        <td>মোহাম্মদ রফিকুল ইসলাম</td>
                        <td>৳ ২,৪০০.০০</td>
                        <td style="font-weight: 700; color: #059669;">৳ ১,৫০০.০০</td>
                        <td style="font-weight: 700; color: #d97706;">৳ ৯০০.০০</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="card card-emerald" style="padding: 8px 10px;">
            <p style="font-size: 9.5pt; color: #065f46; margin: 0;">
                <strong>ক্যাশ কাউন্টার সামঞ্জস্যতা (Cash Drawer Balancing):</strong> দিন শেষে ক্যাশবাক্সে থাকা প্রকৃত নগদ টাকা এবং হিসাববইয়ের "ক্যাশ বিক্রয় - মোট খরচ" হিসাব এক ক্লিকেই মিলিয়ে নেওয়া যায়।
            </p>
        </div>

        <div class="page-footer">
            <span>গোপনীয় ও স্বত্বাধিকার সংরক্ষিত &bull; হিসাববই (hisabboi)</span>
            <span class="page-num">পৃষ্ঠা ৭ এর ১০</span>
        </div>
    </div>

    <!-- PAGE 8: অধ্যায় ০৬ - হিসাব, লাভ-ক্ষতি ও অডিট রিপোর্ট -->
    <div class="page">
        <div class="page-header">
            <span class="brand">হিসাববই (HISABBOI) ERP  |  অফিসিয়াল নির্দেশিকা</span>
            <span class="version">সংস্করণ ২.৪</span>
        </div>

        <div style="margin-top: 3mm;">
            <span class="section-badge">অধ্যায় ০৬</span>
            <h2 class="section-title">হিসাব, লাভ-ক্ষতি ও অডিট রিপোর্ট</h2>
            <p class="section-subtitle">দৈনিক আয়-ব্যয়, ক্রয়মূল্য (COGS), নিট মুনাফা এবং এক্সপোর্ট</p>
            <div class="accent-divider"></div>
        </div>

        <p>
            ব্যবসা লাভজনক রাখতে সঠিক সময়ে সঠিক আর্থিক সিদ্ধান্ত নেওয়া জরুরি। হিসাববই কোনো জটিল অ্যাকাউন্টিং জ্ঞান ছাড়াই রিয়েল-টাইম লাভ-ক্ষতির স্পষ্ট বিবরণ দেয়।
        </p>

        <div class="card" style="padding: 8px; margin-bottom: 10px;">
            <div style="font-size: 9.5pt; font-weight: 700; color: #0f172a; margin-bottom: 4px;">
                📊 আর্থিক বিবরণী সারাংশ (নমুনা হিসাবকাল):
            </div>
            <table>
                <thead>
                    <tr>
                        <th>আর্থিক খাত</th>
                        <th>হিসাবের ধরন</th>
                        <th style="text-align: right;">পরিমাণ (টাকা)</th>
                        <th>স্থিতি</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>মোট বিক্রয় (Gross Revenue)</strong></td>
                        <td>ইনভয়েস মূল্য</td>
                        <td style="text-align: right; font-weight: 700;">৳ ৩,৪২,৫০০.০০</td>
                        <td><span class="badge badge-emerald">ক্যাশ + বাকি</span></td>
                    </tr>
                    <tr>
                        <td>বিক্রিত পণ্যের ক্রয়মূল্য (COGS)</td>
                        <td>ক্রয় খরচ</td>
                        <td style="text-align: right; color: #dc2626;">(৳ ২,৬২,০০০.০০)</td>
                        <td><span class="badge badge-blue">ক্রয় চালানের ভিত্তিতে</span></td>
                    </tr>
                    <tr>
                        <td><strong>মোট মুনাফা (Gross Profit)</strong></td>
                        <td>বিক্রয় - ক্রয়</td>
                        <td style="text-align: right; font-weight: 700; color: #059669;">৳ ৮০,৫০০.০০</td>
                        <td><span class="badge badge-emerald">২৩.৫% মার্জিন</span></td>
                    </tr>
                    <tr>
                        <td>দোকানের মোট খরচ (Operating Expenses)</td>
                        <td>ভাড়া, বিদ্যুৎ, বেতন ইত্যাদি</td>
                        <td style="text-align: right; color: #dc2626;">(৳ ২১,৪০০.০০)</td>
                        <td><span class="badge badge-amber">খরচ খাতা</span></td>
                    </tr>
                    <tr style="background: #ecfdf5; font-size: 10.5pt;">
                        <td><strong style="color: #065f46;">নিট মুনাফা (Net Pure Profit)</strong></td>
                        <td><strong>চূড়ান্ত নীট লাভ</strong></td>
                        <td style="text-align: right; font-weight: 800; color: #059669;">৳ ৫৯,১০০.০০</td>
                        <td><span class="badge badge-emerald">১৭.২% নিট মার্জিন</span></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div style="font-size: 10.5pt; font-weight: 700; color: #0f172a; margin-bottom: 4px;">
            রিপোর্ট এক্সপোর্ট ও প্রিন্টিং সুবিধা:
        </div>
        <ul>
            <li><strong>এক ক্লিকে পিডিএফ এক্সপোর্ট:</strong> যে-কোনো তারিখের বা মাসের রিপোর্ট রঙিন এ৪ পিডিএফ আকারে সংরক্ষণ করা যায়।</li>
            <li><strong>এক্সেল (Excel/CSV) ডাউনলোড:</strong> আরও গভীর বিশ্লেষণের জন্য কাঁচা ডাটা সরাসরি এক্সেলে নেওয়া যায়।</li>
            <li><strong>কর্মচারী অডিট ট্রেইল:</strong> কোন কর্মচারী কোন বিক্রয় করেছে বা কোনো ইনভয়েস বাতিল করেছে কি না, তা লিপিবদ্ধ থাকে।</li>
        </ul>

        <div class="page-footer">
            <span>গোপনীয় ও স্বত্বাধিকার সংরক্ষিত &bull; হিসাববই (hisabboi)</span>
            <span class="page-num">পৃষ্ঠা ৮ এর ১০</span>
        </div>
    </div>

    <!-- PAGE 9: অধ্যায় ০৭ - সমস্যা সমাধান ও জরুরি হেল্পলাইন -->
    <div class="page">
        <div class="page-header">
            <span class="brand">হিসাববই (HISABBOI) ERP  |  অফিসিয়াল নির্দেশিকা</span>
            <span class="version">সংস্করণ ২.৪</span>
        </div>

        <div style="margin-top: 3mm;">
            <span class="section-badge">অধ্যায় ০৭</span>
            <h2 class="section-title">সাধারণ সমস্যা সমাধান ও হেল্পলাইন</h2>
            <p class="section-subtitle">ঘন ঘন জিজ্ঞাসিত প্রশ্ন (FAQ) এবং জরুরি টেকনিক্যাল সাপোর্ট</p>
            <div class="accent-divider"></div>
        </div>

        <div style="display: flex; flex-direction: column; gap: 6px; margin-bottom: 10px;">
            <div class="card" style="margin-bottom: 0; padding: 7px 9px;">
                <div style="font-weight: 700; font-size: 10pt; color: #0f172a; margin-bottom: 2px;">
                    ১. থার্মাল প্রিন্টারে বাংলা লেখা কি ঠিকমতো প্রিন্ট হবে?
                </div>
                <p style="font-size: 9.5pt; margin: 0; color: #475569;">
                    হ্যাঁ! হিসাববইয়ের বিলিং ইঞ্জিনটি এমনভাবে অপটিমাইজ করা যাতে সাধারণ ESC/POS ৫৮মিমি ও ৮০মিমি প্রিন্টারে কোনো জটিল ফন্ট সেটআপ ছাড়াই বাংলা অক্ষর ও সংখ্যা স্পষ্টভাবে প্রিন্ট হয়।
                </p>
            </div>

            <div class="card" style="margin-bottom: 0; padding: 7px 9px;">
                <div style="font-weight: 700; font-size: 10pt; color: #0f172a; margin-bottom: 2px;">
                    ২. ইন্টারনেট সংযোগ সাময়িকভাবে বিচ্ছিন্ন হলে কী করণীয়?
                </div>
                <p style="font-size: 9.5pt; margin: 0; color: #475569;">
                    হিসাববই ক্লাউডে চলে। সাময়িক ইন্টারনেট বিভ্রাটের ক্ষেত্রে মোবাইলের হটস্পটের মাধ্যমেও খুব কম এমবি খরচে নির্বিঘ্নে সফটওয়্যার চালানো সম্ভব।
                </p>
            </div>

            <div class="card" style="margin-bottom: 0; padding: 7px 9px;">
                <div style="font-weight: 700; font-size: 10pt; color: #0f172a; margin-bottom: 2px;">
                    ৩. আমার দোকানের ডাটা কি সম্পূর্ণ নিরাপদ?
                </div>
                <p style="font-size: 9.5pt; margin: 0; color: #475569;">
                    শতভাগ নিরাপদ। ক্লাউড সার্ভারে নিয়মিত স্বয়ংক্রিয় ব্যাকআপ সংরক্ষিত হয়। কম্পিউটার নষ্ট বা চুরি হয়ে গেলেও আপনার হিসাবের কোনো ক্ষতি হবে না; নতুন ডিভাইসে লগইন করেই সব পাওয়া যাবে।
                </p>
            </div>
        </div>

        <div class="card card-dark" style="margin-top: 8px; padding: 8px 10px;">
            <div style="font-size: 10.5pt; font-weight: 700; color: #34d399; margin-bottom: 4px;">
                ☎️ জরুরি কাস্টমার কেয়ার ও টেকনিক্যাল হেল্পলাইন:
            </div>
            <p style="font-size: 9.5pt; color: #cbd5e1; margin-bottom: 6px;">
                যেকোনো কারিগরি সমস্যা, প্রিন্টার সেটআপ সহায়তা অথবা একাউন্ট রিনিউয়ালে আমাদের বিশেষজ্ঞ টিম সকাল ৯:০০ টা থেকে রাত ১০:০০ টা পর্যন্ত প্রস্তুত:
            </p>
            <div class="grid-3" style="font-size: 9.5pt;">
                <div><strong>হটলাইন:</strong> +৮৮০ ১৭০০-০০০০০০</div>
                <div><strong>ইমেইল:</strong> support@hisabboi.com</div>
                <div><strong>ওয়েবসাইট:</strong> https://hisabboi.com</div>
            </div>
        </div>

        <div class="page-footer">
            <span>গোপনীয় ও স্বত্বাধিকার সংরক্ষিত &bull; হিসাববই (hisabboi)</span>
            <span class="page-num">পৃষ্ঠা ৯ এর ১০</span>
        </div>
    </div>

    <!-- PAGE 10: শেষ প্রচ্ছদ ও ধন্যবাদ (BACK COVER) -->
    <div class="page page-dark" style="display: flex; flex-direction: column; justify-content: space-between; padding: 20mm 18mm; text-align: center;">
        <div style="position: absolute; top: 0; left: 0; right: 0; height: 8px; background: #059669;"></div>
        <div style="position: absolute; inset: 10mm; border: 1px solid #334155; pointer-events: none; border-radius: 4px;"></div>
        <div style="position: absolute; inset: 12mm; border: 0.5px solid #059669; pointer-events: none; border-radius: 2px;"></div>

        <div style="margin-top: 20mm; position: relative; z-index: 2;">
            <div style="width: 66px; height: 66px; margin: 0 auto; background: #1e293b; border: 2px solid #059669; border-radius: 20px; display: flex; align-items: center; justify-content: center; box-shadow: 0 10px 25px rgba(5, 150, 105, 0.3);">
                <span style="font-size: 30px;">🏪</span>
            </div>

            <h2 style="font-size: 24pt; font-weight: 800; color: #ffffff; margin: 14px 0 5px;">
                ধন্যবাদ!
            </h2>
            <div style="font-size: 11pt; color: #34d399; font-weight: 600;">
                আপনার নির্ভরযোগ্য ব্যবসায়িক সঙ্গী হিসেবে হিসাববই বেছে নেওয়ার জন্য
            </div>

            <div style="width: 50px; height: 2px; background: #059669; margin: 14px auto; border-radius: 2px;"></div>

            <p style="font-size: 9pt; color: #cbd5e1; max-width: 420px; margin: 0 auto; line-height: 1.55;">
                আমরা প্রতিটি ব্যবসায়ীর কষ্ট লাঘব করতে এবং নির্ভুল আর্থিক নিশ্চয়তা দিতে প্রতিশ্রুতিবদ্ধ। হিসাববইয়ের সাথে আপনার ব্যবসার উত্তরোত্তর সাফল্য ও সমৃদ্ধি কামনা করি।
            </p>
        </div>

        <div style="background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 14px 18px; max-width: 440px; margin: 0 auto; position: relative; z-index: 2;">
            <div style="font-size: 9.5pt; font-weight: 700; color: #34d399; margin-bottom: 5px;">
                হিসাববই এন্টারপ্রাইজ সিস্টেমস (HisabBoi Systems Ltd.)
            </div>
            <div style="font-size: 8pt; color: #cbd5e1; line-height: 1.55;">
                অফিসিয়াল ওয়েবসাইট: https://hisabboi.com<br>
                কারিগরি সহায়তা: support@hisabboi.com<br>
                হটলাইন: +৮৮০ ১৭০০-০০০০০০<br>
                ঢাকা, বাংলাদেশ
            </div>
        </div>

        <div style="margin-bottom: 4mm; position: relative; z-index: 2;">
            <div style="font-size: 7.5pt; color: #64748b;">
                &copy; ' . date('Y') . ' HisabBoi Systems Ltd. সর্বস্বত্ব সংরক্ষিত।<br>
                লাইসেন্সপ্রাপ্ত সাবস্ক্রাইবার ও ব্যবসায়িক গ্রাহকদের জন্য মুদ্রিত ও প্রকাশিত।
            </div>
        </div>

        <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 5px; background: #059669;"></div>
    </div>

</body>
</html>';

    $htmlPath = __DIR__ . '/manual_bn.html';
    file_put_contents($htmlPath, $html);

    $outputPath = dirname(__DIR__) . '/public/manual-bn.pdf';
    $chromePath = getChromePath();

    $cmd = '"' . $chromePath . '" --headless=new --disable-gpu --no-sandbox --no-pdf-header-footer --print-to-pdf="' . $outputPath . '" "' . $htmlPath . '"';
    exec($cmd, $out, $ret);

    if (file_exists($outputPath) && filesize($outputPath) > 1000) {
        $bnCopy = dirname(__DIR__) . '/public/manual_bn.pdf';
        copy($outputPath, $bnCopy);

        echo "SUCCESS: Bangla Manual generated successfully!\n";
        echo "Files:\n  - " . $outputPath . "\n  - " . $bnCopy . "\n";
        echo "Size: " . round(filesize($outputPath) / 1024, 2) . " KB (10 Pages with Noto Sans Bengali & Hind Siliguri)\n\n";
    } else {
        echo "ERROR: Failed to generate Bangla PDF. Exit code: $ret\n";
        print_r($out);
    }
}

// -----------------------------------------------------------------------------
// CLI Argument Parsing
// -----------------------------------------------------------------------------
$lang = 'all';
foreach ($argv as $arg) {
    if (strpos($arg, '--lang=') === 0) {
        $lang = strtolower(trim(substr($arg, 7)));
    } elseif (in_array(strtolower(trim($arg)), ['en', 'bn', 'all'])) {
        $lang = strtolower(trim($arg));
    }
}

if ($lang === 'en' || $lang === 'all') {
    generateEnglishManual();
}
if ($lang === 'bn' || $lang === 'all') {
    generateBanglaManual();
}
