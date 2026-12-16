-- Migracja 003: Lokalizacja monitorów (OSM) i ustawienia pogody na ekranach TV
-- Uruchom raz w phpMyAdmin lub kliencie MySQL (po migracji 002_menu_system.sql).

ALTER TABLE screens
  ADD COLUMN location_name VARCHAR(255) NULL DEFAULT NULL AFTER description,
  ADD COLUMN latitude DECIMAL(9,6) NULL DEFAULT NULL AFTER location_name,
  ADD COLUMN longitude DECIMAL(9,6) NULL DEFAULT NULL AFTER latitude,
  ADD COLUMN weather_enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER longitude;

-- Domyślna lokalizacja startowa dla ekran-1 (Kraków, Rynek Główny — można zmienić w panelu OSM)
UPDATE screens
SET location_name = COALESCE(location_name, 'Rynek Główny, Kraków'),
    latitude = COALESCE(latitude, 50.061947),
    longitude = COALESCE(longitude, 19.936856),
    weather_enabled = 1
WHERE code = 'ekran-1';
