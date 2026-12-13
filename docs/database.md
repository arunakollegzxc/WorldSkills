# База данных

Исходные таблицы из дампа сохранены. Единственное изменение исходных данных — хеши паролей первых двух организаторов, как требует задание. Для Laravel-сессий используется файловый драйвер: таблица `sessions` принадлежит программе мероприятий.

```mermaid
erDiagram
    organizers ||--o{ events : owns
    events ||--o{ channels : groups
    channels ||--o{ rooms : contains
    rooms ||--o{ sessions : schedules
    events ||--o{ event_tickets : sells
    attendees ||--o{ registrations : purchases
    event_tickets ||--o{ registrations : selected
    registrations ||--o{ session_registrations : includes
    sessions ||--o{ session_registrations : selected
    attendees ||--o{ event_ratings : rates
    events ||--o{ event_ratings : receives
    attendees ||--o{ session_ratings : rates
    sessions ||--o{ session_ratings : receives
```

`event_ratings(id, attendee_id, event_id, rating, comment, rated_at)` и `session_ratings(id, attendee_id, session_id, rating, rated_at)` имеют уникальные пары участник–объект, внешние ключи и ограничения 1–5. Непервичные атрибуты зависят только от ключа, транзитивных зависимостей нет (3НФ). Данные мероприятия, участника, комнаты или организатора не дублируются.

Tenant isolation проходит по `organizers → events → channels → rooms → sessions` и `events → event_tickets`. Контроллер всегда получает событие через текущего организатора, а вложенный объект через это событие. Подменённые родительские ID отклоняются валидатором.

Для MySQL операции регистрации блокируют строку события до проверки повторной покупки и оставшегося количества. Изменения расписания используют ту же блокировку события; уникальность slug проверяется под блокировкой организатора. SQLite сериализует записи средствами собственного движка.
