"""Exercise the real Stage 5 portal, Chrome QR scanner, and MariaDB concurrency."""
import base64
from datetime import datetime, timedelta
from pathlib import Path
import re
import secrets
import subprocess
import tempfile

from playwright.sync_api import expect, sync_playwright
import pymupdf

from stage04_verify import JAKARTA, SHOTS, URL, finish, fixture, race, run_isolated, sql, worker


PAID_SLUG = "gema-panggung-surabaya"
FREE_SLUG = "temu-sepeda-kota"


def event_id(slug):
    return int(sql(f"SELECT id FROM events WHERE slug='{slug}'"))


def tickets(slug):
    result = sql(f"""SELECT t.id,t.ticket_code,i.booking_id FROM e_tickets t
           JOIN booking_attendees a ON a.id=t.booking_attendee_id
           JOIN booking_items i ON i.id=a.booking_item_id JOIN events e ON e.id=t.event_id
           WHERE e.slug='{slug}' ORDER BY t.id""")
    return [line.split("\t") for line in result.splitlines()]


def browser_flow(password):
    with tempfile.TemporaryDirectory(prefix="tiketin-gate-") as temp, sync_playwright() as play:
        browser = play.chromium.launch(channel="chrome", headless=True)
        errors = []

        def page(engine=browser, width=1440):
            context = engine.new_context(viewport={"width": width, "height": 900}, accept_downloads=True)
            tab = context.new_page()
            tab.on("pageerror", lambda error: errors.append(str(error)))
            tab.on("response", lambda response: errors.append(response.url)
                   if response.status >= 400 and response.request.resource_type in {"image","font","stylesheet","script"} else None)
            return tab

        def visit(tab, path):
            response = tab.goto(URL + path)
            assert response.status == 200, (path, response.status)
            assert tab.evaluate("document.documentElement.scrollWidth === document.documentElement.clientWidth"), path

        def login(tab, email, role):
            visit(tab, "/login")
            tab.locator("#email").fill(email)
            tab.locator("#password").fill(password)
            tab.get_by_role("button", name="Masuk", exact=True).click()
            tab.wait_for_url("**/" + role + "/dashboard")

        def screenshot(tab, name):
            tab.evaluate("document.fonts.ready")
            ticket_credentials = tab.locator("main .font-monospace, img[alt^='QR untuk'], [data-scanner] video")
            tab.screenshot(path=SHOTS/f"stage-05-{name}.png", full_page=True, animations="disabled",
                           mask=[ticket_credentials], mask_color="#123B72")

        def booking(tab, slug, participants):
            visit(tab, "/events/" + slug)
            tab.locator("[data-price-cents]").first.fill(str(len(participants)))
            tab.get_by_role("button", name="Lanjut ke Checkout").click()
            tab.wait_for_url("**/customer/checkout/" + slug)
            for index, participant in enumerate(participants):
                tab.locator("[data-participant-name]").nth(index).fill(participant)
            tab.get_by_role("button", name="Konfirmasi Pemesanan").click()
            tab.wait_for_url(re.compile(r"/customer/bookings/TK-[0-9A-F]+$"))
            return tab.url.rsplit("/",1)[-1]

        customer = page()
        login(customer, "customer1@tiketin.example.test", "customer")
        paid = booking(customer, PAID_SLUG, ["Peserta Manual", "Peserta Kamera", "Peserta Serentak"])
        customer.get_by_role("link", name="Buka Pembayaran").click()
        customer.locator("#method").select_option("qris")
        customer.get_by_role("button", name="Mulai Pembayaran").click()
        customer.get_by_role("button", name="Simulasikan Pembayaran Berhasil").click()
        customer.get_by_role("link", name="Bukti Transaksi").click()
        customer.get_by_role("link", name="Lihat E-Ticket").click()
        expect(customer.get_by_role("heading", name="Tiket Saya")).to_be_visible()
        assert paid in customer.locator("main").inner_text()
        assert len(tickets(PAID_SLUG)) == 3
        free = booking(customer, FREE_SLUG, ["Peserta Gratis"])
        customer.get_by_role("link", name="Lihat E-Ticket").click()
        expect(customer.get_by_role("link", name="Buka tiket untuk Peserta Gratis")).to_be_visible()
        assert free in customer.locator("main").inner_text()
        assert len(tickets(FREE_SLUG)) == 1

        visit(customer, "/customer/tickets")
        expect(customer.get_by_role("link", name=re.compile("Buka tiket untuk"))).to_have_count(4)
        screenshot(customer, "tiket-saya")
        customer.get_by_role("link", name="Buka tiket untuk Peserta Kamera").click()
        customer.get_by_role("heading", name="QR Check-in").wait_for()
        customer.locator("img[alt^='QR untuk']").evaluate("image => image.decode()")
        camera_id, camera_code, _ = tickets(PAID_SLUG)[1]
        assert customer.url.endswith("/" + camera_id)
        screenshot(customer, "detail-tiket")
        customer.set_viewport_size({"width":390,"height":844})
        visit(customer, "/customer/tickets/" + camera_id)
        screenshot(customer, "tiket-mobile")
        with customer.expect_download() as grab:
            customer.get_by_role("link", name="Unduh PDF").click()
        document = grab.value
        assert document.suggested_filename.endswith(".pdf")
        with pymupdf.open(document.path()) as pdf:
            assert len(pdf) == 1
            text = pdf[0].get_text()
            assert all(word in text for word in ["Gema Panggung Surabaya", "Peserta Kamera", camera_code, "Cak Durasim"])
            raster = pdf[0].get_pixmap(matrix=pymupdf.Matrix(2,2)).tobytes("png")
            for area in pdf[0].search_for(camera_code):
                pdf[0].add_redact_annot(area, fill=(0.07, 0.23, 0.45))
            for image_info in pdf[0].get_images():
                for area in pdf[0].get_image_rects(image_info[0]):
                    pdf[0].add_redact_annot(area, fill=(0.07, 0.23, 0.45))
            pdf[0].apply_redactions()
            pdf[0].get_pixmap(matrix=pymupdf.Matrix(2,2)).save(SHOTS/"stage-05-tiket-pdf.png")
        customer.add_script_tag(url=URL+"/assets/vendor/jsQR.js")
        decode = """async (src) => {
            const image = new Image();
            image.src = src;
            await image.decode();
            const canvas = document.createElement('canvas');
            canvas.width = image.width;
            canvas.height = image.height;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(image, 0, 0);
            const pixels = ctx.getImageData(0, 0, canvas.width, canvas.height);
            return window.jsQR(pixels.data, pixels.width, pixels.height, {inversionAttempts:'dontInvert'})?.data;
        }"""
        payload = customer.evaluate(decode, customer.locator("img[alt^='QR untuk']").get_attribute("src"))
        assert re.fullmatch(r"TIKETIN:1:[a-f0-9]{64}", payload)
        assert customer.evaluate(decode, "data:image/png;base64,"+base64.b64encode(raster).decode()) == payload

        other = page()
        login(other, "customer2@tiketin.example.test", "customer")
        assert "Peserta Kamera" not in other.request.get(URL+"/customer/tickets").text()
        for suffix in ["", "/qr", "/pdf"]:
            assert other.request.get(URL+"/customer/tickets/"+camera_id+suffix).status == 404
        assert other.request.get(URL+"/officer/attendance").status == 403

        paid_event, free_event = event_id(PAID_SLUG), event_id(FREE_SLUG)
        date = datetime.now(JAKARTA).date()
        sql(f"UPDATE events SET event_date='{date}',start_time='00:00:00',end_time='23:59:59' WHERE id IN ({paid_event},{free_event})")
        officer = page(width=390)
        login(officer, "officer1@tiketin.example.test", "officer")
        officer.get_by_role("link", name="Buka Check-in").click()
        officer.get_by_role("link", name="Gema Panggung Surabaya", exact=True).click()
        officer.wait_for_url("**/officer/attendance/"+str(paid_event))
        screenshot(officer, "check-in-mobile")
        def submit(tab, value, message):
            tab.locator("#ticket-code").fill(value)
            tab.get_by_role("button", name="Catat Check-in").click()
            expect(tab.locator("[data-scan-status]")).to_contain_text(message)

        # Interactive server validation with a rolling CSRF token.
        manual_id, manual_code, _ = tickets(PAID_SLUG)[0]
        submit(officer, manual_code, "Check-in berhasil.")
        submit(officer, manual_code, "Tiket sudah digunakan.")
        visit(officer, f"/officer/attendance/{free_event}")
        submit(officer, manual_code, "event yang berbeda")
        submit(officer, "invalid", "tidak valid")
        foreign_event = event_id("forum-kreator-digital")
        assert officer.request.get(URL+f"/officer/attendance/{foreign_event}").status == 404
        assert officer.request.post(URL+f"/officer/attendance/{paid_event}/check", form={"credential": manual_code}).status == 403

        png = customer.request.get(URL+f"/customer/tickets/{camera_id}/qr")
        assert png.status == 200
        qr_file = Path(temp)/"qr.png"
        qr_file.write_bytes(png.body())
        video_file = Path(temp)/"camera.y4m"
        subprocess.run(["ffmpeg","-hide_banner","-loglevel","error","-loop","1","-i",str(qr_file),"-t","2",
                        "-vf","scale=360:360:flags=neighbor,pad=640:480:140:60:color=white","-r","15",
                        "-pix_fmt","yuv420p",str(video_file)],check=True,capture_output=True)
        camera = play.chromium.launch(channel="chrome", headless=True, args=[
            "--use-fake-device-for-media-stream", "--use-fake-ui-for-media-stream",
            "--use-file-for-fake-video-capture="+str(video_file)
        ])
        gate = page(camera)
        login(gate, "officer1@tiketin.example.test", "officer")
        visit(gate, f"/officer/attendance/{paid_event}")
        gate.get_by_role("button", name="Nyalakan Kamera").click()
        expect(gate.locator("[data-scan-status]")).to_contain_text("Check-in berhasil.",timeout=12000)
        screenshot(gate,"scan-qr")
        camera.close()
        assert sql(f"SELECT COUNT(*) FROM check_ins WHERE e_ticket_id IN ({manual_id},{camera_id})") == "2"

        organizer = page()
        login(organizer, "organizer1@tiketin.example.test", "organizer")
        visit(organizer, f"/organizer/attendance/{paid_event}")
        expect(organizer.get_by_text("Peserta Kamera",exact=True)).to_be_visible()
        expect(organizer.get_by_role("button",name="Catat Check-in")).to_have_count(0)
        screenshot(organizer,"kehadiran-organizer")
        outsider = page()
        login(outsider, "organizer2@tiketin.example.test", "organizer")
        assert outsider.request.get(URL+f"/organizer/attendance/{paid_event}").status == 404

        admin = page()
        login(admin, "s4-admin@example.test", "admin")
        visit(admin, f"/admin/attendance/{paid_event}")
        expect(admin.get_by_text("Peserta Kamera",exact=True)).to_be_visible()
        screenshot(admin,"kehadiran-admin")
        assert not errors, errors
        browser.close()
        print("Chrome: paid + free, PNG dan PDF terbaca, kamera fixture, manual, duplicate, wrong-event dan scope empat peran.")


