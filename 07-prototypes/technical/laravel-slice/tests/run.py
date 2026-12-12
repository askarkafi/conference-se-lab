"""Exercise the slice against a fresh, dedicated loopback MariaDB instance."""

import argparse
import base64
from collections import Counter
from http.cookiejar import CookieJar
import json
import os
from pathlib import Path
import re
import secrets
import socket
from stat import S_IFDIR
import subprocess
import time
from urllib.error import HTTPError
from urllib.parse import urlencode
from urllib.request import build_opener, HTTPCookieProcessor, Request
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo

APP = Path(__file__).resolve().parents[1]
RUNTIME_DIRS = (
    "bootstrap/cache", "storage/app/private", "storage/framework/cache/data",
    "storage/framework/sessions", "storage/framework/views", "storage/logs",
)


def report(message):
    print(message, flush=True)


def pdf_fixture(size=None):
    objects = (
        b"<< /Type /Catalog /Pages 2 0 R >>",
        b"<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
        b"<< /Type /Page /Parent 2 0 R /MediaBox [0 0 300 200] >>",
    )
    pdf = bytearray(b"%PDF-1.4\n")
    offsets = []
    for number, body in enumerate(objects, 1):
        offsets.append(len(pdf))
        pdf.extend(f"{number} 0 obj\n".encode() + body + b"\nendobj\n")
    xref_table = b"xref\n0 4\n0000000000 65535 f \n"
    xref_table += b"".join(f"{offset:010d} 00000 n \n".encode() for offset in offsets)
    if size is not None:
        # Keep the trailer and end marker last so a reader can open the near-limit fixture.
        trailer_bytes = len(f"trailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n{size}\n%%EOF\n".encode())
        padding = size - len(pdf) - len(xref_table) - trailer_bytes
        line = b"%" + b"x" * 126 + b"\n"
        count, remainder = divmod(padding, len(line))
        pdf.extend(line * count)
        if remainder:
            pdf.extend(line[:remainder - 1] + b"\n")
    xref = len(pdf)
    pdf.extend(xref_table)
    pdf.extend(f"trailer\n<< /Size 4 /Root 1 0 R >>\nstartxref\n{xref}\n%%EOF\n".encode())
    assert size is None or len(pdf) == size
    return bytes(pdf)


class Fixture:
    def __init__(self, config, php, client, output):
        if config["host"] != "127.0.0.1" or int(config["port"]) <= 1024:
            raise ValueError("A dedicated loopback MariaDB instance is required")
        self.php = [php, "-d", f"sys_temp_dir={output}", "-d", "upload_max_filesize=22M", "-d", "post_max_size=24M"]
        self.output = output
        self.password = secrets.token_urlsafe(21)
        self.client = [client, "--no-defaults", "--protocol=TCP", "-h", "127.0.0.1",
                       "-P", str(config["port"]), "-u", config["user"], "--batch", "--skip-column-names"]
        self.env = dict(os.environ, APP_ENV="testing", APP_DEBUG="false", APP_LOCALE="fa",
                        APP_KEY="base64:" + base64.b64encode(secrets.token_bytes(32)).decode(),
                        DB_CONNECTION="mysql", DB_HOST="127.0.0.1", DB_PORT=str(config["port"]),
                        DB_USERNAME=config["user"], DB_PASSWORD=config["password"],
                        MYSQL_PWD=config["password"], SESSION_DRIVER="file",
                        SESSION_SECURE_COOKIE="false", CACHE_STORE="file", LOG_CHANNEL="single")

    def sql(self, schema, query):
        return subprocess.run([*self.client, schema], input=query, env=self.env, cwd=APP,
                              capture_output=True, check=True, timeout=60).stdout

    def command(self, *args, schema="t041_slice_test", app=APP, data=None):
        return subprocess.run([*self.php, *args], input=data, cwd=app,
                              env=dict(self.env, DB_DATABASE=schema),
                              check=True, capture_output=True, timeout=90).stdout

    def driver(self, action, case=100):
        return self.command("tests/driver.php", action, str(case)).decode().strip()

    def state(self, case=100):
        return json.loads(self.driver("inspect", case))

    def race(self, case, actions):
        barrier = self.output / f"barrier-{case}"
        workers = []
        try:
            for action in actions:
                args = [*self.php, "tests/driver.php", action, str(case), str(barrier)]
                workers.append(subprocess.Popen(args, cwd=APP, stdout=subprocess.PIPE,
                                                stderr=subprocess.STDOUT,
                                                env=dict(self.env, DB_DATABASE="t041_slice_test")))
            barrier.touch(exist_ok=False)
            results = []
            for worker in workers:
                stdout, _ = worker.communicate(timeout=90)
                assert worker.returncode == 0, stdout.decode(errors="replace")
                results.append(stdout.decode().strip())
            return Counter(results)
        finally:
            for worker in workers:
                if worker.poll() is None:
                    worker.kill()
                    worker.wait()
            barrier.unlink(missing_ok=True)


