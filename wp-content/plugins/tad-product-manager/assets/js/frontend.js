(function () {
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.tad-pm-thumb');
    if (!btn) return;
    var gallery = btn.closest('.tad-pm-gallery');
    if (!gallery) return;

    var mainImg = gallery.querySelector('.tad-pm-main-img');
    var caption = gallery.querySelector('.tad-pm-caption');
    if (mainImg && btn.dataset.src) {
      mainImg.src = btn.dataset.src;
    }
    if (caption) {
      caption.textContent = btn.dataset.label || '';
    }

    gallery.querySelectorAll('.tad-pm-thumb').forEach(function (item) {
      item.classList.remove('is-active');
    });
    btn.classList.add('is-active');
  });
})();
