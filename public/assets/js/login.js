const form = document.querySelector('#login-form');
const input = form.querySelector('#employee_id');
const button = form.querySelector('button[type="submit"]');
const alertBox = document.querySelector('#alert');
const buttonHtml = button.innerHTML;

function showAlert(type, label, message) {
  alertBox.dataset.type = type;
  alertBox.querySelector('[data-alert-label]').textContent = label;
  alertBox.querySelector('[data-alert-message]').textContent = message;
  alertBox.hidden = false;
}

// The button stays disabled while the field is empty; a scanner types characters, so it enables right away.
const syncButton = () => { button.disabled = input.value.trim() === ''; };
input.addEventListener('input', syncButton);
syncButton();

// A barcode scanner types the ID and then presses Enter, so it goes through here too.
form.addEventListener('submit', (event) => {
  input.value = input.value.trim();
  if (input.value === '') {
    event.preventDefault();
    showAlert('error', 'Error', 'Enter or scan your Employee ID.');
    input.focus();
    return;
  }

  // Disabled while the form posts so a double scan cannot submit twice.
  button.disabled = true;
  button.textContent = 'Checking…';
});

// Coming back with the browser's Back button restores the page as it was; reset the button.
window.addEventListener('pageshow', () => {
  button.innerHTML = buttonHtml;
  syncButton();
  input.focus();
});
