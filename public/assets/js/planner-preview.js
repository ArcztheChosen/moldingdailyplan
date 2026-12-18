// Sheet preview of the Plan (option A, the user 2026-11-25): the Excel drawn as HTML by the server (PlanExcel::html).
// Fit, zoom and pan are in modules/sheet-zoom.js (shared with the Notes preview).
import { sheetZoom } from './modules/sheet-zoom.js?v=2'; // bump ?v= when the module changes

const view = document.querySelector('#sheet_view');
const box = document.querySelector('#sheet_scale');
const sheet = box?.querySelector('.xl-sheet');

// A new date or shift shows that sheet at once (no Show button needed).
document.querySelector('#preview_shift')?.addEventListener('change', (e) => e.currentTarget.submit());

if (sheet) sheetZoom(view, box, document.querySelector('#zoom_value')).use(sheet);
