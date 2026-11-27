[![SDK](https://img.shields.io/badge/Symcon-PHPModul-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Module Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOpCache%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.version&label=Modul%20Version&color=blue)](https://community.symcon.de/t/modul-opcache-zur-visualisierung-des-php-cache-in-ips/46642)
[![Symcon Version](https://img.shields.io/badge/dynamic/json?url=https%3A%2F%2Fraw.githubusercontent.com%2FNall-chan%2FOpCache%2Frefs%2Fheads%2Fmaster%2Flibrary.json&query=%24.compatibility.version&suffix=%3E&label=Symcon%20Version&color=green)](https://www.symcon.de/de/service/dokumentation/installation/migrationen/v80-v81-q3-2025/)  
[![License](https://img.shields.io/badge/License-Custom--NC--SA-green.svg)](#10-lizenz)
[![Check Style](https://github.com/Nall-chan/OpCache/workflows/Check%20Style/badge.svg)](https://github.com/Nall-chan/OpCache/actions)
[![Run Tests](https://github.com/Nall-chan/OpCache/workflows/Run%20Tests/badge.svg)](https://github.com/Nall-chan/OpCache/actions)  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](#2-spenden)
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](#2-spenden)

# OpCache Info-Website <!-- omit in toc -->

Stellt eine externe Statusseite des PHP OPcache von Symcon über einen Webhook bereit.  

> [!IMPORTANT]
> Dieses Modul **ist abgekündigt** und wird mit Version 2.20 entfernt. Bitte stattdessen die Kachel der Instanz [OpCache Information](../OpCacheModule/README.md#kachel-visualisierung) in der Kachel-Visualisierung verwenden.

## Inhaltsverzeichnis <!-- omit in toc -->

- [1. Funktionsumfang](#1-funktionsumfang)
- [2. Voraussetzungen](#2-voraussetzungen)
- [3. Software-Installation](#3-software-installation)
- [4. Einrichten der Instanzen in Symcon](#4-einrichten-der-instanzen-in-symcon)
- [5. Statusvariablen](#5-statusvariablen)
- [6. Visualisierung](#6-visualisierung)
  - [Webhook](#webhook)
  - [Kachel Visualisierung](#kachel-visualisierung)
  - [WebFront Visualisierung](#webfront-visualisierung)
- [7. PHP-Befehlsreferenz](#7-php-befehlsreferenz)
- [8. Aktionen](#8-aktionen)
- [9. Anhang](#9-anhang)
  - [1. Changelog](#1-changelog)
  - [2. Spenden](#2-spenden)
  - [3. Externe Bibliotheken](#3-externe-bibliotheken)
- [10. Lizenz](#10-lizenz)

## 1. Funktionsumfang

- Bereitstellung einer externen Statusseite des OPcache über den Webhook `/hook/Opcache<InstanzID>`.  
- Wählbares Ausgabemodul: [opcache-gui](https://github.com/amnuts/opcache-gui) oder [OPcache Status](https://github.com/rlerdorf/opcache-status).  

> [!NOTE]
> Einige PHP-Versionen (u. a. PHP 8.5 in Symcon 9.1) melden für `opcache.memory_consumption` den Wert `0`. Die externen Ausgabemodule übernehmen die daraus von PHP falsch berechneten Werte: OPcache Status zeigt falsche Speicherwerte an, opcache-gui bricht mit einer Fehlermeldung ab. Die Instanz [OpCache Information](../OpCacheModule/README.md) berechnet diese Werte selbst und zeigt sie korrekt an.

## 2. Voraussetzungen

- Symcon ab Version 8.1  
- In Symcon aktivierte OPcache-Unterstützung. Ist sie nicht aktiv, zeigt das Konfigurationsformular einen Hinweis und den Button „OPcache aktivieren“, danach muss Symcon neu gestartet werden.  

## 3. Software-Installation

Dieses Modul ist Bestandteil der Library [OpCache](../README.md#3-software-installation).  

## 4. Einrichten der Instanzen in Symcon

Das Modul ist im Dialog „Instanz hinzufügen“ über den Schnellfilter „OpCache“ zu finden.  

![Instanz hinzufügen](../imgs/create.png)  

Im Konfigurationsformular wird das Ausgabemodul gewählt. Der Button „Webhook öffnen“ öffnet die Statusseite im Browser.  

![Konfiguration](imgs/config.png)  

|    Eigenschaft     |     Name      |  Typ   |        Standardwert        |                                       Beschreibung                                       |
| :----------------: | :-----------: | :----: | :------------------------: | :--------------------------------------------------------------------------------------: |
| Darstellungs-Modul | SubmodulePath | string | opcache-status/opcache.php | Ausgabemodul: `opcache-gui/index.php` = opcache-gui, `opcache-status/opcache.php` = OPcache Status |

Beispiel: opcache-gui verwenden.  

```php
IPS_SetProperty(12345, 'SubmodulePath', 'opcache-gui/index.php');
IPS_ApplyChanges(12345);
```

## 5. Statusvariablen

Das Modul legt keine Statusvariablen an.  

## 6. Visualisierung

### Webhook

Die Statusseite ist unter `http://<IP>:<Port>/hook/Opcache<InstanzID>` erreichbar, z. B. `http://127.0.0.1:3777/hook/Opcache12345`. Der Webhook wird beim Start von Symcon automatisch registriert.  

Das Bild zeigt das Ausgabemodul OPcache Status unter PHP 8.5 mit den von PHP falsch berechneten Werten (`used_memory` negativ, `current_wasted_percentage` `nan%`), siehe Hinweis unter [1. Funktionsumfang](#1-funktionsumfang).  

![Webhook mit OPcache Status](imgs/webhook.png)  

Der Webhook ist wie alle Webhooks von Symcon ohne Anmeldung erreichbar, sofern in Symcon kein Schutz für Webhooks eingerichtet ist.  

### Kachel Visualisierung

Das Modul hat keine eigene Kachel. Ersatz ist die Kachel der Instanz [OpCache Information](../OpCacheModule/README.md#kachel-visualisierung).  

### WebFront Visualisierung

Im WebFront kann die Statusseite z. B. als „Externe Seite“ mit der Adresse des Webhooks eingebunden werden.  

## 7. PHP-Befehlsreferenz

Das Modul hat keine PHP-Befehle.  

## 8. Aktionen

**Grundsätzlich können alle bedienbaren Statusvariablen als Ziel einer [`Aktion`](https://www.symcon.de/service/dokumentation/konzepte/automationen/ablaufplaene/aktionen/) mit `Auf Wert schalten` angesteuert werden, so dass hier keine speziellen Aktionen benutzt werden müssen.**  

Das Modul hat keine Statusvariablen und keine eigenen Aktionen.  

## 9. Anhang

### 1. Changelog

[Changelog der Library](../README.md#2-changelog)  

### 2. Spenden

Die Library ist für die nicht kommerzielle Nutzung kostenlos, Schenkungen als Unterstützung für den Autor werden hier akzeptiert:  

PayPal:  
[![PayPal.Me](https://img.shields.io/badge/PayPal-Me-lightblue.svg)](https://paypal.me/Nall4chan)  

Wunschliste:  
[![Wunschliste](https://img.shields.io/badge/Wunschliste-Amazon-ff69fb.svg)](https://www.amazon.de/hz/wishlist/ls/YU4AI9AQT9F?ref_=wl_share)  

### 3. Externe Bibliotheken

Die Ausgabemodule sind als Git-Submodule eingebunden und unverändert:  

- [opcache-gui](https://github.com/amnuts/opcache-gui) von Andrew Collington, MIT-Lizenz  
- [OPcache Status](https://github.com/rlerdorf/opcache-status) von Rasmus Lerdorf, PHP License 3.0  

## 10. Lizenz

[Custom NC-SA](../LICENSE)  
