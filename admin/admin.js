/* Panel de administración */
(function () {
  // Confirmación antes de borrar
  document.querySelectorAll("form[data-confirm]").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      if (!window.confirm(form.dataset.confirm)) e.preventDefault();
    });
  });

  // Chips de tags: añaden o quitan el tag del campo de texto separado por comas
  document.querySelectorAll("[data-tags-for]").forEach(function (list) {
    var input = document.getElementById(list.dataset.tagsFor);
    if (!input) return;
    var norm = function (s) { return s.trim().toLowerCase(); };
    var current = function () {
      return input.value.split(",").map(function (s) { return s.trim(); }).filter(Boolean);
    };
    var sync = function () {
      var set = current().map(norm);
      list.querySelectorAll("[data-tag]").forEach(function (btn) {
        btn.setAttribute("aria-pressed", String(set.indexOf(norm(btn.dataset.tag)) !== -1));
      });
    };
    list.addEventListener("click", function (e) {
      var btn = e.target.closest("[data-tag]");
      if (!btn) return;
      var tags = current();
      var tag = btn.dataset.tag;
      var i = tags.map(norm).indexOf(norm(tag));
      if (i === -1) tags.push(tag); else tags.splice(i, 1);
      input.value = tags.join(", ");
      sync();
    });
    input.addEventListener("input", sync);
    sync();
  });
})();
