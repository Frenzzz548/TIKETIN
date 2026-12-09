"""Acceptance test for the final academic release, with stage regressions."""
import argparse
import csv
from datetime import datetime, timedelta
from pathlib import Path
import re
from tempfile import TemporaryDirectory
from urllib.parse import urlencode

import pymupdf
from playwright.sync_api import expect, sync_playwright

import stage04_verify as booking_qa
import stage05_verify as ticket_qa
from stage04_verify import JAKARTA, SHOTS, URL, run_isolated, sql


def verify_release(password):
    with sync_playwright() as play:
        browser = play.chromium.launch(channel="chrome", headless=True)
        errors = []

        def page(width=1440):
            context = browser.new_context(viewport={"width": width, "height": 900},
                                          locale="id-ID", accept_downloads=True)
            tab = context.new_page()
            tab.on("pageerror", lambda error: errors.append(str(error)))
            tab.on("response", lambda response: errors.append(response.url)
                   if response.status >= 400 and response.request.resource_type in {"image","font","script","stylesheet"} else None)
            return tab

        def visit(tab, path):
            response = tab.goto(URL + path)
            assert response.status == 200, (path, response.status)
            assert tab.evaluate("document.documentElement.scrollWidth === document.documentElement.clientWidth"), path

        def screenshot(tab, name):
            tab.evaluate("document.fonts.ready")
            tab.screenshot(path=SHOTS / f"stage-07-{name}.png", full_page=True, animations="disabled")

        def login(tab, email, role):
            visit(tab,"/login")
            tab.locator("#email").fill(email)
            tab.locator("#password").fill(password)
            tab.get_by_role("button",name="Masuk",exact=True).click()
            tab.wait_for_url("**/" + role + "/dashboard")

        def fields(tab, values):
            for key, value in values.items():
                tab.locator("#" + key).fill(value)

        now = datetime.now(JAKARTA)
        proposed = now.date() + timedelta(days=1)
        title = "Forum PBKK Nusantara"
        organizer_id = sql("SELECT id FROM users WHERE email='organizer1@tiketin.example.test'")
        officer_id = sql("SELECT id FROM users WHERE email='officer1@tiketin.example.test'")
        category_id = sql("SELECT MIN(id) FROM event_categories")
        admin = page()
        login(admin,"s4-admin@example.test","admin")
        visit(admin,"/admin/events/create")
        fields(admin, {"event_name":title,"description":"Event fiktif untuk verifikasi alur TIKETIN.",
                       "event_date":proposed.isoformat(),"start_time":"16:00","end_time":"18:00",
                       "venue":"Aula Demo PBKK","address":"Kampus Demo, Surabaya"})
        admin.locator("#category_id").select_option(category_id)
        admin.locator("#organizer_id").select_option(organizer_id)
        admin.get_by_role("button",name="Simpan Event").click()
        admin.wait_for_url(re.compile(r"/admin/events/[0-9]+$"))
        event_id, slug = sql(f"SELECT id,slug FROM events WHERE event_name='{title}'").split("\t")
        expect(admin.get_by_text(title,exact=True).first).to_be_visible()

        organizer = page(834)
        login(organizer,"organizer1@tiketin.example.test","organizer")
        visit(organizer,f"/organizer/events/{event_id}/tickets")
        fields(organizer, {"ticket_name":"Reguler PBKK","price":"35000","quota":"16","max_per_order":"4",
                           "sale_start":(now - timedelta(hours=1)).strftime("%Y-%m-%dT%H:%M"),
                           "sale_end":proposed.isoformat()+"T14:00"})
        organizer.get_by_role("button",name="Simpan Tiket").click()
        expect(organizer.get_by_text("Reguler PBKK",exact=True)).to_be_visible()
        expect(organizer.get_by_role("cell", name=re.compile(r"^Menunggu penerbitan event\b"))).to_be_visible()
        menu = organizer.get_by_role("button", name="Menu", exact=True)
        navigation = organizer.locator("#portal-navigation")
        menu.click()
        expect(navigation).to_have_class(re.compile(r"\bshow\b"))
        menu.click()
        expect(navigation).to_be_hidden()
        inventory = organizer.locator(".table-responsive")
        assert inventory.evaluate("table => table.scrollWidth === table.clientWidth")
        screenshot(organizer,"kategori-tiket-tablet")
        visit(organizer,f"/organizer/events/{event_id}/assignments")
        organizer.locator("#officer_id").select_option(officer_id)
        organizer.get_by_role("button",name="Tugaskan",exact=True).click()
        expect(organizer.get_by_text("Raka Wisesa · Aktif",exact=True)).to_be_visible()
        visit(organizer,f"/organizer/events/{event_id}")
        organizer.get_by_role("button",name="Terbitkan",exact=True).click()
        expect(organizer.get_by_role("button", name="Arsipkan", exact=True)).to_be_visible()
        assert sql(f"SELECT status FROM events WHERE id={event_id}") == "published"

        customer = page(390)
        visit(customer,"/register")
        fields(customer,{"name":"Customer Uji PBKK","email":"s7-customer@example.test","password":password,"confirmation":password})
        customer.get_by_role("button",name="Daftar",exact=True).click()
        customer.wait_for_url("**/login")
        login(customer,"s7-customer@example.test","customer")
        visit(customer,"/events?" + urlencode({"q":title}))
        customer.get_by_role("link",name=title,exact=True).click()
        customer.wait_for_url("**/events/"+slug)
        expect(customer.get_by_text("Rp 35.000",exact=True).first).to_be_visible()
        screenshot(customer,"event-mobile")
        customer.locator("[data-price-cents]").first.fill("2")
        customer.get_by_role("button",name="Lanjut ke Checkout").click()
        customer.wait_for_url("**/customer/checkout/"+slug)
        for index,name in enumerate(["Peserta Uji Satu","Peserta Uji Dua"]):
            customer.locator("[data-participant-name]").nth(index).fill(name)
        customer.get_by_role("button",name="Konfirmasi Pemesanan").click()
        customer.wait_for_url(re.compile(r"/customer/bookings/TK-[0-9A-F]+$"))
        customer.get_by_role("link",name="Buka Pembayaran").click()
        customer.locator("#method").select_option("qris")
        customer.get_by_role("button",name="Mulai Pembayaran").click()
        customer.get_by_role("button",name="Simulasikan Pembayaran Berhasil").click()
        customer.get_by_role("link",name="Bukti Transaksi").click()
        expect(customer.get_by_text("BUKTI TRANSAKSI SIMULASI",exact=True)).to_be_visible()
        customer.get_by_role("link",name="Lihat E-Ticket").click()
        expect(customer.get_by_role("link",name=re.compile("Buka tiket untuk"))).to_have_count(2)
        customer.get_by_role("link",name="Buka tiket untuk Peserta Uji Satu").click()
        expect(customer.get_by_role("heading",name="QR Check-in")).to_be_visible()
        with customer.expect_download() as result:
            customer.get_by_role("link",name="Unduh PDF").click()
        with pymupdf.open(result.value.path()) as pdf:
            text = "".join(p.get_text() for p in pdf)
            assert title in text and "Peserta Uji Satu" in text and len(pdf[0].get_images()) == 1
        assert customer.request.get(URL + f"/admin/reports/attendance/csv?event={event_id}").status == 403
        assert customer.request.get(URL + f"/officer/attendance/{event_id}").status == 403

        gate_date = (datetime.now(JAKARTA) + timedelta(minutes=10)).date().isoformat()
        # Move only the fixture schedule to exercise the check-in window during playback.
        sql(f"UPDATE events SET event_date='{gate_date}',start_time='00:00:00',end_time='23:59:59' WHERE id={event_id}")
        officer = page(390)
        login(officer,"officer1@tiketin.example.test","officer")
        visit(officer,f"/officer/dashboard?event={event_id}")
        officer.get_by_role("link",name="Pindai atau Masukkan Kode").click()
        officer.wait_for_url(f"**/officer/attendance/{event_id}")
        credential = sql(f"SELECT ticket_code FROM e_tickets WHERE event_id={event_id} ORDER BY id LIMIT 1")
        for message in ["Check-in berhasil.", "Tiket sudah digunakan."]:
            officer.locator("#ticket-code").fill(credential)
            officer.get_by_role("button",name="Catat Check-in").click()
            expect(officer.locator("[data-scan-status]")).to_contain_text(message)
        visit(officer,f"/officer/attendance/{event_id}")
        expect(officer.get_by_text("Peserta tercakup", exact=True)).to_be_visible()
        table = officer.locator(".table-responsive")
        assert table.evaluate("table => { table.scrollLeft = table.scrollWidth; return table.scrollLeft > 0; }")
        table.evaluate("table => table.scrollLeft = 0")
        screenshot(officer,"checkin-mobile")
        assert sql(f"SELECT COUNT(*) FROM check_ins WHERE event_id={event_id}") == "1"

        for kind in ["sales","revenue","bookings","payments","events","attendance","participants"]:
            report = f"/admin/reports/{kind}"
            visit(admin,report+"?"+urlencode({"event":event_id}))
            expect(admin.locator("tfoot")).to_contain_text("Total periode")
            cells = [cell.inner_text() for cell in admin.locator("tfoot tr").locator("th,td").all()]
            assert any(cell not in {"","0","0,0%","Rp 0","Total periode"} for cell in cells), (kind,cells)
            with admin.expect_download() as csv_file:
                admin.get_by_role("link",name="Unduh CSV").click()
            csv_lines = csv_file.value.path().read_text(encoding="utf-8-sig").splitlines()
            assert list(csv.reader(csv_lines))[-1] == cells
            with admin.expect_download() as pdf_file:
                admin.get_by_role("link",name="Unduh PDF").click()
            with pymupdf.open(pdf_file.value.path()) as pdf:
                text = "".join(p.get_text() for p in pdf)
                assert title in text and all(cell in text for cell in cells if cell),(kind,cells)
        visit(admin,f"/admin/reports/sales?event={event_id}")
        expect(admin.locator("tfoot")).to_contain_text("Rp 70.000")
        screenshot(admin,"rekonsiliasi-laporan")

        visit(organizer,f"/organizer/reports/sales?event={event_id}")
        expect(organizer.locator("tfoot")).to_contain_text("Rp 70.000")
        visit(organizer,f"/organizer/reports/attendance?event={event_id}")
        expect(organizer.locator("tfoot")).to_contain_text("50,0%")
        foreign_event = sql("SELECT id FROM events WHERE slug='forum-kreator-digital'")
        assert organizer.request.get(URL+f"/organizer/reports/sales/pdf?event={foreign_event}").status == 404
        visit(organizer,f"/organizer/events/{event_id}")
        organizer.once("dialog",lambda dialog: dialog.accept())
        organizer.get_by_role("button",name="Arsipkan",exact=True).click()
        assert sql(f"SELECT status FROM events WHERE id={event_id}") == "archived"
        assert customer.request.get(URL + "/events/" + slug).status == 404
        assert sql(f"SELECT COUNT(*) FROM e_tickets WHERE event_id={event_id}") == "2"
        assert not errors,errors
        browser.close()
        print("Chrome end-to-end: 1440/834/390 px, event, registrasi, booking, dua e-ticket, PDF, check-in, arsip, tujuh laporan CSV/PDF.")


def verify_no_additional_fixtures():
    pass


def verify_no_cli(spark):
    assert spark[-1] == "spark"


def previous_flows():
    with TemporaryDirectory(prefix="tiketin-qa-stage07-") as folder:
        booking_qa.SHOTS = Path(folder)
        ticket_qa.SHOTS = Path(folder)
        run_isolated(booking_qa.browser_flow, booking_qa.races, booking_qa.expiry_command, stage=7)
        run_isolated(ticket_qa.browser_flow, ticket_qa.live_races, ticket_qa.verify_recovery_cli, stage=7)


if __name__ == "__main__":
    options = argparse.ArgumentParser()
    options.add_argument("--previous", action="store_true", help="Ulangi alur pembayaran dan check-in dari tahap terdahulu.")
    options.add_argument("--previous-only", action="store_true")
    args = options.parse_args()
    if not args.previous_only:
        run_isolated(verify_release, verify_no_additional_fixtures, verify_no_cli, stage=7)
    if args.previous or args.previous_only:
        previous_flows()
