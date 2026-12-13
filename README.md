[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOpCache%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-opcache-zur-visualisierung-des-php-cache-in-ips/46642)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOpCache%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#6-lizenz)
[![Check Style](https://github.com/Nall-chan/OpCache/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/OpCache/actions)
[![Run Tests](https://github.com/Nall-chan/OpCache/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/OpCache/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#3-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#3-spenden)

# Symcon-Library: PHP OpCache <!-- omit in toc -->

Symcon-Library zur Anzeige des Zustands vom PHP OPcache in Symcon.  

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
  - [Vorbemerkungen](#vorbemerkungen)
    - [Zur Library](#zur-library)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Enthaltene Module](#4-enthaltene-module)
  - [OpCache Information](#opcache-information)
  - [OpCache Info-Website (abgekündigt)](#opcache-info-website-abgekündigt)
- [5. Anhang](#5-anhang)
  - [1. GUID der Module](#1-guid-der-module)
  - [2. Changelog](#2-changelog)
  - [3. Spenden](#3-spenden)
- [6. Lizenz](#6-lizenz)

## 1. Funktionsumfang

Der OPcache von PHP speichert die übersetzten Skripte im Arbeitsspeicher, damit PHP sie nicht bei jedem Aufruf neu übersetzen muss. Die Library zeigt an, wie gut das in Symcon funktioniert:  

- Trefferquote, Anzahl gecachter Skripte und Schlüssel.  
- Speicherbelegung (benutzt, frei, verschwendet) in MB und Prozent.  
- Warnungen, wenn der Cache voll ist oder ein Neustart des Cache aussteht.  
- Eigene Kachel für die Kachel-Visualisierung.  
- Zurücksetzen des OPcache per Button oder PHP-Befehl.  

### Vorbemerkungen

#### Zur Library

Die Library liest nur den OPcache der PHP-Laufzeitumgebung von Symcon selbst, nicht den eines anderen Webservers.  

Einige PHP-Versionen (u. a. PHP 8.5 in Symcon 9.1) liefern in `opcache_get_configuration()` für `opcache.memory_consumption` den Wert `0`. PHP berechnet daraus selbst falsche Werte (negativer belegter Speicher, unendlicher Anteil des verschwendeten Speichers). Die Library berechnet diese Werte deshalb selbst aus der Einstellung `opcache.memory_consumption` der `php.ini`.  

## 2. Voraussetzungen

- Symcon ab Version 8.1  
- In Symcon aktivierte OPcache-Unterstützung. Ist sie nicht aktiv, bieten die Konfigurationsformulare einen Button zum Aktivieren an, danach muss Symcon neu gestartet werden.  

## 3. Software-Installation

Über den Module Store der Konsole die Library `OpCache` suchen und hinzufügen.  

![Module Store](imgs/install.png)  

## 4. Enthaltene Module

### [OpCache Information](OpCacheModule/README.md)

Zeigt den Zustand des OPcache als Statusvariablen und als eigene Kachel in der Kachel-Visualisierung an. Der OPcache kann zurückgesetzt werden.  

### [OpCache Info-Website (abgekündigt)](OpCacheInfoSite/README.md)

Stellt eine externe Statusseite (opcache-gui oder OPcache Status) über einen Webhook bereit.  

> [!IMPORTANT]
> Das Modul **OpCache Info-Website ist abgekündigt** und wird mit Version 2.20 entfernt. Ersatz ist die Kachel der Instanz [OpCache Information](OpCacheModule/README.md#kachel-visualisierung).

## 5. Anhang

### 1. GUID der Module

|        Modul         |  Typ   |                  GUID                  |
| :------------------: | :----: | :------------------------------------: |
| OpCache Info-Website |  Kern  | {08F40577-65FA-4F52-8C04-1F4AFCBB1723} |
| OpCache Information  | Gerät  | {CA613F46-25AE-4670-9DE3-5F671A0FE0CB} |

### 2. Changelog

**Version 2.12:**  

**Geändertes Verhalten**  
- OpCache Information: Die Kachel zeigt Zustände in festen Farben nach Bedeutung (Fehler, Warnung, Hinweis), verschwendeter Speicher und fast volle Bereiche erscheinen als Warnung in Gelb statt in der Fehlerfarbe.  
- OpCache Information: Liefert die Darstellung einer Statusvariable eine Farbe, übernimmt die Kachel diese.  

**Fehlerbehebungen**  
- OpCache Information: Das Modul legt in Symcon vor Version 9.1 keine Systemkonstanten mehr an, die andere Module bei der Erkennung der Symcon-Version stören konnten.  

**Version 2.11:**  

**Geändertes Verhalten**  
- OpCache Information: neuer Status 202 „Status vom Zend OPCache ist nicht verfügbar.“.  

**Fehlerbehebungen**  
- OpCache Information: Die Instanz ließ sich nicht anlegen, wenn der OPcache zwar geladen, sein Status aber nicht verfügbar war.  

**Version 2.10:**  

> [!IMPORTANT]
> - Das Modul **OpCache Info-Website ist abgekündigt** und wird mit Version 2.20 entfernt. Ersatz: Kachel der Instanz „OpCache Information“.
> - Die Variablenprofile `OpCache.MB` und `OpCache.Intensity` entfallen, die Statusvariablen nutzen Darstellungen. Neue Instanzen erhalten eindeutige Namen (z. B. „Speicher frei (Anteil)“), vorhandene Variablen behalten ihren Namen.

**Neue Funktionen und Aktionen**  
- OpCache Information: eigene Kachel für die Kachel-Visualisierung (1×1 bis maximiert); OPcache zurücksetzen per Button im Formular und mit `OPCACHE_ResetCache`.  

**Neue Statusvariablen**  
- OpCache Information: „Cache voll“, „Neustart ausstehend“, „Schlüssel belegt (Anteil)“, „Interned Strings belegt (Anteil)“, „Neustarts wegen Speichermangel“, „Neustarts wegen voller Hash-Tabelle“.  

**Geändertes Verhalten**  
- OpCache Information: Hinweis zum Intervall im Formular (0 = aus, kleinstes Intervall 5 Sekunden).  

**Behobene falsche Werte in Statusvariablen**  
- Speicher benutzt (MB und %), Speicher gesamt und Speicher verschwendet (%) waren bei manchen PHP-Versionen falsch bzw. wurden nicht aktualisiert.  

**Fehlerbehebungen**  
- Der Webhook der Info-Website war nach einem Neustart von Symcon nicht erreichbar.  
- Fehler der Ausgabemodule der Info-Website erscheinen als lesbare Meldung.  

**Version 2.02:**  
- Version für Symcon 7.0  

**Version 2.0:**  
- Release für Symcon 5.1 und den Module Store  

**Version 1.0:**  
- Erstes Release  

### 3. Spenden

Die Library ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)  

## 6. Lizenz

[Custom NC-SA](LICENSE)  
