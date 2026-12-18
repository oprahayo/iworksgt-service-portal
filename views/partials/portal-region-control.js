// Shared by registration, admin account forms and both profile views.
// Use existing state_region POST field for exactly one active control.
function iwBindRegion(country, region, map) {
  if (!country || !region || region.dataset.iwRegionBound) return;
  region.dataset.iwRegionBound = '1';
  const field = region.name;
  const required = region.required;
  const manualValue = '__iw_manual_region__';
  const prior = region.dataset.selected || region.dataset.previous || region.value || '';
  const manual = document.createElement('input');
  manual.type = 'text';
  manual.className = 'form-control';
  manual.id = region.id + 'Manual';
  manual.maxLength = 90;
  manual.autocomplete = 'address-level1';
  manual.placeholder = 'Enter state or region';
  manual.setAttribute('aria-label', 'Enter state or region');
  manual.style.marginTop = '6px';
  region.insertAdjacentElement('afterend', manual);
  function toggleManual() {
    const active = !region.disabled && region.value === manualValue;
    manual.hidden = !active;
    manual.style.display = active ? '' : 'none';
    manual.disabled = !active;
    manual.required = active && required;
    if (active) {
      region.removeAttribute('name');
      manual.name = field;
    } else {
      region.name = field;
      manual.removeAttribute('name');
      manual.value = '';
    }
    manual.setCustomValidity(active && required && !manual.value.trim() ? 'Enter your state or region.' : '');
  }
  manual.addEventListener('input', toggleManual);
  region.addEventListener('change', toggleManual);
  let countryKey;
  function refresh(initial) {
    const option = country.options[country.selectedIndex];
    const code = option ? (option.dataset.iso || '').toUpperCase() : '';
    const key = country.value;
    if (!initial && key === countryKey) return;
    countryKey = key;
    const saved = initial ? prior : '';
    const choices = Array.isArray(map[code]) ? map[code] : [];
    region.replaceChildren(new Option('Select state/region', ''));
    region.disabled = !key;
    region.required = required && Boolean(key);
    if (key) {
      choices.forEach(name => region.add(new Option(name, name)));
      if (!choices.length) region.add(new Option('Not applicable', 'Not applicable'));
      region.add(new Option('Enter another state/region', manualValue));
      if (saved && [...region.options].some(o => o.value === saved && saved !== manualValue)) {
        region.value = saved;
      } else if (saved) {
        region.value = manualValue;
      } else {
        region.value = '';
      }
    }
    manual.value = saved && region.value === manualValue ? saved : '';
    toggleManual();
  }
  country.addEventListener('change', () => refresh(false));
  refresh(true);
}
