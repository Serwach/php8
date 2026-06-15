# Jak uruchamiać demo PHP 8.0–8.5

## Wymagania

| Wersja | Minimalna wersja PHP |
|--------|---------------------|
| php80/ | PHP 8.0+            |
| php81/ | PHP 8.1+            |
| php82/ | PHP 8.2+            |
| php83/ | PHP 8.3+            |
| php84/ | PHP 8.4+            |
| php85/ | PHP 8.5+            |

Sprawdź wersję PHP:
```bash
php --version
```

---

## Uruchamianie — krótkie info

**Wszystkie 60 skryptów działają w trybie CLI.**  
Nie uruchamiają serwera, nie otwierają portów.  
Każdy skrypt to po prostu `php plik.php` w terminalu.

---

## 1. Pojedynczy skrypt

```bash
# Z katalogu php_demos/
php php80/01_union_types.php
php php84/07_bcmath_number.php
php php85/10_php85_combined.php
```

---

## 2. Wszystkie skrypty jednej wersji

```bash
# Kolejno, jeden po drugim
for f in php_demos/php84/*.php; do
    echo ">>> $f"
    php "$f"
    echo ""
done
```

Lub z ręcznym pauza po każdym (wygodne przy nauce):
```bash
for f in php_demos/php85/*.php; do
    echo "━━━ $f ━━━"
    php "$f"
    echo ""
    read -p "  [Enter] → następny skrypt..." _
done
```

---

## 3. Wszystkie 60 skryptów naraz

```bash
for f in php_demos/php8{0,1,2,3,4,5}/*.php; do
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    echo ">>> $f"
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    php "$f"
    echo ""
done
```

---

## 4. Skrypt pomocniczy `run_demos.sh`

Utwórz plik `php_demos/run_demos.sh`:

```bash
#!/usr/bin/env bash
# Użycie:
#   ./run_demos.sh          — wszystkie wersje
#   ./run_demos.sh 84       — tylko PHP 8.4
#   ./run_demos.sh 85 07    — tylko php85/07_*.php

VERSION="${1:-}"     # np. "84"
SCRIPT="${2:-}"      # np. "07"

ROOT="$(dirname "$0")"

if [[ -n "$SCRIPT" && -n "$VERSION" ]]; then
    FILE=$(ls "$ROOT/php${VERSION}/${SCRIPT}_"*.php 2>/dev/null | head -1)
    [[ -f "$FILE" ]] && php "$FILE" || echo "Nie znaleziono: php${VERSION}/${SCRIPT}_*.php"
    exit
fi

PATTERN="${VERSION:+php${VERSION}}${VERSION:-php8{0,1,2,3,4,5}}"

shopt -s nullglob globstar
for f in "$ROOT"/${PATTERN}/*.php; do
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    echo "  $f"
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
    php "$f"
    echo ""
done
```

```bash
chmod +x php_demos/run_demos.sh

# Przykłady użycia:
./php_demos/run_demos.sh          # wszystkie 60 skryptów
./php_demos/run_demos.sh 85       # tylko PHP 8.5 (10 skryptów)
./php_demos/run_demos.sh 84 07    # tylko php84/07_bcmath_number.php
```

---

## 5. Opcjonalnie: przeglądarka (PHP built-in server)

Jeśli chcesz wyświetlić skrypt w przeglądarce zamiast w terminalu:

```bash
# Uruchom serwer na wybranym porcie
php -S localhost:8080 -t php_demos/

# Otwórz w przeglądarce:
# http://localhost:8080/php85/10_php85_combined.php
```

> Skrypty wypisują tekst przez `echo` — w przeglądarce HTML nie będzie formatowania.  
> Żeby zobaczyć czytelny output, dodaj `<pre>` albo korzystaj z terminala.

---

## 6. Zatrzymywanie i zwalnianie portów

### Zatrzymanie built-in serwera

Najprostsze:
```bash
Ctrl+C
```

Jeśli serwer działa w tle lub nie wiesz który to proces:

```bash
# Znajdź PID procesu na porcie 8080
lsof -ti :8080

# Zabij go
kill $(lsof -ti :8080)

# Jeśli kill nie działa — wymuś
kill -9 $(lsof -ti :8080)
```

Alternatywnie z `fuser` (dostępny na większości Linuxów):
```bash
fuser -k 8080/tcp
```

### Kilka portów naraz

