# yktvote.ru — сервис для онлайн голосования благоустройства города

Сервис для онлайн голосования благоустройства города на чистом PHP (без фреймворков).

**Демо: https://yktvote.ru**

![demo](readmeexample.png)

## Возможности

* Форма голосования с привязкой к  аккаунту по номеру телефона (исключает накрутку голосов).
* Удобная фильтрация по округам/сезону.
* Простой адаптивный интерфейс на чистом HTML/CSS/JS (без сборки).
* Никаких зависимостей: только PHP + SQLite.

## Функции

* ИИ-ассистент прямо на сайте (форма поддержки).
* Интерактивная карта для просмотра инициатив по городу.
* Сводка-дайджест "Что если?" со сводкой информации по инициативам для пользователя.
* Генератор QR-листовки в 1 клик.

## Стек

| Слой       | Технология                             |
|------------|----------------------------------------|
| Backend    | PHP 8.1                                |
| БД         | SQLite 3.54.1                          |
| Драйвер БД | PDO (prepared statements)              |
| Frontend   | HTML5 + CSS3 + JS                      |
| Роутинг    | Ручной front controller (`index.php`)  |


## Требования

- PHP **8.1+**
- Веб-сервер Apache или Nginx.
- HTTPS

## Установка

### 1. Клонирование

```bash
git clone https://github.com/p1pav/yktvote yktvote
cd yktvote
```

### 2. Запуск

```bash

php -S 127.0.0.1:8080
```

### 3. Проверка

* Откройте в браузере http://127.0.0.1:8080/ — должна появиться форма.

## Структура проекта

```text
yktvote/
├── assets/
│   ├── origins/
│       ├── photos/ #фотографии плейсхолдеров
│   ├── app.js
│   ├── style.css
│   └── ykt.png
├── data/ # первый запуск сайта создаст здесь файл БД (yktvote.sqlite)
│   ├── yktvote.sqlite.example
│   └── .htaccess
├── uploads/
│   └── .htaccess
├── index.php 
├── db.php 
├── config.php
├── actions.php
├── poster.php
├── lang.php
├── ai_support.php
├── ai_what_if.php
├── auth_esia.php
├── auth_sms.php
├── seed_data.php
├── moderator.php
├── receipt.php
├── security.php
├── about.php
├── template.html.php
├── index.html
├── .htaccess
└── README.md
```

## Безопасность

**Сделано:** prepared statements, rate limiting, экранирование xss.

## Лицензия

MIT. Проект создан в рамках хакатона HACK-the-ICE 8.0.