class Browser:
    def __init__(self, url):
        self.url = url
        self.opener = build_opener(HTTPCookieProcessor(CookieJar()))

    def request(self, path, data=None, headers=None):
        request = Request(self.url + path, data=data, headers=headers or {})
        try:
            response = self.opener.open(request, timeout=15)
        except HTTPError as error:
            response = error
        with response:
            return response.status, response.read(), response.headers

    def csrf(self, path):
        status, content, _ = self.request(path)
        assert status == 200 and b'name="_token"' in content, (status, path)
        return re.search(rb'name="_token" value="([^"]+)"', content).group(1).decode()

    def login(self, account, password):
        payload = urlencode({"_token": self.csrf("/login"), "email": account + "@example.test",
                             "password": password}).encode()
        status, page, _ = self.request("/login", payload)
        assert status == 200 and b"/logout" in page, f"Sign-in failed for {account}: {status}"

    def upload(self, path, payload, filename):
        boundary = secrets.token_hex(18)
        form = (
            f'--{boundary}\r\nContent-Disposition: form-data; name="_token"\r\n\r\n{self.csrf(path)}\r\n'
            f'--{boundary}\r\nContent-Disposition: form-data; name="pdf"; filename="{filename}"\r\n'
            "Content-Type: application/pdf\r\n\r\n"
        ).encode() + payload + f"\r\n--{boundary}--\r\n".encode()
        return self.request(path + "/file", form, {
            "Content-Type": f"multipart/form-data; boundary={boundary}", "Referer": self.url + path,
        })


def start_server(fixture, schema, app, log_name):
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = sock.getsockname()[1]
    url = f"http://127.0.0.1:{port}"
    with (fixture.output / log_name).open("wb") as stream:
        server = subprocess.Popen([*fixture.php, "-S", f"127.0.0.1:{port}", "-t", "public"], cwd=app,
                                  stdout=stream, stderr=subprocess.STDOUT,
                                  env=dict(fixture.env, DB_DATABASE=schema, APP_URL=url))
    for _ in range(50):
        if server.poll() is not None:
            break
        try:
            with socket.create_connection(("127.0.0.1", port), timeout=0.2):
                return server, url
        except OSError:
            time.sleep(0.1)
    if server.poll() is None:
        server.terminate()
        server.wait()
    raise RuntimeError(f"Local PHP server failed to start, see {log_name}")


def check_http(fixture):
    server, url = start_server(fixture, "t041_slice_test", APP, "http.log")
    try:
        path = "/conferences/10/submissions/100"
        author, reviewer, outsider, chair, anonymous = [Browser(url) for _ in range(5)]
        for browser, account in ((author, "author-a"), (reviewer, "reviewer-a"),
                                 (outsider, "reviewer-b"), (chair, "chair-a")):
            browser.login(account, fixture.password)
        assert anonymous.request(path + "/file")[0] == 200  # Redirect followed to the sign-in form.
        assert b'name="password"' in anonymous.request(path + "/file")[1]
        assert outsider.request(path + "/summary")[0] == outsider.request(path + "/file")[0] == 404
        assert reviewer.request("/conferences/20/submissions/200/summary")[0] == 404
        review = json.loads(reviewer.request(path + "/summary")[1])
        prior = json.loads(author.request(path + "/summary")[1])
        assert prior["outcome"] is None and review["outcome"] is None
        assert set(review) == {"conference", "submission", "title", "role", "has_file", "outcome"}
        html = reviewer.request(path)[1]
        assert all(marker not in html for marker in (b"INTERNAL-ONLY", b"author-a@example.test", b"reviewer-a2@example.test"))
        assert json.loads(chair.request(path + "/summary")[1])["internal_reason"] == "INTERNAL-ONLY-100"
        forbidden = urlencode({"_token": reviewer.csrf(path)}).encode()
        assert reviewer.request(path + "/publish", forbidden)[0] == 404
        assert reviewer.request(path + "/publish", b"")[0] == 419
        report("PASS HTTP role/tenant isolation, identity projection, internal outcome and CSRF")

        payload = pdf_fixture()
        assert author.upload(path, b"plain text", "paper.pdf")[0] == 200
        assert author.upload(path, payload, "paper.txt")[0] == 200
        assert fixture.state()["file"] is None
        large_path = "/conferences/10/submissions/104"
        large = pdf_fixture(20 * 1024 * 1024)
        assert author.upload(large_path, pdf_fixture(len(large) + 1), "paper.pdf")[0] == 200
        assert fixture.state(104)["file"] is None
        assert author.upload(large_path, large, "paper.pdf")[0] == 200
        assert fixture.state(104)["file"] is not None
        assert author.upload(path, payload, "paper.pdf")[0] == 200
        assert author.upload(path, payload, "paper.pdf")[0] == 409
        status, downloaded, headers = reviewer.request(path + "/file")
        assert status == 200 and downloaded == payload
        assert "no-store" in headers["Cache-Control"] and "anonymous-submission.pdf" in headers["Content-Disposition"]
        saved = fixture.state()["file"]
        for direct in ("/storage/" + saved, "/.env", "/composer.lock", "/deployment/install.sql"):
            status, body, _ = anonymous.request(direct)
            assert status in (403, 404) and not body.startswith(b"%PDF-"), (direct, status)
        assert outsider.request(path + "/file")[0] == 404
        fixture.driver("revoke")
        assert reviewer.request(path + "/file")[0] == 404
        report("PASS private PDF, MIME and extension, exact 20 MiB boundary, no public file, revoked membership")
    finally:
        server.terminate()
        server.wait(timeout=10)


