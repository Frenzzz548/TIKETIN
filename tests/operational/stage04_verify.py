"""Run the Stage 4 browser workflow and independent-connection races on an empty test schema."""

import json
import os
from pathlib import Path
import re
import secrets
import socket
import subprocess
import time
import urllib.request
from datetime import datetime, timezone, timedelta

from playwright.sync_api import expect, sync_playwright

ROOT = Path.cwd()
URL = "http://127.0.0.1:8081"
JAKARTA = timezone(timedelta(hours=7))
NOW = datetime.now(JAKARTA)
SHOTS = ROOT / "docs/screenshots"
CLIENT = ["C:/xampp/mysql/bin/mysql.exe", "--protocol=TCP", "-h", "127.0.0.1", "-P", "3307", "-u", "root",
          "--batch", "--skip-column-names", "db_tiketin_test"]
DATA = ["payment_logs","activity_logs","check_ins","e_tickets","payments","booking_attendees","booking_items","bookings",
        "event_officers","ticket_categories","events","users","event_categories","roles"]


def sql(statement):
    return subprocess.run(CLIENT, input=statement, text=True, capture_output=True, check=True).stdout.strip()


def timestamp(value):
    return value.strftime("%Y-%m-%d %H:%M:%S")


def screenshot(page, name):
    page.evaluate("document.fonts.ready")
    page.screenshot(path=SHOTS / ("stage-04-" + name + ".png"), full_page=True, animations="disabled")


