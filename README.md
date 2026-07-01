# AI Fantasy Map Generator

Веб-приложение на PHP: вы пишете текстовое описание географии мира, а нейросеть
(Claude, Google AI/Gemini, Qwen, OpenRouter или Hugging Face) превращает его в
входные данные для **настоящего движка** [Azgaar's Fantasy Map Generator](https://github.com/Azgaar/Fantasy-Map-Generator),
который и рисует карту — с реальными Voronoi-ячейками, эрозией высот, реками, биомами,
культурами, государствами, провинциями и городами.

## Ключевая идея

LLM **не рисует карту сам**. Он переводит свободное описание мира в родной формат FMG:

1. **heightmap-шаблон** на DSL Azgaar (команды `Hill / Range / Trough / Pit / Strait /
   Add / Multiply / Smooth / Mask / Invert`, диапазоны в процентах, например
   `Hill 1 90-100 65-75 47-53`);
2. **опции генерации**: название мира, число государств, культур, религий, провинций, seed.

Затем встроенный (вендоренный) движок Azgaar FMG генерирует и отрисовывает карту в SVG.
Экспорт в PNG/SVG доступен штатным меню FMG (Menu → Export).

## Как это работает

1. Пользователь вводит описание мира и выбирает провайдера LLM в GUI (`public/index.php`).
2. Запрос уходит на `public/api/generate.php`, который через `src/Llm/*Client.php`
   вызывает выбранный API и просит модель вернуть JSON map-spec по строгой схеме
   (`src/MapPromptBuilder.php`).
3. Ответ модели валидируется и очищается (`src/MapSpecValidator.php`): шаблон
   пересобирается по белому списку DSL-команд (защита от инъекций), опции клампятся.
4. Браузер кладёт проверенный map-spec в `sessionStorage` и загружает движок Azgaar в
   `<iframe>` (`public/fmg/`). Мост `public/fmg/integration.js` регистрирует AI-шаблон,
   фиксирует опции («locks», чтобы FMG их не рандомизировал) и запускает штатную
   генерацию — карту рисует реальный код Azgaar.

## Требования

- PHP 8.1+ с расширением `curl`.
- API-ключ хотя бы одного из провайдеров: Anthropic (Claude), Google AI (Gemini),
  OpenRouter, Qwen (DashScope) или Hugging Face.
- Выход в интернет для загрузки шрифтов Google Fonts движком FMG (необязательно —
  без них используются системные шрифты; на генерацию карты это не влияет).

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
public/
  index.php                 GUI-страница (форма + iframe с движком FMG)
  api/generate.php          эндпоинт: описание мира -> map-spec от LLM
  assets/css/style.css      оформление в стиле пергамента
  assets/js/app.js          логика формы, передача map-spec в iframe
  fmg/                      ВЕНДОРЕННЫЙ Azgaar's Fantasy Map Generator (v1.99, MIT)
    index.html              страница движка FMG (с подключённым мостом)
    integration.js          мост AI -> FMG (НЕ часть апстрима)
    modules/ utils/ ...     реальный код Azgaar (Voronoi, heightmap, реки, биомы, …)
    LICENSE                 лицензия FMG (MIT, © Azgaar)
src/
  Config.php                загрузка .env
  MapPromptBuilder.php      системный промпт и схема map-spec (DSL Azgaar)
  MapSpecValidator.php      валидация/санитизация ответа модели (белый список DSL)
  Llm/                      клиенты провайдеров (Claude, Google AI, OpenRouter, Qwen, Hugging Face)
```

## Про вендоренный код Azgaar

- В `public/fmg/` лежит **реальный код** Azgaar's Fantasy Map Generator (последняя
  монолитная версия v1.99 — до перехода на TypeScript/Vite), запускается статически,
  без сборки.
- Распространяется под лицензией **MIT** (© 2017–2024 Max Haniyeu / Azgaar); текст
  лицензии сохранён в `public/fmg/LICENSE`.
- Единственный не-апстримный файл — `public/fmg/integration.js`: он читает map-spec
  из `sessionStorage`, регистрирует AI-шаблон рельефа и фиксирует опции перед штатной
  генерацией FMG.
