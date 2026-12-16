<?php

/*
|--------------------------------------------------------------------------
| Intégrations externes (interrupteurs de plateforme)
|--------------------------------------------------------------------------
|
| Vulkain est vendu comme application autonome. Les liens avec d'autres
| logiciels restent dans le code mais sont ÉTEINTS par défaut : routes en 404,
| écrans et menus masqués, aucune notification sortante.
|
| - itineris     : API v1 en lecture pour Itineris (docs/LIEN-ITINERIS.md).
| - intra_chatel : prises/fins de service, référentiels et notifications
|                  sortantes signées (docs/LIEN-INTRA-CHATEL.md).
| - telematics   : réception des positions Traccar, carte « Suivi flotte »,
|                  onglet Télématique (docs/TELEMATIQUE-TRACCAR.md).
|
| Après modification du .env en production : php artisan config:clear
| (ou config:cache) pour que le changement soit pris en compte.
*/

return [
    'itineris' => (bool) env('VULKAIN_ITINERIS', false),
    'intra_chatel' => (bool) env('VULKAIN_INTRA_CHATEL', false),
    'telematics' => (bool) env('VULKAIN_TELEMATICS', false),
];
