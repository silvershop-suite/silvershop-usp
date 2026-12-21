/* The payment icons in the CMS: a tick adds an icon at the end of the order, dragging or the arrows move it. The hidden input
   holds the keys in that order. Listens on the document, as the CMS loads its forms later. */
(() => {
  if (window.silvershopUspBadges) {
    return;
  }
  window.silvershopUspBadges = true;

  const fieldOf = (element) => element.closest('[data-usp-badges]');
  let dragged = null;

  const save = (field) => {
    const items = [...field.querySelectorAll('[data-usp-chosen] > li')];
    const input = field.querySelector('[data-usp-value]');
    input.value = items.map((item) => item.dataset.key).join(',');
    field.querySelector('[data-usp-empty]').hidden = items.length > 0;
    // So the CMS knows there is something to save.
    input.dispatchEvent(new Event('change', { bubbles: true }));
  };

  const say = (field, item) => {
    const items = [...item.parentElement.children];
    const label = item.querySelector('img').alt;
    field.querySelector('[data-usp-status]').textContent = `${label}: ${items.indexOf(item) + 1} / ${items.length}`;
  };

  const add = (field, tick) => {
    const item = field.querySelector('[data-usp-item]').content.querySelector('li').cloneNode(true);
    const image = item.querySelector('img');
    item.dataset.key = tick.value;
    image.src = tick.parentElement.querySelector('img').src;
    image.alt = tick.dataset.label;
    image.title = tick.dataset.label;
    field.querySelector('[data-usp-chosen]').append(item);
    say(field, item);
  };

  document.addEventListener('change', (event) => {
    if (!event.target.matches?.('[data-usp-tick]')) {
      return;
    }
    const field = fieldOf(event.target);
    if (event.target.checked) {
      add(field, event.target);
    } else {
      field.querySelector(`[data-usp-chosen] > li[data-key="${CSS.escape(event.target.value)}"]`)?.remove();
    }
    save(field);
  });

  document.addEventListener('click', (event) => {
    const button = event.target.closest?.('[data-usp-move]');
    if (!button) {
      return;
    }
    const item = button.closest('li');
    const other = button.dataset.uspMove === '1' ? item.nextElementSibling : item.previousElementSibling;
    if (!other) {
      return;
    }
    if (button.dataset.uspMove === '1') {
      other.after(item);
    } else {
      other.before(item);
    }
    button.focus();
    say(fieldOf(item), item);
    save(fieldOf(item));
  });

  document.addEventListener('dragstart', (event) => {
    const item = event.target.closest?.('[data-usp-chosen] > li');
    if (item) {
      dragged = item;
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setData('text/plain', item.dataset.key);
      item.classList.add('usp-badges-field__item--dragged');
    }
  });

  document.addEventListener('dragover', (event) => {
    const list = dragged && event.target.closest?.('[data-usp-chosen]');
    if (!list || list !== dragged.parentElement) {
      return;
    }
    event.preventDefault();
    const over = event.target.closest('li');
    if (over && over !== dragged) {
      const box = over.getBoundingClientRect();
      if (event.clientX > box.left + box.width / 2) {
        over.after(dragged);
      } else {
        over.before(dragged);
      }
    }
  });

  document.addEventListener('drop', (event) => {
    if (dragged && event.target.closest?.('[data-usp-chosen]')) {
      event.preventDefault();
    }
  });

  document.addEventListener('dragend', () => {
    if (dragged) {
      dragged.classList.remove('usp-badges-field__item--dragged');
      say(fieldOf(dragged), dragged);
      save(fieldOf(dragged));
      dragged = null;
    }
  });
})();
