-- Migracja 002: System menu restauracji (katalog dań, slajdy, monitory TV, playlisty rotacji)
-- Uruchom raz w phpMyAdmin lub kliencie MySQL (po migracji 001_users.sql).

CREATE TABLE IF NOT EXISTS dishes_catalog (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category ENUM('danie_glowne', 'zupa', 'dowolne') NOT NULL DEFAULT 'danie_glowne',
  name VARCHAR(255) NOT NULL,
  subtitle VARCHAR(255) NULL DEFAULT NULL,
  default_price VARCHAR(32) NOT NULL DEFAULT '',
  is_wege TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_dishes_category (category, is_wege),
  KEY idx_dishes_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS slides (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(160) NOT NULL,
  type ENUM('obiady_domowe', 'promocja', 'plakat') NOT NULL DEFAULT 'obiady_domowe',
  content_json JSON NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_slides_type_active (type, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS screens (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(64) NOT NULL,
  name VARCHAR(160) NOT NULL,
  description VARCHAR(255) NULL DEFAULT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  refresh_interval_sec INT UNSIGNED NOT NULL DEFAULT 15,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_screens_code (code),
  KEY idx_screens_default (is_default, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS screen_slides (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  screen_id INT UNSIGNED NOT NULL,
  slide_id INT UNSIGNED NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  duration_sec INT UNSIGNED NOT NULL DEFAULT 20,
  is_enabled TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_screen_slides_order (screen_id, sort_order),
  CONSTRAINT fk_screen_slides_screen FOREIGN KEY (screen_id) REFERENCES screens(id) ON DELETE CASCADE,
  CONSTRAINT fk_screen_slides_slide FOREIGN KEY (slide_id) REFERENCES slides(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DANE STARTOWE Z PROTOTYPU "PO KRAKOSKU — OBIADY DOMOWE"
-- (wstawiane tylko jeśli odpowiednie tabele są puste)
-- ============================================================================

INSERT INTO dishes_catalog (category, name, subtitle, default_price, is_wege)
SELECT * FROM (
  SELECT 'danie_glowne' AS category, 'Kotlet schabowy z kością smażony na smalcu' AS name, 'Ziemniaki z koperkiem, surówka z kiszonej kapusty' AS subtitle, '34' AS default_price, 0 AS is_wege
  UNION ALL SELECT 'danie_glowne', 'Rolada wołowa po krakowsku w sosie własnym', 'Kluski śląskie, modra kapusta na ciepło', '42', 0
  UNION ALL SELECT 'danie_glowne', 'Pierś z kaczki pieczona z jabłkami i majerankiem', 'Ziemniaki opiekane, buraczki z chrzanem', '46', 0
  UNION ALL SELECT 'danie_glowne', 'Pierogi ruskie lepione ręcznie', 'Okrasa ze złocistej cebulki, kwaśna śmietana', '29', 0
  UNION ALL SELECT 'danie_glowne', 'Kopytka domowe z sosem z grzybów leśnych', 'Świeży tymianek, surówka z marchewki i jabłka', '33', 1
  UNION ALL SELECT 'zupa', 'Żurek krakowski na zakwasie', 'Z białą kiełbasą, jajkiem i majerankiem', '16', 0
  UNION ALL SELECT 'zupa', 'Krem z pieczonej dyni', 'Z prażonymi pestkami i oliwą ziołową', '15', 1
) AS seed_dishes
WHERE NOT EXISTS (SELECT 1 FROM dishes_catalog LIMIT 1);

INSERT INTO slides (title, type, content_json, is_active)
SELECT
  'Obiady domowe — Menu główne',
  'obiady_domowe',
  CAST('{
    "kicker": "Tradycyjna Kuchnia Krakowska",
    "mainTitle": "OBIADY DOMOWE",
    "medallionLabel": "Kram Krakowski",
    "medallionSub": "Świeżo gotowane",
    "danieDnia": {
      "name": "Kotlet schabowy z kością smażony na smalcu",
      "subtitle": "Ziemniaki z koperkiem, surówka z kiszonej kapusty",
      "price": "34",
      "soldOut": false
    },
    "dishes": [
      {
        "id": 1,
        "isWege": false,
        "soldOut": false,
        "name": "Rolada wołowa po krakowsku w sosie własnym",
        "subtitle": "Kluski śląskie, modra kapusta na ciepło",
        "price": "42"
      },
      {
        "id": 2,
        "isWege": false,
        "soldOut": false,
        "name": "Pierś z kaczki pieczona z jabłkami i majerankiem",
        "subtitle": "Ziemniaki opiekane, buraczki z chrzanem",
        "price": "46"
      },
      {
        "id": 3,
        "isWege": false,
        "soldOut": false,
        "name": "Pierogi ruskie lepione ręcznie",
        "subtitle": "Okrasa ze złocistej cebulki, kwaśna śmietana",
        "price": "29"
      },
      {
        "id": 4,
        "isWege": true,
        "soldOut": false,
        "name": "Kopytka domowe z sosem z grzybów leśnych",
        "subtitle": "Świeży tymianek, surówka z marchewki i jabłka",
        "price": "33"
      }
    ],
    "zupa": {
      "name": "Żurek krakowski na zakwasie",
      "subtitle": "Z białą kiełbasą, jajkiem i majerankiem",
      "price": "16",
      "soldOut": false
    },
    "zupaWege": {
      "name": "Krem z pieczonej dyni",
      "subtitle": "Z prażonymi pestkami i oliwą ziołową",
      "price": "15",
      "soldOut": false
    }
  }' AS JSON),
  1
WHERE NOT EXISTS (SELECT 1 FROM slides LIMIT 1);

INSERT INTO slides (title, type, content_json, is_active)
SELECT
  'Promocja dnia — Zestaw obiadowy',
  'promocja',
  CAST('{
    "badge": "PROMOCJA DNIA",
    "title": "Zestaw obiadowy po krakosku",
    "subtitle": "Zupa dnia + Danie dnia + Domowy kompot z jabłek",
    "details": "Oferta ważna codziennie w godzinach 12:00 – 16:00",
    "price": "44",
    "oldPrice": "55",
    "currency": "zł",
    "imageUrl": ""
  }' AS JSON),
  1
WHERE (SELECT COUNT(*) FROM slides) = 1;

INSERT INTO screens (code, name, description, is_default, is_active, refresh_interval_sec)
SELECT 'ekran-1', 'Sala główna — TV 1', 'Główny ekran nad barem', 1, 1, 15
WHERE NOT EXISTS (SELECT 1 FROM screens LIMIT 1);

INSERT INTO screen_slides (screen_id, slide_id, sort_order, duration_sec, is_enabled)
SELECT s.id, sl.id, 1, 25, 1
FROM screens s
JOIN slides sl ON sl.type = 'obiady_domowe'
WHERE s.code = 'ekran-1'
  AND NOT EXISTS (SELECT 1 FROM screen_slides LIMIT 1)
LIMIT 1;

INSERT INTO screen_slides (screen_id, slide_id, sort_order, duration_sec, is_enabled)
SELECT s.id, sl.id, 2, 12, 0
FROM screens s
JOIN slides sl ON sl.type = 'promocja'
WHERE s.code = 'ekran-1'
  AND (SELECT COUNT(*) FROM screen_slides WHERE screen_id = s.id) = 1
LIMIT 1;