def browser_flow(password):
    with sync_playwright() as play:
        browser = play.chromium.launch(channel="chrome", headless=True)
        errors = []

        def new():
            context = browser.new_context(viewport={"width": 1440, "height": 960})
            pg = context.new_page()
            pg.on("pageerror", lambda err: errors.append(str(err)))
            pg.on("console", lambda msg: errors.append(msg.text) if msg.type == "error" else None)
            pg.on("response", lambda res: errors.append(res.url) if res.status >= 400 and res.request.resource_type in ["image","font","stylesheet","script"] else None)
            return pg

        def visit(pg, path):
            response = pg.goto(URL + path)
            assert response.status == 200, (path, response.status)
            assert pg.evaluate("document.documentElement.scrollWidth === document.documentElement.clientWidth"), path

        def login(pg, email, role, next_path=None):
            assert pg.url.endswith("/login") or (pg.goto(URL+"/login").status == 200)
            pg.locator("#email").fill(email)
            pg.locator("#password").fill(password)
            pg.get_by_role("button", name="Masuk", exact=True).click()
            pg.wait_for_url("**" + (next_path or "/" + role + "/dashboard"))

        def select(pg, slug):
            visit(pg,"/events/" + slug)
            pg.locator("[data-price-cents]").first.fill("1")
            pg.get_by_role("button",name="Lanjut ke Checkout").click()

        def new_booking(pg,slug,participant="Peserta Demo"):
            select(pg,slug)
            pg.wait_for_url("**/customer/checkout/" + slug)
            pg.locator("[data-participant-name]").fill(participant)
            pg.get_by_role("button",name="Konfirmasi Pemesanan").click()
            pg.wait_for_url(re.compile(r"/customer/bookings/TK-[0-9A-F]+$"))
            return pg.url.split("/")[-1]

        def pay(pg,code,method):
            visit(pg,"/customer/bookings/" + code + "/payment")
            pg.locator("#method").select_option(method)
            pg.get_by_role("button", name="Mulai Pembayaran").click()
            pg.get_by_role("button", name="Simulasikan Pembayaran Berhasil").wait_for()

        def counts(code):
            return sql(f"""SELECT CONCAT(b.status,'|',t.reserved_qty,'|',t.sold_qty)
                FROM bookings b JOIN booking_items i ON i.booking_id=b.id
                JOIN ticket_categories t ON t.id=i.ticket_category_id WHERE b.booking_code='{code}'""")

        customer = new()
        visit(customer,"/events")
        customer.get_by_role("link", name="Gema Panggung Surabaya", exact=True).click()
        customer.locator("[data-price-cents]").first.fill("1")
        expect(customer.locator("[data-ticket-subtotal]")).to_have_text("Rp 150.000")
        screenshot(customer,"ticket-selection")
        customer.get_by_role("button", name="Lanjut ke Checkout").click()
        customer.wait_for_url("**/login")
        login(customer,"customer1@tiketin.example.test","customer","/customer/checkout/gema-panggung-surabaya")
        checkout_path = "/customer/checkout/gema-panggung-surabaya"
        screenshot(customer,"checkout")
        for width in (1440, 1024, 768, 390):
            customer.set_viewport_size({"width":width,"height":920})
            visit(customer,checkout_path)
            assert customer.get_by_role("heading", name="Data Peserta").is_visible()
            if width == 390:
                screenshot(customer,"checkout-mobile")
        customer.set_viewport_size({"width":1440,"height":960})
        customer.locator("[data-participant-name]").fill("x")
        customer.get_by_role("button",name="Konfirmasi Pemesanan").click()
        expect(customer.get_by_role("alert")).to_contain_text("Isi nama peserta")
        customer.get_by_role("button",name="Isi peserta pertama dengan data pemesan").click()
        assert customer.locator("[data-participant-name]").input_value()
        screenshot(customer,"participants")
        submitted = customer.locator("[data-booking-form]").evaluate("form => Object.fromEntries(new FormData(form))")
        customer.get_by_role("button",name="Konfirmasi Pemesanan").click()
        customer.wait_for_url(re.compile(r"/customer/bookings/TK-[0-9A-F]+$"))
        code = customer.url.split("/")[-1]
        assert counts(code) == "pending|1|0"
        screenshot(customer,"booking-pending")
        visit(customer,"/customer/dashboard")
        customer.get_by_role("link", name="Lanjut bayar").click()
        expect(customer.locator("[data-countdown]")).to_contain_text("Sisa waktu")
        visit(customer,"/customer/bookings/" + code)
        customer.get_by_role("link",name="Buka Pembayaran").click()
        expect(customer.locator("[data-countdown]")).to_contain_text("Sisa waktu")
        submitted["tiketin_csrf_token"] = customer.locator("input[name=tiketin_csrf_token]").first.input_value()
        replay = customer.context.request.post(URL + "/customer/bookings", form=submitted, max_redirects=0)
        assert replay.headers["location"].endswith(code) and counts(code) == "pending|1|0"
        pay(customer,code,"qris")
        screenshot(customer,"payment-simulation")
        for width in (1024, 768, 390):
            customer.set_viewport_size({"width":width,"height":920})
            visit(customer,"/customer/bookings/" + code + "/payment")
            assert customer.get_by_role("button", name="Simulasikan Pembayaran Berhasil").is_visible()
            if width == 390:
                screenshot(customer,"payment-mobile")
        customer.set_viewport_size({"width":1440,"height":960})
        customer.get_by_role("button",name="Simulasikan Pembayaran Berhasil").click()
        customer.get_by_role("link",name="Bukti Transaksi").wait_for()
        assert counts(code) == "paid|0|1"
        screenshot(customer,"payment-success")
        customer.get_by_role("link",name="Bukti Transaksi").click()
        customer.get_by_text("BUKTI TRANSAKSI SIMULASI",exact=True).wait_for()
        screenshot(customer,"payment-receipt")
        visit(customer,"/customer/bookings")
        screenshot(customer,"booking-history")
        visit(customer,"/customer/payments")

        other = new()
        login(other,"customer2@tiketin.example.test","customer")
        assert other.context.request.get(URL + "/customer/bookings/" + code).status == 404
        assert other.context.request.get(URL + "/customer/bookings/" + code + "/receipt").status == 404

        failed = new_booking(customer,"gema-panggung-surabaya")
        pay(customer,failed,"ewallet")
        customer.get_by_role("button",name="Simulasikan Pembayaran Gagal").click()
        customer.get_by_text("Percobaan simulasi gagal",exact=False).wait_for()
        assert counts(failed) == "pending|1|1"
        pay(customer,failed,"va")
        customer.once("dialog",lambda dialog: dialog.accept())
        customer.get_by_role("button",name="Batalkan Pemesanan").click()
        customer.get_by_text("Dibatalkan",exact=True).first.wait_for()
        assert counts(failed) == "cancelled|0|1"

        overdue = new_booking(customer,"gema-panggung-surabaya")
        now = datetime.now(JAKARTA)
        sql(f"UPDATE bookings SET booking_date='{timestamp(now-timedelta(minutes=20))}', expired_at='{timestamp(now-timedelta(minutes=1))}' WHERE booking_code='{overdue}'")
        visit(customer,"/customer/bookings/" + overdue + "/payment")
        assert counts(overdue) == "pending|1|1"
        customer.get_by_role("button", name="Periksa Status").click()
        customer.get_by_text("Kedaluwarsa",exact=True).first.wait_for()
        assert counts(overdue) == "expired|0|1"
        free = new_booking(customer,"temu-sepeda-kota")
        assert counts(free) == "paid|0|1"
        assert customer.get_by_role("link",name="Bukti Transaksi").is_visible()
        admin_overdue = new_booking(customer,"gema-panggung-surabaya")
        sql(f"UPDATE bookings SET booking_date='{timestamp(now-timedelta(minutes=20))}', expired_at='{timestamp(now-timedelta(minutes=1))}' WHERE booking_code='{admin_overdue}'")

        admin = new()
        login(admin,"s4-admin@example.test","admin")
        expect(admin.locator("dl > div").filter(has_text="Nilai Transaksi Simulasi")).to_contain_text("Rp 150.000")
        expect(admin.locator("dl > div").filter(has_text="Nilai Transaksi Sandbox")).to_contain_text("Rp 0")
        visit(admin,"/admin/bookings")
        screenshot(admin,"admin-bookings")
        visit(admin,"/admin/payments")
        screenshot(admin,"admin-payments")
        admin.get_by_role("link",name="Detail",exact=True).first.click()
        admin.get_by_role("heading",name="Detail Pembayaran").wait_for()
        visit(admin,"/admin/bookings/" + admin_overdue)
        admin.get_by_role("button", name="Periksa Kedaluwarsa").click()
        admin.get_by_text("Kedaluwarsa",exact=True).first.wait_for()
        assert counts(admin_overdue) == "expired|0|1"
        assert sql(f"""SELECT COUNT(*) FROM activity_logs a JOIN bookings b ON a.description=CONCAT('bookings.id=',b.id)
            JOIN users u ON u.id=a.user_id WHERE a.activity='booking.expired' AND b.booking_code='{admin_overdue}'
            AND u.email='s4-admin@example.test'""") == "1"
        organizer = new()
        login(organizer,"organizer1@tiketin.example.test","organizer")
        expect(organizer.locator("dl > div").filter(has_text="Nilai Transaksi Simulasi")).to_contain_text("Rp 150.000")
        visit(organizer,"/organizer/bookings")
        assert code in organizer.locator("main").inner_text()
        screenshot(organizer,"organizer-bookings")
        visit(organizer,"/organizer/bookings/" + code)
        assert "customer1@tiketin.example.test" not in organizer.locator("main").inner_text()
        visit(organizer,"/organizer/payments")
        outsider = new()
        login(outsider,"organizer2@tiketin.example.test","organizer")
        assert outsider.context.request.get(URL + "/organizer/bookings/" + code).status == 404
        officer = new()
        login(officer,"officer1@tiketin.example.test","officer")
        assert officer.context.request.get(URL + "/admin/payments").status == 403
        # A dedicated fixture verifies an exhausted event without modifying demo masters.
        _, sold_tickets = fixture(90, [1])
        sql(f"UPDATE ticket_categories SET quota=0 WHERE id={sold_tickets[0]}")
        visit(customer,"/events/race-90")
        assert customer.get_by_text("Rp 10.000 · Habis", exact=True).is_visible()
        assert not customer.locator("[data-price-cents]").count()
        assert not errors, errors
        assert sql("SELECT (SELECT COUNT(*) FROM e_tickets),(SELECT COUNT(*) FROM check_ins)") == "2\t0"
        browser.close()
        print("Chrome: 13 screenshots. Paid, fail/retry, cancel, expiry, free, sold-out, ownership, replay, dashboards and 4 viewports passed.")


