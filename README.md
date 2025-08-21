# систему принятия и обработки заявок

Простое и готовое к использованию Docker-окружение для [Yii 2 Basic](https://github.com/yiisoft/yii2-app-basic) с:

- PHP 8.3 (FPM)
- Nginx
- MySQL 5.7 (порт 3307)
- Приложение в подпапке `app/`

---

## 📦 Требования

- [Docker](https://www.docker.com/get-started) и [Docker Compose](https://docs.docker.com/compose/install/)
- Терминал (рекомендуется: Git Bash, WSL или macOS/Linux терминал)

---

## 🚀 Быстрый запуск

1. **Склонируй репозиторий или создай проект:**

   ```bash
   git clone https://github.com/gelo11/yii2-requests-api-template.gityii2-requests-api-template
   cd yii2-requests-api-template
   
   docker-compose up -d --build

   docker run --rm -v "${PWD}/app:/app" -w /app composer install

Приложение: http://localhost:8080