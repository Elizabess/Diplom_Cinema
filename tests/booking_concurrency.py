#!/usr/bin/env python3

import concurrent.futures
import html
import http.cookiejar
import re
import threading
import urllib.error
import urllib.parse
import urllib.request
from html.parser import HTMLParser

BASE_URL = "http://127.0.0.1:8001"

class PageParser(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.current_form = None
        self.forms = []
        self.free_seats = []

    def handle_starttag(self, tag, attributes):
        attrs = dict(attributes)

        if tag == "form":
            self.current_form = {
                "action": attrs.get("action", ""),
                "inputs": {},
            }

        if tag != "input":
            return

        name = attrs.get("name", "")
        value = attrs.get("value", "")

        if self.current_form is not None and name:
            self.current_form["inputs"][name] = value

        if (
            name == "seat_ids[]"
            and attrs.get("type") == "checkbox"
            and "disabled" not in attrs
        ):
            self.free_seats.append(int(value))

    def handle_endtag(self, tag):
        if tag == "form" and self.current_form is not None:
            self.forms.append(self.current_form)
            self.current_form = None

class Customer:
    def __init__(self):
        self.cookies = http.cookiejar.CookieJar()

        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(self.cookies)
        )

    def request(self, page, query=None, fields=None):
        parameters = {"page": page}

        if query:
            parameters.update(query)

        url = (
            BASE_URL
            + "/index.php?"
            + urllib.parse.urlencode(parameters)
        )

        data = None

        if fields is not None:
            data = urllib.parse.urlencode(fields).encode("utf-8")

        request = urllib.request.Request(url, data=data)

        try:
            with self.opener.open(request, timeout=45) as response:
                return {
                    "status": response.status,
                    "url": response.geturl(),
                    "body": response.read().decode(
                        "utf-8",
                        errors="replace",
                    ),
                }

        except urllib.error.HTTPError as error:
            return {
                "status": error.code,
                "url": error.geturl(),
                "body": error.read().decode(
                    "utf-8",
                    errors="replace",
                ),
            }

    def hall(self, screening_id):
        response = self.request(
            "hall",
            {"screening_id": screening_id},
        )

        if response["status"] != 200:
            raise RuntimeError(
                "Схема недоступна. Проверьте сеанс и терминал сервера."
            )

        parser = PageParser()
        parser.feed(response["body"])

        csrf_token = None

        for form in parser.forms:
            if "seat_ids[]" in form["inputs"]:
                csrf_token = form["inputs"].get("csrf_token")
                break

        if not csrf_token:
            raise RuntimeError(
                "Не найдена форма выбора мест или CSRF-токен."
            )

        return csrf_token, parser.free_seats

    def prepare(self, screening_id, seat_ids):
        csrf_token, free_seats = self.hall(screening_id)

        if not set(seat_ids).issubset(set(free_seats)):
            raise RuntimeError(
                "Одно из тестовых кресел уже недоступно."
            )

        fields = [("csrf_token", csrf_token)]

        fields.extend(
            ("seat_ids[]", str(seat_id))
            for seat_id in seat_ids
        )

        response = self.request(
            "hall",
            {"screening_id": screening_id},
            fields,
        )

        if response["status"] != 200:
            raise RuntimeError(
                "Сервер не подтвердил предварительный выбор."
            )

        parser = PageParser()
        parser.feed(response["body"])

        for form in parser.forms:
            action_query = urllib.parse.parse_qs(
                urllib.parse.urlsplit(form["action"]).query
            )

            if action_query.get("page") == ["booking_create"]:
                token = form["inputs"].get("csrf_token")
                request_id = form["inputs"].get("booking_request")

                if (
                    token
                    and request_id
                    and re.fullmatch(r"[a-f0-9]{64}", request_id)
                ):
                    return {
                        "csrf_token": token,
                        "booking_request": request_id,
                    }

        raise RuntimeError(
            "Не найдена корректная форма подтверждения бронирования."
        )

    def book(self, confirmation):
        return self.request(
            "booking_create",
            fields=list(confirmation.items()),
        )

def ticket_ids(response):
    text = re.sub(r"<[^>]+>", " ", response["body"])
    text = html.unescape(text)

    return sorted(
        int(value)
        for value in re.findall(r"Билет\s*№\s*(\d+)", text)
    )

def is_success(response, confirmation):
    query = urllib.parse.parse_qs(
        urllib.parse.urlsplit(response["url"]).query
    )

    return (
        response["status"] == 200
        and query.get("page") == ["booking_result"]
        and query.get("request")
        == [confirmation["booking_request"]]
        and "Бронирование сохранено" in response["body"]
        and len(ticket_ids(response)) == 1
    )