def expiry_command(spark):
    pending = int(sql("SELECT COUNT(*) FROM bookings WHERE status='pending'"))
    assert 3 <= pending <= 6
    now = datetime.now(JAKARTA)
    sql(f"UPDATE bookings SET booking_date='{timestamp(now-timedelta(minutes=20))}', "
        f"expired_at='{timestamp(now-timedelta(minutes=1))}' WHERE status='pending'")
    first = subprocess.run(spark + ["tiketin:expire-bookings", "--limit", "10"], capture_output=True, check=True)
    assert f"kedaluwarsa {pending}".encode() in first.stdout, first.stdout
    second = subprocess.run(spark + ["tiketin:expire-bookings", "--limit", "10"], capture_output=True, check=True)
    assert b"Diperiksa 0" in second.stdout, second.stdout
    assert sql("SELECT COUNT(*) FROM bookings WHERE status='pending'") == "0"
    print(f"Expiry CLI: {pending} overdue fixtures closed in the first run, zero candidates in the second.")


def fixture(number, quotas):
    now = datetime.now(JAKARTA)
    date = (now + timedelta(days=15)).date()
    event = int(sql(f"""INSERT INTO events (organizer_id,category_id,event_name,slug,description,event_date,start_time,end_time,venue,address,status,created_at,updated_at)
        SELECT users.id,(SELECT MIN(id) FROM event_categories),'Race {number}','race-{number}','Event uji','{date}','14:00:00','18:00:00',
        'Ruang Uji','Surabaya','published','{timestamp(now)}','{timestamp(now)}' FROM users WHERE email='organizer1@tiketin.example.test';
        SELECT LAST_INSERT_ID();"""))
    tickets = []
    for n, quota in enumerate(quotas):
        tickets.append(int(sql(f"""INSERT INTO ticket_categories (event_id,ticket_name,price,quota,max_per_order,sale_start,sale_end,status,created_at,updated_at)
            VALUES ({event},'Tiket {n}',10000,{quota},{quota},'{timestamp(now-timedelta(days=1))}','{date} 12:00:00','active','{timestamp(now)}','{timestamp(now)}');
            SELECT LAST_INSERT_ID();""")))
    return event, tickets


