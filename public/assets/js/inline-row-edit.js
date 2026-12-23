(function() {
  'use strict';

  var activeRow = null;

  function setEditing(row, editing) {
    var form = row.querySelector('[data-row-update]');
    if (!form) {
      throw new Error('Inline edit row is missing its update form.');
    }

    form.reset();
    row.querySelectorAll('[data-view-mode]').forEach(function(element) {
      element.classList.toggle('d-none', editing);
    });
    row.querySelectorAll('[data-edit-mode]').forEach(function(element) {
      element.classList.toggle('d-none', !editing);
    });

    if (!editing && activeRow === row) {
      activeRow = null;
    }
  }

  document.addEventListener('click', function(event) {
    if (!(event.target instanceof Element)) {
      return;
    }

    var editButton = event.target.closest('[data-row-edit]');
    if (editButton) {
      var row = editButton.closest('[data-inline-edit-row]');
      if (!row) {
        return;
      }
      if (activeRow && activeRow !== row) {
        setEditing(activeRow, false);
      }
      setEditing(row, true);
      activeRow = row;
      row.querySelector('input[name="name"]').focus();
      return;
    }

    var cancelButton = event.target.closest('[data-row-cancel]');
    if (cancelButton) {
      var cancelRow = cancelButton.closest('[data-inline-edit-row]');
      if (cancelRow) {
        setEditing(cancelRow, false);
      }
    }
  });
})();
