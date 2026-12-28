<script>
document.addEventListener('DOMContentLoaded', () => {
  <?php if (isMobile()) { ?>
  function setupProgressiveFields(selectors) {
    const fields = selectors.map((selector) => document.querySelector(selector)).filter(Boolean);
    if (!fields.length) return;

    function updateVisibility() {
      let highestPopulatedIndex = -1;

      fields.forEach((field, index) => {
        if (field.value.trim() !== '') highestPopulatedIndex = index;
      });

      const highestVisibleIndex = Math.min(fields.length - 1, highestPopulatedIndex + 1);
      fields.forEach((field, index) => {
        field.style.display = index <= highestVisibleIndex ? '' : 'none';
      });
    }

    fields.forEach((field) => {
      field.addEventListener('input', updateVisibility);
      field.addEventListener('change', updateVisibility);
    });
    updateVisibility();
  }

  setupProgressiveFields(['#ev_a', '#ev_b', '#ev_c']);
  setupProgressiveFields(['#aerial_a', '#aerial_b', '#aerial_c']);
  setupProgressiveFields(['#ph_a', '#ph_b', '#ph_c', '#ph_d', '#ph_e', '#ph_f']);
  setupProgressiveFields(['#ex_a', '#ex_b', '#ex_c', '#ex_d', '#ex_e', '#ex_f']);
  <?php } ?>

  // Street View: required date toggles (always) + progressive show/hide (mobile)
  const isMobile = <?php echo isMobile() ? 'true' : 'false'; ?>;
  const svLetters = ['a', 'b', 'c', 'd', 'e', 'f'];

  svLetters.forEach((letter, i) => {
    const svInput = document.getElementById(`sv_${letter}`);
    if (!svInput) return;

    const dateInput = document.getElementsByName(`sv_${letter}_date`)[0];
    const nextGroup = (isMobile && i < svLetters.length - 1)
      ? document.querySelectorAll(`.sv_${svLetters[i + 1]}`)
      : [];

    const syncSv = () => {
      const hasValue = svInput.value.length > 0;
      if (dateInput) dateInput.toggleAttribute('required', hasValue);
      nextGroup.forEach((el) => {
        el.style.display = hasValue ? '' : 'none';
      });
    };

    svInput.addEventListener('keyup', syncSv);
    syncSv();
  });

  // Carrier placeholders & Dish layout
  const carrierSelect = document.getElementById('carrier');
  if (carrierSelect) {
    const updateCarrier = () => {
      const carrier = carrierSelect.value;
      const placeholders = carrier === 'T-Mobile'
        ? { LTE_1: '2/66', LTE_2: '12/71', LTE_3: '41', NR_1: 'n71/n25', NR_2: 'n41', NR_3: 'n25' }
        : { LTE_1: 'LTE_1', LTE_2: 'LTE_2', LTE_3: 'LTE_3', NR_1: 'NR_1', NR_2: 'NR_2', NR_3: 'NR_3' };

      Object.entries(placeholders).forEach(([id, text]) => {
        const el = document.getElementById(id);
        if (el) el.setAttribute('placeholder', text);
      });

      if (carrier === 'Dish') {
        ['LTE_1', 'LTE_2', 'LTE_3', 'LTE_4', 'LTE_5', 'LTE_6', 'LTE_7', 'LTE_8', 'LTE_9', 'region_lte']
          .forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.style.display = 'none';
          });
        ['NR_1', 'NR_2', 'NR_3'].forEach((id) => document.getElementById(id)?.classList.add('nr_cw_dish'));
        document.getElementById('region_nr')?.classList.add('nr_region_dish');
      }
    };

    carrierSelect.addEventListener('change', updateCarrier);
    updateCarrier();
  }
});
</script>