// Conversion -> Preview (2026-12-18): the MONITORING sheet drawn by the server; fit, zoom and drag in modules/sheet-zoom.js.
import { sheetZoom } from './modules/sheet-zoom.js?v=2'; // bump ?v= when the module changes

const sheet = document.querySelector('#sheet_scale .xl-sheet');
document.querySelector('#preview_shift')?.addEventListener('change', (e) => e.currentTarget.submit());
if (sheet) sheetZoom(document.querySelector('#sheet_view'), document.querySelector('#sheet_scale'), document.querySelector('#zoom_value'), 2).use(sheet); // a small sheet: fills the panel, zooms to 200%
