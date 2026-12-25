// phone number
document.getElementById('phone').addEventListener('click', e => e.currentTarget.replaceWith('89 093 50'));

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
