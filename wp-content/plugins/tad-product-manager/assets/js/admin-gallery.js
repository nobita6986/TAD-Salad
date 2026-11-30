jQuery(function ($) {
  const list = $('#tad-gallery-list');
  const addBtn = $('#tad-add-gallery-btn');
  if (!list.length || !addBtn.length || typeof wp === 'undefined' || !wp.media) return;

  function markFormDirty() {
    list.closest('form').trigger('change');
  }

  addBtn.on('click', function (e) {
    e.preventDefault();
    const frame = wp.media({
      title: 'Chọn ảnh sản phẩm (tối đa 6 ảnh)',
      button: { text: 'Thêm vào bộ ảnh' },
      multiple: true,
      library: { type: 'image' },
    });

    frame.on('select', function () {
      const selection = frame.state().get('selection');
      let added = false;
      selection.each(function (attachment) {
        if (list.children('.tad-gallery-item').length >= 6) return;
        const data = attachment.toJSON();
        const url = (data.sizes && data.sizes.medium) ? data.sizes.medium.url : data.url;
        const idx = list.children('.tad-gallery-item').length + 1;
        const label = data.title || ('Góc nhìn ' + idx);
        const card = $(
          '<div class="tad-gallery-item">' +
            '<button type="button" class="tad-gallery-remove" title="Xóa ảnh">×</button>' +
            '<img src="" alt="">' +
            '<input type="hidden" name="tad_gallery_id[]" value="">' +
            '<input type="hidden" name="tad_gallery_url[]" value="">' +
            '<input type="text" name="tad_gallery_label[]" value="" placeholder="Nhãn góc nhìn" style="width:100%">' +
          '</div>'
        );
        card.find('img').attr('src', url);
        card.find('input[name="tad_gallery_id[]"]').val(data.id);
        card.find('input[name="tad_gallery_url[]"]').val(data.url);
        card.find('input[name="tad_gallery_label[]"]').val(label);
        list.append(card);
        added = true;
      });
      if (added) {
        markFormDirty();
      }
    });

    frame.open();
  });

  list.on('click', '.tad-gallery-remove', function () {
    $(this).closest('.tad-gallery-item').remove();
    markFormDirty();
  });
});
