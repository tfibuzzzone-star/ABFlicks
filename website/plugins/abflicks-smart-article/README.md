# ABFlicks Smart Article

Adds the "smart circles" (change this story, step inside the picture, listen) to one kind of article: those whose text contains a block with the class `abw`. In December 2026 that is one story, "Balakrishna: Dada opens in theatres today".

| File | What it is | Where it came from |
|---|---|---|
| `abflicks-smart-article.php` | Loads the script and style on those articles | **Written again** from what the live page shows. The live file could not be read, so it may differ |
| `smart.js`, `smart.css` | The feature itself | Downloaded from the live site, 31 December 2026 |
| `s/` | Pictures and depth pictures | Downloaded from the live site |
| `eyes/` | Google MediaPipe face finder (Apache 2.0), used only if the reader allows the camera | Downloaded from the live site |

Do not install this over the live plugin: the live one is the original. To save the original here, open wp-admin > Plugins > Plugin File Editor > ABFlicks Smart Article, and copy its PHP into the first file.

On a test copy at `localhost`, the text features work but "Step inside the picture" finds no pictures: the live script looks for them in a different folder there. On a normal web address it uses the right folder.
