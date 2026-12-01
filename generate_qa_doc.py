import os
import docx
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_ALIGN_VERTICAL
from docx.oxml import OxmlElement, parse_xml
from docx.oxml.ns import nsdecls, qn

def set_cell_background(cell, fill_hex):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = parse_xml(f'<w:shd {nsdecls("w")} w:fill="{fill_hex}"/>')
    tcPr.append(shd)

def set_cell_margins(cell, top=100, bottom=100, left=150, right=150):
    tcPr = cell._tc.get_or_add_tcPr()
    tcMar = parse_xml(f'<w:tcMar {nsdecls("w")}><w:top w:w="{top}" w:type="dxa"/><w:bottom w:w="{bottom}" w:type="dxa"/><w:left w:w="{left}" w:type="dxa"/><w:right w:w="{right}" w:type="dxa"/></w:tcMar>')
    tcPr.append(tcMar)

def create_qa_guide():
    doc = Document()

    # Page Margins
    sections = doc.sections
    for section in sections:
        section.top_margin = Inches(0.8)
        section.bottom_margin = Inches(0.8)
        section.left_margin = Inches(0.8)
        section.right_margin = Inches(0.8)

    # Styles
    normal_style = doc.styles['Normal']
    normal_style.font.name = 'Segoe UI'
    normal_style.font.size = Pt(10.5)
    normal_style.font.color.rgb = RGBColor(30, 41, 59)

    # Cover Title
    title_p = doc.add_paragraph()
    title_p.paragraph_format.space_before = Pt(20)
    title_p.paragraph_format.space_after = Pt(4)
    run_title = title_p.add_run("দোকানদার ERP (DokanERP) - QA টেস্টিং ও কোয়ালিটি অ্যাসিউরেন্স নির্দেশিকা")
    run_title.font.name = 'Segoe UI'
    run_title.font.size = Pt(22)
    run_title.font.bold = True
    run_title.font.color.rgb = RGBColor(5, 150, 105) # Emerald 600

    sub_p = doc.add_paragraph()
    sub_p.paragraph_format.space_after = Pt(16)
    run_sub = sub_p.add_run("Multi-tenant SaaS POS & Business ERP System - Complete Step-by-Step QA Manual")
    run_sub.font.name = 'Segoe UI'
    run_sub.font.size = Pt(12)
    run_sub.font.color.rgb = RGBColor(100, 116, 139)

    # Meta Table
    meta_table = doc.add_table(rows=4, cols=2)
    meta_table.alignment = WD_TABLE_ALIGNMENT.CENTER
    meta_data = [
        ("সিস্টেমের নাম ও সংস্করণ:", "দোকানদার ERP (DokanERP) - v2.0 (Laravel 12.73, PHP 8.2)"),
        ("লোকাল পরীক্ষার ইউআরএল (URL):", "http://shop-erp.test (Laragon Virtual Host)"),
        ("ডাটাবেজ ও এনভায়রনমেন্ট:", "MySQL 8.4 (shop_erp) / Windows Localhost"),
        ("ডকুমেন্ট প্রস্তুতের তারিখ:", "নভেম্বর ২০২৬ | QA & Testing Team"),
    ]
    for i, (k, v) in enumerate(meta_data):
        row = meta_table.rows[i]
        c0, c1 = row.cells[0], row.cells[1]
        c0.width = Inches(2.2)
        c1.width = Inches(4.6)
        c0.paragraphs[0].add_run(k).bold = True
        c0.paragraphs[0].runs[0].font.size = Pt(10)
        c1.paragraphs[0].add_run(v)
        c1.paragraphs[0].runs[0].font.size = Pt(10)
        set_cell_background(c0, "F1F5F9")
        set_cell_background(c1, "F8FAFC")
        set_cell_margins(c0, top=60, bottom=60, left=100, right=100)
        set_cell_margins(c1, top=60, bottom=60, left=100, right=100)

    doc.add_paragraph().paragraph_format.space_after = Pt(10)

    # Section 1: Test Credentials
    h1 = doc.add_paragraph()
    h1.paragraph_format.space_before = Pt(16)
    h1.paragraph_format.space_after = Pt(6)
    r1 = h1.add_run("১. টেস্ট অ্যাকাউন্ট ও রোল ক্রেডেনশিয়াল (Test Credentials)")
    r1.font.size = Pt(14)
    r1.font.bold = True
    r1.font.color.rgb = RGBColor(15, 23, 42)

    cred_table = doc.add_table(rows=5, cols=4)
    cred_table.alignment = WD_TABLE_ALIGNMENT.CENTER
    headers = ["ইউজার রোল (Role)", "ইমেইল (Login Email)", "পাসওয়ার্ড", "অনুমতি ও পারমিশন স্কোপ"]
    for j, h in enumerate(headers):
        cell = cred_table.rows[0].cells[j]
        cell.paragraphs[0].add_run(h).bold = True
        cell.paragraphs[0].runs[0].font.color.rgb = RGBColor(255, 255, 255)
        set_cell_background(cell, "0F172A")
        set_cell_margins(cell, top=80, bottom=80, left=100, right=100)

    creds = [
        ("সুপার অ্যাডমিন", "admin@dokan.com", "password", "প্ল্যাটফর্মের সকল দোকান, সাবস্ক্রিপশন প্যাকেজ রেট ও সিস্টেম নিয়ন্ত্রণ"),
        ("দোকানের মালিক", "owner@store.com", "password", "দোকানের সর্বেসর্বা: পিওএস, পণ্য, বাকি, ক্রয়, রিপোর্ট, স্টাফ, সেটিংস"),
        ("দোকানের ম্যানেজার", "manager@store.com", "password", "পণ্য, পিওএস, ইনভেন্টরি, বাকি আদায়, ক্রয় চালান ও রিপোর্ট"),
        ("ক্যাশিয়ার", "cashier@store.com", "password", "দ্রুত পিওএস বিলিং ও রসিদ তৈরি (রিপোর্ট ও সেটিংসে প্রবেশ নিষিদ্ধ)"),
    ]
    for i, row_data in enumerate(creds):
        row = cred_table.rows[i+1]
        for j, val in enumerate(row_data):
            cell = row.cells[j]
            cell.paragraphs[0].add_run(val)
            cell.paragraphs[0].runs[0].font.size = Pt(9.5)
            bg = "FFFFFF" if i % 2 == 0 else "F8FAFC"
            set_cell_background(cell, bg)
            set_cell_margins(cell, top=60, bottom=60, left=80, right=80)

    # Section 2: Step-by-Step QA Test Scenarios
    h2 = doc.add_paragraph()
    h2.paragraph_format.space_before = Pt(24)
    h2.paragraph_format.space_after = Pt(6)
    r2 = h2.add_run("২. বিস্তারিত স্টেপ-বাই-স্টেপ টেস্ট কেস গাইডলাইন (Test Scenarios)")
    r2.font.size = Pt(14)
    r2.font.bold = True
    r2.font.color.rgb = RGBColor(15, 23, 42)

    scenarios = [
        {
            "id": "TC-01",
            "title": "লগইন ও রোল ভিত্তিক এক্সেস কন্ট্রোল (Role-Based Access Control)",
            "steps": [
                "১. ব্রাউজারে http://shop-erp.test/login এ যান।",
                "২. ১-ক্লিক বাটন থেকে 'ক্যাশিয়ার ডেমো' ক্লিক করে লগইন করুন।",
                "৩. সাইডবার লক্ষ্য করুন: শুধু পিওএস, পণ্য, সেলস, কাস্টমার বাকি ও খরচ দেখা যাবে। রিপোর্ট বা সেটিংস মেনু থাকবে না।",
                "৪. লগআউট করে 'মালিক ডেমো' (owner@store.com) দিয়ে লগইন করুন। সকল মেনু দৃশ্যমান হবে।",
            ],
            "expected": "ক্যাশিয়ার সংবেদনশীল রিপোর্ট বা শপ সেটিংস দেখতে পাবে না; মালিক সম্পূর্ণ এক্সেস পাবে।"
        },
        {
            "id": "TC-02",
            "title": "সেকশন ভিত্তিক রঙ ও থিম কাস্টমাইজেশন (Theme & Background Color Test)",
            "steps": [
                "১. হেডারে থাকা প্যালেট আইকনে (🎨) ক্লিক করুন।",
                "২. 'আলাদা সেকশন কালার' ট্যাবে সাইডবার কালার (যেমন: ডিপ নেভি বা ফরেস্ট গ্রিন) নির্বাচন করুন।",
                "৩. 'মূল কন্টেন্ট ব্যাকগ্রাউন্ড' সেকশনে গিয়ে সফট ক্লাউড (#f8fafc), আইভরি ক্রিম (#fcfbf7) বা ডার্ক নাইট (#0b0f19) এ ক্লিক করুন।",
                "৪. পেজ রিফ্রেশ করুন।",
            ],
            "expected": "ব্যাকগ্রাউন্ড ও সাইডবারের রঙ তাৎক্ষণিকভাবে কার্যকর হবে এবং রিফ্রেশ করার পরেও লোকালস্টোরেজে স্থায়ী থাকবে।"
        },
        {
            "id": "TC-03",
            "title": "নান্দনিক ডিলেট কনফার্মেশন পপআপ টেস্ট (Aesthetic Action Dialog Test)",
            "steps": [
                "১. পণ্য তালিকা (/products), ক্যাটাগরি বা খরচ (/expenses) পেজে যান।",
                "২. যেকোনো আইটেমের ডানপাশের লাল ট্র্যাশ (Delete) আইকনে ক্লিক করুন।",
                "৩. স্ক্রিনে ব্যাকড্রপ ব্লার সহ ওয়ার্নিং পপআপ ভেসে উঠবে।",
                "৪. প্রথমে 'বাতিল (Cancel)' বাটনে চাপুন -> ডাটা অপরিবর্তিত থাকবে।",
                "৫. পুনরায় ক্লিক করে 'হ্যাঁ, নিশ্চিত করুন' বাটনে চাপুন -> ডাটা সুন্দর টোস্ট সহ মুছে যাবে।",
            ],
            "expected": "ব্রাউজারের ডিফল্ট উইন্ডো অ্যালার্টের বদলে আধুনিক অ্যানিমেটেড কাস্টম পপআপ প্রদর্শিত হবে।"
        },
        {
            "id": "TC-04",
            "title": "কাস্টমার সরাসরি কল ও WhatsApp বাকি তাগাদা (Direct Call & WhatsApp Test)",
            "steps": [
                "১. বাকি খাতা মেনু (/customers) ওপেন করুন।",
                "২. গ্রাহকের নামের পাশে থাকা সবুজ ফোন আইকনে ক্লিক করুন -> ফোনের ডায়ালপ্যাড ওপেন হবে।",
                "৩. সবুজ WhatsApp আইকনে ক্লিক করুন।",
            ],
            "expected": "গ্রাহকের নাম এবং তার নির্দিষ্ট বকেয়া টাকার পরিমাণ সহ স্বয়ংক্রিয় তাগাদা বার্তা ড্রাফট হয়ে WhatsApp চ্যাট ওপেন হবে।"
        },
        {
            "id": "TC-05",
            "title": "দ্রুত পিওএস কাউন্টার ও হটকি F2 (POS Billing & Thermal Receipt)",
            "steps": [
                "১. কীবোর্ড বা মেনু থেকে 'পিওএস ও বিলিং (POS)' কাউন্টারে প্রবেশ করুন।",
                "২. বারকোড বক্সে '89411000101' লিখে এন্টার দিন অথবা পণ্যের কার্ডে ক্লিক করুন -> আইটেম কার্টে যোগ হবে।",
                "৩. কাস্টমার সিলেক্ট করুন এবং কীবোর্ডের F2 প্রেস করুন।",
            ],
            "expected": "মুহূর্তেই বিল কনফার্ম হবে এবং ৫ সেকেন্ডের ৫8/৮০মিমি থার্মাল রসিদ প্রিভিউ ওপেন হবে।"
        },
        {
            "id": "TC-06",
            "title": "ফ্লিপবুক ইউজার ম্যানুয়াল (Book-like Paginated Manual Test)",
            "steps": [
                "১. পেজের ফুটারে থাকা 'ইউজার ম্যানুয়াল (বই / Flipbook)' বাটনে ক্লিক করুন।",
                "২. বইয়ের মতো দুই-পাতার স্প্রেড ভিউ প্রদর্শিত হবে।",
                "৩. 'পরবর্তী পৃষ্ঠা' বা কীবোর্ডের অ্যারো কী চেপে পৃষ্ঠা উল্টান।",
                "৪. সূচিপত্র থেকে সরাসরি নির্দিষ্ট অধ্যায়ে জাম্প করুন।",
            ],
            "expected": "বইয়ের পাতার মতো মসৃণ পেজিনেশন সহ সমগ্র সিস্টেমের সচিত্র সহায়িকা ভেসে উঠবে।"
        },
        {
            "id": "TC-07",
            "title": "প্যাকেজ সাবস্ক্রিপশন ও লিমিট এনফোর্সমেন্ট (Subscription Limits)",
            "steps": [
                "১. প্যাকেজ অনুযায়ী ইউজার ও প্রোডাক্ট লিমিট পরীক্ষা করুন।",
                "২. স্টাফ সংখ্যা লিমিট অতিক্রম করলে 'নতুন কর্মচারী যোগ' বাটন লক হবে এবং আপগ্রেড নোটিশ আসবে।",
                "৩. বিকাশ/নগদ ট্রানজেকশন আইডি (TrxID) দিয়ে রিনিউয়াল সম্পন্ন করুন।",
            ],
            "expected": "প্ল্যানের লিমিট কঠোরভাবে ডাটাবেজ ও কন্ট্রোলার স্তরে বাস্তবায়িত থাকবে।"
        },
        {
            "id": "TC-08",
            "title": "মোবাইল এপিআই (RESTful Sanctum APIs)",
            "steps": [
                "১. Postman বা cURL দিয়ে POST /api/v1/login এ cashier@store.com এর ক্রেডেনশিয়াল পাঠান।",
                "২. রেসপন্স থেকে Bearer Token সংগ্রহ করুন।",
                "৩. টোকেন হেডার দিয়ে GET /api/v1/products এবং POST /api/v1/pos/checkout টেস্ট করুন।",
            ],
            "expected": "স্টক স্বয়ংক্রিয়ভাবে কমে গিয়ে নিখুঁত JSON রেসপন্স রিটার্ন করবে।"
        }
    ]

    for sc in scenarios:
        box = doc.add_table(rows=3, cols=1)
        box.alignment = WD_TABLE_ALIGNMENT.CENTER
        
        # Header
        r0 = box.rows[0].cells[0]
        p0 = r0.paragraphs[0]
        p0.add_run(f"[{sc['id']}] {sc['title']}").bold = True
        p0.runs[0].font.color.rgb = RGBColor(15, 23, 42)
        p0.runs[0].font.size = Pt(11)
        set_cell_background(r0, "E2E8F0")
        set_cell_margins(r0, top=60, bottom=60, left=100, right=100)

        # Steps
        r1 = box.rows[1].cells[0]
        p1 = r1.paragraphs[0]
        p1.add_run("টেস্টিং পদক্ষেপসমূহ (Test Steps):\n").bold = True
        p1.runs[0].font.size = Pt(10)
        p1.runs[0].font.color.rgb = RGBColor(71, 85, 105)
        for st in sc['steps']:
            p1.add_run(f"{st}\n")
        set_cell_background(r1, "FFFFFF")
        set_cell_margins(r1, top=60, bottom=60, left=100, right=100)

        # Expected
        r2 = box.rows[2].cells[0]
        p2 = r2.paragraphs[0]
        p2.add_run("প্রত্যাশিত ফলাফল (Expected Result): ").bold = True
        p2.runs[0].font.color.rgb = RGBColor(4, 120, 87)
        p2.add_run(sc['expected'])
        p2.runs[1].font.color.rgb = RGBColor(51, 65, 85)
        set_cell_background(r2, "ECFDF5")
        set_cell_margins(r2, top=60, bottom=60, left=100, right=100)

        doc.add_paragraph().paragraph_format.space_after = Pt(6)

    # Footer note
    foot = doc.add_paragraph()
    foot.paragraph_format.space_before = Pt(20)
    rf = foot.add_run("নোট: কোনো টেস্ট কেস ফেইল করলে অথবা বাগ পাওয়া গেলে অবিলম্বে ত্রুটি কোড ও স্ক্রিনশট সহ ডেভেলপমেন্ট টিমকে অবহিত করুন।")
    rf.font.italic = True
    rf.font.size = Pt(9.5)
    rf.font.color.rgb = RGBColor(100, 116, 139)

    out_path = r"C:\laragon\www\shop-erp\DokanERP_QA_Testing_Guide.docx"
    doc.save(out_path)
    print(f"Successfully generated: {out_path}")

if __name__ == "__main__":
    create_qa_guide()
