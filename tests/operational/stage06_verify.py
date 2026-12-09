"""Verify Stage 6 analytics, report filters, and exports in Chrome."""
import csv
from datetime import datetime, timedelta
import re

import pymupdf
from playwright.sync_api import expect, sync_playwright

from stage04_verify import JAKARTA, SHOTS, URL, run_isolated, sql


def browser_flow(password):
    with sync_playwright() as play:
        browser = play.chromium.launch(channel="chrome", headless=True)
        errors = []

        def page(width=1440):
            tab = browser.new_context(viewport={"width":width,"height":900}, locale="id-ID", accept_downloads=True).new_page()
            tab.on("pageerror",lambda error: errors.append(str(error)))
            tab.on("response",lambda response: errors.append(response.url)
                   if response.status >= 400 and response.request.resource_type in {"image","font","script","stylesheet"} else None)
            return tab

        def visit(tab,path):
            response = tab.goto(URL+path)
            assert response.status == 200,(path,response.status)
            assert tab.evaluate("document.documentElement.scrollWidth === document.documentElement.clientWidth"),path

        def login(tab,email,role):
            visit(tab,"/login")
            tab.locator("#email").fill(email)
            tab.locator("#password").fill(password)
            tab.get_by_role("button",name="Masuk",exact=True).click()
            tab.wait_for_url("**/"+role+"/dashboard")

        def shot(tab,name):
            tab.evaluate("document.fonts.ready")
            tab.screenshot(path=SHOTS/f"stage-06-{name}.png",full_page=True,animations="disabled")

        def book(tab,slug,names,paid=True):
            visit(tab,"/events/"+slug)
            tab.locator("[data-price-cents]").first.fill(str(len(names)))
            tab.get_by_role("button",name="Lanjut ke Checkout").click()
            tab.wait_for_url("**/customer/checkout/"+slug)
            for index,name in enumerate(names):
                tab.locator("[data-participant-name]").nth(index).fill(name)
            tab.get_by_role("button",name="Konfirmasi Pemesanan").click()
            tab.wait_for_url(re.compile(r"/customer/bookings/TK-[0-9A-F]+$"))
            code = tab.url.rsplit("/",1)[-1]
            if paid:
                tab.get_by_role("link",name="Buka Pembayaran").click()
                tab.locator("#method").select_option("qris")
                tab.get_by_role("button",name="Mulai Pembayaran").click()
                tab.get_by_role("button",name="Simulasikan Pembayaran Berhasil").click()
                tab.get_by_role("link",name="Lihat E-Ticket").wait_for()
            return code

        customer = page(390)
        login(customer,"customer1@tiketin.example.test","customer")
        book(customer,"gema-panggung-surabaya",["Peserta Laporan Satu","Peserta Laporan Dua"])
        book(customer,"temu-sepeda-kota",["Peserta Gratis"],paid=False)
        visit(customer,"/customer/dashboard")
        expect(customer.get_by_text("Event Mendatang dari Pemesanan Lunas")).to_be_visible()
        expect(customer.get_by_text("E-Ticket Aktif",exact=True).locator("..").locator("dd")).to_have_text("3")
        shot(customer,"customer-mobile")
        customer.get_by_role("link",name="Buka Tiket Saya",exact=True).click()
        expect(customer.get_by_role("heading",name="Tiket Saya")).to_be_visible()
        assert customer.request.get(URL+"/admin/reports/sales/pdf").status == 403

        second = page()
        login(second,"customer2@tiketin.example.test","customer")
        code = book(second,"forum-kreator-digital",["Peserta Event Lain"])
        bid = int(sql(f"SELECT id FROM bookings WHERE booking_code='{code}'"))
        sql(f"""UPDATE bookings SET payment_provider='midtrans' WHERE id={bid};
            UPDATE payments SET provider='midtrans' WHERE booking_id={bid};""")
        paid_event = int(sql("SELECT id FROM events WHERE slug='gema-panggung-surabaya'"))
        foreign_event = int(sql("SELECT id FROM events WHERE slug='forum-kreator-digital'"))
        now = datetime.now(JAKARTA)
        gate_date = (now + timedelta(minutes=10)).date().isoformat()
        sale_date = sql(f"""SELECT DATE(p.paid_at) FROM payments p JOIN bookings b ON b.id=p.booking_id
            WHERE b.event_id={paid_event} AND p.payment_status='paid'""")

        officer = page(390)
        login(officer,"officer1@tiketin.example.test","officer")
        visit(officer,f"/officer/dashboard?event={paid_event}")
        officer.get_by_role("link",name="Pindai atau Masukkan Kode").click()
        officer.wait_for_url(f"**/officer/attendance/{paid_event}")
        expect(officer.get_by_text("Check-in belum dibuka atau sudah ditutup.")).to_be_visible()
        sql(f"UPDATE events SET event_date='{gate_date}',start_time='00:00:00',end_time='23:59:59' WHERE id={paid_event}")
        visit(officer,f"/officer/attendance/{paid_event}")
        token = sql(f"SELECT ticket_code FROM e_tickets WHERE event_id={paid_event} ORDER BY id LIMIT 1")
        officer.locator("#ticket-code").fill(token)
        officer.get_by_role("button",name="Catat Check-in").click()
        expect(officer.locator("[data-scan-status]")).to_contain_text("Check-in berhasil.")
        visit(officer,f"/officer/dashboard?event={paid_event}")
        expect(officer.get_by_text("50,0%",exact=True)).to_be_visible()
        shot(officer,"officer-mobile")
        assert officer.request.get(URL+f"/officer/dashboard?event={foreign_event}").status == 404

        admin = page()
        login(admin,"s4-admin@example.test","admin")
        expect(admin.locator("canvas[data-rendered='true']")).to_have_count(2)
        assert admin.locator("meter").count() >= 2
        expect(admin.get_by_text("Nilai Transaksi Simulasi",exact=True).locator("..").locator("dd")).to_have_text("Rp 300.000")
        expect(admin.get_by_text("Nilai Transaksi Sandbox",exact=True).locator("..").locator("dd")).to_have_text("Rp 75.000")
        shot(admin,"admin-dashboard")
        admin.get_by_role("link",name="Laporan Penjualan",exact=True).click()
        admin.wait_for_url("**/admin/reports/sales?**")
        admin.locator("#report-from").fill(sale_date)
        admin.locator("#report-to").fill(sale_date)
        admin.locator("#report-event").select_option(str(paid_event))
        admin.get_by_role("button",name="Terapkan Filter").click()
        footer = admin.locator("tfoot tr")
        expect(footer).to_contain_text("Rp 300.000")
        assert "Forum Kreator Digital" not in admin.locator("tbody").inner_text()
        displayed = [cell.inner_text() for cell in footer.locator("th,td").all()]
        shot(admin,"laporan-terfilter")
        with admin.expect_download() as csv_file:
            admin.get_by_role("link",name="Unduh CSV").click()
        lines = csv_file.value.path().read_text(encoding="utf-8-sig").splitlines()
        assert list(csv.reader(lines))[-1] == displayed
        with admin.expect_download() as pdf_file:
            admin.get_by_role("link",name="Unduh PDF").click()
        with pymupdf.open(pdf_file.value.path()) as pdf:
            assert len(pdf) == 1
            content = pdf[0].get_text()
            assert all(value in content for value in displayed if value),content
            pdf[0].get_pixmap(matrix=pymupdf.Matrix(1.6,1.6)).save(SHOTS/"stage-06-laporan-pdf.png")
        admin.set_viewport_size({"width":390,"height":844})
        visit(admin,"/admin/reports/attendance?from=2002-01-02&to=2002-01-02")
        expect(admin.get_by_text("Tidak ada data untuk filter ini.")).to_be_visible()
        expect(admin.locator("tfoot")).to_contain_text("0,0%")
        shot(admin,"laporan-kosong-mobile")

        organizer = page()
        login(organizer,"organizer1@tiketin.example.test","organizer")
        expect(organizer.get_by_text("Nilai Transaksi Sandbox",exact=True).locator("..").locator("dd")).to_have_text("Rp 0")
        shot(organizer,"organizer-dashboard")
        organizer.get_by_role("link",name="Laporan Kehadiran",exact=True).click()
        expect(organizer.locator("tfoot")).to_contain_text("33,3%")
        assert organizer.request.get(URL+f"/organizer/reports/attendance/pdf?event={foreign_event}").status == 404
        assert "Forum Kreator Digital" not in organizer.locator("tbody").inner_text()
        shot(organizer,"kehadiran-organizer")
        assert not errors,errors
        print("Chrome: empat peran, grafik aktual, filter tanggal/event, akses ditolak, CSV dan PDF cocok dengan total halaman.")
        browser.close()


def inspect_query_plan():
    plan = sql("""EXPLAIN SELECT e.id, SUM(p.amount) FROM bookings b
        JOIN events e ON e.id=b.event_id LEFT JOIN payments p ON p.settled_booking_id=b.id
        AND p.payment_status='paid' AND p.amount=b.total_amount AND p.provider=b.payment_provider
        WHERE e.deleted_at IS NULL AND b.booking_date >= CURRENT_DATE - INTERVAL 30 DAY GROUP BY e.id""")
    steps = [line.split("\t") for line in plan.splitlines()]
    assert any(row[2] == "p" and row[5] == "settled_booking_id" for row in steps), plan
    print("EXPLAIN: indeks unik settled_booking_id dipakai untuk join settlement.")


def verify_reports(spark):
    assert spark[-1] == "spark"
    assert sql("SELECT COUNT(*) FROM check_ins") == "1"


if __name__ == "__main__":
    run_isolated(browser_flow, inspect_query_plan, verify_reports, stage=6)
