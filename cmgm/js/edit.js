function showDisplayValue(e) {
  const options = e.target.options;
  const option = e.target.selectedOptions[0];

  // reset options
  for (let i = 0; i < options.length; ++i) {
    options[i].innerText = options[i].value;
  }

  // change the selected option's text to its `data-display` attribute value
  option.innerText = option.getAttribute('data-display');
}

document.getElementById('pcismatch').addEventListener('change', showDisplayValue, false);
document.getElementById('idpatternmatch').addEventListener('change', showDisplayValue, false);
document.getElementById('sectorsmatch').addEventListener('change', showDisplayValue, false);
document.getElementById('primaryalreadylocated').addEventListener('change', showDisplayValue, false);

// Swap Street View date placeholders on click / focusout
(() => {
  const firstSvDate = document.querySelector('input[name="sv_a_date"]');
  const originalPlaceholder = firstSvDate ? firstSvDate.getAttribute('placeholder') : '';

  document.querySelectorAll('input[name^="sv_"][name$="_date"]').forEach((input) => {
    if (!/^sv_[a-f]_date$/.test(input.name)) return;

    input.addEventListener('click', () => {
      input.setAttribute('placeholder', 'MM/YY');
    });

    input.addEventListener('focusout', () => {
      input.setAttribute('placeholder', originalPlaceholder ?? '');
    });
  });
})();

// Don't allow double submission of form
if (new URLSearchParams(window.location.search).get('new') != null) {
  document.querySelector('form').addEventListener('submit', () => {
    document.querySelector('body > form > input').onclick = (e) => {
      e.preventDefault();
      return false;
    };
  });
}

document.querySelector('#carrier').addEventListener('change', () => {
  sessionStorage.setItem('carrier', document.querySelector('#carrier').value);
});

// Restrict input type numbers to numbers.
document.querySelectorAll('input[type="number"]').forEach((input) => {
  const maxLen = parseInt(input.getAttribute('maxlength'), 10) || 9;

  // Block e, E, +, -, and .
  input.addEventListener('keydown', function (e) {
    if (['e', 'E', '+', '-', '.'].includes(e.key)) {
      e.preventDefault();
    }
  });

  // Enforce max length and strip anything non-numeric on paste
  input.addEventListener('paste', function (e) {
    e.preventDefault();
    const text = (e.clipboardData || window.clipboardData).getData('text');
    this.value = text.replace(/[^0-9]/g, '').slice(0, maxLen);
  });

  // Keep typing within maxlength (since HTML maxlength is ignored on type="number")
  input.addEventListener('input', function () {
    if (this.value.length > maxLen) {
      this.value = this.value.slice(0, maxLen);
    }
  });
});