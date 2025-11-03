### 1. Запуск через Docker Compose

```
docker-compose up -d
```
### 2. Установка зависимостей

```
docker-compose exec php composer install
```

### 3. Применение миграций

```
docker-compose exec php php yii migrate --interactive=0
```

### 4. Проверка работоспособности

### Шаг 1: Создаем 20 заявок от разных пользователей

```bash
for i in {1..20}; do
  curl -X POST http://localhost/requests \
    -H "Content-Type: application/json" \
    -d "{\"user_id\": $i, \"amount\": $((RANDOM % 10000 + 1000)), \"term\": $((RANDOM % 60 + 10))}"
  echo ""
done
```

### Шаг 2: Проверяем созданные заявки

```bash
docker-compose exec db psql -U user -d loans -c "SELECT COUNT(*) as total, status FROM loan_requests GROUP BY status;"
```

### Шаг 3: Запускаем обработку

```bash
curl http://localhost/processor?delay=1 &
```

### Шаг 4: Проверяем результаты

```bash
docker-compose exec db psql -U user -d loans -c "SELECT id, user_id, amount, status FROM loan_requests ORDER BY id;"
```

### Шаг 5: Пытаемся подать еще одну заявку от пользователя с одобренной заявкой

```bash
# Найдем user_id с одобренной заявкой
APPROVED_USER=$(docker-compose exec -T db psql -U user -d loans -t -c "SELECT user_id FROM loan_requests WHERE status = 'approved' LIMIT 1;" | tr -d ' ')

if [ ! -z "$APPROVED_USER" ]; then
  echo "Trying to create another request for user $APPROVED_USER (should fail):"
  curl -X POST http://localhost/requests \
    -H "Content-Type: application/json" \
    -d "{\"user_id\": $APPROVED_USER, \"amount\": 5000, \"term\": 30}"
  echo ""
fi
```


## Время выполнения

1.5-2 часа

## Замечание

1. В запросе /processor метод GET, а его лучше не использовать для изменения состояния,
   так как он может быть использован для CSRF-атаки, если API является публичным. Злоумышленник
   может распространить ссылку на запрос и вызвать перегрузку серверов.