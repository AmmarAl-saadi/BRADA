document.addEventListener('submit', function (e) {
  var form = e.target;
  if (!form || (form.method || 'get').toLowerCase() !== 'post') return;
  e.preventDefault();
  var note = document.createElement('div');
  note.textContent = 'This is a design preview — sign-in and checkout are disabled.';
  note.style.cssText = 'position:fixed;left:50%;bottom:28px;transform:translateX(-50%);z-index:9999;background:#1a1a1a;color:#fff;padding:14px 22px;font:14px/1.4 system-ui;border-radius:999px;box-shadow:0 10px 30px rgba(0,0,0,.25)';
  document.body.appendChild(note);
  setTimeout(function () { note.remove(); }, 3200);
}, true);
