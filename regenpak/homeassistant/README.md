# Regenpak-lampen in Home Assistant

Twee WiZ-lampen die laten zien of je een regenpak aan moet:
08:30 aan, rood bij JA, blauw bij NEE, 18:00 uit. Elke 5 minuten bijgewerkt.

1. **WiZ-lampen toevoegen:** Instellingen > Apparaten en diensten > Integratie toevoegen > WiZ.
   Noteer de entiteitnamen van de lampen (bijv. `light.wiz_rgbw_tunable_abc123`).
2. **Sensor:** plak `sensor.yaml` in `configuration.yaml` (staat er al een `rest:`-blok, voeg het item daaraan toe) en herstart.
   Controleer bij Ontwikkelhulpmiddelen > Statussen dat `sensor.regenpak` JA of NEE is.
3. **Automatisering:** Instellingen > Automatiseringen > Nieuwe automatisering > drie puntjes > Bewerken in YAML.
   Plak `automation.yaml` en vervang `light.wiz_lamp_1` en `light.wiz_lamp_2` door je eigen lampen.

De sensor gebruikt de locatie van je Home Assistant-thuiszone en dezelfde regel als de app:
regen boven 0,5 mm/u die langer dan 5 minuten duurt, het komende half uur.