def worker(job):
    process = subprocess.Popen(["php", "tests/operational/reservation_worker.php"], stdin=subprocess.PIPE, stdout=subprocess.PIPE,
                               stderr=subprocess.PIPE, text=True)
    process.stdin.write(json.dumps(job) + "\n")
    process.stdin.flush()
    assert process.stdout.readline().strip() == "ready"
    return process


def finish(process):
    output, error = process.communicate(timeout=15)
    assert process.returncode == 0, error
    result = json.loads(output)
    assert "started" in result and "ended" in result, {
        name: result.get(name) for name in ("title", "type", "code", "message")
    }
    return result


def race(event, jobs):
    gate = worker({"type":"gate","event":event})
    targets = []
    try:
        targets = [worker(job) for job in jobs]
        for process in targets:
            process.stdin.write("go\n")
            process.stdin.flush()
        time.sleep(.4)
        gate.communicate("release\n",timeout=5)
        results = [finish(process) for process in targets]
        assert max(item["started"] for item in results) < min(item["ended"] for item in results), results
        return results
    finally:
        for process in targets + [gate]:
            if process.poll() is None:
                process.terminate()
                process.wait(timeout=5)


def races():
    def booking(event,tickets,account=1,key=None):
        return {"type":"book","event":event,"actor":f"customer{account}@tiketin.example.test",
                "key":key or secrets.token_hex(16),"selection":{i:1 for i in tickets},"prices":{i:1000000 for i in tickets},
                "participants":{i:[{"name":"Peserta Uji","email":""}] for i in tickets}}

    def stocks(tickets):
        return sql(f"SELECT CONCAT(reserved_qty,':',sold_qty,':',quota) FROM ticket_categories WHERE id IN ({','.join(map(str,tickets))}) ORDER BY id").splitlines()

    event, tickets = fixture(8, [1, 1])
    process = worker(booking(event, tickets) | {"type":"rollback"})
    process.stdin.write("go\n")
    process.stdin.flush()
    outcome = finish(process)
    assert not outcome["ok"] and "setelah reservasi pertama" in outcome["result"]
    assert stocks(tickets) == ["0:0:1", "0:0:1"]
    assert all(sql(f"SELECT COUNT(*) FROM {table} WHERE event_id={event}") == "0"
               for table in ["bookings", "booking_items", "booking_attendees"])
    print("Rollback: interruption after the first stock update left no stock or partial booking records.")

    for n, quotas in [(1,[1]),(2,[1,1])]:
        event,tickets = fixture(n,quotas)
        outcomes = race(event,[booking(event,tickets),booking(event,tickets,2)])
        assert sum(x["ok"] for x in outcomes)==1 and stocks(tickets)==["1:0:1"]*len(tickets)
        print(f"Race {n}: final-stock competition, one successful reservation.")

    event,tickets=fixture(3,[2])
    job=booking(event,tickets)
    outcomes=race(event,[job,job])
    assert all(x["ok"] for x in outcomes) and outcomes[0]["result"]==outcomes[1]["result"]
    assert stocks(tickets)==["1:0:2"]
    print("Race 3: two identical submissions returned one booking.")
    job = booking(event,tickets,2)
    dates = sql(f"SELECT sale_start,sale_end FROM ticket_categories WHERE id={tickets[0]}").split("\t")
    other = {"type":"quota","actor":"organizer1@tiketin.example.test","event":event,"ticket":tickets[0],"data":{
        "ticket_name":"Tiket 0","price":"10000","quota":"1","max_per_order":"1","sale_start":dates[0][:16].replace(" ","T"),
        "sale_end":dates[1][:16].replace(" ","T"),"status":"active"}}
    assert sum(x["ok"] for x in race(event,[job,other]))==1
    assert stocks(tickets)[0] in ["1:0:1","2:0:2"]
    print("Race 4: Stage 3 quota reduction versus booking kept quota and reservations consistent.")

    for n, opponent in [(5,"simulate"),(6,"expire"),(7,"cancel")]:
        event,tickets=fixture(n,[1])
        job=booking(event,tickets)
        process=worker(job)
        process.stdin.write("go\n")
        process.stdin.flush()
        code=finish(process)["result"]
        bid, expires=sql(f"SELECT id,expired_at FROM bookings WHERE booking_code='{code}'").split("\t")
        pid=int(sql(f"""INSERT INTO payments (booking_id,payment_reference,payment_method,amount,provider,provider_state,created_at,updated_at)
            VALUES ({bid},'SIM-RACE-{n}','va',10000,'simulation','pending',NOW(),NOW()); SELECT LAST_INSERT_ID();"""))
        end=datetime.fromisoformat(expires).replace(tzinfo=JAKARTA)
        operation={"type":"simulate","event":event,"actor":job["actor"],"booking":int(bid),"payment":pid,"clock":(end-timedelta(seconds=1)).isoformat()}
        competitor=operation | {"type":opponent}
        if opponent=="expire":
            competitor["clock"]=(end+timedelta(seconds=1)).isoformat()
        outcomes=race(event,[operation,competitor])
        final=sql(f"SELECT status FROM bookings WHERE id={bid}")
        assert final in ({"paid"} if n==5 else {"paid","expired" if n==6 else "cancelled"})
        assert stocks(tickets)==(["0:1:1"] if final=="paid" else ["0:0:1"])
        assert sql(f"SELECT COUNT(*) FROM payments WHERE booking_id={bid} AND payment_status='paid'")==("1" if final=="paid" else "0")
        print(f"Race {n}: settlement versus {opponent} ended in {final}; stock moved once.")


