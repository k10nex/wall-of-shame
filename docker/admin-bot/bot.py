import logging
import os
import time
import socket

import pyotp
from playwright.sync_api import (
    TimeoutError as PlaywrightTimeoutError,
    sync_playwright,
)


APP_HOST = os.getenv("APP_HOST", "app")


def get_app_url():
    app_ip = socket.gethostbyname(APP_HOST)
    return f"http://{app_ip}"

ADMIN_USERNAME = os.environ["ADMIN_USERNAME"]
ADMIN_PASSWORD = os.environ["ADMIN_PASSWORD"]
ADMIN_TOTP_SECRET = os.environ["ADMIN_TOTP_SECRET"]

VISIT_INTERVAL = int(
    os.getenv("ADMIN_VISIT_INTERVAL_SECONDS", "60")
)

VISIT_DWELL_TIME = int(
    os.getenv("ADMIN_VISIT_DWELL_SECONDS", "5")
)

logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [admin-bot] %(message)s",
)


def login(page, app_url):
    logging.info("Авторизация администратора...")

    page.goto(f"{app_url}/login.php", wait_until="domcontentloaded")


    page.locator('input[name="username"]').fill(
        ADMIN_USERNAME
    )

    page.locator('input[name="password"]').fill(
        ADMIN_PASSWORD
    )

    page.locator('button[type="submit"]').click()

    page.wait_for_url(
        f"{app_url}/2fa.php",
        wait_until="domcontentloaded",
    )

    code = pyotp.TOTP(ADMIN_TOTP_SECRET).now()

    page.locator('input[name="code"]').fill(code)

    page.locator('button[type="submit"]').click()

    page.wait_for_url(
        f"{app_url}/",
        wait_until="domcontentloaded",
    )

    page.locator('a[href="/admin.php"]').wait_for()

    logging.info("Администратор авторизован.")


def visit_home(page):
    app_url = get_app_url()

    page.goto(
        f"{app_url}/",
        wait_until="domcontentloaded",
    )

    admin_link = page.locator('a[href="/admin.php"]')

    if admin_link.count() == 0:
        login(page, app_url)

    logging.info("Главная страница открыта с admin-сессией.")

    # Даем stored XSS время выполнить JavaScript и отправить cookie.
    page.wait_for_timeout(VISIT_DWELL_TIME * 1000)


def run():
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(
            headless=True,
            args=["--no-proxy-server"],
        )

        context = browser.new_context()
        page = context.new_page()

        try:
            while True:
                started_at = time.monotonic()

                try:
                    visit_home(page)
                except PlaywrightTimeoutError as error:
                    logging.warning("Таймаут: %s", error)

                    context.close()
                    browser.close()

                    browser = playwright.chromium.launch(
                        headless=True,
                        args=["--no-proxy-server"],
                    )

                    context = browser.new_context()
                    page = context.new_page()
                except Exception as error:
                    logging.exception("Ошибка бота: %s", error)

                    context.close()
                    browser.close()

                    browser = playwright.chromium.launch(
                        headless=True,
                        args=["--no-proxy-server"],
                    )

                    context = browser.new_context()
                    page = context.new_page()

                elapsed = time.monotonic() - started_at

                time.sleep(
                    max(1, VISIT_INTERVAL - elapsed)
                )
        finally:
            context.close()
            browser.close()


if __name__ == "__main__":
    run()