$(function () {
  // Client-side validation
  $('form.validate').on('submit', function (ev) {
    let first = null;
    $(this).find('.err').remove();
    $(this).find('input,select').each(function () {
      const v = $.trim(this.value), $f = $(this);
      let m = '';
      if (this.required && !v) m = 'Required';
      else if (v && this.type === 'email' && !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v)) m = 'Invalid email';
      else if (v && this.type === 'tel' && !/^\+?\d{10,14}$/.test(v)) m = 'Enter 10-14 digits';
      else if ($f.data('strong') && !/^(?=.*[A-Za-z])(?=.*\d).{8,}$/.test(v)) m = '8+ characters with a letter and number';
      else if (this.type === 'file' && this.files[0] && this.files[0].size > 2097152) m = 'Max 2 MB';
      if (m) { $f.after($('<small class="err">').text(m)); first = first || this; }
    });
    if (first) { ev.preventDefault(); first.focus(); }
  });
  $('.confirm').on('click', () => window.confirm('Delete this Bio-data?'));

  // Live preview + strength meter
  const $form = $('#bio'); let timer, photoData = '';
  function refresh() {
    clearTimeout(timer);
    timer = setTimeout(function () {
      const data = $form.serialize();
      $.post('preview.php', data, function (html) {
        $('#preview').html(html);
        if (photoData) {
          if (!$('#preview .photo').length) $('#preview header').append('<img class="photo">');
          $('#preview .photo').attr('src', photoData);
        }
      });
      const names = ['full_name','dob','gender','phone','email','address','objective','skills','achievements','hobbies','education[0][degree]','projects[0][name]'];
      let n = names.filter(k => $.trim($form.find('[name="' + k + '"]').val())).length;
      if ($('#thumb').is(':visible')) n++;
      const pct = Math.round(n * 100 / (names.length + 1));
      $('#pct').text(pct); $('#bar').css('width', pct + '%');
    }, 300);
  }
  if ($form.length) { $form.on('input change', refresh); refresh(); }
  $('#photo').on('change', function () {
    const f = this.files[0]; if (!f) return;
    const r = new FileReader();
    r.onload = () => { photoData = r.result; $('#thumb').attr('src', photoData).prop('hidden', false); refresh(); };
    r.readAsDataURL(f);
  });

  // Add / remove education and projects
  $('.add').on('click', function () {
    const $box = $(this).parent(), $new = $box.find('.item').first().clone();
    const i = Date.now();
    $new.find('input').val('').attr('name', (x, n) => n.replace(/\[\d+\]/, '[' + i + ']'));
    $(this).before($new);
  });
  $(document).on('click', '.remove', function () {
    const $item = $(this).parent();
    if ($item.siblings('.item').length) $item.remove(); else $item.find('input').val('');
    refresh();
  });
  $('#cgpa').on('input', function () {
    const c = parseFloat(this.value);
    $('#percent').text(c >= 0.75 && c <= 10 ? ((c - 0.75) * 10).toFixed(2) + '%' : '');
  });

  $('#pdf').on('click', function () {
    if (!window.html2pdf) return alert('PDF library did not load. Check your internet connection.');
    const el = document.querySelector('.sheet');
    html2pdf().set({
      margin: 0, filename: $(this).data('name') + ' - Biodata.pdf',
      image: { type: 'jpeg', quality: 0.98 },
      html2canvas: { scale: 2, windowWidth: 1000, backgroundColor: el.style.backgroundColor },
      jsPDF: { format: 'a4' }, pagebreak: { mode: ['css', 'legacy'], avoid: ['tr', 'section p', 'h3'] }
    }).from(el).save();
  });
});
