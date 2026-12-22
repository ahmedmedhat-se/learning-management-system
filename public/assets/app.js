const root = document.documentElement;
try { root.dataset.theme = localStorage.getItem('theme') || 'light'; } catch { }
document.getElementById('theme').addEventListener('click', () => {
  root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
  try { localStorage.setItem('theme', root.dataset.theme); } catch { }
});
document.querySelectorAll('form[method=post]').forEach(f => f.addEventListener('submit', () => f.querySelector('button').disabled = true));
const quiz = document.getElementById('quiz');
if (quiz) {
  const $ = id => document.getElementById(id), sets = [...quiz.querySelectorAll('fieldset')], key = quiz.dataset.key;
  let i = 0, sent = false, left = Number(quiz.dataset.seconds);
  const show = () => {
    sets.forEach((s, n) => s.hidden = n !== i);
    $('step').textContent = `Question ${i + 1} of ${sets.length}`;
    $('prev').hidden = i === 0; $('next').hidden = i === sets.length - 1; $('send').hidden = !$('next').hidden;
  };
  try { JSON.parse(localStorage.getItem(key) || '[]').forEach(([n, v]) => { const r = quiz.querySelector(`[name="${n}"][value="${v}"]`); if (r) r.checked = true; }); } catch { }
  quiz.addEventListener('change', () => { try { localStorage.setItem(key, JSON.stringify([...new FormData(quiz)].filter(([n]) => n.startsWith('a[')))); } catch { } });
  const submit = () => { if (sent) return; sent = true; quiz.submit(); };
  quiz.addEventListener('submit', e => { e.preventDefault(); $('prev').disabled = false; $('confirm').showModal(); });
  $('yes').onclick = submit; $('no').onclick = () => $('confirm').close();
  $('prev').onclick = () => { i--; show(); }; $('next').onclick = () => { i++; show(); };
  if (left) { const end = Date.now() + left * 1000, tick = () => { left = Math.max(0, Math.round((end - Date.now()) / 1000)); $('clock').textContent = `Time left ${Math.floor(left / 60)}:${String(left % 60).padStart(2, '0')}`; if (!left) submit(); }; tick(); setInterval(tick, 1000); }
  show();
}
