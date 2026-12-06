# CHECKALL Intelligence

Global Market & Risk Intelligence Platform – Domain **checkall.at**.

Neubau, inhaltlich unabhängig von der früheren checkall.at-Beratungsseite, von der Transportbörse und von 21n.at.

| | |
|---|---|
| Status | Planung abgeschlossen (Architektur + Mockups), Bau noch nicht begonnen |
| Erstes Radar | **FreshRadar** (Neubau des FrischeRadar, Obst & Gemüse, SCRM-Frühwarnsystem) |
| Weitere Radare | CommodityRadar, EnergyRadar, LogisticsRadar, MaterialRadar, GlobalRadar, SupplierRadar, MarketRadar – vorerst nur Kacheln „In Planung“ |
| Technik (Empfehlung) | Laravel + Filament, MariaDB, Blade-Portal, modularer Monolith |
| Hosting | World4You „Webhosting Complete 3“ (SSH, PHP, DB; **keine Cronjobs**) |
| Deploy/Jobs | GitHub Actions (Deploy, geplante Jobs per SSH → `artisan`) |

## Einstieg
1. `CLAUDE.md` – Projektregeln (zuerst lesen)
2. `docs/UEBERGABE.md` – Entscheidungen, Befunde, Design, nächste Schritte
3. `docs/OFFENE_ENTSCHEIDUNGEN.md` – was noch zu klären ist
4. `docs/fachpaket/` – FrischeRadar-Neustart-Paket (Fachwissen aus dem Altsystem)
5. `docs/mockups/` – Quelltexte der Entwurfs-Artboards (Portal, FreshRadar, Architektur, Technik, Betrieb)

Entwurf online: https://claude.ai/artifact/UWsTWLg7HQa2ByD34qvFxz