def run_isolated(verify_browser, verify_races, verify_cli, stage=4):
    identity=sql("SELECT CONCAT(DATABASE(),'|',@@port,'|',@@datadir)")
    assert identity.startswith("db_tiketin_test|3307|") and ".tiketin-mariadb" in identity
    check = "SELECT "+ "".join(f"(SELECT COUNT(*) FROM {table})," for table in DATA).rstrip(",")
    empty = "\t".join("0" for _ in DATA)
    assert sql(check)==empty
    assert sql("SELECT COUNT(*) FROM migrations")=="16"
    with socket.socket() as probe:
        assert probe.connect_ex(("127.0.0.1",8081))!=0
    password=secrets.token_hex(24)
    env=dict(os.environ,TIKETIN_ADMIN_PASSWORD=password)
    prefix=f".tiketin-stage{stage:02}"
    ini=ROOT/(prefix+"-env.php")
    router=ROOT/(prefix+"-router.php")
    ini.write_text("""<?php
$_ENV['database.default.database']='db_tiketin_test';
$_ENV['app.baseURL']='http://127.0.0.1:8081/';
$_ENV['session.cookieName']='tiketin_stage04';
$_ENV['payment.provider']='simulation';
$_ENV['payment.simulationEnabled']='true';
$_ENV['payment.midtransEnvironment']='disabled';
$_ENV['cache.prefix']='s4_""" + secrets.token_hex(4) + """_';
""", encoding="utf-8")
    router.write_text("""<?php
require __DIR__ . '/""" + ini.name + """';
return require __DIR__ . '/vendor/codeigniter4/framework/system/rewrite.php';
""", encoding="utf-8")
    spark=["php","-d","auto_prepend_file="+str(ini),"spark"]
    server=None
    try:
        subprocess.run(spark+["db:seed","DatabaseSeeder"],env=env,check=True,capture_output=True)
        assert sql("SELECT COUNT(*) FROM events")=="10"
        subprocess.run(spark+["tiketin:admin","s4-admin@example.test"],env=env,check=True,capture_output=True)
        assert sql("SELECT COUNT(*) FROM users WHERE email='s4-admin@example.test'")=="1"
        digest=subprocess.run(["php","-r","echo password_hash(getenv('TIKETIN_ADMIN_PASSWORD'), PASSWORD_DEFAULT);"],env=env,check=True,capture_output=True,text=True).stdout
        assert re.fullmatch(r"\$2y\$\d+\$[A-Za-z0-9./]+",digest)
        sql("UPDATE users SET password='"+digest+"', status='active' WHERE email IN ('customer1@tiketin.example.test','customer2@tiketin.example.test','organizer1@tiketin.example.test','organizer2@tiketin.example.test','officer1@tiketin.example.test')")
        del env["TIKETIN_ADMIN_PASSWORD"]
        with (ROOT/(prefix+"-server.log")).open("w",encoding="utf-8") as log:
            server=subprocess.Popen(["php","-S","127.0.0.1:8081","-t","public",str(router)],env=env,stdout=log,stderr=log)
            for _ in range(30):
                try:
                    if urllib.request.urlopen(URL+"/",timeout=1).status==200:
                        break
                except OSError:
                    time.sleep(.25)
            else:
                raise RuntimeError("Isolated browser server unavailable")
            verify_browser(password)
            verify_races()
        verify_cli(spark)
        audit=subprocess.run(spark+["tiketin:audit-bookings"],text=True,capture_output=True)
        assert audit.returncode==0,audit.stdout
        print(audit.stdout)
    finally:
        if server is not None:
            server.terminate()
            server.wait(timeout=10)
        assert sql("SELECT CONCAT(DATABASE(),'|',@@port,'|',@@datadir)")==identity
        # Refuse over existing data. This script previously required every fixture table to be empty.
        sql("START TRANSACTION;"+"".join("DELETE FROM "+table+";" for table in DATA)+"COMMIT;")
        assert sql(check)==empty
        ini.unlink(missing_ok=True)
        router.unlink(missing_ok=True)


if __name__=="__main__":
    run_isolated(browser_flow, races, expiry_command)
