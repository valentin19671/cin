(function(){
  const root = document.documentElement;
  
  // читаем сохранённую тему
  const saved = localStorage.getItem('theme');

  // если пользователь ранее выбирал тему → применяем
  if (saved === 'light' || saved === 'dark') {
      root.setAttribute('data-theme', saved);
  }
  // если нет сохранённой → ничего НЕ ставим → используется тёмная по умолчанию!

  document.addEventListener('click', (e)=>{
    const t = e.target.closest('[data-theme-toggle]');
    if(!t) return;

    const curr = root.getAttribute('data-theme') || 'dark';
    const next = curr === 'dark' ? 'light' : 'dark';

    root.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
  });
})();
