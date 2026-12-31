<?php defined('ABSPATH') || exit; ?>
<div class="tbz-scanner" data-assets="<?php echo $base; ?>">
  <header class="tbzs-header">
    <div><h2>TBZ Scanner</h2><p>Scan, clean up, sign, and export documents on your device.</p></div>
    <div class="tbzs-actions">
      <button type="button" data-action="camera">Use camera</button>
      <button type="button" data-action="upload" class="tbzs-primary">Add photos</button>
      <input data-input="photos" type="file" accept="image/*" multiple hidden>
    </div>
  </header>
  <div class="tbzs-workspace">
    <aside class="tbzs-pages" aria-label="Document pages">
      <h3>Pages</h3>
      <ol data-role="pages"></ol>
      <div class="tbzs-actions" data-role="page-actions" hidden>
        <button type="button" data-action="earlier" aria-label="Move page earlier">↑</button>
        <button type="button" data-action="later" aria-label="Move page later">↓</button>
        <button type="button" data-action="delete">Remove</button>
      </div>
    </aside>
    <div class="tbzs-stage">
      <div class="tbzs-empty" data-role="empty"><strong>Start with a document photo</strong><span>Add photos or use your camera.</span></div>
      <div class="tbzs-preview" data-role="preview" hidden>
        <canvas data-role="document" aria-label="Scanned page"></canvas>
        <div data-role="overlay"></div>
      </div>
      <p data-role="guide" class="tbzs-guide" hidden></p>
    </div>
    <aside class="tbzs-controls">
      <h3>Edit page</h3>
      <fieldset data-role="editing" disabled>
        <div class="tbzs-grid">
          <button type="button" data-action="corners">Crop &amp; straighten</button>
          <button type="button" data-action="rotate">Rotate 90°</button>
          <label>Scan filter<select data-role="filter"><option value="original">Original</option><option value="clean">Clean color</option><option value="gray">Grayscale</option><option value="mono">Black and white</option></select></label>
          <label>Brightness <input data-role="brightness" type="range" min="-35" max="35" value="0"></label>
        </div>
        <div class="tbzs-grid">
          <button type="button" data-action="detect">Detect unwanted marks</button>
          <button type="button" data-action="area">Select area to remove</button>
          <button type="button" data-action="signature">Add signature</button>
          <button type="button" data-action="undo">Undo</button>
        </div>
      </fieldset>
      <section data-role="review" hidden aria-label="Suggested removals">
        <h3>Review suggestions</h3>
        <ul data-role="suggestions"></ul>
        <button type="button" data-action="discard">Close review</button>
      </section>
    </aside>
  </div>
  <footer class="tbzs-footer">
    <p data-role="status" role="status" aria-live="polite"></p>
    <div class="tbzs-actions">
      <label>File name <input data-role="name" type="text" value="TBZ scan" maxlength="100"></label>
      <label>Export as
        <select data-role="format">
          <option value="pdf">PDF</option><option value="searchable">Searchable PDF</option>
          <option value="docx-edit">Word · editable text</option><option value="docx-images">Word · page images</option><option value="docx-both">Word · text and page images</option>
        </select>
      </label>
      <button type="button" data-action="export" class="tbzs-primary" disabled>Download</button>
    </div>
  </footer>
  <dialog data-role="camera-dialog">
    <h3>Capture document</h3><video data-role="camera-video" autoplay playsinline muted></video>
    <div class="tbzs-actions"><button type="button" data-action="capture" class="tbzs-primary">Capture page</button><button type="button" data-action="close-camera">Done</button></div>
  </dialog>
  <dialog data-role="signature-dialog">
    <h3>Add signature</h3>
    <label>Signature type<select data-role="signature-type"><option value="draw">Draw</option><option value="type">Type</option><option value="upload">Upload image</option></select></label>
    <canvas data-role="signature-pad" width="640" height="220" aria-label="Draw signature"></canvas>
    <input data-role="signature-text" type="text" placeholder="Type your name" aria-label="Signature text" maxlength="80" hidden>
    <input data-role="signature-file" type="file" accept="image/*" aria-label="Upload signature image" hidden>
    <p data-role="signature-status" role="status"></p>
    <div class="tbzs-actions"><button type="button" data-action="clear-signature">Clear</button><button type="button" data-action="place-signature" class="tbzs-primary">Place signature</button><button type="button" data-action="close-signature">Cancel</button></div>
  </dialog>
</div>
