/*
  Sends the quote forms to quote.php, which emails them.
  To change who receives quote requests, edit the address in quote.php.
*/

(function () {
  var PHONE = '(843) 642-8417';
  var TIME_LIMIT = 30000; // give up after 30 seconds and show the phone number
  var forms = document.querySelectorAll('form[data-quote-form]');

  Array.prototype.forEach.call(forms, function (form) {
    var button = form.querySelector('button[type="submit"]');
    var label = button.innerHTML;

    var status = document.createElement('p');
    status.setAttribute('role', 'status');
    status.style.cssText = 'margin-top:12px;font-weight:700;';
    form.appendChild(status);

    // Hidden trap field: people never see it, spam bots fill it in.
    var trap = document.createElement('input');
    trap.type = 'text';
    trap.name = '_honey';
    trap.tabIndex = -1;
    trap.autocomplete = 'off';
    trap.style.display = 'none';
    form.appendChild(trap);

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (button.disabled) return;

      var data = {
        page: location.pathname
      };
      new FormData(form).forEach(function (value, key) { data[key] = value; });

      button.disabled = true;
      button.textContent = 'Sending...';
      status.textContent = '';

      var stop = new AbortController();
      var timer = setTimeout(function () { stop.abort(); }, TIME_LIMIT);

      fetch('/quote.php', {
        method: 'POST',
        signal: stop.signal,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(data)
      }).then(function (res) {
        return res.json().then(function (body) {
          if (!res.ok || String(body.success) !== 'true') throw new Error(body.message || 'Not sent');
        });
      }).then(function () {
        form.reset();
        status.style.color = '#1b7a35';
        status.textContent = 'Thanks! We got your request and will be in touch within 1 business day.';
        if (typeof gtag === 'function') gtag('event', 'generate_lead', { page_path: location.pathname });
      }).catch(function () {
        status.style.color = '#b3261e';
        status.textContent = 'Sorry, your request did not go through. Please call us at ' + PHONE + '.';
      }).then(function () {
        clearTimeout(timer);
        button.disabled = false;
        button.innerHTML = label;
      });
    });
  });
})();
