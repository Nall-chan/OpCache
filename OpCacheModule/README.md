[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOpCache%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-opcache-zur-visualisierung-des-php-cache-in-ips/46642)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOpCache%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/OpCache/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/OpCache/actions)
[![Run Tests](https://github.com/Nall-chan/OpCache/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/OpCache/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# OpCache Information <!-- omit in toc -->

Zeigt den Zustand des PHP OPcache von Symcon als Statusvariablen und als eigene Kachel an.  

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
  - [Kachel Visualisierung](#kachel-visualisierung)
  - [WebFront Visualisierung](#webfront-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Trefferquote, Treffer, Fehlzugriffe, gecachte Skripte und Schlüssel des OPcache.  
- Speicherbelegung (gesamt, benutzt, frei, verschwendet) in MB und als Anteil in Prozent.  
- Auslastung der Schlüssel und des Speichers für Interned Strings.  
- Warnungen „Cache voll“ und „Neustart ausstehend“ sowie Zähler der Neustarts des OPcache.  
- Eigene Kachel für die Kachel-Visualisierung, deren Inhalt sich der Kachelgröße anpasst.  
- Zurücksetzen des OPcache von Symcon per Button oder PHP-Befehl.  

Einige PHP-Versionen (u. a. PHP 8.5 in Symcon 9.1) melden für `opcache.memory_consumption` den Wert `0` und berechnen daraus falsche Speicherwerte. Das Modul berechnet den belegten Speicher und die Anteile deshalb selbst, den Gesamtspeicher liest es aus der Einstellung `opcache.memory_consumption` der `php.ini`.  

## 2. Voraussetzungen

- Symcon ab Version 8.1  
- In Symcon aktivierte OPcache-Unterstützung (siehe [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)).  

## 3. Software-Installation

Dieses Modul ist Bestandteil der Library [OpCache](../README.md#3-software-installation).  

## 4. Einrichten der Instanzen in Symcon

Das Modul ist im Dialog „Instanz hinzufügen“ über den Schnellfilter „OpCache“ zu finden.  

![Instanz hinzufügen](../imgs/create.png)  

Ist die OPcache-Unterstützung in Symcon nicht aktiviert, zeigt das Konfigurationsformular einen Hinweis und den Button „OPcache aktivieren“. Danach muss Symcon neu gestartet werden. Solange der OPcache nicht geladen ist, legt die Instanz keine Statusvariablen an.  

Im Konfigurationsformular wird das Intervall für die automatische Aktualisierung eingestellt.  

![Konfiguration](imgs/config.png)  

|      Eigenschaft       |   Name   |   Typ   | Standardwert |                                              Beschreibung                                              |
| :--------------------: | :------: | :-----: | :----------: | :----------------------------------------------------------------------------------------------------: |
| Aktualisierungsintervall | Interval | integer |      0       | Intervall der Aktualisierung in Sekunden. `0` = keine automatische Aktualisierung, kleinstes Intervall 5 Sekunden (kleinere Werte schalten die Aktualisierung ab). |

Beispiel: Aktualisierung jede Minute.  

```php
IPS_SetProperty(12345, 'Interval', 60);
IPS_ApplyChanges(12345);
```

**Aktionen im Formular:**  

- **Aktualisieren**: Liest den Zustand des OPcache sofort (wie [`OPCACHE_Update`](#7-php-befehlsreferenz)).  
- **OPcache zurücksetzen**: Setzt den OPcache von Symcon nach einer Sicherheitsabfrage zurück (wie [`OPCACHE_ResetCache`](#7-php-befehlsreferenz)).  

## 5. Statusvariablen

Folgende Statusvariablen werden automatisch angelegt. Die Namen gelten für neu angelegte Instanzen; Variablen von Instanzen aus Versionen vor 2.10 behalten ihren bisherigen Namen.  

|                Name                 |   Typ   |               Ident               |   Darstellung    |                                     Beschreibung                                     |
| :---------------------------------: | :-----: | :-------------------------------: | :--------------: | :----------------------------------------------------------------------------------: |
|            Trefferquote             |  float  |         opcache_hit_rate          |  Wertanzeige, %  |                    Anteil der Zugriffe, die aus dem Cache kamen                      |
|               Treffer               | integer |               hits                |        -         |                         Zugriffe, die aus dem Cache kamen                            |
|              Verfehlt               | integer |              misses               |        -         |                   Zugriffe, für die ein Skript übersetzt werden musste                |
|       Anzahl gecachte Skripte       | integer |        num_cached_scripts         |        -         |                                                                                      |
|           max. Schlüssel            | integer |          max_cached_keys          |        -         |                       Größe der Hash-Tabelle des OPcache                             |
|      Anzahl gecachte Schlüssel      | integer |          num_cached_keys          |        -         |                                                                                      |
|           Startzeitpunkt            | integer |            start_time             |  ~UnixTimestamp  |                         Start des OPcache                                            |
|            letzter Reset            | integer |         last_restart_time         |  ~UnixTimestamp  |                      Letzter Neustart des OPcache, „-“ = nie                         |
|           Manuelle Resets           | integer |          manual_restarts          |        -         |                Zurücksetzen per Button, `OPCACHE_ResetCache` o. ä.                   |
|           Speicher gesamt           |  float  |           total_memory            | Wertanzeige, MB  |                   Aus `opcache.memory_consumption` der `php.ini`                     |
|            Speicher frei            |  float  |            free_memory            | Wertanzeige, MB  |                                                                                      |
|       Speicher frei (Anteil)        |  float  |      free_memory_percentage       |  Wertanzeige, %  |                                                                                      |
|          Speicher benutzt           |  float  |            used_memory            | Wertanzeige, MB  |                         Ohne verschwendeten Speicher                                 |
|      Speicher benutzt (Anteil)      |  float  |      used_memory_percentage       |  Wertanzeige, %  |                   Einschließlich verschwendetem Speicher                             |
|        Speicher verschwendet        |  float  |           wasted_memory           | Wertanzeige, MB  |           Speicher veralteter Skripte, wird erst beim Neustart frei                  |
|   Speicher verschwendet (Anteil)    |  float  |     current_wasted_percentage     |  Wertanzeige, %  |                                                                                      |
|             Cache voll              |  bool   |            cache_full             | Wertanzeige, Nein/Ja |                   Es können keine weiteren Skripte gecacht werden                |
|         Neustart ausstehend         |  bool   |          restart_pending          | Wertanzeige, Nein/Ja |   Der OPcache startet beim nächsten Skriptaufruf neu (z. B. direkt nach dem Zurücksetzen) |
|      Schlüssel belegt (Anteil)      |  float  |       keys_usage_percentage       |  Wertanzeige, %  |                   Gecachte Schlüssel im Verhältnis zu max. Schlüssel                 |
|  Interned Strings belegt (Anteil)   |  float  | interned_strings_usage_percentage |  Wertanzeige, %  |                       Belegung des Speichers für Interned Strings                    |
|   Neustarts wegen Speichermangel    | integer |           oom_restarts            |   Wertanzeige    |                                                                                      |
| Neustarts wegen voller Hash-Tabelle | integer |           hash_restarts           |   Wertanzeige    |                                                                                      |

Die Variablenprofile `OpCache.MB` und `OpCache.Intensity` früherer Versionen entfallen. Das Modul entfernt sie, sobald keine Variable sie mehr verwendet.  

## 6. Visualisierung

### Kachel Visualisierung

Die Instanz hat eine eigene Kachel. Ihr Inhalt richtet sich nach der Kachelgröße:  

- **1×1**: Trefferquote im Ring und belegter Speicher.  
- **3×2**: Speicherbelegung im Ring, Trefferquote, Schlüssel, Skripte und Laufzeit.  
- **ab 6×4 und maximiert**: Speicher, Cache und Status (Laufzeit, letzter Reset, Neustarts, Interned Strings, JIT) in drei Bereichen.  

Ist der Cache voll oder steht ein Neustart aus, zeigt die Kachel einen Hinweis. Die Kachel passt sich dem hellen und dunklen Design an.  
Verschwendeter Speicher sowie zu mindestens 90 % belegte Schlüssel und zu mehr als 95 % belegte Interned Strings erscheinen in Gelb. Liefert die Darstellung der zugehörigen Statusvariable eine Farbe (z. B. über Intervalle), verwendet die Kachel diese.  

**1×1**  
![Kachel 1×1](imgs/tile_instance_1x1.png)  

**3×2**  
![Kachel 3×2](imgs/tile_instance_3x2.png)  

**7×4**  
![Kachel 7×4](imgs/tile_instance_7x4.png)  

### WebFront Visualisierung

Im WebFront werden die Statusvariablen direkt angezeigt. Das WebFront zeigt die Font-Awesome-Symbole der Darstellungen nicht an.  
Das Bild zeigt eine Instanz aus einer Version vor 2.10, deren Variablen ihre bisherigen Namen behalten haben (z. B. zweimal „Speicher benutzt“ statt „Speicher benutzt“ und „Speicher benutzt (Anteil)“).  

![WebFront](imgs/webfront.png)  

## 7. PHP-Befehlsreferenz

```php
bool OPCACHE_Update(integer $InstanzID);
```

Liest den Zustand des OPcache und aktualisiert die Statusvariablen und die Kachel.  
`$InstanzID` ist die ID der Instanz „OpCache Information“.  
Liefert `true` bei Erfolg. Ist der OPcache nicht geladen oder sein Status nicht verfügbar, wird eine Fehlermeldung ausgegeben und `false` zurückgegeben.  

```php
OPCACHE_Update(12345);
```

```php
bool OPCACHE_ResetCache(integer $InstanzID);
```

Setzt den OPcache von Symcon zurück (`opcache_reset`). Alle Skripte und Module werden bei ihrem nächsten Aufruf neu übersetzt, das kostet kurzzeitig etwas Rechenzeit. Danach werden die Statusvariablen aktualisiert.  
`$InstanzID` ist die ID der Instanz „OpCache Information“.  
Liefert `true`, wenn der OPcache zurückgesetzt wurde. Ist der OPcache nicht geladen oder verbietet die Einstellung `opcache.restrict_api` den Aufruf, wird eine Fehlermeldung ausgegeben und `false` zurückgegeben.  
Direkt nach dem Zurücksetzen steht „Neustart ausstehend“ auf „Ja“, bis der OPcache beim nächsten Skriptaufruf neu gestartet ist. „Manuelle Resets“ und „letzter Reset“ ändern sich mit der nächsten Aktualisierung.  

```php
OPCACHE_ResetCache(12345);
```

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**  

Die Statusvariablen dieses Moduls sind nicht bedienbar. Für die Aktualisierung und das Zurücksetzen aus einem Ablaufplan oder Ereignis die Befehle aus der [PHP-Befehlsreferenz](#7-php-befehlsreferenz) verwenden.  

## 9. Anhang

### 1. Changelog

[Changelog der Library](../README.md#2-changelog)  

### 2. Spenden

Die Library ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)  

## 10. Lizenz

[Custom NC-SA](../LICENSE)  
