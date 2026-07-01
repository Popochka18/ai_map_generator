# AI Fantasy Map Generator

Веб-приложение на PHP: пишете текстовое описание географии мира — нейросеть
(Claude, Google AI/Gemini, Qwen, OpenRouter или Hugging Face) генерирует
структурированные данные карты, которые рендерятся на canvas в стиле,
вдохновлённом [Azgaar's Fantasy Map Generator](https://github.com/Azgaar/Fantasy-Map-Generator)
(материки, горные хребты, реки, леса, границы государств, города и подписи).

## Как это работает

1. Пользователь вводит описание мира и выбирает провайдера LLM в GUI (`public/index.php`).
2. Запрос уходит на `public/api/generate.php`, который через `src/Llm/*Client.php`
   вызывает выбранный API и просит модель вернуть JSON-описание карты по строгой схеме
   (`src/MapPromptBuilder.php`).
3. Ответ модели валидируется и очищается (`src/MapDataValidator.php`), чтобы даже
   не вполне аккуратный JSON не сломал рендер.
4. Браузер получает проверенный JSON и рисует карту на `<canvas>` в `assets/js/mapRenderer.js`.

## Требования

- PHP 8.1+ с расширением `curl`.
- API-ключ хотя бы одного из провайдеров: Anthropic (Claude), Google AI (Gemini),
  OpenRouter, Qwen (DashScope) или Hugging Face.

## Запуск

```bash
php -S localhost:8000 -t public
```

Откройте http://localhost:8000

## API-ключи

Ключ можно:

- ввести прямо в форме GUI (используется один раз для запроса, не сохраняется на сервере);
- по желанию сохранить в браузере (localStorage) через чекбокс «Запомнить ключ»;
- или задать на сервере через `.env` (скопируйте `.env.example` в `.env` и заполните нужные
  переменные `API_KEY_CLAUDE`, `API_KEY_GOOGLE`, `API_KEY_OPENROUTER`, `API_KEY_QWEN`,
  `API_KEY_HUGGINGFACE`) — тогда поле в форме можно оставить пустым.

`.env` добавлен в `.gitignore` и никогда не должен коммититься.

## Структура проекта

```
public/                  точка входа веб-сервера
  index.php               GUI-страница
  api/generate.php         эндпоинт генерации карты
  assets/css/style.css     оформление в стиле пергамента
  assets/js/app.js          логика формы и запросов
  assets/js/mapRenderer.js  рендер карты на canvas
src/
  Config.php                загрузка .env
  MapPromptBuilder.php       системный промпт и схема карты
  MapDataValidator.php       валидация/очистка ответа модели
  Llm/                        клиенты провайдеров (Claude, Google AI, OpenRouter, Qwen, Hugging Face)
```

## Примечания

- Рендер карты — собственная лёгкая реализация в духе Fantasy Map Generator
  (полигоны материков по биомам, хребты с засечками, реки, пунктирные границы
  государств, иконки городов), а не портирование оригинального вороного-движка.
- Сгенерированную карту можно скачать как PNG.
