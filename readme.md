# 🚀 CRM.one — Масштабируемая CRM-система нового поколения

> Современная, высокопроизводительная CRM-система, разработанная с акцентом на модульную архитектуру, оптимизацию баз данных и ускорение разработки с помощью AI-инструментов.

![Laravel](https://img.shields.io/badge/Laravel-11.x-FF2D20?style=for-the-badge&logo=laravel)
![Vue](https://img.shields.io/badge/Vue.js-3.x-4FC08D?style=for-the-badge&logo=vue.js)
![TypeScript](https://img.shields.io/badge/TypeScript-5.x-3178C6?style=for-the-badge&logo=typescript)
![Tailwind](https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css)
![Inertia](https://img.shields.io/badge/Inertia.js-9CF?style=for-the-badge&logo=inertia)

---

## 🎯 О проекте
Этот репозиторий демонстрирует подход к разработке сложных enterprise-приложений. Система спроектирована для обработки больших объемов данных с минимальной задержкой, строгой типизацией на всех уровнях (Backend + Frontend) и возможностью легкой кастомизации под бизнес-процессы.

## 🛠 Ключевые особенности
- **Модульная архитектура**: Четкое разделение ответственности (Domain-Driven Design элементы).
- **Оптимизированные БД**: Реализованы стратегии индексации, устранены N+1 запросы, настроено кэширование через Redis.
- **Строгая типизация**: Полный переход на TypeScript на фронтенде и строгие типы (DTO, Resources) на бэкенде.
- **AI-Assisted Development**: Архитектура и boilerplate-код генерировались и рефакторились с использованием LLM (Cursor, GitHub Copilot), что сократило время разработки на ~30% без потери качества.

## 🏗 Технологический стек
| Слой | Технологии |
| :--- | :--- |
| **Backend** | PHP 8.3, Laravel 13, MySQL / PostgreSQL |
| **Frontend** | Vue 3 (Composition API), Inertia.js, Tailwind CSS, TypeScript |
| **Инфраструктура** | Docker, Redis, Laravel Horizon, GitHub Actions |
| **Инструменты** | PHPStorm, Cursor, Laragon (для локальной Windows-разработки) |

## 🚀 Быстрый старт (Local Development)

### Требования
- PHP 8.3+
- Composer
- Node.js 20+
- *(Опционально)* Docker или Laragon

### Установка
1. Клонируйте репозиторий:
```bash
   git clone https://github.com/vic-design/crm.one.git
   cd crm.one
```

2. Установите зависимости:
```bash
    composer install
    npm install
```
3. Настройте окружение:
```bash
   cp .env.example .env
   php artisan key:generate
```
4. Настройте базу данных в .env и выполните миграции с сидированием:
```bash
   php artisan migrate --seed
```
5. Запустите сборку и сервер:
```bash
    composer run dev
```

## 📐 Архитектурные решения
- Обработка данных: Использование Laravel Resources и DTO для строгого контроля передаваемых данных между слоями.
- Производительность: Сложные отчеты вынесены в фоновые очереди (Laravel Queues + Horizon), результаты кэшируются в Redis.
- UI/UX: Адаптивные модальные диалоги и CRUD-интерфейсы реализованы через переиспользуемые Vue-компоненты с строгой типизацией пропсов.

## 🤖 Роль AI в разработке
**В этом проекте активно применяются практики AI-assisted development:**
- Генерация начальной структуры миграций и моделей по текстовому описанию.
- Автоматический рефакторинг устаревших jQuery-скриптов в современный Vue 3 + TS.
- Написание unit-тестов для критически важных бизнес-процессов с помощью AI-ассистентов.

## 📫 Контакты
**Открыт к предложениям о сотрудничестве (Full-time, Part-time, Contract).**
- 📧 Email: [vic.krokhin@gmauk.com]
- 💼 Telegramm: [@vicKrokhin]
- 🌐 Портфолио: [\[(https://rostov.hh.ru/resume/66333706ff0121fc240039ed1f334b31383258)\]]
