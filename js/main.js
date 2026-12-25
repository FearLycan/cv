const byId = id => document.getElementById(id);

// phone number and message form
byId('phone').addEventListener('click', e => e.currentTarget.replaceWith('89 093 50'));
document.querySelectorAll('[data-contact]').forEach(b => b.addEventListener('click', () => {
  byId('status').textContent = '';
  byId('message').showModal();
}));
byId('close').addEventListener('click', () => byId('message').close());

byId('form').addEventListener('input', () => { byId('status').textContent = ''; });
byId('form').addEventListener('submit', async e => {
  e.preventDefault();
  const form = e.target, status = byId('status');
  byId('send').disabled = true;
  status.textContent = 'Sending...';
  try {
    const res = await fetch(form.action, { method: 'POST', body: new FormData(form) });
    const data = await res.json();
    if (!res.ok || data.status !== 'success') throw new Error();
    form.reset();
    status.textContent = 'Thank you, your message has been sent.';
  } catch {
    status.textContent = "The message wasn't sent. Please use the e-mail address on the page.";
  }
  byId('send').disabled = false;
});

// highlight the current section, show "back to top"
const links = [...document.querySelectorAll('.nav a')];
let picked = null; // a clicked link stays marked until the reader scrolls
const update = () => {
  const atEnd = scrollY > 0 && innerHeight + scrollY >= document.documentElement.scrollHeight - 4;
  const seen = links.filter(a => {
    const box = document.querySelector(a.hash).getBoundingClientRect();
    return box.top < 140 && box.bottom > 60;
  });
  const current = picked || (atEnd ? links.at(-1) : seen[0]);
  links.forEach(a => a === current ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current'));
  document.querySelector('.up').classList.toggle('on', scrollY > 500);
};
links.forEach(a => a.addEventListener('click', () => { picked = a; update(); }));
['wheel', 'touchmove', 'keydown'].forEach(t => addEventListener(t, () => { picked = null; }, { passive: true }));
addEventListener('scroll', update, { passive: true });
update();