def check_decision_and_queue(fixture):
    fixture.driver("rollback")
    state = fixture.state()
    assert not state["published"] and state["reason"] == "INTERNAL-ONLY-100"
    assert state["jobs"] == state["notices"] == state["published_audit"] == 0
    report("PASS forced rollback reverts publication, audit, notice and job")

    outcomes = fixture.race(100, ["publish"] * 20)
    assert outcomes == {"published": 1, "already_published": 19}, outcomes
    state = fixture.state()
    assert state["published"] and state["published_audit"] == state["notices"] == state["jobs"] == 1
    fixture.driver("retry")
    report("PASS 20 concurrent requests: 1 publication, 19 idempotent repeats, 1 audit/notice/job")

    fixture.driver("invalidate", 101)
    assert fixture.driver("publish", 101) == "insufficient_reviews"
    blocked = fixture.state(101)
    assert not blocked["published"] and blocked["reason"] == "INTERNAL-ONLY-101"
    assert blocked["published_audit"] == blocked["notices"] == 0 and blocked["invalidated_audit"] == 1
    assert fixture.driver("publish", 102) == "published"
    fixture.driver("invalidate", 102)
    assert fixture.state(102)["published"] and fixture.state(102)["invalidated_audit"] == 1
    outcomes = fixture.race(103, ["publish", "invalidate"])
    state = fixture.state(103)
    assert state["invalidated_audit"] == 1
    if outcomes == {"published": 1, "invalidated": 1}:
        assert state["published"] and state["notices"] == 1
    else:
        assert outcomes == {"insufficient_reviews": 1, "invalidated": 1}, outcomes
        assert not state["published"] and state["notices"] == 0
    report("PASS both ordered publication/revocation cases and race: " + json.dumps(outcomes))

    assert fixture.driver("constraints") == "1062,1452"
    report("PASS MariaDB rejected duplicate notice and cross-conference review link")
    worker = ("artisan", "queue:work", "database", "--queue=notifications", "--stop-when-empty",
              "--sleep=0", "--timeout=0", "--max-time=30")
    fixture.command(*worker)
    state = fixture.state()
    assert state["attempts"] == 2 and state["captured"] == 1 and state["failed"] == state["jobs"] == 0
    fixture.driver("duplicate")
    fixture.command(*worker)
    state = fixture.state()
    assert state["attempts"] == 2 and state["captured"] == 1 and state["failed"] == state["jobs"] == 0
    report("PASS PHP queue worker records synthetic failure then retry: 2 attempts, 1 capture, 0 failed/pending")

    server, url = start_server(fixture, "t041_slice_test", APP, "published-http.log")
    try:
        author = Browser(url)
        author.login("author-a", fixture.password)
        status, result, _ = author.request("/conferences/10/submissions/100/summary")
        assert status == 200 and json.loads(result)["outcome"] == "accepted"
        status, result, _ = author.request("/conferences/10/submissions/101/summary")
        assert status == 200 and json.loads(result)["outcome"] is None
    finally:
        server.terminate()
        server.wait(timeout=10)


