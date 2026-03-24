# Rick and Morty API

Тестовое задание на Symfony: импорт данных из внешнего API Rick and Morty, генерация отзывов к эпизодам, расчет рейтинга отзывов и REST API для работы с эпизодами и отзывами.

## Что реализовано

### Импорт данных

* импорт персонажей и эпизодов из внешнего API Rick and Morty
* импорт отзывов из JSON-файла
* для каждого эпизода при первом импорте создается случайное количество отзывов от 50 до 500
* авторы отзывов генерируются через Faker

### Расчет рейтинга отзывов

Рейтинг отзыва автоматически определяется в диапазоне от `1.0` до `5.0` одним из двух способов:

* `random` — случайное значение
* `sentiment` — на основе `compound` из библиотеки `php-sentiment-analyzer`

Текущий способ расчета рейтинга задается через конфигурацию в `config/services.yaml`:

```yaml
parameters:
    app.review_rating_calculator: 'sentiment'
```

Доступные значения:

* `random`
* `sentiment`

### API

#### Добавление отзыва к эпизоду

`POST /api/episodes/{id}/reviews`

Пример тела запроса:

```json
{
  "author": "John Doe",
  "text": "Great episode"
}
```

Что происходит:

* эпизод ищется по id
* текст и автор валидируются
* рейтинг рассчитывается автоматически на сервере
* отзыв сохраняется в БД

#### Получение списка эпизодов

`GET /api/episodes`

Поддерживаются:

* фильтрация по сезону: `season`
* фильтрация по дате выхода: `dateFrom`, `dateTo`
* фильтрация по персонажу: `characterId`
* сортировка по дате выхода или средней оценке: `sort=airDate|averageRating`
* направление сортировки: `direction=asc|desc`
* пагинация: `page`, `limit`

Пример:

```http
GET /api/episodes?season=2&sort=averageRating&direction=desc&page=1&limit=10
```

Ответ:

```json
{
  "items": [
    {
      "id": 12,
      "name": "A Rickle in Time",
      "airDate": "2015-07-26",
      "season": 2,
      "number": 1,
      "reviewsCount": 64,
      "averageRating": 2.9
    }
  ],
  "pagination": {
    "page": 1,
    "limit": 10,
    "total": 10,
    "pages": 1
  }
}
```

#### Получение одного эпизода

`GET /api/episodes/{id}`

Возвращает:

* данные эпизода
* список участвующих персонажей
* список отзывов
* количество отзывов
* среднюю оценку

## Стек

* PHP 8.4
* Symfony 8
* Doctrine ORM
* PostgreSQL
* Docker / Docker Compose
* Faker
* `davmixcool/php-sentiment-analyzer`

## Сборка и запуск проекта

Сборка проекта:

```bash
make build
```

Или без Makefile:

```bash
docker compose build --pull --no-cache
```

Запуск:

```bash
make up
```

Или без Makefile:

```bash
docker compose up --detach --wait
```

Применение миграций:

```bash
make db-migrate
```

Импорт персонажей и эпизодов:

```bash
docker compose exec php php bin/console app:import:rick-and-morty --no-debug
```

Импорт отзывов:

```bash
docker compose exec php php bin/console app:import:reviews --no-debug
```

## Полезные команды

Зайти в контейнер php:

```bash
make bash
```

Если IDE ругается на сохранение файлов:

```bash
make chown
```

Проверка списка роутов:

```bash
docker compose exec php php bin/console debug:router
```

Проверка схемы Doctrine:

```bash
docker compose exec php php bin/console doctrine:schema:validate
```

Проверка количества записей:

```bash
docker compose exec php php bin/console doctrine:query:sql "SELECT COUNT(*) FROM characters"
docker compose exec php php bin/console doctrine:query:sql "SELECT COUNT(*) FROM episodes"
docker compose exec php php bin/console doctrine:query:sql "SELECT COUNT(*) FROM reviews"
```

## Примеры API-запросов

### Создание отзыва

```bash
curl -k -X POST https://localhost/api/episodes/1/reviews \
  -H "Content-Type: application/json" \
  -d '{
    "author": "John Doe",
    "text": "This episode is amazing"
  }'
```

### Список эпизодов

```bash
curl -k "https://localhost/api/episodes?page=1&limit=5" | jq
curl -k "https://localhost/api/episodes?season=2" | jq
curl -k "https://localhost/api/episodes?sort=averageRating&direction=desc" | jq
curl -k "https://localhost/api/episodes?characterId=1" | jq
curl -k "https://localhost/api/episodes?dateFrom=2015-01-01&dateTo=2017-12-31" | jq
```

### Один эпизод

```bash
curl -k "https://localhost/api/episodes/1" | jq
```

## Дополнительная информация

Для подключения к БД с хоста можно использовать следующие параметры:

- Host: `localhost`
- Port: `54320`
- User: `app_user`
- Pass: `app_password`

## Автор

GitHub: https://github.com/aveheader