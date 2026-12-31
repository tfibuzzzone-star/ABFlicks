This theme uses native WordPress pages, posts, templates, and header/footer template parts.
Import the bundled starter content explicitly using WP-CLI:
wp eval-file wp-content/themes/179a477a-813d-4255-8c88-1838549fff48/import-content.php
The importer creates content once per theme and never overwrites existing imported content on repeat. It sets Reading options and configures permalinks only when none exist. Activate this theme before importing. Theme activation alone never imports content.
Activating the companion content plugin runs the same importer.
Native post sharing, contact forms, maps, contact details and business hours require Jetpack 16.1.3. Post sharing, maps, contact details and business hours need the blocks module active. Maps use a public Mapbox token. Store themes require WooCommerce 11.1.0; configure payment, shipping and tax settings before trading.