def make_package(fixture, schema_sql, demo_sql):
    artifact = fixture.output / "conference-se-t041-cpanel.zip"
    files = ("artisan", "composer.json", "composer.lock", ".env.example", "README.md",
             "public/.htaccess", "public/index.php", "tools/demo-sql.php")
    directories = ("app", "bootstrap", "config", "database", "public/build",
                   "resources/views", "routes", "vendor")
    with ZipFile(artifact, "w", ZIP_DEFLATED) as package:
        for name in files:
            package.write(APP / name, name)
        for directory in directories:
            for path in sorted((APP / directory).rglob("*")):
                relative = path.relative_to(APP).as_posix()
                if path.is_file() and not relative.startswith("bootstrap/cache/"):
                    package.write(path, relative)
        for directory in RUNTIME_DIRS:
            entry = ZipInfo(directory + "/")
            entry.create_system = 3
            entry.external_attr = ((S_IFDIR | 0o750) << 16) | 0x10
            package.writestr(entry, b"")
        package.writestr("deployment/install.sql", schema_sql)
        package.writestr("deployment/synthetic-example.pdf", pdf_fixture())

    installed = fixture.output / "unpacked"
    with ZipFile(artifact) as package:
        assert package.testzip() is None
        names = set(package.namelist())
        assert all(package.getinfo(directory + "/").external_attr >> 16 == (S_IFDIR | 0o750)
                   for directory in RUNTIME_DIRS)
        assert ".env" not in names and not any("node_modules/" in item for item in names)
        assert not any(item.startswith("public/") and not item.startswith("public/build/")
                       and item not in ("public/.htaccess", "public/index.php") for item in names)
        package.extractall(installed)

    imported = "t041_slice_import"
    fixture.sql(imported, (installed / "deployment/install.sql").read_bytes())
    query = b"SELECT table_name FROM information_schema.tables WHERE table_schema=DATABASE() ORDER BY table_name;"
    assert fixture.sql(imported, query) == fixture.sql("t041_slice_test", query)
    assert fixture.command("tools/export-install-sql.php", schema=imported, app=APP) == schema_sql
    status = fixture.command("artisan", "migrate:status", "--no-ansi", schema=imported, app=installed).decode()
    assert status.count("Ran") == 2, status
    fixture.sql(imported, demo_sql)
    server, url = start_server(fixture, imported, installed, "package-http.log")
    try:
        browser = Browser(url)
        browser.login("reviewer-a", fixture.password)
        assert browser.request("/conferences/10/submissions/100/summary")[0] == 200
        manifest = json.loads((installed / "public/build/manifest.json").read_text(encoding="utf-8"))
        for asset in manifest.values():
            assert browser.request("/build/" + asset["file"])[0] == 200
    finally:
        server.terminate()
        server.wait(timeout=10)
    report("PASS ZIP extraction, phpMyAdmin-equivalent SQL import, two migrations recorded, app and assets")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--db-config", required=True, type=Path)
    parser.add_argument("--mariadb", default="mariadb")
    parser.add_argument("--php", default="php")
    parser.add_argument("--output", required=True, type=Path)
    args = parser.parse_args()
    output = args.output.resolve()
    output.mkdir(parents=True, exist_ok=False)
    for directory in RUNTIME_DIRS:
        (APP / directory).mkdir(parents=True, exist_ok=True)
    fixture = Fixture(json.loads(args.db_config.read_text(encoding="utf-8")), args.php, args.mariadb, output)
    test, imported = "t041_slice_test", "t041_slice_import"
    try:
        for schema in (test, imported):
            assert fixture.sql(schema, b"SHOW TABLES;") == b"", f"{schema} must be empty"
        version = fixture.sql(test, b"SELECT VERSION();").decode().strip()
        assert re.match(r"10\.11\.\d+-MariaDB", version), version
        report(f"MariaDB {version}")
        report(fixture.command("--version").decode().splitlines()[0])
        report(fixture.command("artisan", "--version").decode().strip())
        fixture.command("artisan", "migrate", "--force", "--no-ansi")
        schema_sql = fixture.command("tools/export-install-sql.php")
        demo_sql = fixture.command("tools/demo-sql.php", data=(fixture.password + "\n").encode())
        fixture.sql(test, demo_sql)
        check_http(fixture)
        check_decision_and_queue(fixture)
        make_package(fixture, schema_sql, demo_sql)
    except subprocess.CalledProcessError as error:
        # DB credentials are process environment variables, never command arguments or report data.
        details = (error.stdout or b"") + (error.stderr or b"")
        raise RuntimeError(details.decode(errors="replace").strip()) from error


if __name__ == "__main__":
    main()
