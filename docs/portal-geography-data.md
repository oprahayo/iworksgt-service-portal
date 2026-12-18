# Portal address catalogue

The bundled `app/portal-geography.json` is an offline, editable address-choice catalogue derived from the installed iso-codes ISO 3166-1 and ISO 3166-2 JSON data (snapshot files dated 2025-04-11), https://salsa.debian.org/iso-codes-team/iso-codes. This derived data is distributed under LGPL-2.1-or-later; see portal-geography-LGPL-2.1.txt.

Copyright (iso-codes): 2001–2008 Alastair McKinstry; 2004–2016 Christian Perrier; 2005–2025 Dr. Tobias Quathamer.

Modifications: extract country names and subdivision names without parent identifiers, preserve previously deployed country and region strings, use familiar English names for selected countries, add Canadian territories and Indian union territories, use Irish counties, remove alternate-spelling annotations, sort/deduplicate. Countries and territories without first-level entries have an empty region list, with an explicit manual/Not applicable UI choice. This catalogue is for address entry, not proof of residence, recognition of sovereignty, or tax/regulatory validation. No remote API, API key or database migration is required. Existing records retain their saved region text.

Update the data periodically from iso-codes, preserving previously deployed labels or allowing legacy values to be retained. The source JSON is the editable catalogue used directly by the PHP application.