def live_races():
    free_id, _, booking_id = tickets(FREE_SLUG)[0]
    sql(f"DELETE FROM e_tickets WHERE id={int(free_id)}")
    event = event_id(FREE_SLUG)
    job = {"type":"issue","event":event,"booking":int(booking_id),"actor":"customer1@tiketin.example.test"}
    issued = race(event, [job, job])
    assert sorted(result["result"] for result in issued) == [0,1], issued
    assert len(tickets(FREE_SLUG)) == 1
    assert sql(f"SELECT COUNT(*) FROM payments WHERE booking_id={int(booking_id)} AND payment_status='paid'") == "1"
    print("Konkurensi penerbitan: 2 proses, hanya 1 tiket diterbitkan, settlement tetap 1.")

    event = event_id(PAID_SLUG)
    ticket_id, code, _ = tickets(PAID_SLUG)[2]
    job = {"type":"checkin","event":event,"credential":code,"actor":"officer1@tiketin.example.test"}
    checked = race(event, [job, job])
    assert sorted(result["result"]["code"] for result in checked) == ["accepted","used"], checked
    assert sql(f"SELECT COUNT(*) FROM check_ins WHERE e_ticket_id={int(ticket_id)}") == "1"
    assert sql(f"SELECT status FROM e_tickets WHERE id={int(ticket_id)}") == "used"
    print("Konkurensi check-in: 2 proses, 1 berhasil dan 1 used, 1 baris kehadiran.")

    event, categories = fixture(51, [2])
    category = categories[0]
    actor = "customer1@tiketin.example.test"

    def execute(job):
        process = worker(job)
        process.stdin.write("go\n")
        process.stdin.flush()
        return finish(process)

    booking = execute({"type":"book","event":event,"actor":actor,"key":secrets.token_hex(16),
                       "selection":{category:2},"prices":{category:1000000},
                       "participants":{category:[{"name":"Peserta Rollback Satu","email":""},
                                                 {"name":"Peserta Rollback Dua","email":""}]}})
    assert booking["ok"]
    code = booking["result"]
    booking_id = int(sql(f"SELECT id FROM bookings WHERE booking_code='{code}'"))
    payment = int(sql(f"""INSERT INTO payments (booking_id,payment_reference,payment_method,amount,provider,provider_state,created_at,updated_at)
        VALUES ({booking_id},'SIM-STAGE5-ROLLBACK','va',20000,'simulation','pending',NOW(),NOW()); SELECT LAST_INSERT_ID();"""))
    job = {"type":"settle_rollback","event":event,"actor":actor,"booking":booking_id,"payment":payment}
    failure = execute(job)
    assert not failure["ok"] and "setelah tiket ditulis" in failure["result"], failure
    assert sql(f"SELECT status FROM bookings WHERE id={booking_id}") == "pending"
    assert sql(f"SELECT payment_status FROM payments WHERE id={payment}") == "pending"
    assert sql(f"SELECT CONCAT(reserved_qty,':',sold_qty) FROM ticket_categories WHERE id={category}") == "2:0"
    assert tickets("race-51") == []
    assert execute(job | {"type":"simulate"})["result"] == "paid"
    assert len(tickets("race-51")) == 2
    print("Rollback penerbitan: kegagalan saat insert tiket membatalkan stok, pembayaran, dan tiket parsial.")


def verify_recovery_cli(spark):
    free_id, _, booking_id = tickets(FREE_SLUG)[0]
    sql(f"DELETE FROM e_tickets WHERE id={int(free_id)}")
    code = sql(f"SELECT booking_code FROM bookings WHERE id={int(booking_id)}")
    for expected in ["tiket diterbitkan 1","tiket diterbitkan 0"]:
        run = subprocess.run(spark+["tiketin:issue-tickets",code],capture_output=True,check=True)
        assert expected.encode() in run.stdout, run.stdout
    print("CLI recovery: menerbitkan satu tiket yang hilang, pengulangan menerbitkan nol.")


if __name__ == "__main__":
    run_isolated(browser_flow, live_races, verify_recovery_cli, stage=5)