def require(condition, message):
    if not condition:
        raise RuntimeError(message)

def main():
    raw_id = input("Введите ID отдельного учебного сеанса: ").strip()

    require(
        raw_id.isdecimal() and int(raw_id) > 0,
        "ID должен быть положительным целым числом.",
    )

    screening_id = int(raw_id)

    answer = input(
        "Тест создаст два учебных билета. "
        "Продолжить? Введите ДА: "
    ).strip()

    require(answer == "ДА", "Тест отменён.")

    inspector = Customer()
    _, free_seats = inspector.hall(screening_id)

    require(
        len(free_seats) >= 3,
        "Нужно минимум три свободных кресла.",
    )

    shared_seat, contested_seat, control_seat = free_seats[:3]

    print("Сеанс:", screening_id)
    print("Кресло для конкурентного теста:", shared_seat)
    print("Кресло для конфликта пары:", contested_seat)
    print("Контрольное свободное кресло:", control_seat)

    customer_a = Customer()
    customer_b = Customer()

    confirmation_a = customer_a.prepare(
        screening_id,
        [shared_seat],
    )

    confirmation_b = customer_b.prepare(
        screening_id,
        [shared_seat],
    )

    barrier = threading.Barrier(2)

    def synchronized_booking(customer, confirmation):
        barrier.wait(timeout=15)
        return customer.book(confirmation)

    with concurrent.futures.ThreadPoolExecutor(
        max_workers=2
    ) as executor:
        future_a = executor.submit(
            synchronized_booking,
            customer_a,
            confirmation_a,
        )

        future_b = executor.submit(
            synchronized_booking,
            customer_b,
            confirmation_b,
        )

        response_a = future_a.result()
        response_b = future_b.result()

    outcomes = [
        (
            customer_a,
            confirmation_a,
            response_a,
            is_success(response_a, confirmation_a),
        ),
        (
            customer_b,
            confirmation_b,
            response_b,
            is_success(response_b, confirmation_b),
        ),
    ]

    winners = [item for item in outcomes if item[3]]
    losers = [item for item in outcomes if not item[3]]

    require(
        len(winners) == 1,
        "ОШИБКА: ожидалось ровно одно успешное бронирование.",
    )

    require(
        len(losers) == 1 and losers[0][2]["status"] == 409,
        "ОШИБКА: второй запрос не получил ожидаемый отказ 409.",
    )

    winner_customer,
    winner_confirmation, winner_response, _ = (
        winners[0]
    )

    print("PASS: одно кресло получил только один покупатель.")

    repeated_response = winner_customer.book(
        winner_confirmation
    )

    require(
        is_success(repeated_response, winner_confirmation)
        and ticket_ids(repeated_response)
        == ticket_ids(winner_response),
        "ОШИБКА: повтор не вернул тот же билет.",
    )

    print("PASS: повтор подтверждения вернул тот же билет.")

    customer_c = Customer()
    customer_d = Customer()

    confirmation_c = customer_c.prepare(
        screening_id,
        [contested_seat, control_seat],
    )

    confirmation_d = customer_d.prepare(
        screening_id,
        [contested_seat],
    )

    response_d = customer_d.book(confirmation_d)

    require(
        is_success(response_d, confirmation_d),
        "ОШИБКА: подготовительное бронирование не выполнено.",
    )

    response_c = customer_c.book(confirmation_c)

    require(
        response_c["status"] == 409,
        "ОШИБКА: пара с занятым креслом не была отклонена.",
    )

    fresh_customer = Customer()
    _, remaining_free_seats = fresh_customer.hall(screening_id)

    require(
        shared_seat not in remaining_free_seats
        and contested_seat not in remaining_free_seats
        and control_seat in remaining_free_seats,
        "ОШИБКА: итоговая занятость кресел не соответствует ожиданию.",
    )

    print("PASS: конфликтная пара отклонена.")
    print("PASS: дополнительное кресло осталось свободным.")
    print("Ожидаемый результат в базе: два новых билета.")
    print("Секретные коды и ссылки тест не выводит.")
    print("Далее обязательно проверьте количество строк в MySQL.")

if __name__ == "__main__":
    try:
        main()
    except RuntimeError as error:
        print(error)
        print(
            "Не запускайте тест повторно вслепую: "
            "часть предыдущих проверок могла уже создать билеты."
        )
        raise SystemExit(1)
    except Exception as error:
        print("Техническая ошибка теста:", type(error).__name__)
        print(
            "Проверьте терминал сервера и состояние базы. "
            "Секретные данные намеренно не выводятся."
        )
        raise SystemExit(1)