```bash
# Zabij wszystko na portach 8080–8085
for port in 8080 8081 8082 8083 8084 8085; do
    pid=$(lsof -ti :$port 2>/dev/null)
    if [[ -n "$pid" ]]; then
        echo "Zabijam port $port (PID $pid)"
        kill "$pid"
    fi
done
```

### Sprawdzenie zajętych portów

```bash
# Które porty 80xx są zajęte?
ss -tlnp | grep ':80'

# Lub:
lsof -i :8080
```

---

## 7. Uruchamianie na różnych wersjach PHP jednocześnie

Jeśli masz wiele wersji PHP (np. przez `phpbrew`, `asdf`, lub dystrybucyjne pakiety):

```bash
# Sprawdź dostępne wersje
ls /usr/bin/php*

# Uruchom konkretny skrypt konkretną wersją
/usr/bin/php8.4 php_demos/php84/01_property_hooks_basic.php
/usr/bin/php8.5 php_demos/php85/10_php85_combined.php
```

**Jedna wersja → jeden port** — nie ma konfliktu portów przy CLI.  
Jeśli używasz built-in serwera, każda wersja musi mieć własny port:

```bash
# PHP 8.4 na porcie 8084, PHP 8.5 na 8085
/usr/bin/php8.4 -S localhost:8084 -t php_demos/ &
/usr/bin/php8.5 -S localhost:8085 -t php_demos/ &

# Zatrzymanie obu:
kill $(lsof -ti :8084) $(lsof -ti :8085)
```

---

## Struktura katalogów

```
php_demos/
├── URUCHAMIANIE.md          ← ten plik
├── run_demos.sh             ← skrypt pomocniczy (opcjonalny)
├── php80/
│   ├── 01_union_types.php
│   ├── 02_named_arguments.php
│   ├── 03_match_expression.php
│   ├── 04_nullsafe_operator.php
│   ├── 05_constructor_promotion.php
│   ├── 06_attributes.php
│   ├── 07_str_functions.php
│   ├── 08_throw_expression.php
│   ├── 09_weak_map.php
│   └── 10_mixed_static_fdiv.php
├── php81/
│   ├── 01_pure_enum.php
│   ├── 02_backed_enum.php
│   ├── 03_readonly_properties.php
│   ├── 04_fibers.php
│   ├── 05_first_class_callable.php
│   ├── 06_new_in_initializers.php
│   ├── 07_intersection_types.php
│   ├── 08_array_is_list.php
│   ├── 09_never_return.php
│   └── 10_octal_enum_cases.php
├── php82/
│   ├── 01_readonly_class.php
│   ├── 02_dnf_types.php
│   ├── 03_standalone_types.php
│   ├── 04_sensitive_parameter.php
│   ├── 05_dynamic_properties.php
│   ├── 06_constants_in_traits.php
│   ├── 07_random_extension.php
│   ├── 08_readonly_advanced.php
│   ├── 09_fibers_practical.php
│   └── 10_php82_combined.php
├── php83/
│   ├── 01_typed_constants.php
│   ├── 02_override_attribute.php
│   ├── 03_dynamic_constant_fetch.php
│   ├── 04_json_validate.php
│   ├── 05_mb_str_pad.php
│   ├── 06_gc_status.php
│   ├── 07_readonly_clone.php
│   ├── 08_datetime_exceptions.php
│   ├── 09_typed_constants_interfaces.php
│   └── 10_php83_combined.php
├── php84/
│   ├── 01_property_hooks_basic.php
│   ├── 02_property_hooks_virtual.php
│   ├── 03_asymmetric_visibility.php
│   ├── 04_new_without_parens_deprecated.php
│   ├── 05_array_find_functions.php
│   ├── 06_lazy_objects.php
│   ├── 07_bcmath_number.php
│   ├── 08_property_hooks_validation.php
│   ├── 09_pdo_subclasses.php
│   └── 10_php84_combined.php
└── php85/
    ├── 01_array_first_last_basic.php
    ├── 02_array_first_last_advanced.php
    ├── 03_exit_as_function.php
    ├── 04_no_discard_basic.php
    ├── 05_no_discard_builders.php
    ├── 06_no_discard_query_builder.php
    ├── 07_no_discard_value_objects.php
    ├── 08_all_features_combined.php
    ├── 09_array_first_last_vs_alternatives.php
    └── 10_php85_combined.php
```
